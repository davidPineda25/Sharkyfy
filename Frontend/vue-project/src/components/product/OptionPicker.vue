<script setup lang="ts">
import { computed } from 'vue'
import type { Variant } from '@/api/types'

const props = defineProps<{
  variants: Variant[]
  /** With photos, each color is chosen by looking at it instead of by a dot. */
  photos?: { name: string; image: string | null }[]
}>()
const model = defineModel<Variant>({ required: true })

const colors = computed(() => props.variants.filter((v, i, all) => v.color_name && all.findIndex((o) => o.color_name === v.color_name) === i))
const sizes = computed(() => [...new Set(props.variants.map((v) => v.size).filter((s) => s !== null))])

const photo = (color: string | null) => props.photos?.find((p) => p.name === color)?.image
const isGone = (size: string) => match(model.value.color_name, size)?.stock === 0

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
        <button v-for="v in colors" :key="v.id" type="button" class="overflow-hidden border-2 transition-colors" :class="[photo(v.color_name) ? 'tile size-16 rounded-lg! p-1' : 'grid size-11 place-items-center rounded-full', v.color_name === model.color_name ? 'border-ink' : 'border-transparent hover:border-ink/30']" :aria-label="v.color_name ?? ''" :aria-pressed="v.color_name === model.color_name" @click="chooseColor(v.color_name)">
          <img v-if="photo(v.color_name)" :src="photo(v.color_name)!" alt="" class="size-full object-contain" />
          <span v-else class="size-8 rounded-full ring-1 ring-ink/15" :style="{ backgroundColor: v.color_hex ?? '#cde8e5' }" />
        </button>
      </div>
    </fieldset>
    <fieldset v-if="sizes.length">
      <legend class="mb-3 text-[15px] font-semibold">Size</legend>
      <div class="flex flex-wrap gap-2">
        <button v-for="s in sizes" :key="s" type="button" class="min-h-12 min-w-14 rounded-lg border px-4 font-medium transition-colors disabled:opacity-40" :class="[s === model.size ? 'border-ink bg-ink text-white' : 'border-ink/20 hover:border-ink', { 'line-through decoration-1': isGone(s) }]" :aria-pressed="s === model.size" :disabled="!match(model.color_name, s)" @click="chooseSize(s)">{{ s }}</button>
      </div>
    </fieldset>
  </div>
</template>
