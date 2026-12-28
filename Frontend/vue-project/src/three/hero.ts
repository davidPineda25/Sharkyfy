import {
  NeutralToneMapping,
  DirectionalLight,
  Group,
  MathUtils,
  PerspectiveCamera,
  Raycaster,
  Scene,
  Vector2,
  WebGLRenderer,
  type Object3D,
} from 'three'
import { studioLight } from './materials'
import { buildModel, isModelKey } from './models'
import { buildShark, type Shark } from './shark'

export interface HeroProduct {
  slug: string
  name: string
  modelKey: string
  color: string
}

interface Floater {
  product: HeroProduct
  node: Group
  home: [number, number, number]
  phase: number
}

/** Where products float around the shark. Coordinates share the shark's space. */
const SPOTS: { at: [number, number, number]; size: number }[] = [
  { at: [-1.55, 1.5, -0.4], size: 0.72 },
  { at: [1.7, 1.5, -0.3], size: 0.7 },
  { at: [-2.2, -1.25, 0.5], size: 0.72 },
  { at: [-0.1, -1.5, 0.6], size: 0.68 },
  { at: [2.25, -1.2, 0.2], size: 0.66 },
]

export class HeroStage {
  private readonly renderer: WebGLRenderer
  private readonly scene = new Scene()
  private readonly camera = new PerspectiveCamera(30, 1, 0.1, 40)
  private readonly world = new Group()
  private readonly shark: Shark
  private readonly floaters: Floater[]
  private readonly pointer = new Vector2()
  private readonly raycaster = new Raycaster()
  private readonly resizer: ResizeObserver
  private readonly watcher: IntersectionObserver
  private hovered: Floater | null = null

  constructor(
    private readonly host: HTMLElement,
    products: HeroProduct[],
    private readonly calm: boolean,
    private readonly onHover: (product: HeroProduct | null) => void,
    private readonly onPick: (product: HeroProduct) => void,
  ) {
    this.renderer = new WebGLRenderer({ antialias: true, alpha: true })
    this.renderer.setPixelRatio(Math.min(devicePixelRatio, 1.75))
    this.renderer.toneMapping = NeutralToneMapping
    this.renderer.toneMappingExposure = 1
    this.scene.environment = studioLight(this.renderer)
    this.scene.environmentIntensity = 0.6
    const sun = new DirectionalLight('#f3fffd', 2)
    sun.position.set(1.5, 5, 4)
    this.world.rotation.set(0.12, -0.42, 0)
    this.scene.add(sun, this.world)

    this.shark = buildShark('#2dd9c0', '#f4fffd', '#04384a')
    this.world.add(this.shark.root)

    this.floaters = products.slice(0, SPOTS.length).flatMap((product, i) => {
      if (!isModelKey(product.modelKey)) return []
      const node = buildModel(product.modelKey, product.color)
      const spot = SPOTS[i]!
      node.scale.multiplyScalar(spot.size)
      node.rotation.y = i * 1.3 - 0.6
      this.world.add(node)
      return [{ product, node, home: spot.at, phase: i * 1.7 }]
    })

    const canvas = this.renderer.domElement
    canvas.style.cssText = 'display:block;width:100%;height:100%'
    host.append(canvas)
    canvas.addEventListener('pointermove', this.onMove)
    canvas.addEventListener('pointerleave', this.onLeave)
    canvas.addEventListener('click', this.onClick)

    this.resizer = new ResizeObserver(() => this.resize())
    this.resizer.observe(host)
    this.resize()
    // Nothing is drawn while the hero is scrolled out of view.
    this.watcher = new IntersectionObserver(([entry]) => {
      this.renderer.setAnimationLoop(entry?.isIntersecting && !calm ? (now) => this.frame(now / 1000) : null)
    })
    this.watcher.observe(host)
    this.frame(1.2)
  }

  dispose() {
    this.renderer.setAnimationLoop(null)
    this.resizer.disconnect()
    this.watcher.disconnect()
    this.renderer.domElement.remove()
    this.scene.environment?.dispose()
    this.renderer.dispose()
    this.renderer.forceContextLoss()
  }

  private readonly onMove = (event: PointerEvent) => {
    const box = this.renderer.domElement.getBoundingClientRect()
    this.pointer.set(
      ((event.clientX - box.left) / box.width) * 2 - 1,
      1 - ((event.clientY - box.top) / box.height) * 2,
    )
    const hit = this.pick()
    if (hit !== this.hovered) {
      this.hovered = hit
      this.renderer.domElement.style.cursor = hit ? 'pointer' : ''
      this.onHover(hit?.product ?? null)
    }
  }

  private readonly onLeave = () => {
    this.pointer.set(0, 0)
    this.hovered = null
    this.onHover(null)
  }

  private readonly onClick = () => {
    const hit = this.pick()
    if (hit) this.onPick(hit.product)
  }

  private pick(): Floater | null {
    this.raycaster.setFromCamera(this.pointer, this.camera)
    const [first] = this.raycaster.intersectObjects(this.floaters.map((f) => f.node))
    let node: Object3D | null = first?.object ?? null
    while (node) {
      const found = this.floaters.find((f) => f.node === node)
      if (found) return found
      node = node.parent
    }
    return null
  }

  private frame(t: number) {
    this.shark.swim(t)
    this.shark.root.position.y = Math.sin(t * 0.8) * 0.07
    this.shark.root.rotation.z = Math.sin(t * 0.8 + 1) * 0.025
    const ease = this.calm ? 1 : 0.05
    this.world.rotation.y = MathUtils.lerp(this.world.rotation.y, -0.42 + this.pointer.x * 0.22, ease)
    this.world.rotation.x = MathUtils.lerp(this.world.rotation.x, 0.12 - this.pointer.y * 0.1, ease)
    for (const f of this.floaters) {
      f.node.position.set(f.home[0], f.home[1] + Math.sin(t * 0.9 + f.phase) * 0.12, f.home[2])
      f.node.rotation.y += this.calm ? 0 : f === this.hovered ? 0.04 : 0.006
    }
    this.renderer.render(this.scene, this.camera)
  }

  private resize() {
    const { clientWidth: w, clientHeight: h } = this.host
    if (!w || !h) return
    this.renderer.setSize(w, h, false)
    this.camera.aspect = w / h
    // Backs away until the whole shark fits the width.
    const halfAngle = MathUtils.degToRad(this.camera.fov / 2)
    this.camera.position.set(0, 0, Math.max(2.25 / Math.tan(halfAngle), 2.95 / (Math.tan(halfAngle) * this.camera.aspect)) + 0.3)
    this.camera.updateProjectionMatrix()
    if (this.calm) this.frame(1.2)
  }
}
