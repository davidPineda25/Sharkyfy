<script setup lang="ts">
import { computed, ref } from 'vue'
import { money, plural } from '@/utils/format'

const props = defineProps<{ days: { date: string; cents: number; orders: number }[] }>()

const active = ref<number | null>(null)
const day = new Intl.DateTimeFormat('en-US', { month: 'short', day: 'numeric', timeZone: 'UTC' })
const label = (iso: string) => day.format(new Date(`${iso}T00:00:00Z`))

/** Rounds the top of the scale up to 1, 2, 2.5 or 5 times a power of ten. */
const top = computed(() => {
  const max = Math.max(...props.days.map((d) => d.cents), 100)
  const power = 10 ** Math.floor(Math.log10(max))
  return ([1, 2, 2.5, 5, 10].find((k) => k * power >= max) ?? 10) * power
})
</script>

<template>
  <figure>
    <div class="relative h-56" @pointerleave="active = null">
      <div v-for="k in [1, 0.5, 0]" :key="k" class="absolute inset-x-0 border-t border-line" :style="{ bottom: `${k * 100}%` }"><span class="absolute top-1 left-0 text-sm text-wine-soft tabular-nums">{{ k ? money(top * k) : '' }}</span></div>
      <div class="absolute inset-y-0 right-0 left-24 flex items-end">
        <button v-for="(d, i) in days" :key="d.date" type="button" class="group flex h-full flex-1 cursor-default items-end justify-center px-px outline-offset-0" :aria-label="`${label(d.date)}: ${money(d.cents)}, ${plural(d.orders, 'order')}`" @pointerenter="active = i" @focus="active = i" @blur="active = null">
          <span class="w-full max-w-6 rounded-t transition-colors" :class="active === i ? 'bg-wine' : 'bg-cobalt'" :style="{ height: `${(d.cents / top) * 100}%`, minHeight: d.cents ? '3px' : 0 }" />
        </button>
      </div>
      <div v-if="active !== null" class="pointer-events-none absolute top-0 z-10 -translate-x-1/2 rounded-lg bg-wine px-3 py-2 text-sm whitespace-nowrap text-white" :style="{ left: `clamp(6rem, calc(6rem + (100% - 6rem) * ${(active + 0.5) / days.length}), calc(100% - 4.5rem))` }">
        <p class="font-semibold">{{ money(days[active]!.cents) }}</p>
        <p class="text-white/80">{{ label(days[active]!.date) }}, {{ plural(days[active]!.orders, 'order') }}</p>
      </div>
    </div>
    <div class="mt-2 ml-24 flex text-sm text-wine-soft"><span v-for="(d, i) in days" :key="d.date" class="flex-1 text-center whitespace-nowrap"><span v-if="i % 3 === 0" :class="{ 'hidden sm:inline': i % 6 }">{{ label(d.date) }}</span></span></div>
  </figure>
</template>
