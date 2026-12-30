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
import { createRibbonMotion, stageDistance, type RibbonFrame } from './ribbonMotion'

const COLORS = { ink: '#04384a', abyss: '#06526a', lagoon: '#0e6f80', reef: '#23aea7', tide: '#2dc9b5', foam: '#3cf8d5' }
const DEPTH = 3
const ECHOES = 5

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

  function draw({ elapsed, halves: poses, mark: turn }: RibbonFrame) {
    halves.forEach((half, index) => {
      const pose = poses[index]!
      half.position.set(pose.x, pose.y, pose.z)
      half.rotation.set(pose.rx, pose.ry, pose.rz)
    })
    mark.rotation.set(turn.rx, turn.ry, 0)
    mark.position.set(turn.x, turn.y, 0)
    mark.scale.setScalar(turn.scale)
    uniforms.time.value = elapsed
    renderer.render(scene, camera)
  }
  const motion = createRibbonMotion(canvas, calm, draw)

  function resize() {
    const { clientWidth: width, clientHeight: height } = canvas
    if (!width || !height) return
    const ratio = Math.min(devicePixelRatio, 2)
    renderer.setPixelRatio(ratio)
    renderer.setSize(width, height, false)
    camera.aspect = width / height
    // A tall stage also holds the headline at the bottom, so the mark moves up and leaves it room.
    const { tall, distance } = stageDistance(width, height)
    camera.position.set(0, 4, distance)
    camera.lookAt(0, 0, 0)
    if (tall) camera.setViewOffset(width, height, 0, height * 0.1, width, height)
    else camera.clearViewOffset()
    camera.updateProjectionMatrix()
    uniforms.scale.value = ratio
    motion.redraw()
  }

  const sizes = new ResizeObserver(resize)
  sizes.observe(canvas)

  return {
    ...motion,
    dispose() {
      motion.dispose()
      sizes.disconnect()
      dispose(scene)
      reflections.dispose()
      renderer.dispose()
    },
  }
}
