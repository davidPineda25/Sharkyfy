import { Box3, Group, Mesh, Path, Shape, SphereGeometry, Vector3 } from 'three'
import { disposeMaterial, glass, glow, matte, metal, paint, satin } from './materials'
import { box, cylinder, extrude, group, lathe, mesh, torus, tube } from './shapes'

const INK = '#241019'
const CREAM = '#f4ece6'

type Builder = (color: string) => Group

function headphones(color: string) {
  const main = paint(color)
  const dark = matte(INK)
  const steel = metal()
  const g = group(
    mesh(torus(1, 0.075, Math.PI * 0.94), main, [0, 0.12, 0], [0, 0, Math.PI * 0.03]),
    mesh(torus(0.93, 0.07, Math.PI * 0.62), dark, [0, 0.12, 0], [0, 0, Math.PI * 0.19]),
  )
  for (const side of [-1, 1]) {
    const cup = group(
      mesh(lathe([[0, 0.2], [0.34, 0.2], [0.47, 0.06], [0.47, -0.08], [0, -0.08]]), main),
      mesh(torus(0.33, 0.135), dark, [0, -0.15, 0], [Math.PI / 2, 0, 0]),
      mesh(cylinder(0.25, 0.25, 0.02), steel, [0, 0.205, 0]),
      mesh(cylinder(0.19, 0.19, 0.03), main, [0, 0.21, 0]),
    )
    cup.rotation.z = (-side * Math.PI) / 2
    cup.scale.set(1.18, 1, 1)
    cup.position.set(side * 0.98, -0.42, 0)
    g.add(cup, mesh(box(0.07, 0.6, 0.15, 0.03), steel, [side * 1.02, 0.02, 0]))
  }
  return g
}

function speaker(color: string) {
  const main = paint(color)
  const dark = matte(INK)
  const g = group(
    mesh(box(1.7, 1.7, 0.85, 0.3), main),
    mesh(torus(0.6, 0.05), metal(), [0, -0.04, 0.43]),
    mesh(cylinder(0.6, 0.6, 0.04), dark, [0, -0.04, 0.42], [Math.PI / 2, 0, 0]),
    mesh(new SphereGeometry(0.24, 40, 24), main, [0, -0.04, 0.36]),
    mesh(tube([[-0.5, 0.8, 0], [-0.42, 1.14, 0], [0, 1.24, 0], [0.42, 1.14, 0], [0.5, 0.8, 0]], 0.06), dark),
  )
  for (const r of [0.34, 0.44, 0.53]) {
    g.add(mesh(torus(r, 0.014), matte('#54303f'), [0, -0.04, 0.445]))
  }
  g.add(mesh(new SphereGeometry(0.03, 16, 12), glow('#dde84a'), [0.62, 0.62, 0.43]))
  return g
}

function turntable(color: string) {
  const main = paint(color)
  const dark = matte(INK)
  const steel = metal()
  const g = group(
    mesh(box(2.3, 0.26, 1.75, 0.1), main),
    mesh(cylinder(0.76, 0.76, 0.08), steel, [-0.24, 0.17, 0]),
    mesh(cylinder(0.73, 0.73, 0.03), satin('#1a0c13', 0.35), [-0.24, 0.225, 0]),
    mesh(cylinder(0.24, 0.24, 0.034), paint('#ff6a45'), [-0.24, 0.227, 0]),
    mesh(cylinder(0.02, 0.02, 0.12), steel, [-0.24, 0.27, 0]),
    mesh(cylinder(0.15, 0.17, 0.14), dark, [0.86, 0.2, -0.5]),
    mesh(tube([[0.86, 0.33, -0.62], [0.86, 0.33, 0.1], [0.72, 0.32, 0.42], [0.42, 0.29, 0.5]], 0.028), steel),
    mesh(box(0.2, 0.06, 0.11, 0.02), dark, [0.38, 0.28, 0.5], [0, 0.35, 0]),
    mesh(cylinder(0.09, 0.09, 0.2), dark, [0.86, 0.33, -0.68], [Math.PI / 2, 0, 0]),
    mesh(cylinder(0.09, 0.09, 0.07), steel, [0.9, 0.16, 0.66]),
  )
  for (const r of [0.34, 0.44, 0.54, 0.64]) {
    g.add(mesh(torus(r, 0.004), matte('#4a2b38'), [-0.24, 0.242, 0], [Math.PI / 2, 0, 0]))
  }
  for (const x of [-0.95, 0.95]) {
    for (const z of [-0.68, 0.68]) g.add(mesh(cylinder(0.12, 0.1, 0.12), dark, [x, -0.18, z]))
  }
  g.rotation.x = 0.35
  return group(g)
}

function keyboard(color: string) {
  const main = paint(color)
  const cap = matte(CREAM)
  const accent = matte('#dde84a')
  const g = group(mesh(box(2.7, 0.2, 1.02, 0.09), main), mesh(box(2.54, 0.06, 0.86, 0.02), matte(INK), [0, 0.085, 0]))
  const unit = 0.158
  const rows: number[][] = [
    [1, 1, 1, 1, 1, 1, 1, 1, 1, 1, 1, 1, 1, 2, 1],
    [1.5, 1, 1, 1, 1, 1, 1, 1, 1, 1, 1, 1, 1, 1.5, 1],
    [1.75, 1, 1, 1, 1, 1, 1, 1, 1, 1, 1, 1, 2.25, 1],
    [2.25, 1, 1, 1, 1, 1, 1, 1, 1, 1, 1, 1.75, 1, 1],
    [1.25, 1.25, 1.25, 6.25, 1, 1, 1, 1, 1, 1],
  ]
  const shapes = new Map<number, ReturnType<typeof box>>()
  rows.forEach((row, r) => {
    let x = -8 * unit
    row.forEach((width, c) => {
      if (!shapes.has(width)) shapes.set(width, box(width * unit - 0.018, 0.12, unit - 0.018, 0.03))
      const isAccent = (r === 0 && c === 0) || (r === 2 && c === 12)
      const isMain = (c === 0 || c >= row.length - 2) && !isAccent
      g.add(
        mesh(shapes.get(width)!, isAccent ? accent : isMain ? main : cap, [
          x + (width * unit) / 2, 0.165 - r * 0.004, (r - 2) * unit,
        ]),
      )
      x += width * unit
    })
  })
  g.rotation.x = 0.5
  return group(g)
}

function lamp(color: string) {
  const main = paint(color)
  const steel = metal()
  const head = group(
    mesh(lathe([[0.1, 0.34], [0.16, 0.3], [0.5, -0.16], [0.47, -0.16], [0.13, 0.27], [0, 0.28]]), main),
    mesh(new SphereGeometry(0.2, 32, 24), glow('#ffe3a6', 1.7), [0, -0.04, 0]),
    mesh(cylinder(0.08, 0.1, 0.14), steel, [0, 0.38, 0]),
  )
  head.position.set(0.72, 0.86, 0)
  head.rotation.z = 0.35
  return group(
    mesh(lathe([[0, 0.06], [0.44, 0.06], [0.52, -0.06], [0, -0.06]]), main, [-0.4, -1.05, 0]),
    mesh(cylinder(0.09, 0.09, 0.03), steel, [-0.16, -0.98, 0.2]),
    mesh(tube([[-0.4, -1.02, 0], [-0.5, -0.3, 0], [-0.44, 0.6, 0], [0, 1.28, 0], [0.42, 1.38, 0], [0.6, 1.2, 0]], 0.045), steel),
    head,
  )
}

function planter(color: string) {
  const main = paint(color)
  const g = new Group()
  const wall = lathe([[0, -0.6], [0.52, -0.6], [0.68, 0.44], [0.6, 0.44], [0.56, 0.3], [0, 0.3]], 180)
  const p = wall.getAttribute('position')
  for (let i = 0; i < p.count; i++) {
    const [x, y, z] = [p.getX(i), p.getY(i), p.getZ(i)]
    const r = Math.hypot(x, z)
    if (r > 0.5 && y < 0.4) {
      const k = 1 + 0.028 * Math.cos(Math.atan2(z, x) * 30)
      p.setXYZ(i, x * k, y, z * k)
    }
  }
  wall.computeVertexNormals()
  g.add(mesh(wall, main), mesh(cylinder(0.57, 0.57, 0.04), matte('#3a2218'), [0, 0.31, 0]))

  const leaf = new Shape()
  leaf.moveTo(0, 0)
  leaf.bezierCurveTo(0.2, 0.25, 0.17, 0.8, 0, 1.15)
  leaf.bezierCurveTo(-0.17, 0.8, -0.2, 0.25, 0, 0)
  const greens = [matte('#2f7d55'), matte('#49a06a'), matte('#1f6148')]
  const blade = extrude(leaf, 0.012, 0.01)
  const bend = blade.getAttribute('position')
  for (let i = 0; i < bend.count; i++) bend.setZ(i, bend.getZ(i) + bend.getY(i) ** 2 * 0.42)
  blade.computeVertexNormals()
  for (let i = 0; i < 13; i++) {
    const stem = new Group()
    const l = mesh(blade, greens[i % 3]!)
    l.position.z = 0.08
    l.rotation.x = i < 5 ? 0.02 : 0.5
    l.scale.setScalar(i < 5 ? 1.1 - i * 0.05 : 0.86 - (i % 3) * 0.08)
    stem.add(l)
    stem.position.y = 0.3
    stem.rotation.y = i * 2.4
    g.add(stem)
  }
  return g
}

function bottle(color: string) {
  const main = paint(color)
  const dark = matte(INK)
  return group(
    mesh(lathe([[0, -1.15], [0.43, -1.15], [0.45, -1.05], [0.45, 0.42], [0.42, 0.62], [0.28, 0.78], [0.28, 0.86], [0, 0.86]]), main),
    mesh(cylinder(0.285, 0.285, 0.05), metal(), [0, 0.87, 0]),
    mesh(lathe([[0, 1.14], [0.3, 1.14], [0.33, 1.08], [0.33, 0.9], [0, 0.9]]), dark),
    mesh(torus(0.22, 0.05, Math.PI), dark, [0, 1.12, 0]),
    mesh(cylinder(0.453, 0.453, 0.05), metal(), [0, -1.02, 0]),
    mesh(finMark(0.34), matte(CREAM), [0.02, -0.2, 0.44]),
  )
}

/** The store's mark: a dorsal fin. */
function finMark(size: number) {
  const s = new Shape()
  s.moveTo(-0.5 * size, -0.4 * size)
  s.bezierCurveTo(-0.3 * size, 0.1 * size, 0.05 * size, 0.5 * size, 0.45 * size, 0.55 * size)
  s.bezierCurveTo(0.22 * size, 0.2 * size, 0.25 * size, -0.15 * size, 0.5 * size, -0.4 * size)
  s.closePath()
  return extrude(s, 0.02, 0.006)
}

function watch(color: string) {
  const main = paint(color)
  const dark = matte(INK)
  const steel = metal()
  const cream = matte(CREAM)
  const face = [Math.PI / 2, 0, 0] as [number, number, number]
  const g = group(
    mesh(cylinder(0.68, 0.64, 0.24), steel, [0, 0, 0], face),
    mesh(torus(0.62, 0.085), main, [0, 0, 0.13]),
    mesh(cylinder(0.55, 0.55, 0.04), dark, [0, 0, 0.12], face),
    mesh(cylinder(0.07, 0.07, 0.16), steel, [0.74, 0, 0], [0, 0, Math.PI / 2]),
    mesh(box(0.045, 0.3, 0.02, 0.01), cream, [-0.09, 0.1, 0.165], [0, 0, 0.75]),
    mesh(box(0.035, 0.42, 0.02, 0.01), cream, [0.14, 0.13, 0.175], [0, 0, -0.85]),
    mesh(box(0.014, 0.5, 0.02, 0.005), glow('#dde84a', 0.7), [0, -0.12, 0.185], [0, 0, 0.12]),
    mesh(cylinder(0.04, 0.04, 0.05), steel, [0, 0, 0.17], face),
  )
  for (let i = 0; i < 12; i++) {
    const a = (i / 12) * Math.PI * 2
    const long = i % 3 === 0
    g.add(
      mesh(box(long ? 0.05 : 0.03, long ? 0.12 : 0.07, 0.02, 0.01), cream, [Math.sin(a) * 0.44, Math.cos(a) * 0.44, 0.15], [0, 0, -a]),
      mesh(new SphereGeometry(i === 0 ? 0.036 : 0.018, 12, 10), cream, [Math.sin(a) * 0.62, Math.cos(a) * 0.62, 0.205]),
    )
  }
  for (const side of [-1, 1]) {
    const strap = new Shape()
    strap.moveTo(0.44, 0)
    strap.lineTo(0.33, 1.15)
    strap.quadraticCurveTo(0, side > 0 ? 1.18 : 1.42, -0.33, 1.15)
    strap.lineTo(-0.44, 0)
    strap.closePath()
    const geometry = extrude(strap, 0.06, 0.03)
    const p = geometry.getAttribute('position')
    for (let i = 0; i < p.count; i++) p.setZ(i, p.getZ(i) - Math.max(0, p.getY(i)) ** 2 * 0.42)
    geometry.computeVertexNormals()
    g.add(mesh(geometry, main, [0, side * 0.5, -0.02], side > 0 ? [0, 0, 0] : [0, Math.PI, Math.PI]))
    if (side < 0) (g.children.at(-1) as Mesh).scale.z = -1
  }
  return g
}

function sunglasses(color: string) {
  const main = paint(color)
  const g = new Group()
  const outline = (s: Shape | Path, k: number) => {
    s.moveTo(-0.52 * k, 0.32 * k)
    s.bezierCurveTo(-0.2 * k, 0.42 * k, 0.3 * k, 0.42 * k, 0.5 * k, 0.34 * k)
    s.bezierCurveTo(0.6 * k, 0.1 * k, 0.44 * k, -0.42 * k, 0.02 * k, -0.42 * k)
    s.bezierCurveTo(-0.4 * k, -0.42 * k, -0.6 * k, -0.1 * k, -0.52 * k, 0.32 * k)
  }
  const rim = new Shape()
  outline(rim, 1.12)
  const hole = new Path()
  outline(hole, 0.86)
  rim.holes.push(hole)
  const lens = new Shape()
  outline(lens, 0.9)
  const rimGeometry = extrude(rim, 0.09, 0.035)
  const lensGeometry = extrude(lens, 0.01, 0.005)
  const tint = glass('#2a0f1c', 0.82)
  for (const side of [-1, 1]) {
    const eye = group(mesh(rimGeometry, main), mesh(lensGeometry, tint, [0, 0, 0.02]))
    eye.position.x = side * 0.7
    eye.rotation.y = side * 0.1
    if (side > 0) eye.scale.x = -1
    g.add(
      eye,
      mesh(tube([[side * 1.27, 0.3, -0.02], [side * 1.3, 0.3, -0.7], [side * 1.24, 0.24, -1.3], [side * 1.17, -0.08, -1.72]], 0.055), main),
      mesh(box(0.05, 0.1, 0.12, 0.02), metal(), [side * 1.27, 0.3, -0.04]),
    )
  }
  g.add(mesh(tube([[-0.2, 0.14, 0.02], [0, 0.25, 0.05], [0.2, 0.14, 0.02]], 0.065), main))
  g.rotation.set(0.18, 0, 0)
  return group(g)
}

function skateboard(color: string) {
  const main = paint(color)
  const [l, w] = [1.45, 0.38]
  // Many points along the board, so nose and tail can curve up smoothly.
  const curve = (depth: number, inset: number, z: number) => {
    const strips = 90
    const s = new Shape()
    const half = (x: number) => {
      const end = l - w
      return Math.abs(x) <= end ? w : Math.sqrt(Math.max(0, w ** 2 - (Math.abs(x) - end) ** 2))
    }
    for (let i = 0; i <= strips; i++) {
      const x = -l + (2 * l * i) / strips
      const y = Math.max(0, half(x) - inset)
      if (i === 0) s.moveTo(x, y)
      else s.lineTo(x, y)
    }
    for (let i = strips; i >= 0; i--) {
      const x = -l + (2 * l * i) / strips
      s.lineTo(x, -Math.max(0, half(x) - inset))
    }
    const geometry = extrude(s, depth, 0.012)
    const p = geometry.getAttribute('position')
    for (let i = 0; i < p.count; i++) {
      const [x, y] = [p.getX(i), p.getY(i)]
      const kick = Math.max(0, Math.abs(x) - 0.95)
      p.setZ(i, p.getZ(i) + z + kick * 0.42 + y * y * 0.22)
    }
    geometry.computeVertexNormals()
    return geometry
  }
  const flat = [-Math.PI / 2, 0, 0] as [number, number, number]
  const steel = metal()
  const g = group(
    mesh(curve(0.05, 0, 0), main, [0, 0, 0], flat),
    mesh(curve(0.01, 0.015, 0.04), matte(INK), [0, 0, 0], flat),
  )
  for (const x of [-0.8, 0.8]) {
    g.add(
      mesh(box(0.3, 0.05, 0.22, 0.02), steel, [x, -0.07, 0]),
      mesh(cylinder(0.07, 0.1, 0.14), steel, [x, -0.14, 0]),
      mesh(cylinder(0.035, 0.035, 0.86), steel, [x, -0.21, 0], [Math.PI / 2, 0, 0]),
    )
    for (const z of [-0.36, 0.36]) {
      g.add(
        mesh(lathe([[0, 0.09], [0.1, 0.09], [0.145, 0.05], [0.145, -0.05], [0.1, -0.09], [0, -0.09]], 48), matte('#dde84a'), [x, -0.21, z], [Math.PI / 2, 0, 0]),
        mesh(cylinder(0.045, 0.045, 0.2), steel, [x, -0.21, z], [Math.PI / 2, 0, 0]),
      )
    }
  }
  // Tilted to show the painted underside, as boards are displayed in a shop.
  g.rotation.set(-0.95, 0, 0.42)
  return group(g)
}

function mug(color: string) {
  const main = paint(color)
  return group(
    mesh(lathe([[0, -0.72], [0.56, -0.72], [0.66, -0.6], [0.68, 0.7], [0.58, 0.7], [0.57, -0.5], [0, -0.55]]), main),
    mesh(torus(0.4, 0.115), main, [0.74, -0.02, 0]),
    mesh(cylinder(0.575, 0.575, 0.02), satin('#3b1c10', 0.12), [0, 0.46, 0]),
    mesh(finMark(0.5), matte(CREAM), [-0.02, -0.02, 0.67]),
  )
}

function kettle(color: string) {
  const main = paint(color)
  const dark = matte(INK)
  return group(
    mesh(lathe([[0, -0.75], [0.84, -0.75], [0.88, -0.64], [0.6, 0.36], [0.5, 0.44], [0, 0.44]]), main),
    mesh(lathe([[0, 0.56], [0.34, 0.53], [0.47, 0.45], [0, 0.43]]), main),
    mesh(new SphereGeometry(0.1, 32, 20), dark, [0, 0.64, 0]),
    mesh(tube([[-0.7, -0.45, 0], [-1.12, -0.38, 0], [-1.12, 0.12, 0], [-1.16, 0.5, 0], [-1.46, 0.6, 0]], 0.062), main),
    mesh(tube([[0.5, 0.36, 0], [0.86, 0.6, 0], [1.24, 0.52, 0], [1.3, 0.1, 0], [1.22, -0.28, 0]], 0.075), dark),
    mesh(cylinder(0.87, 0.87, 0.05), metal(), [0, -0.7, 0]),
  )
}

const BUILDERS = {
  headphones, speaker, turntable, keyboard, lamp, planter,
  bottle, watch, sunglasses, skateboard, mug, kettle,
} satisfies Record<string, Builder>

export type ModelKey = keyof typeof BUILDERS

export const MODEL_KEYS = Object.keys(BUILDERS) as ModelKey[]

export const isModelKey = (key: string | null): key is ModelKey => key !== null && key in BUILDERS

/** Builds a product centered on the origin and scaled to fit a sphere of radius 1. */
export function buildModel(key: ModelKey, color: string): Group {
  const model = BUILDERS[key](color)
  const bounds = new Box3().setFromObject(model)
  const center = bounds.getCenter(new Vector3())
  const wrapper = new Group()
  model.position.sub(center)
  wrapper.add(model)
  wrapper.scale.setScalar(2 / bounds.getSize(new Vector3()).length())
  return wrapper
}

export function disposeModel(model: Group) {
  model.traverse((node) => {
    if (node instanceof Mesh) {
      node.geometry.dispose()
      disposeMaterial(node.material)
    }
  })
}
