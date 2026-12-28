<script setup lang="ts">
import { computed, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { getData, getPage } from '@/api/client'
import type { Product, ProductSummary } from '@/api/types'
import { useResource } from '@/composables/useResource'
import { useCatalogStore } from '@/stores/catalog'
import { money, plural } from '@/utils/format'
import HeroScene from '@/components/home/HeroScene.vue'
import ProductCard from '@/components/product/ProductCard.vue'
import ProductThumb from '@/components/product/ProductThumb.vue'
import ProductViewer from '@/components/product/ProductViewer.vue'
import ResourceState from '@/components/ui/ResourceState.vue'

const catalog = useCatalogStore()
const { data, problem, loading, reload } = useResource(() => getPage<ProductSummary>('/products', { per_page: 24 }))
const products = computed(() => data.value?.data ?? [])
const featured = computed(() => products.value.filter((p) => p.is_featured).slice(0, 4))

/** One product with a 3D model gets a full-width stage. */
const spotlight = useResource(async () => {
  const [first] = (await getPage<ProductSummary>('/products', { featured: 1, per_page: 1 })).data
  return first?.model_key ? getData<Product>(`/products/${first.slug}`) : null
})
const spotlightColor = ref<string | null>(null)
const color = computed(() => spotlightColor.value ?? spotlight.data.value?.colors[0]?.hex ?? '#f0788c')

const emblem = (slug: string) => products.value.find((p) => p.model_key && p.categories[0]?.slug === slug && !p.is_featured)
  ?? products.value.find((p) => p.model_key && p.categories[0]?.slug === slug)
</script>

<template>
  <section class="relative overflow-hidden bg-goblin">
    <div class="wrap grid grid-cols-1 min-h-[calc(100svh-4.5rem)] items-center gap-y-2 pb-8 lg:grid-cols-[minmax(0,5fr)_minmax(0,8fr)]">
      <div class="relative z-10 pt-8 lg:py-16">
        <h1 class="text-[clamp(2.6rem,4.4vw,4.75rem)]">Spin it before you buy it</h1>
        <p class="mt-6 max-w-md text-lg">Every product here is a 3D object. Turn it, change its color, look underneath. Then decide.</p>
        <RouterLink class="btn btn-lemon mt-8" :to="{ name: 'shop' }">Shop everything</RouterLink>
      </div>
      <HeroScene v-if="products.length" :products="products" class="h-[52svh] min-h-80 lg:-mr-10 lg:h-[82svh] xl:-mr-24" />
      <div v-else class="h-[52svh] min-h-80 lg:h-[82svh]" />
    </div>
  </section>

  <section class="wrap py-20 lg:py-28">
    <div class="mb-10 flex flex-wrap items-end justify-between gap-4">
      <h2 class="text-4xl sm:text-5xl">Picked this week</h2>
      <RouterLink class="link" :to="{ name: 'shop' }">See all products</RouterLink>
    </div>
    <ResourceState :loading="loading" :problem="problem" :has-data="!!data" :empty="!products.length" @retry="reload">
      <template #empty><p class="text-lg">The shelves are empty for now. Come back soon.</p></template>
      <div class="grid gap-x-6 gap-y-12 sm:grid-cols-2 lg:grid-cols-4"><ProductCard v-for="p in featured" :key="p.id" :product="p" /></div>
    </ResourceState>
  </section>

  <section v-if="spotlight.data.value?.model_key" class="bg-cobalt text-white">
    <div class="wrap grid grid-cols-1 items-center lg:grid-cols-2">
      <ProductViewer class="h-[26rem] lg:h-[40rem]" :model-key="spotlight.data.value.model_key" :color="color" :name="spotlight.data.value.name" />
      <div class="pb-16 lg:py-16 lg:pl-12">
        <h2 class="text-4xl sm:text-6xl">{{ spotlight.data.value.name }}</h2>
        <p class="mt-5 max-w-md text-lg">{{ spotlight.data.value.tagline }}. Try a color.</p>
        <div class="mt-6 flex gap-3">
          <button v-for="c in spotlight.data.value.colors" :key="c.hex" class="grid size-14 place-items-center rounded-full border-3" :class="c.hex === color ? 'border-white' : 'border-white/0 hover:border-white/40'" :aria-label="c.name" :aria-pressed="c.hex === color" @click="spotlightColor = c.hex"><span class="size-10 rounded-full ring-1 ring-white/50" :style="{ backgroundColor: c.hex }" /></button>
        </div>
        <RouterLink class="btn btn-lemon mt-8 hover:bg-white! hover:text-wine!" :to="{ name: 'product', params: { slug: spotlight.data.value.slug } }">Get it for {{ money(spotlight.data.value.min_price_cents) }}</RouterLink>
      </div>
    </div>
  </section>

  <section v-if="catalog.categories.length" class="grid sm:grid-cols-2" aria-label="Categories">
    <RouterLink v-for="c in catalog.categories" :key="c.id" :to="{ name: 'shop', query: { category: c.slug } }" class="group relative flex min-h-72 items-end overflow-hidden p-6 sm:min-h-96 sm:p-10" :style="{ backgroundColor: c.color_hex }">
      <div class="absolute -top-4 right-0 w-64 transition-transform duration-500 ease-out group-hover:-translate-x-4 group-hover:-rotate-6 group-hover:scale-105 sm:w-80 lg:w-96">
        <ProductThumb v-if="emblem(c.slug)" :model-key="emblem(c.slug)!.model_key" :color="emblem(c.slug)!.colors[1]?.hex ?? emblem(c.slug)!.colors[0]?.hex" name="" aria-hidden="true" />
      </div>
      <div class="relative">
        <h2 class="text-4xl sm:text-6xl">{{ c.name }}</h2>
        <p class="mt-2 max-w-60">{{ plural(c.products_count ?? 0, 'product') }}</p>
      </div>
    </RouterLink>
  </section>
</template>
