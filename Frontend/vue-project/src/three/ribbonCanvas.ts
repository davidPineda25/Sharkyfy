import { createRibbonMotion, stageDistance, type RibbonFrame } from './ribbonMotion'

type Vector = [number, number, number]
type Turn = (point: Vector) => Vector
type Rgb = [number, number, number]

const DEPTH = 3
const ECHOES = 5
const CAMERA_HEIGHT = 4
const LIGHT: Vector = [0.28, 0.62, 0.73]
/** Same tones as the materials of ribbonScene.ts once they are lit. */
const TONES: { base: Rgb; bright: Rgb }[] = [
  { base: [16, 176, 156], bright: [60, 248, 213] },
  { base: [9, 122, 122], bright: [45, 201, 181] },
]

/** Outline of the upper ribbon, the same one that ribbonShape draws in ribbonScene.ts. */
const OUTLINE: [number, number][] = [
  [11.5, 12.5],
  ...arc(8, Math.PI / 2, Math.PI * 1.5, 28),
  [0, -3.5],
  [0, 2.5],
  ...arc(2, Math.PI * 1.5, Math.PI / 2, 16),
  [11.5, 6.5],
]

function arc(radius: number, from: number, to: number, steps: number) {
  return Array.from({ length: steps + 1 }, (_, i): [number, number] => {
    const angle = from + ((to - from) * i) / steps
    return [-3 + radius * Math.cos(angle), 4.5 + radius * Math.sin(angle)]
  })
}

/** Turns around x, y and z in the order Three.js uses, then moves. */
function placed(rx: number, ry: number, rz: number, [mx, my, mz]: Vector, scale = 1): Turn {
  const [sx, cx, sy, cy, sz, cz] = [Math.sin(rx), Math.cos(rx), Math.sin(ry), Math.cos(ry), Math.sin(rz), Math.cos(rz)]
  return ([px, py, pz]) => {
    const [ax, ay] = [px * cz - py * sz, px * sz + py * cz]
    const [bx, bz] = [ax * cy + pz * sy, pz * cy - ax * sy]
    return [bx * scale + mx, (ay * cx - bz * sx) * scale + my, (ay * sx + bz * cx) * scale + mz]
  }
}

const tint = ({ base, bright }: (typeof TONES)[number], light: number) => {
  const channel = (i: 0 | 1 | 2) => Math.round(light < 0.5 ? base[i] * (0.55 + light * 0.9) : base[i] + (bright[i] - base[i]) * (light - 0.5) * 2)
  return `rgb(${channel(0)} ${channel(1)} ${channel(2)})`
}

/** Draws the brand mark in 3D on a 2D canvas, for browsers where WebGL is turned off. */
export function createRibbonCanvas(canvas: HTMLCanvasElement, calm: boolean) {
  const pen = canvas.getContext('2d')!
  const view = { width: 0, height: 0, unit: 1, distance: 78, length: 78, shift: 0 }

  function project([x, y, z]: Vector): Vector {
    const depth = view.length - (y * CAMERA_HEIGHT + z * view.distance) / view.length
    const near = view.unit / depth
    return [view.width / 2 + x * near, view.height / 2 - view.shift - ((y * view.distance - z * CAMERA_HEIGHT) / view.length) * near, depth]
  }

  function trace(points: Vector[]) {
    pen.beginPath()
    points.forEach(([x, y], i) => (i ? pen.lineTo(x, y) : pen.moveTo(x, y)))
    pen.closePath()
  }

  function drawSea(elapsed: number) {
    for (let row = 0; row < 32; row++) {
      const z = (row / 31 - 0.5) * 80
      for (let column = 0; column < 84; column++) {
        const x = (column / 83 - 0.5) * 130
        const wave = Math.sin(x * 0.13 + elapsed * 0.7) + Math.sin(z * 0.19 - elapsed * 0.5) + Math.sin((x + z) * 0.08 + elapsed * 0.35)
        const lift = wave / 6 + 0.5
        const [px, py, depth] = project([x, -16 + wave * 1.15, z - 8])
        if (px < 0 || px > view.width || py > view.height) continue
        const size = ((0.7 + lift) * 95) / depth
        pen.globalAlpha = Math.min(1, (65 - Math.abs(x)) / 40) * Math.min(1, (40 - Math.abs(z)) / 28) * (0.25 + lift * 0.6)
        pen.fillStyle = lift > 0.62 ? '#3cf8d5' : lift > 0.4 ? '#23aea7' : '#0e6f80'
        pen.fillRect(px - size / 2, py - size / 2, size, size)
      }
    }
    pen.globalAlpha = 1
  }

  function drawEchoes(place: Turn, side: number, tone: (typeof TONES)[number]) {
    pen.lineWidth = 1
    pen.strokeStyle = tint(tone, 1)
    for (let i = 1; i <= ECHOES; i++) {
      const size = side * (1 + i * 0.07)
      trace(OUTLINE.map(([x, y]) => project(place([x * size, y * size, -DEPTH / 2 - i * 2.6]))))
      pen.globalAlpha = 0.34 * (1 - i / (ECHOES + 1))
      pen.stroke()
    }
    pen.globalAlpha = 1
  }

  function drawSolid(place: Turn, side: number, tone: (typeof TONES)[number]) {
    const origin = place([0, 0, 0])
    const facing = (normal: Vector) => {
      const [x, y, z] = place(normal)
      return [x - origin[0], y - origin[1], z - origin[2]] as Vector
    }
    const lit = ([x, y, z]: Vector) => Math.max(0, Math.min(1, 0.36 + 0.5 * (x * LIGHT[0] + y * LIGHT[1] + z * LIGHT[2])))
    const front = OUTLINE.map(([x, y]) => project(place([x * side, y * side, DEPTH / 2])))
    const back = OUTLINE.map(([x, y]) => project(place([x * side, y * side, -DEPTH / 2])))

    const walls = OUTLINE.flatMap(([x, y], i) => {
      const next = (i + 1) % OUTLINE.length
      const [a, b, c, d] = [front[i]!, front[next]!, back[next]!, back[i]!]
      if ((b[0] - a[0]) * (d[1] - a[1]) - (b[1] - a[1]) * (d[0] - a[0]) <= 0) return []
      const [dx, dy] = [OUTLINE[next]![0] - x, OUTLINE[next]![1] - y]
      const size = Math.hypot(dx, dy) || 1
      return { points: [a, b, c, d], depth: a[2] + b[2] + c[2] + d[2], light: lit(facing([(dy / size) * side, (-dx / size) * side, 0])) }
    })
    pen.lineWidth = 0.8
    for (const { points, light } of walls.sort((one, other) => other.depth - one.depth)) {
      trace(points)
      pen.fillStyle = pen.strokeStyle = tint(tone, light)
      pen.fill()
      pen.stroke()
    }

    const towards = facing([0, 0, 1])
    const showsFront = towards[1] * (CAMERA_HEIGHT - origin[1]) + towards[2] * (view.distance - origin[2]) - towards[0] * origin[0] > 0
    const cap = showsFront ? front : back
    const xs = cap.map(([x]) => x)
    const ys = cap.map(([, y]) => y)
    const shine = pen.createLinearGradient(Math.min(...xs), Math.min(...ys), Math.max(...xs), Math.max(...ys))
    const light = lit(showsFront ? towards : [-towards[0], -towards[1], -towards[2]])
    shine.addColorStop(0, tint(tone, Math.min(1, light + 0.1)))
    shine.addColorStop(1, tint(tone, light - 0.18))
    trace(cap)
    pen.fillStyle = shine
    pen.fill()
    pen.lineWidth = Math.max(1, view.unit * 0.0016)
    pen.strokeStyle = tint(tone, 1)
    pen.stroke()
  }

  function draw({ elapsed, halves, mark }: RibbonFrame) {
    if (!view.width) return
    pen.clearRect(0, 0, view.width, view.height)
    drawSea(elapsed)
    const whole = placed(mark.rx, mark.ry, 0, [mark.x, mark.y, 0], mark.scale)
    const parts = halves.map((half, index) => {
      const own = placed(half.rx, half.ry, half.rz, [half.x, half.y, half.z])
      const place: Turn = (point) => whole(own(point))
      const side = index ? -1 : 1
      return { place, side, tone: TONES[index]!, depth: project(place([side * 1.5, side * 4.5, 0]))[2] }
    })
    parts.sort((one, other) => other.depth - one.depth)
    for (const { place, side, tone } of parts) drawEchoes(place, side, tone)
    for (const { place, side, tone } of parts) drawSolid(place, side, tone)
  }
  const motion = createRibbonMotion(canvas, calm, draw)

  const sizes = new ResizeObserver(() => {
    const { clientWidth: width, clientHeight: height } = canvas
    if (!width || !height) return
    const { tall, distance } = stageDistance(width, height)
    const ratio = Math.min(devicePixelRatio, 1.5)
    canvas.width = width * ratio
    canvas.height = height * ratio
    pen.scale(ratio, ratio)
    Object.assign(view, { width, height, distance, length: Math.hypot(distance, CAMERA_HEIGHT), unit: height / (2 * Math.tan((16 * Math.PI) / 180)), shift: tall ? height * 0.1 : 0 })
    motion.redraw()
  })
  sizes.observe(canvas)

  return {
    ...motion,
    dispose() {
      motion.dispose()
      sizes.disconnect()
    },
  }
}
