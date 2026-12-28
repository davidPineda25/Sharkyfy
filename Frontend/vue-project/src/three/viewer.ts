import {
  Box3,
  NeutralToneMapping,
  CanvasTexture,
  DirectionalLight,
  Mesh,
  MeshBasicMaterial,
  PerspectiveCamera,
  PlaneGeometry,
  Scene,
  WebGLRenderer,
  type Group,
} from 'three'
import { OrbitControls } from 'three/addons/controls/OrbitControls.js'
import { studioLight } from './materials'
import { buildModel, disposeModel, type ModelKey } from './models'

function shadowTexture() {
  const canvas = document.createElement('canvas')
  canvas.width = canvas.height = 256
  const c = canvas.getContext('2d')!
  const gradient = c.createRadialGradient(128, 128, 0, 128, 128, 128)
  gradient.addColorStop(0, 'rgba(22,8,24,0.5)')
  gradient.addColorStop(0.55, 'rgba(22,8,24,0.16)')
  gradient.addColorStop(1, 'rgba(22,8,24,0)')
  c.fillStyle = gradient
  c.fillRect(0, 0, 256, 256)
  return new CanvasTexture(canvas)
}

/** Interactive turntable for a single product: drag to rotate, pinch or ctrl + scroll to zoom. */
export class ProductStage {
  private readonly renderer: WebGLRenderer
  private readonly scene = new Scene()
  private readonly camera = new PerspectiveCamera(28, 1, 0.1, 30)
  private readonly controls: OrbitControls
  private readonly resizer: ResizeObserver
  private readonly shadow: Mesh
  private model: Group | null = null
  private key: ModelKey | null = null
  private turnStarted = 0

  constructor(private readonly host: HTMLElement, private readonly calm: boolean) {
    this.renderer = new WebGLRenderer({ antialias: true, alpha: true })
    this.renderer.setPixelRatio(Math.min(devicePixelRatio, 2))
    this.renderer.toneMapping = NeutralToneMapping
    this.renderer.toneMappingExposure = 1
    this.scene.environment = studioLight(this.renderer)
    this.scene.environmentIntensity = 0.6
    const light = new DirectionalLight('#fff4ea', 1.6)
    light.position.set(2, 4, 3)
    this.shadow = new Mesh(
      new PlaneGeometry(2.3, 2.3),
      new MeshBasicMaterial({ map: shadowTexture(), transparent: true, depthWrite: false }),
    )
    this.shadow.rotation.x = -Math.PI / 2
    this.scene.add(light, this.shadow)
    this.camera.position.set(-1.6, 1.25, 4.6)

    const canvas = this.renderer.domElement
    canvas.style.cssText = 'display:block;width:100%;height:100%;touch-action:pan-y'
    host.append(canvas)

    this.controls = new OrbitControls(this.camera, canvas)
    this.controls.enablePan = false
    this.controls.enableDamping = true
    this.controls.enableZoom = false
    this.controls.minPolarAngle = 0.5
    this.controls.maxPolarAngle = 1.75
    this.controls.autoRotate = !calm
    this.controls.autoRotateSpeed = 1.4
    this.controls.addEventListener('start', () => (this.controls.autoRotate = false))
    canvas.style.touchAction = 'pan-y'

    this.resizer = new ResizeObserver(() => this.resize())
    this.resizer.observe(host)
    this.resize()
    this.renderer.setAnimationLoop((now) => this.frame(now))
  }

  show(key: ModelKey, color: string) {
    const isRecolor = this.key === key
    if (this.model) {
      this.scene.remove(this.model)
      disposeModel(this.model)
    }
    this.key = key
    this.model = buildModel(key, color)
    this.scene.add(this.model)
    const bounds = new Box3().setFromObject(this.model)
    this.shadow.position.y = bounds.min.y - 0.02
    this.shadow.scale.setScalar(Math.max(bounds.max.x - bounds.min.x, bounds.max.z - bounds.min.z) * 0.62)
    // A quick spin hides the swap when only the color changes.
    this.turnStarted = isRecolor && !this.calm ? performance.now() : 0
  }

  zoom(step: number) {
    const distance = Math.min(6.4, Math.max(3, this.camera.position.length() - step))
    this.camera.position.setLength(distance)
  }

  turn(radians: number) {
    this.controls.autoRotate = false
    const { x, z } = this.camera.position
    this.camera.position.x = x * Math.cos(radians) - z * Math.sin(radians)
    this.camera.position.z = x * Math.sin(radians) + z * Math.cos(radians)
  }

  dispose() {
    this.renderer.setAnimationLoop(null)
    this.resizer.disconnect()
    this.controls.dispose()
    if (this.model) disposeModel(this.model)
    this.scene.environment?.dispose()
    this.renderer.dispose()
    this.renderer.domElement.remove()
  }

  private frame(now: number) {
    if (this.model && this.turnStarted) {
      const t = Math.min(1, (now - this.turnStarted) / 650)
      this.model.rotation.y = -((1 - t) ** 3) * Math.PI
    }
    this.controls.update()
    this.renderer.render(this.scene, this.camera)
  }

  private resize() {
    const { clientWidth: w, clientHeight: h } = this.host
    if (!w || !h) return
    this.renderer.setSize(w, h, false)
    this.camera.aspect = w / h
    // Keeps the product fully visible in tall, narrow stages.
    this.camera.fov = w < h ? 28 * Math.min(1.7, h / w) : 28
    this.camera.updateProjectionMatrix()
  }
}
