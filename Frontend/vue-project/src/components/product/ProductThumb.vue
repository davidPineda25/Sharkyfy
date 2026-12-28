<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, useTemplateRef, watch } from 'vue'
import { prefersCalm } from '@/utils/motion'

const props = defineProps<{ modelKey: string | null; color?: string | null; image?: string | null; name: string; spin?: boolean }>()

const REST = -0.5
const canvas = useTemplateRef<HTMLCanvasElement>('canvas')
const failed = ref(false)
const drawn = ref(false)
const showsModel = computed(() => !!props.modelKey && !failed.value)
let angle = REST
let frame = 0
let isGone = false
let draw: ((angle: number) => void) | null = null

async function prepare() {
  if (!props.modelKey) return
  const [{ thumbnailStudio }, { isModelKey }] = await Promise.all([import('@/three/thumbnails'), import('@/three/models')])
  const studio = thumbnailStudio()
  if (isGone) return
  if (!studio || !isModelKey(props.modelKey)) {
    failed.value = true
    return
  }
  draw = (a) => {
    if (canvas.value && isModelKey(props.modelKey)) studio.draw(canvas.value, props.modelKey, props.color ?? '#f0788c', a)
  }
  draw(angle)
  drawn.value = true
}

function animate() {
  const target = props.spin ? angle + 0.03 : angle + (nearestRest() - angle) * 0.12
  const settled = !props.spin && Math.abs(target - nearestRest()) < 0.004
  angle = settled ? REST : target
  draw?.(angle)
  frame = settled ? 0 : requestAnimationFrame(animate)
}

const nearestRest = () => REST + Math.round((angle - REST) / (Math.PI * 2)) * Math.PI * 2

watch(() => props.spin, () => {
  if (!frame && !prefersCalm()) frame = requestAnimationFrame(animate)
})
watch(() => [props.color, props.modelKey], () => (draw ? draw(angle) : prepare()))
onMounted(prepare)
onBeforeUnmount(() => {
  isGone = true
  cancelAnimationFrame(frame)
})
</script>

<template>
  <canvas v-if="showsModel" ref="canvas" width="560" height="560" class="aspect-square w-full transition-opacity duration-300" :class="drawn ? 'opacity-100' : 'opacity-0'" role="img" :aria-label="name" />
  <img v-else-if="image" :src="image" :alt="name" class="aspect-square w-full object-cover" loading="lazy" />
  <div v-else class="grid aspect-square w-full place-items-center p-6 text-center font-display text-2xl font-extrabold">{{ name }}</div>
</template>
