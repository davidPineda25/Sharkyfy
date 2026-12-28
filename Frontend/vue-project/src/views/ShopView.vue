<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue'
import { useRoute, useRouter, type LocationQueryRaw } from 'vue-router'
import { getPage } from '@/api/client'
import type { ProductSummary } from '@/api/types'
import { useResource } from '@/composables/useResource'
import { useCatalogStore } from '@/stores/catalog'
import { money, plural } from '@/utils/format'
import CardSkeletons from '@/components/product/CardSkeletons.vue'
import IconGlyph from '@/components/ui/IconGlyph.vue'
import PageNav from '@/components/ui/PageNav.vue'
import ProductCard from '@/components/product/ProductCard.vue'
import ResourceState from '@/components/ui/ResourceState.vue'
import WaveLayers from '@/components/layout/WaveLayers.vue'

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
const filtersOpen = ref(false)

const RANGES = [
  ['Under $100.000', undefined, '100000'], ['$100.000 to $300.000', '100000', '300000'], ['Over $300.000', '300000', undefined],
] as const

/** Every filter in use, each with what it takes to remove it. */
const applied = computed(() => {
  const list: [string, LocationQueryRaw][] = []
  const pesos = (key: string) => money(Number(text(key)) * 100)
  if (text('search')) list.push([`“${text('search')}”`, { search: undefined }])
  if (category.value) list.push([category.value.name, { category: undefined }])
  if (params.value.min_cents !== undefined || params.value.max_cents !== undefined) {
    const label = !text('max') ? `Over ${pesos('min')}` : text('min') ? `${pesos('min')} to ${pesos('max')}` : `Under ${pesos('max')}`
    list.push([label, { min: undefined, max: undefined }])
  }
  if (text('stock')) list.push(['In stock', { stock: undefined }])
  return list
})

const price = reactive({ min: text('min'), max: text('max') })
watch(() => [text('min'), text('max')], ([min, max]) => Object.assign(price, { min, max }))

const set = (changes: LocationQueryRaw) => router.push({ query: { ...route.query, page: undefined, ...changes } })

const SORTS = [
  ['', 'Featured'], ['newest', 'Newest'], ['price_asc', 'Price, low to high'], ['price_desc', 'Price, high to low'], ['rating', 'Best rated'],
]
</script>

<template>
  <section class="water relative isolate -mt-px overflow-hidden text-white">
    <WaveLayers set="intoWhite" class="absolute inset-x-0 -bottom-px -z-10 h-24" />
    <div class="wrap pt-9 pb-26">
      <h1 class="text-4xl break-words sm:text-6xl">{{ title }}</h1>
      <p class="mt-3 text-lg text-white/90">{{ (!text('search') && category?.description) || 'Turn it, recolor it, and add it to your bag without leaving this page.' }}</p>
    </div>
  </section>

  <div class="wrap grid items-start gap-x-10 gap-y-6 pt-4 pb-16 lg:grid-cols-[15rem_minmax(0,1fr)]">
    <button class="btn btn-line lg:hidden" :aria-expanded="filtersOpen" @click="filtersOpen = !filtersOpen"><IconGlyph name="sliders" />{{ filtersOpen ? 'Hide filters' : 'Filters' }}<span v-if="applied.length" class="grid size-6 place-items-center rounded-full bg-foam text-sm">{{ applied.length }}</span></button>
    <aside class="gap-8 rounded-3xl bg-mist p-6 lg:sticky lg:top-24 lg:grid" :class="filtersOpen ? 'grid' : 'hidden'" aria-label="Filters">
      <fieldset>
        <legend class="mb-3 font-display text-base font-semibold">Category</legend>
        <button v-for="c in [undefined, ...catalog.categories]" :key="c?.id ?? 0" class="flex w-full items-center justify-between rounded-xl px-3 py-2.5 text-left font-semibold hover:bg-white aria-pressed:bg-ink aria-pressed:text-white" :aria-pressed="c === category" @click="set({ category: c?.slug })">{{ c?.name ?? 'Everything' }}<span v-if="c" class="text-sm font-normal opacity-80" aria-hidden="true">{{ c.products_count }}</span></button>
      </fieldset>
      <fieldset>
        <legend class="mb-3 font-display text-base font-semibold">Price</legend>
        <button v-for="[label, min, max] in RANGES" :key="label" class="flex w-full rounded-xl px-3 py-2.5 text-left font-semibold hover:bg-white aria-pressed:bg-ink aria-pressed:text-white" :aria-pressed="text('min') === (min ?? '') && text('max') === (max ?? '')" @click="set({ min, max })">{{ label }}</button>
        <form class="mt-3 grid grid-cols-2 gap-2" aria-label="Price range in pesos" @submit.prevent="set({ min: price.min || undefined, max: price.max || undefined })">
          <input v-model.trim="price.min" class="input min-h-11!" inputmode="numeric" pattern="[0-9]*" placeholder="Min $" aria-label="Minimum price" />
          <input v-model.trim="price.max" class="input min-h-11!" inputmode="numeric" pattern="[0-9]*" placeholder="Max $" aria-label="Maximum price" />
          <button class="btn btn-line btn-sm col-span-2">Apply</button>
        </form>
      </fieldset>
      <label class="flex cursor-pointer items-center gap-2.5 font-semibold"><input type="checkbox" class="size-5 accent-lagoon" :checked="!!text('stock')" @change="set({ stock: text('stock') ? undefined : '1' })" />In stock only</label>
    </aside>

    <div class="min-w-0">
      <div class="mb-8 flex flex-wrap items-center gap-3">
        <p class="font-semibold" role="status">{{ data ? plural(data.meta.total, 'product') : '' }}</p>
        <button v-for="[label, without] in applied" :key="label" class="chip" :aria-label="`Remove filter ${label}`" @click="set(without)">{{ label }}<IconGlyph name="close" class="size-4!" /></button>
        <button v-if="applied.length > 1" class="link text-[15px]" @click="router.push({ name: 'shop' })">Clear all</button>
        <select class="input ml-auto min-h-11! w-auto!" aria-label="Sort by" :value="text('sort')" @change="set({ sort: ($event.target as HTMLSelectElement).value || undefined })">
          <option v-for="[value, label] in SORTS" :key="value" :value="value">{{ label }}</option>
        </select>
      </div>

      <ResourceState :loading="loading" :problem="problem" :has-data="!!data" :empty="!data?.data.length" @retry="reload">
        <template #loading><div class="grid grid-cols-2 gap-x-4 gap-y-10 sm:gap-x-6 xl:grid-cols-3"><CardSkeletons :count="6" /></div></template>
        <template #empty>
          <p class="text-lg">No products match these filters.</p>
          <button class="btn btn-main" @click="router.push({ name: 'shop' })">See everything</button>
        </template>
        <div class="grid gap-x-6 gap-y-12 sm:grid-cols-2 xl:grid-cols-3"><ProductCard v-for="p in data?.data" :key="p.id" :product="p" /></div>
        <PageNav :page="data?.meta.page ?? 1" :last-page="data?.meta.last_page ?? 1" @go="set({ page: String($event) })" />
      </ResourceState>
    </div>
  </div>
</template>
