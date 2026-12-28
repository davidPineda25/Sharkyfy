<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref, shallowRef, useTemplateRef, watch } from 'vue'
import type { ProductStage } from '@/three/viewer'
import { prefersCalm } from '@/utils/motion'
import IconGlyph from '@/components/ui/IconGlyph.vue'

const props = defineProps<{ modelKey: string; color: string; name: string }>()
const emit = defineEmits<{ unavailable: [] }>()

const host = useTemplateRef<HTMLElement>('host')
const stage = shallowRef<ProductStage | null>(null)
const touched = ref(false)
let isGone = false

onMounted(async () => {
  try {
    const [{ ProductStage }, { isModelKey }] = await Promise.all([import('@/three/viewer'), import('@/three/models')])
    if (isGone || !host.value) return
    if (!isModelKey(props.modelKey)) throw new Error('Unknown model')
    stage.value = new ProductStage(host.value, prefersCalm())
    const render = () => isModelKey(props.modelKey) && stage.value?.show(props.modelKey, props.color)
    render()
    watch(() => [props.modelKey, props.color], render)
  } catch {
    emit('unavailable')
  }
})
onBeforeUnmount(() => {
  isGone = true
  stage.value?.dispose()
})
</script>

<template>
  <div class="relative w-full">
    <div ref="host" class="absolute inset-0 cursor-grab active:cursor-grabbing" role="img" :aria-label="`3D view of ${name}`" @pointerdown="touched = true" />
    <p class="pointer-events-none absolute inset-x-0 bottom-6 text-center text-[15px] font-semibold transition-opacity duration-500" :class="touched || !stage ? 'opacity-0' : 'opacity-80'">Drag to turn</p>
    <div class="absolute right-4 bottom-4 flex flex-col gap-2">
      <button class="grid size-11 place-items-center rounded-full bg-white/80 hover:bg-white" aria-label="Zoom in" @click="stage?.zoom(0.5)"><IconGlyph name="plus" class="size-5!" /></button>
      <button class="grid size-11 place-items-center rounded-full bg-white/80 hover:bg-white" aria-label="Zoom out" @click="stage?.zoom(-0.5)"><IconGlyph name="minus" class="size-5!" /></button>
    </div>
    <div class="absolute bottom-4 left-4 flex gap-2">
      <button class="grid size-11 place-items-center rounded-full bg-white/80 hover:bg-white" aria-label="Turn left" @click="stage?.turn(0.6)"><IconGlyph name="left" class="size-5!" /></button>
      <button class="grid size-11 place-items-center rounded-full bg-white/80 hover:bg-white" aria-label="Turn right" @click="stage?.turn(-0.6)"><IconGlyph name="right" class="size-5!" /></button>
    </div>
  </div>
</template>
