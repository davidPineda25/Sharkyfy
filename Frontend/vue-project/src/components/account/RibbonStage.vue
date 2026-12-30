<script setup lang="ts">
import { nextTick, onBeforeUnmount, onMounted, ref, shallowRef, useTemplateRef, watch } from 'vue'
import type { RibbonMotion, RibbonPose } from '@/three/ribbonMotion'
import { prefersCalm } from '@/utils/motion'

const props = defineProps<{ pose: RibbonPose }>()

const canvas = useTemplateRef('canvas')
const scene = shallowRef<RibbonMotion>()
const hasWebGL = ref(true)
let left = false

function canUseWebGL() {
  const context = document.createElement('canvas').getContext('webgl2')
  context?.getExtension('WEBGL_lose_context')?.loseContext()
  return !!context
}

async function open() {
  if (canUseWebGL()) {
    try {
      const { createRibbonScene } = await import('@/three/ribbonScene')
      return left ? undefined : createRibbonScene(canvas.value!, prefersCalm())
    } catch (error) {
      console.warn('The WebGL scene could not start.', error)
    }
  }
  const { createRibbonCanvas } = await import('@/three/ribbonCanvas')
  // A canvas keeps the first kind of context it gave, so this one starts on a new element.
  hasWebGL.value = false
  await nextTick()
  return left ? undefined : createRibbonCanvas(canvas.value!, prefersCalm())
}

onMounted(async () => {
  scene.value = await open()
  scene.value?.pose(props.pose)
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
    <canvas ref="canvas" :key="String(hasWebGL)" class="size-full transition-opacity duration-700" :class="scene ? 'opacity-100' : 'opacity-0'" />
  </div>
</template>
