<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref, useTemplateRef } from 'vue'
import IconGlyph from './IconGlyph.vue'

/** A row that scrolls sideways: with a finger on a phone, and with arrows on a computer. */
defineProps<{ title: string; note?: string }>()

const track = useTemplateRef<HTMLElement>('track')
const atStart = ref(true)
const atEnd = ref(true)

function measure() {
  const el = track.value
  if (!el) return
  atStart.value = el.scrollLeft < 8
  atEnd.value = el.scrollLeft + el.clientWidth > el.scrollWidth - 8
}
const move = (direction: number) => track.value?.scrollBy({ left: direction * track.value.clientWidth * 0.85, behavior: 'smooth' })

const observer = new ResizeObserver(measure)
const children = new MutationObserver(measure)
onMounted(() => {
  observer.observe(track.value!)
  children.observe(track.value!, { childList: true })
})
onBeforeUnmount(() => {
  observer.disconnect()
  children.disconnect()
})
</script>

<template>
  <section :aria-label="title">
    <header class="wrap mb-6 flex items-end gap-4 lg:mb-8">
      <div class="mr-auto">
        <h2 class="text-2xl sm:text-3xl">{{ title }}</h2>
        <p v-if="note" class="mt-2 text-ink-soft">{{ note }}</p>
      </div>
      <slot name="link" />
      <div v-if="!atStart || !atEnd" class="hidden gap-2 lg:flex">
        <button class="arrow" :disabled="atStart" aria-label="Back" @click="move(-1)"><IconGlyph name="left" class="size-5!" /></button>
        <button class="arrow" :disabled="atEnd" aria-label="Forward" @click="move(1)"><IconGlyph name="right" class="size-5!" /></button>
      </div>
    </header>
    <div ref="track" class="track" tabindex="-1" @scroll.passive="measure"><slot /></div>
  </section>
</template>

<style scoped>
@reference '../../styles/main.css';

.arrow {
  @apply grid size-11 place-items-center rounded-lg border border-ink/20 bg-white text-ink transition-colors hover:border-ink disabled:opacity-35;
}

/* The row starts at the page margin and runs off the edge of the screen. */
.track {
  --edge: max(1rem, calc((100vw - 80rem) / 2 + 2.5rem));

  @apply grid auto-cols-[62%] grid-flow-col gap-4 overflow-x-auto pb-2 sm:auto-cols-[36%] lg:gap-6;
  scrollbar-width: none;
  scroll-snap-type: x proximity;
  padding-inline: var(--edge);
  scroll-padding-inline: var(--edge);
}

@media (min-width: 40rem) and (max-width: 80rem) {
  .track {
    --edge: 1.5rem;
  }
}

@media (min-width: 64rem) {
  .track {
    grid-auto-columns: min(17.5rem, 23%);
  }
}

@media (min-width: 64rem) and (max-width: 80rem) {
  .track {
    --edge: 2.5rem;
  }
}

.track > :deep(*) {
  scroll-snap-align: start;
}
</style>
