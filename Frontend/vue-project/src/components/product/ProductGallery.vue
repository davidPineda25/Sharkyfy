<script setup lang="ts">
import { computed, ref, useTemplateRef, watch } from 'vue'
import type { Product } from '@/api/types'
import IconGlyph from '@/components/ui/IconGlyph.vue'
import ModalDialog from '@/components/ui/ModalDialog.vue'
import ProductPhoto from './ProductPhoto.vue'

const props = defineProps<{ product: Product; color: string | null }>()

/** Photos of the chosen color first, then the ones that fit any color. */
const photos = computed(() => {
  const own = props.product.images.filter((i) => i.color_name === props.color)
  const shared = props.product.images.filter((i) => i.color_name === null)
  const list = props.color && own.length ? [...own, ...shared] : shared.length ? shared : props.product.images
  return list.length ? list : [{ id: 0, url: props.product.image, alt: null, color_name: null }]
})
const index = ref(0)
const zoomed = ref(false)
const track = useTemplateRef<HTMLElement>('track')

function show(i: number) {
  index.value = i
  const el = track.value
  el?.scrollTo({ left: i * el.clientWidth, behavior: 'smooth' })
}
function onScroll() {
  const el = track.value
  if (el) index.value = Math.round(el.scrollLeft / el.clientWidth)
}
watch(() => props.color, () => {
  index.value = 0
  track.value?.scrollTo({ left: 0, behavior: 'instant' })
})
</script>

<template>
  <div class="grid gap-3 lg:grid-cols-[4.5rem_minmax(0,1fr)] lg:gap-4">
    <div v-if="photos.length > 1" class="order-2 hidden flex-col gap-2.5 lg:order-1 lg:flex">
      <button v-for="(p, i) in photos" :key="p.id" class="tile rounded-lg! border-2 p-1 transition-colors" :class="i === index ? 'border-ink' : 'border-transparent hover:border-ink/30'" :aria-label="`Photo ${i + 1}`" :aria-current="i === index" @click="show(i)"><ProductPhoto :src="p.url" /></button>
    </div>
    <div class="relative order-1 -mx-4 min-w-0 sm:mx-0 lg:order-2" :class="{ 'lg:col-span-2': photos.length < 2 }">
      <div ref="track" class="flex snap-x snap-mandatory overflow-x-auto bg-mist [scrollbar-width:none] sm:rounded-2xl" @scroll.passive="onScroll">
        <button v-for="(p, i) in photos" :key="p.id" class="w-full shrink-0 cursor-zoom-in snap-center p-[7%] outline-offset-[-6px]" :aria-label="`Enlarge photo ${i + 1}`" :tabindex="i === index ? 0 : -1" @click="zoomed = true"><ProductPhoto class="mix-blend-multiply" :src="p.url" :alt="p.alt ?? product.name" eager /></button>
      </div>
      <p v-if="photos.length > 1" class="absolute right-4 bottom-4 rounded-md bg-white/90 px-2 py-0.5 text-sm tabular-nums lg:hidden">{{ index + 1 }} / {{ photos.length }}</p>
      <div v-if="photos.length > 1" class="pointer-events-none absolute inset-x-3 top-1/2 hidden -translate-y-1/2 justify-between lg:flex">
        <button class="pointer-events-auto grid size-11 place-items-center rounded-full bg-white disabled:invisible" aria-label="Previous photo" :disabled="!index" @click="show(index - 1)"><IconGlyph name="left" class="size-5!" /></button>
        <button class="pointer-events-auto grid size-11 place-items-center rounded-full bg-white disabled:invisible" aria-label="Next photo" :disabled="index === photos.length - 1" @click="show(index + 1)"><IconGlyph name="right" class="size-5!" /></button>
      </div>
    </div>
    <ModalDialog v-if="zoomed" :title="product.name" wide @close="zoomed = false"><ProductPhoto :src="photos[index]?.url" :alt="product.name" class="mx-auto max-h-[75dvh]" /></ModalDialog>
  </div>
</template>
