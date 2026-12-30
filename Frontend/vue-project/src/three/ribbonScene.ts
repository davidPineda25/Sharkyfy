import { gsap } from 'gsap'
import {
  AmbientLight,
  BackSide,
  BufferAttribute,
  BufferGeometry,
  Color,
  DirectionalLight,
  ExtrudeGeometry,
  Group,
  LineBasicMaterial,
  LineLoop,
  Mesh,
  MeshBasicMaterial,
  MeshPhysicalMaterial,
  NeutralToneMapping,
  PerspectiveCamera,
  PlaneGeometry,
  PMREMGenerator,
  Points,
  Scene,
  ShaderMaterial,
  Shape,
  SphereGeometry,
  WebGLRenderer,
  type Material,
} from 'three'

const COLORS = { ink: '#04384a', abyss: '#06526a', lagoon: '#0e6f80', reef: '#23aea7', tide: '#2dc9b5', foam: '#3cf8d5' }
const DEPTH = 3
const ECHOES = 5

export interface RibbonPose {
  /** 0 keeps the two ribbons apart, 1 joins them into the brand mark. */
  joined: number
  /** Turns the mark away, used while a hidden password is being typed. */
  away: boolean
}

/** Upper ribbon of the logo in the same units as BrandLogo.vue, centered on the origin. The lower one is this shape turned 180°. */
function ribbonShape() {
  const shape = new Shape()
  shape.moveTo(11.5, 12.5)
  shape.lineTo(-3, 12.5)
  shape.absarc(-3, 4.5, 8, Math.PI / 2, Math.PI * 1.5, false)
  shape.lineTo(0, -3.5)
  shape.lineTo(0, 2.5)
  shape.lineTo(-3, 2.5)
  shape.absarc(-3, 4.5, 2, Math.PI * 1.5, Math.PI / 2, true)
  shape.lineTo(11.5, 6.5)
  shape.closePath()
  return shape
}

/** Soft boxes in the brand colors, baked once into the reflections of the ribbons. */
function studioReflections(renderer: WebGLRenderer) {
  const studio = new Scene()
  const add = (geometry: BufferGeometry, material: Material, x = 0, y = 0, z = 0) => {
    const mesh = new Mesh(geometry, material)
    mesh.position.set(x, y, z)
    mesh.lookAt(0, 0, 0)
    studio.add(mesh)
  }
  const light = (color: string, power: number) => new MeshBasicMaterial({ color: new Color(color).multiplyScalar(power), side: 2 })
  add(new SphereGeometry(40, 24, 16), new MeshBasicMaterial({ color: COLORS.abyss, side: BackSide }))
  add(new PlaneGeometry(26, 9), light('#ffffff', 5), 4, 22, 12)
  add(new PlaneGeometry(6, 28), light(COLORS.foam, 4), -24, 2, 8)
  add(new PlaneGeometry(6, 24), light('#ffffff', 2.5), 24, -4, 10)

  const generator = new PMREMGenerator(renderer)
  const target = generator.fromScene(studio, 0.04)
  generator.dispose()
  dispose(studio)
  return target
}

/** A sheet of light points that rolls like a calm surface under the mark. */
function pointSea() {
  const columns = 110
  const rows = 60
  const positions = new Float32Array(columns * rows * 3)
  for (let i = 0; i < columns * rows; i++) {
    positions.set([((i % columns) / (columns - 1) - 0.5) * 130, 0, (Math.floor(i / columns) / (rows - 1) - 0.5) * 80], i * 3)
  }
  const geometry = new BufferGeometry()
  geometry.setAttribute('position', new BufferAttribute(positions, 3))
  const material = new ShaderMaterial({
    transparent: true,
    depthWrite: false,
    uniforms: { time: { value: 0 }, scale: { value: 1 }, low: { value: new Color(COLORS.lagoon) }, high: { value: new Color(COLORS.foam) } },
    vertexShader: `
      uniform float time;
      uniform float scale;
      varying float lift;
      varying float fade;
      void main() {
        vec3 p = position;
        float wave = sin(p.x * 0.13 + time * 0.7) + sin(p.z * 0.19 - time * 0.5) + sin((p.x + p.z) * 0.08 + time * 0.35);
        p.y += wave * 1.15;
        lift = wave / 6.0 + 0.5;
        fade = smoothstep(65.0, 25.0, abs(p.x)) * smoothstep(40.0, 12.0, abs(p.z));
        vec4 view = modelViewMatrix * vec4(p, 1.0);
        gl_PointSize = scale * (0.7 + lift) * 95.0 / -view.z;
        gl_Position = projectionMatrix * view;
      }`,
    fragmentShader: `
      uniform vec3 low;
      uniform vec3 high;
      varying float lift;
      varying float fade;
      void main() {
        float disc = smoothstep(0.5, 0.2, length(gl_PointCoord - 0.5));
        gl_FragColor = vec4(mix(low, high, lift * lift), disc * fade * (0.25 + lift * 0.6));
        #include <colorspace_fragment>
      }`,
  })
  const sea = new Points(geometry, material)
  sea.position.set(0, -16, -8)
  return { sea, uniforms: material.uniforms as { time: { value: number }; scale: { value: number } } }
}

function dispose(scene: Scene) {
  scene.traverse((object) => {
    const { geometry, material } = object as Partial<Mesh>
    geometry?.dispose()
    for (const one of [material ?? []].flat()) one.dispose()
  })
}

/** Draws the brand mark in 3D. Throws when the browser has no WebGL. */
export function createRibbonScene(canvas: HTMLCanvasElement, calm: boolean) {
  const renderer = new WebGLRenderer({ canvas, alpha: true, antialias: true, powerPreference: 'low-power' })
  renderer.toneMapping = NeutralToneMapping
  renderer.toneMappingExposure = 0.95

  const scene = new Scene()
  const camera = new PerspectiveCamera(32, 1, 1, 220)
  const reflections = studioReflections(renderer)
  scene.environment = reflections.texture
  scene.add(new AmbientLight('#ffffff', 0.5))
  const key = new DirectionalLight('#ffffff', 1.6)
  key.position.set(10, 20, 26)
  scene.add(key)

  const shape = ribbonShape()
  const solid = new ExtrudeGeometry(shape, { depth: DEPTH, bevelSize: 0.55, bevelThickness: 0.55, bevelOffset: -0.55, bevelSegments: 6, curveSegments: 48 })
  solid.translate(0, 0, -DEPTH / 2)
  const outline = new BufferGeometry().setFromPoints(shape.getPoints(48))

  const mark = new Group()
  const halves = [COLORS.foam, COLORS.reef].map((color, index) => {
    const half = new Group()
    const turned = new Group()
    turned.rotation.z = index * Math.PI
    turned.add(new Mesh(solid, new MeshPhysicalMaterial({ color, roughness: 0.24, metalness: 0.35, clearcoat: 1, clearcoatRoughness: 0.12 })))
    for (let i = 1; i <= ECHOES; i++) {
      const echo = new LineLoop(outline, new LineBasicMaterial({ color, transparent: true, opacity: 0.34 * (1 - i / (ECHOES + 1)) }))
      echo.position.z = -DEPTH / 2 - i * 2.6
      echo.scale.setScalar(1 + i * 0.07)
      turned.add(echo)
    }
    half.add(turned)
    mark.add(half)
    return half as Group
  })
  scene.add(mark)

  const { sea, uniforms } = pointSea()
  scene.add(sea)

  const state = { joined: 1, turn: 0, spin: 0, shake: 0, zoom: 1 }
  const pointer = { x: 0, y: 0 }
  const follow = { x: 0, y: 0 }
  let elapsed = 0
  let visible = true

  function draw() {
    const apart = 1 - state.joined
    halves.forEach((half, index) => {
      const side = index ? -1 : 1
      half.position.set(side * apart * 5, side * apart * 3.2, side * apart * 4)
      half.rotation.set(side * apart * 0.35, side * apart * -0.75, side * apart * 0.22)
    })
    const sway = calm ? 0 : Math.sin(elapsed * 0.55)
    mark.rotation.set(0.12 - follow.y * 0.22 + sway * 0.03, -0.42 + follow.x * 0.45 + sway * 0.13 + state.turn + state.spin, 0)
    mark.position.set(state.shake, 1.5 + (calm ? 0 : Math.sin(elapsed * 0.8) * 0.5), 0)
    mark.scale.setScalar(state.zoom)
    uniforms.time.value = elapsed
    renderer.render(scene, camera)
  }

  function frame(_time: number, delta: number) {
    if (!visible || document.hidden) return
    elapsed += Math.min(delta, 60) / 1000
    follow.x += (pointer.x - follow.x) * 0.05
    follow.y += (pointer.y - follow.y) * 0.05
    draw()
  }

  function resize() {
    const { clientWidth: width, clientHeight: height } = canvas
    if (!width || !height) return
    const ratio = Math.min(devicePixelRatio, 2)
    renderer.setPixelRatio(ratio)
    renderer.setSize(width, height, false)
    camera.aspect = width / height
    // A tall stage also holds the headline at the bottom, so the mark moves up and leaves it room.
    const tall = height > 420
    camera.position.set(0, 4, Math.max(tall ? 78 : 66, 66 / camera.aspect))
    camera.lookAt(0, 0, 0)
    if (tall) camera.setViewOffset(width, height, 0, height * 0.1, width, height)
    else camera.clearViewOffset()
    camera.updateProjectionMatrix()
    uniforms.scale.value = ratio
    draw()
  }

  function onPointer(event: PointerEvent) {
    pointer.x = (event.clientX / innerWidth) * 2 - 1
    pointer.y = 1 - (event.clientY / innerHeight) * 2
  }

  const sizes = new ResizeObserver(resize)
  sizes.observe(canvas)
  const sight = new IntersectionObserver(([entry]) => (visible = entry?.isIntersecting ?? true))
  sight.observe(canvas)
  if (!calm) {
    addEventListener('pointermove', onPointer, { passive: true })
    gsap.ticker.add(frame)
    gsap.from(state, { zoom: 0.7, spin: -1.6, duration: 1.6, ease: 'expo.out' })
  }

  return {
    pose({ joined, away }: RibbonPose) {
      const target = { joined, turn: away ? Math.PI * 0.82 : 0 }
      if (calm) {
        Object.assign(state, target)
        draw()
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
      await gsap.timeline().to(state, { joined: 1, turn: 0, duration: 0.45, ease: 'expo.out', overwrite: 'auto' }).to(state, { spin: `+=${Math.PI * 2}`, zoom: 1.12, duration: 0.75, ease: 'power3.inOut' }, 0.05)
    },
    dispose() {
      removeEventListener('pointermove', onPointer)
      gsap.ticker.remove(frame)
      gsap.killTweensOf(state)
      sizes.disconnect()
      sight.disconnect()
      dispose(scene)
      reflections.dispose()
      renderer.dispose()
    },
  }
}

export type RibbonScene = ReturnType<typeof createRibbonScene>
