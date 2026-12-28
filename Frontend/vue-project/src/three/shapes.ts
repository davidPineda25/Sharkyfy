import {
  CatmullRomCurve3,
  CylinderGeometry,
  ExtrudeGeometry,
  Group,
  LatheGeometry,
  Mesh,
  Shape,
  TorusGeometry,
  TubeGeometry,
  Vector2,
  Vector3,
  type BufferGeometry,
  type Material,
} from 'three'
import { RoundedBoxGeometry } from 'three/addons/geometries/RoundedBoxGeometry.js'

export type Triple = [number, number, number]

export function mesh(
  geometry: BufferGeometry,
  material: Material,
  position: Triple = [0, 0, 0],
  rotation: Triple = [0, 0, 0],
) {
  const m = new Mesh(geometry, material)
  m.position.set(...position)
  m.rotation.set(...rotation)
  return m
}

export function group(...children: (Mesh | Group)[]) {
  const g = new Group()
  g.add(...children)
  return g
}

/** Spins a [radius, height] outline around the vertical axis, with softened corners. */
export function lathe(outline: [number, number][], segments = 72) {
  const points: Vector2[] = []
  outline.forEach(([r, y], i) => {
    const previous = outline[i - 1]
    const next = outline[i + 1]
    const corner = new Vector2(r, y)
    if (!previous || !next) {
      points.push(corner)
      return
    }
    const toPrevious = new Vector2(...previous).sub(corner)
    const toNext = new Vector2(...next).sub(corner)
    const cut = Math.min(0.045, toPrevious.length() * 0.45, toNext.length() * 0.45)
    const a = corner.clone().add(toPrevious.setLength(cut))
    const b = corner.clone().add(toNext.setLength(cut))
    for (let s = 0; s <= 5; s++) {
      const t = s / 5
      points.push(
        new Vector2(
          (1 - t) ** 2 * a.x + 2 * (1 - t) * t * corner.x + t ** 2 * b.x,
          (1 - t) ** 2 * a.y + 2 * (1 - t) * t * corner.y + t ** 2 * b.y,
        ),
      )
    }
  })
  return new LatheGeometry(points, segments)
}

export const box = (w: number, h: number, d: number, radius = 0.05) =>
  new RoundedBoxGeometry(w, h, d, 5, Math.min(radius, w / 2, h / 2, d / 2))

export const cylinder = (top: number, bottom: number, height: number) =>
  new CylinderGeometry(top, bottom, height, 64)

export const torus = (radius: number, tube: number, arc = Math.PI * 2) =>
  new TorusGeometry(radius, tube, 24, 96, arc)

export const tube = (points: Triple[], radius: number, segments = 80) =>
  new TubeGeometry(new CatmullRomCurve3(points.map((p) => new Vector3(...p))), segments, radius, 20)

export function extrude(shape: Shape, depth: number, bevel = 0.03) {
  const geometry = new ExtrudeGeometry(shape, {
    depth,
    bevelSize: bevel,
    bevelThickness: bevel,
    bevelSegments: 5,
    curveSegments: 40,
  })
  geometry.translate(0, 0, -depth / 2)
  return geometry
}
