<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import { getPage } from '@/api/client'
import type { ProductSummary } from '@/api/types'
import type { IconName } from '@/components/ui/IconGlyph.vue'
import { shopBy } from '@/config/menu'
import { useResource } from '@/composables/useResource'
import { useCatalogStore } from '@/stores/catalog'
import { money } from '@/utils/format'
import { recentProducts } from '@/utils/recent'
import dining from '@/assets/photos/hero-dining.webp'
import night from '@/assets/photos/hero-night.webp'
import patio from '@/assets/photos/hero-patio.webp'
import sound from '@/assets/photos/hero-sound.webp'
import travel from '@/assets/photos/hero-travel.webp'
import CardSkeletons from '@/components/product/CardSkeletons.vue'
import DepartmentShelf from '@/components/home/DepartmentShelf.vue'
import HeroSlides from '@/components/home/HeroSlides.vue'
import IconGlyph from '@/components/ui/IconGlyph.vue'
import PhotoLink from '@/components/home/PhotoLink.vue'
import ProductCard from '@/components/product/ProductCard.vue'
import ProductRail from '@/components/product/ProductRail.vue'
import ResourceState from '@/components/ui/ResourceState.vue'

const catalog = useCatalogStore()
const best = useResource(() => getPage<ProductSummary>('/products', { sort: 'best_selling', in_stock: 1, per_page: 9 }))
const table = useResource(() => getPage<ProductSummary>('/products', { category: 'kitchen-dining', sort: 'rating', in_stock: 1, per_page: 4 }))
const recent = recentProducts()

const services = computed<[IconName, string, string][]>(() => [
  ['truck', catalog.info ? `Free shipping from ${money(catalog.info.free_shipping_from_cents)}` : 'Shipping across Colombia', 'To any city in the country.'],
  ['card', 'Card, PSE or Nequi', 'Pay the way you already do.'],
  ['route', 'Follow every order', 'With or without an account.'],
  ['chat', 'People who answer', 'Write to us from the help center.'],
])
</script>

<template>
  <HeroSlides />

  <div class="border-b border-line">
    <ul class="wrap grid grid-cols-2 gap-x-6 gap-y-5 py-7 lg:grid-cols-4">
      <li v-for="[icon, title, text] in services" :key="title" class="flex flex-col gap-2 sm:flex-row sm:gap-3.5">
        <IconGlyph :name="icon" class="size-6.5! text-reef" />
        <p class="text-[15px] leading-snug"><span class="block font-semibold">{{ title }}</span><span class="text-ink-soft">{{ text }}</span></p>
      </li>
    </ul>
  </div>

  <DepartmentShelf class="py-16 lg:py-24" />

  <div class="on-ink bg-ink py-16 text-white lg:py-20">
    <ProductRail title="Lower prices right now" :query="{ on_sale: 1, in_stock: 1, per_page: 12, sort: 'best_selling' }">
      <template #link><RouterLink class="link whitespace-nowrap" :to="shopBy({ sale: '1' })">All deals</RouterLink></template>
    </ProductRail>
  </div>

  <section class="wrap py-16 lg:py-24" aria-labelledby="best-title">
    <div class="mb-8 flex items-end justify-between gap-4">
      <h2 id="best-title" class="text-2xl sm:text-3xl">Best sellers</h2>
      <RouterLink class="link whitespace-nowrap" :to="shopBy({ sort: 'best_selling' })">See the list</RouterLink>
    </div>
    <ResourceState :loading="best.loading.value" :problem="best.problem.value" :has-data="!!best.data.value" :empty="!best.data.value?.data.length" @retry="best.reload">
      <template #loading><div class="product-grid"><CardSkeletons :count="9" /></div></template>
      <template #empty><p class="text-lg">The first products are on their way.</p></template>
      <div class="product-grid"><ProductCard v-for="(p, i) in best.data.value?.data" :key="p.id" :class="{ 'col-span-2 row-span-2 self-start': i === 0 }" :product="p" /></div>
    </ResourceState>
  </section>

  <section v-if="table.data.value?.data.length" class="wrap grid items-stretch gap-8 lg:grid-cols-2 lg:gap-14" aria-labelledby="table-title">
    <div class="min-h-80 overflow-hidden rounded-2xl sm:min-h-[28rem]"><img :src="dining" alt="A walnut dining table with two teal chairs in front of tall windows" class="drift h-full w-full object-cover" loading="lazy" /></div>
    <div class="flex flex-col justify-center">
      <h2 id="table-title" class="text-3xl sm:text-4xl">Set the table, stay longer</h2>
      <p class="mt-4 max-w-md text-lg text-ink-soft">The kitchen and dining pieces that shoppers rate highest.</p>
      <div class="mt-8 grid grid-cols-2 gap-x-4 gap-y-8 sm:gap-x-6"><ProductCard v-for="p in table.data.value.data" :key="p.id" :product="p" /></div>
    </div>
  </section>

  <section class="wrap grid gap-4 py-16 sm:grid-cols-2 lg:grid-cols-5 lg:gap-6 lg:py-24" aria-label="Collections">
    <PhotoLink class="lg:col-span-3 lg:min-h-[26rem]" :photo="night" title="Light up the evening" text="Lamps, string lights and lanterns, inside and out." :to="shopBy({ category: 'lighting' })" />
    <PhotoLink class="lg:col-span-2" :photo="patio" title="More days outdoors" text="Loungers, planters and gear for the garden." :to="shopBy({ category: 'outdoor-garden' })" />
    <PhotoLink class="lg:col-span-2 lg:min-h-[26rem]" :photo="sound" title="Sound that fits the room" text="Speakers, headphones and accessories." :to="shopBy({ category: 'audio-tech' })" />
    <PhotoLink class="lg:col-span-3" :photo="travel" title="Pack once, go anywhere" text="Luggage and bags that keep up with every trip." :to="shopBy({ category: 'bags-travel' })" />
  </section>

  <ProductRail title="New in" :query="{ sort: 'newest', in_stock: 1, per_page: 12 }">
    <template #link><RouterLink class="link whitespace-nowrap" :to="shopBy({ sort: 'newest' })">All new products</RouterLink></template>
  </ProductRail>

  <ProductRail v-if="recent.length" class="pt-16 lg:pt-24" title="Pick up where you left off" :query="{ slugs: recent.join(',') }" />
</template>
