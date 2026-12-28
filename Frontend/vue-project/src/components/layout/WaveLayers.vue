<script setup lang="ts">
import { computed } from 'vue'
import { WAVES, type WaveSet } from './waves'

/** Paper-cut waves. Each layer drifts at its own speed and hides the one behind it. */
const props = defineProps<{ set: WaveSet; still?: boolean }>()

const W = 1440
const H = 400

/** Whole cycles per width, so the end of the drawing meets its start and the drift never jumps. */
function outline(cycles: number, height: number, level: number, phase: number) {
  let d = `M0 ${H}`
  for (let i = 0; i <= 240; i++) {
    const a = ((i / 120) * cycles * Math.PI * 2) + phase
    const y = level + (Math.sin(a) + Math.sin(a * 2 + phase * 1.7) * 0.28) * height
    d += `L${(i / 120) * W} ${y.toFixed(1)}`
  }
  return `${d}L${W * 2} ${H}Z`
}
const layers = computed(() => WAVES[props.set].map((l) => ({ ...l, d: outline(l.cycles, l.height, l.level, l.phase) })))
</script>

<template>
  <div class="pointer-events-none overflow-hidden" aria-hidden="true">
    <div v-for="(l, i) in layers" :key="i" class="absolute inset-y-0 left-0 w-[max(200%,120rem)] will-change-transform" :style="still ? undefined : { animation: `drift ${l.seconds}s linear infinite`, animationDirection: i % 2 ? 'reverse' : 'normal' }">
      <svg class="h-full w-full" :viewBox="`0 0 ${W * 2} ${H}`" preserveAspectRatio="none">
        <defs>
          <linearGradient :id="`${set}-${i}`" x1="0" y1="0" x2="0" y2="1"><stop :stop-color="l.from" /><stop offset="1" :stop-color="l.to" /></linearGradient>
        </defs>
        <path v-for="s in l.flat ? [] : [16, 10, 5]" :key="s" :d="l.d" :transform="`translate(0 ${-s})`" fill="#04384a" opacity="0.07" />
        <path :d="l.d" :fill="`url(#${set}-${i})`" />
      </svg>
    </div>
  </div>
</template>
