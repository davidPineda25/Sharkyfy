<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { shopBy } from '@/config/menu'
import { prefersCalm } from '@/utils/motion'
import living from '@/assets/photos/hero-living.webp'
import office from '@/assets/photos/hero-office.webp'
import travel from '@/assets/photos/hero-travel.webp'
import IconGlyph from '@/components/ui/IconGlyph.vue'

const SLIDES = [
  {
    name: 'Living room', photo: living, alt: 'A teal tufted sofa in a dark living room with large windows',
    title: 'Furniture you will want to come home to', text: 'Sofas, chairs and tables made to be used every day.',
    action: 'Shop furniture', to: shopBy({ category: 'furniture' }), panel: 'bg-ink text-white', button: 'btn-foam', position: '50% 62%',
  },
  {
    name: 'Home office', photo: office, alt: 'A wooden desk with a teal chair under a wall of framed prints',
    title: 'A desk you look forward to', text: 'Chairs, desks and lamps for long days of good work.',
    action: 'Shop home office', to: shopBy({ category: 'home-office' }), panel: 'bg-tide text-ink', button: 'btn-main', position: '50% 60%',
  },
  {
    name: 'Travel', photo: travel, alt: 'A stack of black suitcases next to a wooden bench',
    title: 'Pack once, go anywhere', text: 'Luggage and bags that keep up with every trip.',
    action: 'Shop bags and travel', to: shopBy({ category: 'bags-travel' }), panel: 'bg-abyss text-white', button: 'btn-foam', position: '50% 70%',
  },
]
const SECONDS = 7

const index = ref(0)
const playing = ref(false)
const slide = computed(() => SLIDES[index.value]!)
const next = () => (index.value = (index.value + 1) % SLIDES.length)

const hidden = ref(false)
const onVisibility = () => (hidden.value = document.hidden)
onMounted(() => {
  playing.value = !prefersCalm()
  document.addEventListener('visibilitychange', onVisibility)
})
onBeforeUnmount(() => document.removeEventListener('visibilitychange', onVisibility))
</script>

<template>
  <section class="relative grid overflow-hidden lg:h-[min(44rem,calc(100svh-11rem))] lg:min-h-[32rem] lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)]" aria-roledescription="carousel" aria-label="Collections">
    <div class="order-2 transition-colors duration-700 lg:order-1" :class="slide.panel">
      <div class="flex h-full flex-col justify-center px-4 pt-9 pb-7 sm:px-6 lg:pt-10 lg:pr-16 lg:pl-[max(2.5rem,calc((100vw-80rem)/2+2.5rem))]">
        <div class="grid" :aria-live="playing ? 'off' : 'polite'">
          <Transition name="words">
            <div :key="index" class="col-start-1 row-start-1">
              <h1 class="text-[clamp(2rem,3.7vw,3.4rem)] leading-[1.06]">{{ slide.title }}</h1>
              <p class="mt-5 max-w-sm text-lg opacity-90">{{ slide.text }}</p>
              <RouterLink class="btn mt-7 min-h-13" :class="slide.button" :to="slide.to">{{ slide.action }}<IconGlyph name="arrow" class="size-5!" /></RouterLink>
            </div>
          </Transition>
        </div>
        <div class="mt-9 flex items-end gap-4 text-sm font-medium lg:mt-14">
          <button v-for="(s, i) in SLIDES" :key="s.name" class="flex-1 pt-2 text-left" :aria-current="i === index" @click="index = i">
            <span class="mb-2 block h-0.5 overflow-hidden bg-current/30"><span v-if="i === index" :key="`${index}${playing}`" class="block h-full bg-current" :class="{ progress: playing }" :style="{ animationDuration: `${SECONDS}s`, animationPlayState: hidden ? 'paused' : 'running' }" @animationend="next" /></span>
            {{ s.name }}
          </button>
          <button class="-m-1.5 p-1.5" :aria-label="playing ? 'Pause' : 'Play'" @click="playing = !playing"><IconGlyph :name="playing ? 'pause' : 'play'" class="size-4.5!" /></button>
        </div>
      </div>
    </div>
    <div class="relative order-1 aspect-[5/4] overflow-hidden bg-mist sm:aspect-[16/10] lg:order-2 lg:aspect-auto">
      <Transition name="photo">
        <div :key="index" class="absolute inset-0"><img :src="slide.photo" :alt="slide.alt" class="h-full w-full object-cover" :style="{ objectPosition: slide.position }" fetchpriority="high" /></div>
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
