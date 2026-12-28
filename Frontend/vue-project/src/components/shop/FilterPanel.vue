<script setup lang="ts">
import { computed, reactive, watch } from 'vue'
import type { LocationQueryRaw } from 'vue-router'
import { useCatalogStore } from '@/stores/catalog'
import StarRating from '@/components/ui/StarRating.vue'

const props = defineProps<{ query: Record<string, string> }>()
const emit = defineEmits<{ change: [changes: LocationQueryRaw] }>()
const catalog = useCatalogStore()

const RANGES = [
  ['Under $100.000', undefined, '100000'], ['$100.000 to $300.000', '100000', '300000'], ['$300.000 to $800.000', '300000', '800000'], ['Over $800.000', '800000', undefined],
] as const

const openDepartment = computed(() => props.query.department || catalog.categories.find((c) => c.slug === props.query.category)?.department)
const price = reactive({ min: '', max: '' })
watch(() => [props.query.min, props.query.max], ([min = '', max = '']) => Object.assign(price, { min, max }), { immediate: true })

const row = 'flex w-full items-center justify-between gap-3 rounded-md px-2.5 py-2 text-left hover:bg-mist aria-pressed:bg-mist aria-pressed:font-semibold'
const head = 'mb-2 font-display text-[15px] font-semibold'
</script>

<template>
  <div class="grid gap-7">
    <fieldset>
      <legend :class="head">Category</legend>
      <button type="button" :class="row" :aria-pressed="!query.category && !query.department" @click="emit('change', { category: undefined, department: undefined })">All products</button>
      <template v-for="d in catalog.departments" :key="d.name">
        <button type="button" :class="row" :aria-pressed="query.department === d.name" @click="emit('change', { department: d.name, category: undefined })">{{ d.name }}<span class="text-sm font-normal text-ink-soft" aria-hidden="true">{{ d.categories.reduce((sum, c) => sum + (c.products_count ?? 0), 0) }}</span></button>
        <div class="grid transition-[grid-template-rows] duration-300" :class="openDepartment === d.name ? 'grid-rows-[1fr]' : 'grid-rows-[0fr]'">
          <div class="overflow-hidden pl-3" :inert="openDepartment !== d.name">
            <button v-for="c in d.categories" :key="c.id" type="button" :class="[row, 'text-[15px]']" :aria-pressed="query.category === c.slug" @click="emit('change', { category: c.slug, department: undefined })">{{ c.name }}<span class="text-sm font-normal text-ink-soft" aria-hidden="true">{{ c.products_count }}</span></button>
          </div>
        </div>
      </template>
    </fieldset>
    <fieldset>
      <legend :class="head">Price</legend>
      <button v-for="[label, min, max] in RANGES" :key="label" type="button" :class="row" :aria-pressed="(query.min ?? '') === (min ?? '') && (query.max ?? '') === (max ?? '')" @click="emit('change', { min, max })">{{ label }}</button>
      <form class="mt-2 flex gap-2 px-1" aria-label="Price range in pesos" @submit.prevent="emit('change', { min: price.min || undefined, max: price.max || undefined })">
        <input v-model.trim="price.min" class="input min-h-10! px-2.5! text-[15px]!" inputmode="numeric" pattern="[0-9]*" placeholder="Min" aria-label="Minimum price" />
        <input v-model.trim="price.max" class="input min-h-10! px-2.5! text-[15px]!" inputmode="numeric" pattern="[0-9]*" placeholder="Max" aria-label="Maximum price" />
        <button class="btn btn-line btn-sm">Apply</button>
      </form>
    </fieldset>
    <fieldset>
      <legend :class="head">Rating</legend>
      <button v-for="n in [4, 3]" :key="n" type="button" :class="[row, 'justify-start!']" :aria-pressed="query.rating === String(n)" @click="emit('change', { rating: query.rating === String(n) ? undefined : String(n) })"><StarRating :rating="n" />and up</button>
    </fieldset>
    <fieldset class="grid gap-3 px-2.5">
      <legend class="sr-only">More filters</legend>
      <label class="flex cursor-pointer items-center gap-2.5"><input type="checkbox" class="size-5 accent-lagoon" :checked="!!query.sale" @change="emit('change', { sale: query.sale ? undefined : '1' })" />On sale</label>
      <label class="flex cursor-pointer items-center gap-2.5"><input type="checkbox" class="size-5 accent-lagoon" :checked="!!query.stock" @change="emit('change', { stock: query.stock ? undefined : '1' })" />In stock only</label>
    </fieldset>
  </div>
</template>
