import {
  BufferGeometry,
  CanvasTexture,
  DoubleSide,
  Float32BufferAttribute,
  Group,
  MathUtils,
  Mesh,
  MeshPhysicalMaterial,
  Shape,
  SphereGeometry,
  SRGBColorSpace,
  type MeshStandardMaterial,
} from 'three'
import { matte, metal, paint } from './materials'
import { cylinder, extrude, lathe, torus, type Triple } from './shapes'

/** Nose at x = +2.6, tail at x = -2.6. Each row: [position 0..1, half height, half width, center y]. */
const PROFILE: [number, number, number, number][] = [
  [0, 0.012, 0.012, 0.1],
  [0.02, 0.1, 0.13, 0.09],
  [0.06, 0.21, 0.26, 0.07],
  [0.12, 0.34, 0.38, 0.05],
  [0.2, 0.47, 0.47, 0.02],
  [0.32, 0.58, 0.53, 0],
  [0.44, 0.58, 0.5, 0],
  [0.58, 0.46, 0.38, 0.03],
  [0.72, 0.29, 0.23, 0.07],
  [0.84, 0.155, 0.125, 0.1],
  [0.93, 0.09, 0.075, 0.12],
  [1, 0.07, 0.03, 0.13],
]
const LENGTH = 5.2

function profileAt(t: number) {
  let i = 0
  while (i < PROFILE.length - 2 && t > PROFILE[i + 1]![0]) i++
  const [a, b] = [PROFILE[i]!, PROFILE[i + 1]!]
  const before = PROFILE[Math.max(0, i - 1)]!
  const after = PROFILE[Math.min(PROFILE.length - 1, i + 2)]!
  const span = b[0] - a[0]
  const u = (t - a[0]) / span
  const smooth = (k: 1 | 2 | 3) => {
    const m0 = ((b[k] - before[k]) / Math.max(1e-4, b[0] - before[0])) * span
    const m1 = ((after[k] - a[k]) / Math.max(1e-4, after[0] - a[0])) * span
    return (
      (2 * u ** 3 - 3 * u ** 2 + 1) * a[k] + (u ** 3 - 2 * u ** 2 + u) * m0 +
      (-2 * u ** 3 + 3 * u ** 2) * b[k] + (u ** 3 - u ** 2) * m1
    )
  }
  return { h: Math.max(0.01, smooth(1)), w: Math.max(0.01, smooth(2)), y: smooth(3) }
}

function bodyGeometry() {
  const [rings, sides] = [110, 64]
  const position: number[] = []
  const uv: number[] = []
  const index: number[] = []
  for (let i = 0; i <= rings; i++) {
    const t = (i / rings) ** 1.25
    const { h, w, y } = profileAt(t)
    for (let j = 0; j <= sides; j++) {
      const a = (j / sides) * Math.PI * 2
      position.push(LENGTH / 2 - t * LENGTH, y + Math.cos(a) * h, Math.sin(a) * w)
      uv.push(t, j / sides)
    }
  }
  for (let i = 0; i < rings; i++) {
    for (let j = 0; j < sides; j++) {
      const a = i * (sides + 1) + j
      const b = a + sides + 1
      index.push(a, b, a + 1, b, b + 1, a + 1)
    }
  }
  const g = new BufferGeometry()
  g.setAttribute('position', new Float32BufferAttribute(position, 3))
  g.setAttribute('uv', new Float32BufferAttribute(uv, 2))
  g.setIndex(index)
  g.computeVertexNormals()
  return g
}

/** Countershading: dark back, pale belly, with gills and a mouth painted on. */
function skin(back: string, belly: string, ink: string) {
  const canvas = document.createElement('canvas')
  canvas.width = 2048
  canvas.height = 1024
  const c = canvas.getContext('2d')!
  const [W, H] = [canvas.width, canvas.height]
  c.fillStyle = back
  c.fillRect(0, 0, W, H)

  // v runs around the body: 0 is the spine, 0.5 the belly.
  const edge = (t: number) => 0.285 + 0.02 * Math.sin(t * 16) + 0.05 * MathUtils.smoothstep(t, 0.55, 1)
  c.fillStyle = belly
  c.beginPath()
  for (let i = 0; i <= 200; i++) c.lineTo((i / 200) * W, H - edge(i / 200) * H)
  for (let i = 200; i >= 0; i--) c.lineTo((i / 200) * W, edge(i / 200) * H)
  c.fill()

  c.strokeStyle = ink
  c.lineCap = 'round'
  for (const mirror of [false, true]) {
    c.save()
    if (mirror) {
      c.translate(0, H)
      c.scale(1, -1)
    }
    c.lineWidth = 7
    for (let i = 0; i < 5; i++) {
      const x = W * (0.245 + i * 0.013)
      c.beginPath()
      c.moveTo(x, H * 0.225)
      c.quadraticCurveTo(x + 13, H * 0.265, x + 2, H * (0.31 - i * 0.004))
      c.stroke()
    }
    c.lineWidth = 8
    c.beginPath()
    c.moveTo(W * 0.055, H * 0.42)
    c.quadraticCurveTo(W * 0.075, H * 0.33, W * 0.135, H * 0.305)
    c.stroke()
    c.restore()
  }
  const texture = new CanvasTexture(canvas)
  texture.colorSpace = SRGBColorSpace
  texture.anisotropy = 8
  return texture
}

function finShape(points: [Triple, Triple][], start: [number, number]) {
  const s = new Shape()
  s.moveTo(...start)
  for (const [[ax, ay], [x, y]] of points) s.quadraticCurveTo(ax, ay, x, y)
  s.closePath()
  return s
}

export interface Shark {
  root: Group
  /** Moves the swimming wave to the given time in seconds. */
  swim(time: number): void
}

export function buildShark(back: string, belly: string, headphoneColor: string): Shark {
  const time = { value: 0 }
  const root = new Group()

  // All parts are baked in body space, so a single wave bends them together.
  const bendable = <T extends MeshStandardMaterial>(material: T): T => {
    material.onBeforeCompile = (shader) => {
      shader.uniforms.uTime = time
      shader.vertexShader = shader.vertexShader
        .replace('#include <common>', `#include <common>
          uniform float uTime;
          float wave(float x) {
            float tail = clamp((1.3 - x) / 3.9, 0.0, 1.0);
            return sin(x * 1.25 + uTime * 2.3) * 0.42 * tail * tail;
          }`)
        .replace('#include <begin_vertex>', `#include <begin_vertex>
          transformed.z += wave(position.x);`)
    }
    return material
  }

  const body = new MeshPhysicalMaterial({
    map: skin(back, belly, '#3b1526'), roughness: 0.4, clearcoat: 0.5, clearcoatRoughness: 0.3,
  })
  root.add(new Mesh(bodyGeometry(), bendable(body)))

  const fin = bendable(paint(back))
  fin.side = DoubleSide
  const addFin = (shape: Shape, depth: number, place: (g: BufferGeometry) => void) => {
    const geometry = extrude(shape, depth, 0.03)
    place(geometry)
    root.add(new Mesh(geometry, fin))
  }

  addFin(finShape([
    [[0.1, 0.75, 0], [-0.62, 1.02, 0]],
    [[-0.5, 0.45, 0], [-0.62, -0.08, 0]],
  ], [0.62, -0.08]), 0.035, (g) => g.translate(0.25, 0.52, 0))

  addFin(finShape([
    [[0, 0.2, 0], [-0.24, 0.26, 0]],
    [[-0.18, 0.1, 0], [-0.24, -0.05, 0]],
  ], [0.16, -0.05]), 0.015, (g) => g.translate(-1.55, 0.29, 0))

  addFin(finShape([
    [[-0.35, 0.55, 0], [-0.86, 1.02, 0]],
    [[-0.62, 0.42, 0], [-0.4, 0.05, 0]],
    [[-0.5, -0.25, 0], [-0.68, -0.6, 0]],
    [[-0.25, -0.35, 0], [0.12, -0.06, 0]],
  ], [0.12, 0.06]), 0.015, (g) => g.translate(-2.48, 0.13, 0))

  for (const side of [-1, 1]) {
    addFin(finShape([
      [[-0.1, 0.75, 0], [-0.72, 1.18, 0]],
      [[-0.55, 0.5, 0], [-0.42, 0, 0]],
    ], [0.3, 0]), 0.02, (g) => {
      g.rotateX(side * (Math.PI / 2 + 0.42))
      g.translate(0.85, -0.26, side * 0.36)
    })
    addFin(finShape([
      [[-0.05, 0.25, 0], [-0.3, 0.36, 0]],
      [[-0.2, 0.15, 0], [-0.18, 0, 0]],
    ], [0.14, 0]), 0.012, (g) => {
      g.rotateX(side * (Math.PI / 2 + 0.6))
      g.translate(-1.1, -0.2, side * 0.14)
    })

    const eye = new Mesh(new SphereGeometry(0.058, 32, 24), new MeshPhysicalMaterial({ color: '#1c0a12', roughness: 0.08, clearcoat: 1 }))
    eye.position.set(1.93, 0.165, side * 0.37)
    const spark = new Mesh(new SphereGeometry(0.014, 12, 10), matte('#ffffff'))
    spark.position.set(1.955, 0.195, side * 0.424)
    root.add(eye, spark)
  }

  root.add(sharkHeadphones(headphoneColor))
  return { root, swim: (t) => (time.value = t) }
}

/** The store's own headphones, sized for a head that has no ears. */
function sharkHeadphones(color: string) {
  const set = new Group()
  const main = paint(color)
  const dark = matte('#241019')
  const band = new Mesh(torus(0.62, 0.05, Math.PI), main)
  band.rotation.y = Math.PI / 2
  set.add(band)
  for (const side of [-1, 1]) {
    const cup = new Group()
    cup.add(
      new Mesh(lathe([[0, 0.12], [0.2, 0.12], [0.28, 0.03], [0.28, -0.06], [0, -0.06]]), main),
      new Mesh(cylinder(0.14, 0.14, 0.02), metal()),
    )
    cup.children[1]!.position.y = 0.125
    const pad = new Mesh(torus(0.2, 0.08), dark)
    pad.rotation.x = Math.PI / 2
    pad.position.y = -0.09
    cup.add(pad)
    cup.rotation.x = (side * Math.PI) / 2
    cup.position.set(0, -0.02, side * 0.6)
    set.add(cup)
  }
  set.position.set(1.42, 0.08, 0)
  set.rotation.z = -0.12
  return set
}
