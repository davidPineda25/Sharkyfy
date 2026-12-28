<script setup lang="ts">
import { computed } from 'vue'
import type { Variant } from '@/api/types'

const props = defineProps<{ variants: Variant[] }>()
const model = defineModel<Variant>({ required: true })

const colors = computed(() => props.variants.filter((v, i, all) => v.color_name && all.findIndex((o) => o.color_name === v.color_name) === i))
const sizes = computed(() => [...new Set(props.variants.map((v) => v.size).filter((s) => s !== null))])

const match = (color: string | null, size: string | null) => props.variants.find((v) => v.color_name === color && v.size === size)

function chooseColor(color: string | null) {
  // Keeps the size when that combination exists.
  model.value = match(color, model.value.size) ?? props.variants.find((v) => v.color_name === color) ?? model.value
}
function chooseSize(size: string) {
  model.value = match(model.value.color_name, size) ?? model.value
}
</script>

<template>
  <div class="grid gap-6">
    <fieldset v-if="colors.length">
      <legend class="mb-3 text-[15px]"><span class="font-semibold">Color</span> {{ model.color_name }}</legend>
      <div class="flex flex-wrap gap-3">
        <button v-for="v in colors" :key="v.id" type="button" class="grid size-12 place-items-center rounded-full border-2 transition-colors" :class="v.color_name === model.color_name ? 'border-wine' : 'border-transparent hover:border-wine/30'" :aria-label="v.color_name ?? ''" :aria-pressed="v.color_name === model.color_name" @click="chooseColor(v.color_name)">
          <span class="size-9 rounded-full ring-1 ring-wine/15" :style="{ backgroundColor: v.color_hex ?? '#e4d8dd' }" />
        </button>
      </div>
    </fieldset>
    <fieldset v-if="sizes.length">
      <legend class="mb-3 text-[15px] font-semibold">Size</legend>
      <div class="flex flex-wrap gap-2">
        <button v-for="s in sizes" :key="s" type="button" class="min-h-12 rounded-lg border-2 px-5 font-semibold transition-colors disabled:opacity-40" :class="s === model.size ? 'border-wine bg-wine text-white' : 'border-line hover:border-wine'" :aria-pressed="s === model.size" :disabled="!match(model.color_name, s)" @click="chooseSize(s)">{{ s }}</button>
      </div>
    </fieldset>
  </div>
</template>
