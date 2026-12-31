<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { getPage } from '@/api/client'
import type { ProductSummary } from '@/api/types'
import { useResource } from '@/composables/useResource'
import { shopBy } from '@/config/menu'
import { prefersCalm } from '@/utils/motion'
import desk from '@/assets/photos/hero-desk.webp'
import living from '@/assets/photos/hero-living.webp'
import shelves from '@/assets/photos/hero-shelves.webp'
import walls from '@/assets/photos/hero-walls.webp'
import IconGlyph from '@/components/ui/IconGlyph.vue'
import RoomPhoto from './RoomPhoto.vue'

/** `focus` is the part of the photo that stays in view, and each spot is a product that appears in it. All in percent. */
const SLIDES = [
  {
    name: 'Walls', photo: walls, alt: 'A bright living room with two large prints over a dark blue sofa',
    title: 'Give the walls something to say', text: 'Prints, canvases and clocks at the size of the room.',
    action: 'Shop wall art', to: shopBy({ category: 'wall-art-clocks' }), panel: 'bg-ink text-white', button: 'btn-foam', focus: [35, 40],
    spots: [{ slug: 'teal-drops-print', x: 22, y: 42 }, { slug: 'arizona-horizon-print', x: 47.5, y: 31 }],
  },
  {
    name: 'Living room', photo: living, alt: 'A teal tufted sofa in a dark living room with large windows',
    title: 'Furniture you will want to come home to', text: 'Sofas, chairs and tables made to be used every day.',
    action: 'Shop furniture', to: shopBy({ category: 'furniture' }), panel: 'bg-abyss text-white', button: 'btn-foam', focus: [50, 78],
    spots: [{ slug: 'brooke-tufted-velvet-sofa', x: 45, y: 63 }],
  },
  {
    name: 'Shelves', photo: shelves, alt: 'Iron frame shelves with a blue vase on a teal wall, over a grey armchair',
    title: 'Everything in its place, in full view', text: 'Shelves, baskets and racks worth looking at.',
    action: 'Shop storage', to: shopBy({ category: 'storage' }), panel: 'bg-tide text-ink', button: 'btn-main', focus: [50, 30],
    spots: [{ slug: 'cubic-floating-shelves', x: 14, y: 52 }, { slug: 'lagoon-reactive-vase', x: 58.7, y: 33 }],
  },
  {
    name: 'Home office', photo: desk, alt: 'A dark oak desk with a laptop under two skylights',
    title: 'A desk you look forward to', text: 'Chairs, desks and lamps for long days of good work.',
    action: 'Shop home office', to: shopBy({ category: 'home-office' }), panel: 'bg-ink text-white', button: 'btn-foam', focus: [50, 62],
    spots: [{ slug: 'crescent-oak-desk', x: 67, y: 66 }],
  },
]
const slugs = SLIDES.flatMap((s) => s.spots.map((spot) => spot.slug))
const shown = useResource(() => getPage<ProductSummary>('/products', { slugs: slugs.join(','), per_page: slugs.length }))
const SECONDS = 7

const index = ref(0)
const playing = ref(false)
const slide = computed(() => SLIDES[index.value]!)
const next = () => (index.value = (index.value + 1) % SLIDES.length)

const hidden = ref(false)
/** The photo waits while the pointer or the keyboard is on it. */
const reading = ref(false)
const onVisibility = () => (hidden.value = document.hidden)
onMounted(() => {
  playing.value = !prefersCalm()
  document.addEventListener('visibilitychange', onVisibility)
})
onBeforeUnmount(() => document.removeEventListener('visibilitychange', onVisibility))
</script>

<template>
  <section class="relative grid overflow-hidden lg:h-[min(44rem,calc(100svh-11rem))] lg:min-h-[32rem] lg:grid-cols-[max(41.667%,calc(50vw-7rem))_minmax(0,1fr)]" aria-roledescription="carousel" aria-label="Collections">
    <div class="order-2 transition-colors duration-700 lg:order-1" :class="slide.panel">
      <div class="flex h-full flex-col justify-center px-4 pt-9 pb-7 sm:px-6 lg:pt-10 lg:pr-16 lg:pl-[max(2.5rem,calc((100vw-80rem)/2+2.5rem))]">
        <div class="grid" :aria-live="playing ? 'off' : 'polite'">
          <Transition name="words">
            <div :key="index" class="col-start-1 row-start-1">
              <h1 class="text-[clamp(2rem,3.7vw,3.4rem)] leading-[1.06]">{{ slide.title }}</h1>
              <p class="mt-5 max-w-sm text-lg opacity-90">{{ slide.text }}</p>
              <RouterLink class="btn mt-7 min-h-13" :class="slide.button" :to="slide.to">{{ slide.action }}</RouterLink>
            </div>
          </Transition>
        </div>
        <div class="mt-9 flex items-start gap-4 text-sm font-medium lg:mt-14">
          <button v-for="(s, i) in SLIDES" :key="s.name" class="group flex-1 text-left" :aria-current="i === index" @click="index = i">
            <span class="mb-2 block h-0.5 overflow-hidden bg-current/30"><span v-if="i === index" :key="`${index}${playing}`" class="block h-full bg-current" :class="{ progress: playing }" :style="{ animationDuration: `${SECONDS}s`, animationPlayState: hidden || reading ? 'paused' : 'running' }" @animationend="next" /></span>
            <span class="block leading-tight transition-opacity" :class="i === index ? '' : 'opacity-75 group-hover:opacity-100'">{{ s.name }}</span>
          </button>
          <button class="-m-1.5 p-1.5" :aria-label="playing ? 'Pause' : 'Play'" @click="playing = !playing"><IconGlyph :name="playing ? 'pause' : 'play'" class="size-4.5!" /></button>
        </div>
      </div>
    </div>
    <div @pointerenter="reading = true" @pointerleave="reading = false" @focusin="reading = true" @focusout="reading = false" class="relative order-1 aspect-[5/4] overflow-hidden bg-mist sm:aspect-[16/10] lg:order-2 lg:aspect-auto">
      <Transition name="photo">
        <div :key="index" class="absolute inset-0"><RoomPhoto :photo="slide.photo" :alt="slide.alt" :focus="slide.focus" :spots="slide.spots" :products="shown.data.value?.data" eager /></div>
      </Transition>
    </div>
  </section>
</template>

<style scoped>
.progress {
  animation: fill linear forwards;
}
@keyframes fill {
  from {
    transform: translateX(-100%);
  }
}

/* The next photo is uncovered from the side of the text, and settles as it arrives. */
.photo-enter-active {
  z-index: 1;
  transition: clip-path 0.95s cubic-bezier(0.76, 0, 0.24, 1);
}
.photo-enter-active img {
  transition: transform 1.3s cubic-bezier(0.16, 1, 0.3, 1);
}
.photo-leave-active {
  transition: opacity 0.95s;
}
.photo-enter-from {
  clip-path: inset(0 100% 0 0);
}
.photo-enter-to {
  clip-path: inset(0);
}
.photo-enter-from img {
  transform: scale(1.14);
}

.words-enter-active {
  transition:
    opacity 0.6s ease 0.3s,
    transform 0.8s cubic-bezier(0.16, 1, 0.3, 1) 0.3s;
}
.words-leave-active {
  transition: opacity 0.25s ease;
}
.words-enter-from {
  opacity: 0;
  transform: translateY(24px);
}
.words-leave-to {
  opacity: 0;
}
</style>
