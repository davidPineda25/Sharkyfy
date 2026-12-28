import {
  Color,
  MeshPhysicalMaterial,
  MeshStandardMaterial,
  PMREMGenerator,
  type Material,
  type Texture,
  type WebGLRenderer,
} from 'three'
import { RoomEnvironment } from 'three/addons/environments/RoomEnvironment.js'

/** Glossy painted surface. Every model has one: it is the part that changes color. */
export const paint = (hex: string) =>
  new MeshPhysicalMaterial({
    color: new Color(hex),
    roughness: 0.42,
    clearcoat: 0.55,
    clearcoatRoughness: 0.28,
  })

export const satin = (hex: string, roughness: number) =>
  new MeshStandardMaterial({ color: new Color(hex), roughness })

export const matte = (hex: string) => satin(hex, 0.85)

export const metal = (hex = '#d9d5da') =>
  new MeshStandardMaterial({ color: new Color(hex), metalness: 1, roughness: 0.24 })

export const glass = (hex: string, opacity = 0.6) =>
  new MeshPhysicalMaterial({
    color: new Color(hex),
    roughness: 0.05,
    clearcoat: 1,
    transparent: true,
    opacity,
  })

export const glow = (hex: string, strength = 2.2) =>
  new MeshStandardMaterial({
    color: new Color(hex),
    emissive: new Color(hex),
    emissiveIntensity: strength,
  })

/** Soft studio reflections, generated once per renderer so no image has to be downloaded. */
export function studioLight(renderer: WebGLRenderer): Texture {
  const generator = new PMREMGenerator(renderer)
  const texture = generator.fromScene(new RoomEnvironment(), 0.03).texture
  generator.dispose()
  return texture
}

export function disposeMaterial(material: Material | Material[]) {
  for (const m of Array.isArray(material) ? material : [material]) m.dispose()
}
