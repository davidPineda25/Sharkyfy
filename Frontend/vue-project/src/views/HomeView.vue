<script setup lang="ts">
import { computed, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { getData, getPage } from '@/api/client'
import type { Product, ProductSummary } from '@/api/types'
import { useResource } from '@/composables/useResource'
import { useCatalogStore } from '@/stores/catalog'
import { money, plural } from '@/utils/format'
import CardSkeletons from '@/components/product/CardSkeletons.vue'
import HeroScene from '@/components/home/HeroScene.vue'
import IconGlyph from '@/components/ui/IconGlyph.vue'
import ProductCard from '@/components/product/ProductCard.vue'
import ProductThumb from '@/components/product/ProductThumb.vue'
import ProductViewer from '@/components/product/ProductViewer.vue'
import ResourceState from '@/components/ui/ResourceState.vue'
import WaveLayers from '@/components/layout/WaveLayers.vue'

const catalog = useCatalogStore()
const { data, problem, loading, reload } = useResource(() => getPage<ProductSummary>('/products', { per_page: 24 }))
const products = computed(() => data.value?.data ?? [])
const featured = computed(() => products.value.filter((p) => p.is_featured).slice(0, 8))

/** One product with a 3D model gets a full-width stage. */
const spotlight = useResource(async () => {
  const [first] = (await getPage<ProductSummary>('/products', { featured: 1, per_page: 1 })).data
  return first?.model_key ? getData<Product>(`/products/${first.slug}`) : null
})
const spotlightColor = ref<string | null>(null)
const color = computed(() => spotlightColor.value ?? spotlight.data.value?.colors[0]?.hex ?? '#2dc9b5')

const emblem = (slug: string) => products.value.find((p) => p.model_key && p.categories[0]?.slug === slug && !p.is_featured)
  ?? products.value.find((p) => p.model_key && p.categories[0]?.slug === slug)

const PROMISES = [
  ['truck', 'Delivery across Colombia', 'Free when your bag passes the amount shown at checkout.'],
  ['card', 'Card, PSE or Nequi', 'Pick the one you already use.'],
  ['route', 'Follow every order', 'Each step shows up in your account.'],
] as const
</script>

<template>
  <section class="water relative isolate overflow-hidden text-white">
    <WaveLayers set="far" class="absolute inset-x-0 bottom-0 -z-10 h-[85%]" />
    <!-- The shark swims between the waves at the back and the ones in front. -->
    <HeroScene v-if="data || problem" :products="products" class="absolute! inset-x-0 top-[40svh] bottom-10 sm:top-[34svh] lg:top-16 lg:right-0 lg:left-[41%] lg:bottom-16" />
    <WaveLayers set="near" class="absolute inset-x-0 -bottom-px h-[17svh] lg:h-[27svh]" />
    <div class="pointer-events-none relative wrap flex min-h-[max(42rem,100svh)] flex-col pt-28 lg:justify-center lg:pt-18 lg:pb-[24svh]">
      <div class="pointer-events-auto max-w-xl">
        <h1 class="text-[clamp(2.1rem,4vw,3.9rem)] leading-[1.08]">Spin it before you buy it</h1>
        <p class="mt-5 max-w-md text-lg text-white/90">Turn every product in 3D, change its color, look underneath. Then decide.</p>
        <div class="mt-7 flex flex-wrap gap-3">
          <RouterLink class="btn btn-foam" :to="{ name: 'shop' }">Shop everything</RouterLink>
          <a class="btn btn-clear" href="#picked">See the favorites</a>
        </div>
      </div>
    </div>
  </section>

  <ul class="wrap grid gap-6 pt-6 pb-16 sm:grid-cols-3">
    <li v-for="[icon, title, text] in PROMISES" :key="title" class="flex gap-4">
      <IconGlyph :name="icon" class="size-8! text-reef" />
      <div><p class="font-semibold">{{ title }}</p><p class="text-[15px] text-ink-soft">{{ text }}</p></div>
    </li>
  </ul>

  <section id="picked" class="wrap pb-20 lg:pb-28">
    <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
      <h2 class="text-3xl sm:text-4xl">Picked this week</h2>
      <RouterLink class="link" :to="{ name: 'shop' }">See all products</RouterLink>
    </div>
    <ResourceState :loading="loading" :problem="problem" :has-data="!!data" :empty="!products.length" @retry="reload">
      <template #loading><div class="grid grid-cols-2 gap-x-4 gap-y-10 sm:gap-x-6 lg:grid-cols-4"><CardSkeletons :count="4" /></div></template>
      <template #empty><p class="text-lg">The shelves are empty for now. Come back soon.</p></template>
      <div class="grid gap-x-6 gap-y-12 sm:grid-cols-2 lg:grid-cols-3"><ProductCard v-for="p in featured.slice(0, 6)" :key="p.id" :product="p" /></div>
    </ResourceState>
  </section>

  <section v-if="catalog.categories.length" class="wrap pb-40" aria-labelledby="categories-title">
    <h2 id="categories-title" class="mb-8 text-3xl sm:text-4xl">Find your current</h2>
    <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
      <RouterLink v-for="c in catalog.categories" :key="c.id" :to="{ name: 'shop', query: { category: c.slug } }" class="group relative isolate flex min-h-80 flex-col overflow-hidden rounded-3xl p-6 transition-shadow hover:shadow-lift lg:min-h-96" :style="{ backgroundColor: c.color_hex }">
        <WaveLayers set="tile" still class="absolute inset-x-0 bottom-0 -z-10 h-3/5" />
        <h3 class="text-2xl">{{ c.name }}</h3>
        <p class="mt-1 text-[15px]">{{ plural(c.products_count ?? 0, 'product') }}</p>
        <div class="mx-auto mt-auto w-full max-w-64 transition-transform duration-500 ease-out group-hover:-translate-y-3 group-hover:-rotate-3">
          <ProductThumb v-if="emblem(c.slug)" :model-key="emblem(c.slug)!.model_key" :color="emblem(c.slug)!.colors[1]?.hex ?? emblem(c.slug)!.colors[0]?.hex" name="" aria-hidden="true" />
        </div>
      </RouterLink>
    </div>
  </section>

  <section v-if="spotlight.data.value?.model_key" class="relative -mb-24 text-white">
    <WaveLayers set="intoDeep" class="absolute inset-x-0 -top-32 h-36" />
    <div class="bg-abyss">
      <div class="wrap grid grid-cols-1 items-center pb-36 lg:grid-cols-2">
        <div class="shallows relative isolate mt-10 mb-10 overflow-hidden rounded-3xl text-ink lg:mb-0">
          <WaveLayers set="shore" class="absolute inset-x-0 bottom-0 -z-10 h-2/5" />
          <ProductViewer class="h-[24rem] lg:h-[32rem]" :model-key="spotlight.data.value.model_key" :color="color" :name="spotlight.data.value.name" />
        </div>
        <div class="lg:pl-12">
          <h2 class="text-3xl sm:text-5xl">{{ spotlight.data.value.name }}</h2>
          <p class="mt-4 max-w-md text-lg text-white/90">{{ spotlight.data.value.tagline }}. Try a color.</p>
          <div class="mt-6 flex gap-3">
            <button v-for="c in spotlight.data.value.colors" :key="c.hex" class="grid size-14 place-items-center rounded-full border-3" :class="c.hex === color ? 'border-foam' : 'border-white/0 hover:border-white/40'" :aria-label="c.name" :aria-pressed="c.hex === color" @click="spotlightColor = c.hex"><span class="size-10 rounded-full ring-1 ring-white/50" :style="{ backgroundColor: c.hex }" /></button>
          </div>
          <RouterLink class="btn btn-foam mt-8" :to="{ name: 'product', params: { slug: spotlight.data.value.slug } }">Get it for {{ money(spotlight.data.value.min_price_cents) }}</RouterLink>
        </div>
      </div>
    </div>
  </section>
</template>
