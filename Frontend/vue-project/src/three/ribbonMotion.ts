import { gsap } from 'gsap'

export interface RibbonPose {
  /** 0 keeps the two ribbons apart, 1 joins them into the brand mark. */
  joined: number
  /** Turns the mark away, used while a hidden password is being typed. */
  away: boolean
}

/** Where everything stands in one frame. Lengths use the units of the logo, angles are radians and y points up. */
export interface RibbonFrame {
  elapsed: number
  halves: { x: number; y: number; z: number; rx: number; ry: number; rz: number }[]
  mark: { x: number; y: number; rx: number; ry: number; scale: number }
}

/** Distance of the camera for a stage of this size. Its vertical field of view is 32 degrees. */
export function stageDistance(width: number, height: number) {
  const tall = height > 420
  return { tall, distance: Math.max(tall ? 78 : 66, (66 * height) / width) }
}

/** Moves the brand mark. The WebGL scene and the CSS one share it, so both behave the same. */
export function createRibbonMotion(stage: Element, calm: boolean, draw: (frame: RibbonFrame) => void) {
  const state = { joined: 1, turn: 0, spin: 0, shake: 0, zoom: 1 }
  const pointer = { x: 0, y: 0 }
  const follow = { x: 0, y: 0 }
  let elapsed = 0
  let visible = true

  function redraw() {
    const apart = 1 - state.joined
    const sway = calm ? 0 : Math.sin(elapsed * 0.55)
    draw({
      elapsed,
      halves: [1, -1].map((side) => ({
        x: side * apart * 5,
        y: side * apart * 3.2,
        z: side * apart * 4,
        rx: side * apart * 0.35,
        ry: side * apart * -0.75,
        rz: side * apart * 0.22,
      })),
      mark: {
        x: state.shake,
        y: 1.5 + (calm ? 0 : Math.sin(elapsed * 0.8) * 0.5),
        rx: 0.12 - follow.y * 0.22 + sway * 0.03,
        ry: -0.42 + follow.x * 0.45 + sway * 0.13 + state.turn + state.spin,
        scale: state.zoom,
      },
    })
  }

  function tick(_time: number, delta: number) {
    if (!visible || document.hidden) return
    elapsed += Math.min(delta, 60) / 1000
    follow.x += (pointer.x - follow.x) * 0.05
    follow.y += (pointer.y - follow.y) * 0.05
    redraw()
  }

  function onPointer(event: PointerEvent) {
    pointer.x = (event.clientX / innerWidth) * 2 - 1
    pointer.y = 1 - (event.clientY / innerHeight) * 2
  }

  const sight = new IntersectionObserver(([entry]) => (visible = entry?.isIntersecting ?? true))
  sight.observe(stage)
  if (!calm) {
    addEventListener('pointermove', onPointer, { passive: true })
    gsap.ticker.add(tick)
    gsap.from(state, { zoom: 0.7, spin: -1.6, duration: 1.6, ease: 'expo.out' })
  }

  return {
    redraw,
    pose({ joined, away }: RibbonPose) {
      const target = { joined, turn: away ? Math.PI * 0.82 : 0 }
      if (calm) {
        Object.assign(state, target)
        redraw()
      } else {
        gsap.to(state, { ...target, duration: 1.1, ease: 'expo.out', overwrite: 'auto' })
      }
    },
    /** A short shake for a form that was not accepted. */
    refuse() {
      if (!calm) gsap.fromTo(state, { shake: -1.4 }, { shake: 0, duration: 0.7, ease: 'elastic.out(1.4, 0.25)' })
    },
    /** Joins the mark and gives it one full turn. Resolves when the page can move on. */
    async celebrate() {
      if (calm) return
      await gsap
        .timeline()
        .to(state, { joined: 1, turn: 0, duration: 0.45, ease: 'expo.out', overwrite: 'auto' })
        .to(state, { spin: `+=${Math.PI * 2}`, zoom: 1.12, duration: 0.75, ease: 'power3.inOut' }, 0.05)
    },
    dispose() {
      removeEventListener('pointermove', onPointer)
      gsap.ticker.remove(tick)
      gsap.killTweensOf(state)
      sight.disconnect()
    },
  }
}

export type RibbonMotion = ReturnType<typeof createRibbonMotion>
