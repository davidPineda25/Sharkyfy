<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref, shallowRef, useTemplateRef, watch } from 'vue'
import type { RibbonPose, RibbonScene } from '@/three/ribbonScene'
import { prefersCalm } from '@/utils/motion'
import BrandLogo from '@/components/layout/BrandLogo.vue'

const props = defineProps<{ pose: RibbonPose }>()

const canvas = useTemplateRef('canvas')
const scene = shallowRef<RibbonScene>()
const failed = ref(false)
let left = false

onMounted(async () => {
  try {
    const { createRibbonScene } = await import('@/three/ribbonScene')
    if (left || !canvas.value) return
    scene.value = createRibbonScene(canvas.value, prefersCalm())
    scene.value.pose(props.pose)
  } catch {
    failed.value = true
  }
})
onBeforeUnmount(() => {
  left = true
  scene.value?.dispose()
})
watch(() => props.pose, (pose) => scene.value?.pose(pose))

defineExpose({
  refuse: () => scene.value?.refuse(),
  celebrate: () => scene.value?.celebrate(),
})
</script>

<template>
  <div class="absolute inset-0" aria-hidden="true">
    <canvas ref="canvas" class="size-full transition-opacity duration-700" :class="scene ? 'opacity-100' : 'opacity-0'" />
    <!-- Flat mark for browsers without WebGL. -->
    <BrandLogo v-if="failed" mark-only class="flat-mark absolute inset-0 m-auto size-fit" />
  </div>
</template>

<style scoped>
.flat-mark {
  --logo-a: var(--color-foam);
  --logo-b: var(--color-reef);
}
.flat-mark :deep(svg) {
  height: clamp(6rem, 15vh, 11rem);
}
</style>
