<script setup lang="ts">
import IconGlyph from '@/components/ui/IconGlyph.vue'

defineProps<{ max: number; name: string }>()
const model = defineModel<number>({ required: true })
</script>

<template>
  <div class="inline-flex items-center rounded-full border-2 border-line" role="group" :aria-label="`Quantity of ${name}`">
    <button type="button" class="grid size-11 place-items-center rounded-full hover:text-cobalt disabled:opacity-30" aria-label="One less" :disabled="model <= 1" @click="model--"><IconGlyph name="minus" class="size-4!" /></button>
    <output class="w-7 text-center font-semibold tabular-nums">{{ model }}</output>
    <button type="button" class="grid size-11 place-items-center rounded-full hover:text-cobalt disabled:opacity-30" aria-label="One more" :disabled="model >= Math.min(max, 99)" @click="model++"><IconGlyph name="plus" class="size-4!" /></button>
  </div>
</template>
