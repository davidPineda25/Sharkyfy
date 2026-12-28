<script setup lang="ts">
import IconGlyph from '@/components/ui/IconGlyph.vue'

defineProps<{ current: number }>()
const STEPS = ['Bag', 'Delivery', 'Payment']
</script>

<template>
  <ol class="mb-8 flex items-center gap-3 text-[15px] font-semibold" aria-label="Checkout steps">
    <li v-for="(s, i) in STEPS" :key="s" class="flex items-center gap-3" :aria-current="i === current ? 'step' : undefined">
      <span v-if="i" class="h-0.5 w-6 sm:w-14" :class="i <= current ? 'bg-reef' : 'bg-line'" />
      <span class="flex items-center gap-2" :class="{ 'font-normal text-ink-soft': i > current }">
        <span class="grid size-8 place-items-center rounded-full" :class="i < current ? 'bg-reef text-ink' : i === current ? 'bg-ink text-white' : 'bg-line'"><IconGlyph v-if="i < current" name="check" class="size-4.5!" /><template v-else>{{ i + 1 }}</template></span>{{ s }}
      </span>
    </li>
  </ol>
</template>
