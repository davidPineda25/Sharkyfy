<script setup lang="ts">
import { computed, reactive, watch } from 'vue'
import { useRoute, useRouter, type LocationQueryRaw } from 'vue-router'
import { getPage } from '@/api/client'
import type { ProductSummary } from '@/api/types'
import { useResource } from '@/composables/useResource'
import { useCatalogStore } from '@/stores/catalog'
import { plural } from '@/utils/format'
import IconGlyph from '@/components/ui/IconGlyph.vue'
import PageNav from '@/components/ui/PageNav.vue'
import ProductCard from '@/components/product/ProductCard.vue'
import ResourceState from '@/components/ui/ResourceState.vue'

const route = useRoute()
const router = useRouter()
const catalog = useCatalogStore()

const text = (key: string) => (typeof route.query[key] === 'string' ? (route.query[key] as string) : '')
const pesosToCents = (value: string) => (/^\d+$/.test(value) ? Number(value) * 100 : undefined)

// The URL holds the filters, so a filtered page can be shared and the back button works.
const params = computed(() => ({
  search: text('search') || undefined,
  category: text('category') || undefined,
  min_cents: pesosToCents(text('min')),
  max_cents: pesosToCents(text('max')),
  in_stock: text('stock') ? 1 : undefined,
  sort: text('sort') || undefined,
  page: /^[1-9]\d*$/.test(text('page')) ? text('page') : undefined,
}))
const key = computed(() => (route.name === 'shop' ? JSON.stringify(params.value) : null))
const { data, problem, loading, reload } = useResource(
  () => getPage<ProductSummary>('/products', params.value),
  [() => key.value ?? lastKey],
)
let lastKey = key.value
watch(key, (value) => (lastKey = value ?? lastKey), { flush: 'sync' })

const category = computed(() => catalog.categories.find((c) => c.slug === text('category')))
const title = computed(() => (text('search') ? `“${text('search')}”` : (category.value?.name ?? 'Everything')))
const isFiltered = computed(() => ['search', 'category', 'min', 'max', 'stock'].some(text))

const price = reactive({ min: text('min'), max: text('max') })
watch(() => [text('min'), text('max')], ([min, max]) => Object.assign(price, { min, max }))

const set = (changes: LocationQueryRaw) => router.push({ query: { ...route.query, page: undefined, ...changes } })

const SORTS = [
  ['', 'Featured'], ['newest', 'Newest'], ['price_asc', 'Price, low to high'], ['price_desc', 'Price, high to low'], ['rating', 'Best rated'],
]
</script>

<template>
  <section class="transition-colors duration-300" :style="{ backgroundColor: category?.color_hex ?? '#f6f1f3' }">
    <div class="wrap pt-12 pb-10">
      <h1 class="text-5xl break-words sm:text-7xl">{{ title }}</h1>
      <p v-if="category?.description && !text('search')" class="mt-3 text-lg">{{ category.description }}</p>
      <div class="mt-8 flex flex-wrap gap-2" role="group" aria-label="Category">
        <button class="rounded-full border-2 border-wine px-5 py-2 font-semibold" :class="category ? 'hover:bg-wine/10' : 'bg-wine text-white'" :aria-pressed="!category" @click="set({ category: undefined })">Everything</button>
        <button v-for="c in catalog.categories" :key="c.id" class="rounded-full border-2 border-wine px-5 py-2 font-semibold" :class="c === category ? 'bg-wine text-white' : 'hover:bg-wine/10'" :aria-pressed="c === category" @click="set({ category: c.slug })">{{ c.name }}</button>
      </div>
    </div>
  </section>

  <div class="wrap py-8">
    <div class="mb-10 flex flex-wrap items-center gap-x-6 gap-y-4 border-b border-line pb-6">
      <p class="mr-auto font-semibold" role="status">{{ data ? plural(data.meta.total, 'product') : '' }}</p>
      <form class="flex items-center gap-2" aria-label="Price range in pesos" @submit.prevent="set({ min: price.min || undefined, max: price.max || undefined })">
        <input v-model.trim="price.min" class="input w-28 min-h-11!" inputmode="numeric" pattern="[0-9]*" placeholder="Min $" aria-label="Minimum price" />
        <span aria-hidden="true">to</span>
        <input v-model.trim="price.max" class="input w-28 min-h-11!" inputmode="numeric" pattern="[0-9]*" placeholder="Max $" aria-label="Maximum price" />
        <button class="btn btn-line btn-sm min-h-11!">Apply</button>
      </form>
      <label class="flex min-h-11 cursor-pointer items-center gap-2.5 font-semibold"><input type="checkbox" class="size-5 accent-cobalt" :checked="!!text('stock')" @change="set({ stock: text('stock') ? undefined : '1' })" />In stock</label>
      <select class="input min-h-11! w-auto!" aria-label="Sort by" :value="text('sort')" @change="set({ sort: ($event.target as HTMLSelectElement).value || undefined })">
        <option v-for="[value, label] in SORTS" :key="value" :value="value">{{ label }}</option>
      </select>
      <button v-if="isFiltered" class="link inline-flex items-center gap-1" @click="router.push({ name: 'shop' })"><IconGlyph name="close" class="size-4!" />Clear</button>
    </div>

    <ResourceState :loading="loading" :problem="problem" :has-data="!!data" :empty="!data?.data.length" @retry="reload">
      <template #empty>
        <p class="text-lg">No products match these filters.</p>
        <button class="btn btn-main" @click="router.push({ name: 'shop' })">See everything</button>
      </template>
      <div class="grid gap-x-6 gap-y-12 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4"><ProductCard v-for="p in data?.data" :key="p.id" :product="p" /></div>
      <PageNav :page="data?.meta.page ?? 1" :last-page="data?.meta.last_page ?? 1" @go="set({ page: String($event) })" />
    </ResourceState>
  </div>
</template>
