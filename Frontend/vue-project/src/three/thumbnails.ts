import { NeutralToneMapping, DirectionalLight, PerspectiveCamera, Scene, WebGLRenderer, type Group } from 'three'
import { studioLight } from './materials'
import { buildModel, type ModelKey } from './models'

/**
 * One off-screen WebGL context draws every product card. Browsers allow only a
 * handful of contexts, so a grid cannot give each card its own.
 */
class ThumbnailStudio {
  private readonly renderer = new WebGLRenderer({ antialias: true, alpha: true, preserveDrawingBuffer: true })
  private readonly scene = new Scene()
  private readonly camera = new PerspectiveCamera(26, 1, 0.1, 20)
  private readonly models = new Map<string, Group>()

  constructor() {
    this.renderer.toneMapping = NeutralToneMapping
    this.renderer.toneMappingExposure = 1
    this.scene.environment = studioLight(this.renderer)
    this.scene.environmentIntensity = 0.6
    const key = new DirectionalLight('#f3fffd', 1.6)
    key.position.set(2, 4, 3)
    this.scene.add(key)
    this.camera.position.set(0, 1, 4.35)
    this.camera.lookAt(0, 0, 0)
  }

  draw(target: HTMLCanvasElement, key: ModelKey, color: string, angle: number) {
    const id = `${key}|${color}`
    let model = this.models.get(id)
    if (!model) {
      model = buildModel(key, color)
      this.models.set(id, model)
    }
    const size = target.width
    this.renderer.setSize(size, size, false)
    model.rotation.y = angle
    this.scene.add(model)
    this.renderer.render(this.scene, this.camera)
    this.scene.remove(model)
    const context = target.getContext('2d')
    context?.clearRect(0, 0, size, size)
    context?.drawImage(this.renderer.domElement, 0, 0)
  }
}

let studio: ThumbnailStudio | null | undefined

/** Null when the device has no WebGL. */
export function thumbnailStudio() {
  if (studio === undefined) {
    try {
      studio = new ThumbnailStudio()
    } catch {
      studio = null
    }
  }
  return studio
}
