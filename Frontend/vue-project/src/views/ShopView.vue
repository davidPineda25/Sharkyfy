<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { RouterLink, useRoute, useRouter, type LocationQueryRaw } from 'vue-router'
import { getPage } from '@/api/client'
import type { ProductSummary } from '@/api/types'
import { useResource } from '@/composables/useResource'
import { shopBy } from '@/config/menu'
import { useCatalogStore } from '@/stores/catalog'
import { money, plural } from '@/utils/format'
import CardSkeletons from '@/components/product/CardSkeletons.vue'
import FilterPanel from '@/components/shop/FilterPanel.vue'
import IconGlyph from '@/components/ui/IconGlyph.vue'
import PageNav from '@/components/ui/PageNav.vue'
import ProductCard from '@/components/product/ProductCard.vue'
import ResourceState from '@/components/ui/ResourceState.vue'
import SideSheet from '@/components/ui/SideSheet.vue'

const route = useRoute()
const router = useRouter()
const catalog = useCatalogStore()
const filtersOpen = ref(false)

const KEYS = ['search', 'category', 'department', 'min', 'max', 'stock', 'sale', 'rating', 'sort', 'page']
const pesosToCents = (value?: string) => (value && /^\d+$/.test(value) ? Number(value) * 100 : undefined)

/** The filters in the URL, so a filtered page can be shared and the back button works. */
const query = computed(() => {
  const found: Record<string, string> = {}
  for (const key of KEYS) if (typeof route.query[key] === 'string' && route.query[key]) found[key] = route.query[key]
  return found
})
const params = computed(() => {
  const { search, category, department, min, max, stock, sale, rating, sort, page } = query.value
  return {
    search, category, department, sort, min_cents: pesosToCents(min), max_cents: pesosToCents(max), in_stock: stock ? 1 : undefined,
    on_sale: sale ? 1 : undefined, min_rating: rating && /^[1-5]$/.test(rating) ? rating : undefined, page: page && /^[1-9]\d*$/.test(page) ? page : undefined, per_page: 24,
  }
})
const key = computed(() => (route.name === 'shop' ? JSON.stringify(params.value) : null))
const { data, problem, loading, reload } = useResource(
  () => getPage<ProductSummary>('/products', params.value),
  [() => key.value ?? lastKey],
)
let lastKey = key.value
watch(key, (value) => (lastKey = value ?? lastKey), { flush: 'sync' })

const category = computed(() => catalog.categories.find((c) => c.slug === query.value.category))
const siblings = computed(() => {
  const name = category.value?.department ?? query.value.department
  return name ? (catalog.departments.find((d) => d.name === name)?.categories ?? []) : []
})
const TITLES: Record<string, string> = { newest: 'New in', best_selling: 'Best sellers' }
const title = computed(() => {
  const { search, department, sale, sort } = query.value
  if (search) return `Results for “${search}”`
  return category.value?.name ?? department ?? (sale ? 'Deals' : (TITLES[sort ?? ''] ?? 'All products'))
})
watch(title, (text) => route.name === 'shop' && (document.title = `${text} | Sharkyfy`), { immediate: true })

/** Every filter in use, each with what it takes to remove it. */
const applied = computed(() => {
  const { search, department, min, max, stock, sale, rating } = query.value
  const list: [string, LocationQueryRaw][] = []
  const pesos = (value?: string) => money(Number(value) * 100)
  if (search) list.push([`“${search}”`, { search: undefined }])
  if (department) list.push([department, { department: undefined }])
  if (category.value) list.push([category.value.name, { category: undefined }])
  if (min || max) list.push([!max ? `Over ${pesos(min)}` : min ? `${pesos(min)} to ${pesos(max)}` : `Under ${pesos(max)}`, { min: undefined, max: undefined }])
  if (rating) list.push([`${rating} stars and up`, { rating: undefined }])
  if (sale) list.push(['On sale', { sale: undefined }])
  if (stock) list.push(['In stock', { stock: undefined }])
  return list
})

const set = (changes: LocationQueryRaw) => router.push({ query: { ...route.query, page: undefined, ...changes } })
function goTo(page: number) {
  void set({ page: String(page) })
  scrollTo({ top: 0 })
}

const SORTS = [
  ['', 'Featured'], ['best_selling', 'Best sellers'], ['newest', 'Newest'], ['price_asc', 'Price, low to high'], ['price_desc', 'Price, high to low'], ['rating', 'Best rated'],
]
</script>

<template>
  <div class="wrap pt-6 pb-4 lg:pt-10">
    <nav class="mb-3 flex items-center gap-1.5 text-sm text-ink-soft" aria-label="Breadcrumb">
      <RouterLink to="/shop" class="hover:text-ink">Shop</RouterLink><IconGlyph name="right" class="size-3.5!" />
      <RouterLink v-if="category?.department" :to="shopBy({ department: category.department })" class="hover:text-ink">{{ category.department }}</RouterLink><IconGlyph v-if="category?.department" name="right" class="size-3.5!" />
      <span class="truncate text-ink" aria-current="page">{{ title }}</span>
    </nav>
    <h1 class="text-3xl break-words sm:text-4xl lg:text-5xl">{{ title }}</h1>
    <p v-if="category?.description" class="mt-3 max-w-xl text-ink-soft">{{ category.description }}</p>
    <div v-if="siblings.length > 1" class="-mx-4 mt-6 flex gap-2 overflow-x-auto px-4 [scrollbar-width:none]">
      <RouterLink v-for="c in siblings" :key="c.id" :to="shopBy({ category: c.slug })" class="chip whitespace-nowrap" :class="{ 'border-ink! bg-ink text-white': c.slug === category?.slug }" :aria-current="c.slug === category?.slug ? 'page' : undefined">{{ c.name }}</RouterLink>
    </div>
  </div>

  <div class="wrap grid items-start gap-x-12 pt-4 pb-10 lg:grid-cols-[15rem_minmax(0,1fr)]">
    <aside class="sticky top-36 hidden max-h-[calc(100dvh-10rem)] overflow-y-auto pr-2 pb-6 [scrollbar-width:thin] lg:block" aria-label="Filters"><FilterPanel :query="query" @change="set" /></aside>

    <div class="min-w-0">
      <div class="mb-6 flex flex-wrap items-center gap-2.5">
        <button class="btn btn-line min-h-11! px-4! lg:hidden" @click="filtersOpen = true"><IconGlyph name="sliders" class="size-5!" />Filters<span v-if="applied.length" class="grid size-5.5 place-items-center rounded-full bg-foam text-sm">{{ applied.length }}</span></button>
        <p class="mr-auto hidden text-[15px] text-ink-soft lg:block" role="status">{{ data ? plural(data.meta.total, 'product') : '' }}</p>
        <select class="input ml-auto min-h-11! w-auto! lg:ml-0" aria-label="Sort by" :value="query.sort ?? ''" @change="set({ sort: ($event.target as HTMLSelectElement).value || undefined })">
          <option v-for="[value, label] in SORTS" :key="value" :value="value">{{ label }}</option>
        </select>
        <div v-if="applied.length" class="flex w-full flex-wrap items-center gap-2">
          <button v-for="[label, without] in applied" :key="label" class="chip min-h-9! bg-mist!" :aria-label="`Remove filter ${label}`" @click="set(without)">{{ label }}<IconGlyph name="close" class="size-3.5!" /></button>
          <button v-if="applied.length > 1" class="link ml-1 text-[15px]" @click="router.push({ name: 'shop' })">Clear all</button>
        </div>
      </div>

      <ResourceState :loading="loading" :problem="problem" :has-data="!!data" :empty="!data?.data.length" @retry="reload">
        <template #loading><div class="product-grid lg:grid-cols-3! xl:grid-cols-4!"><CardSkeletons :count="8" /></div></template>
        <template #empty>
          <p class="text-lg">No products match these filters.</p>
          <button class="btn btn-main" @click="router.push({ name: 'shop' })">See all products</button>
        </template>
        <div class="product-grid lg:grid-cols-3! xl:grid-cols-4!"><ProductCard v-for="(p, i) in data?.data" :key="p.id" v-reveal="(i % 4) * 50" :product="p" /></div>
        <PageNav class="mt-8" :page="data?.meta.page ?? 1" :last-page="data?.meta.last_page ?? 1" @go="goTo" />
      </ResourceState>
    </div>
  </div>

  <SideSheet v-model="filtersOpen" side="bottom" label="Filters">
    <header class="flex items-center justify-between border-b border-line px-5 py-4"><h2 class="text-xl">Filters</h2><button class="-m-2 p-2" aria-label="Close filters" @click="filtersOpen = false"><IconGlyph name="close" /></button></header>
    <div class="flex-1 overflow-y-auto px-4 py-5"><FilterPanel :query="query" @change="set" /></div>
    <footer class="flex gap-3 border-t border-line p-4">
      <button v-if="applied.length" class="btn btn-line" @click="router.push({ name: 'shop' })">Clear</button>
      <button class="btn btn-main flex-1" @click="filtersOpen = false">Show {{ data ? plural(data.meta.total, 'product') : 'products' }}</button>
    </footer>
  </SideSheet>
</template>
