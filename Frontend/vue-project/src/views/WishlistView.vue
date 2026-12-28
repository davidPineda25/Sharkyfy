<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import { getPage } from '@/api/client'
import type { ProductSummary } from '@/api/types'
import { useResource } from '@/composables/useResource'
import { useAuthStore } from '@/stores/auth'
import { useWishlistStore } from '@/stores/wishlist'
import { shopBy } from '@/config/menu'
import CardSkeletons from '@/components/product/CardSkeletons.vue'
import ProductCard from '@/components/product/ProductCard.vue'
import ResourceState from '@/components/ui/ResourceState.vue'

const auth = useAuthStore()
const wishlist = useWishlistStore()
/** The API returns up to 48 at a time, which is more than most people save. */
const { data, problem, loading, reload } = useResource(
  async () => (wishlist.count ? (await getPage<ProductSummary>('/products', { slugs: wishlist.slugs.slice(0, 48).join(','), per_page: 48 })).data : []),
  [() => wishlist.slugs.join()],
)
const products = computed(() => (data.value ?? []).filter((p) => wishlist.has(p.slug)).sort((a, b) => wishlist.slugs.indexOf(a.slug) - wishlist.slugs.indexOf(b.slug)))
</script>

<template>
  <section class="wrap py-10 lg:py-16">
    <h1 class="text-3xl sm:text-4xl">Saved products</h1>
    <p v-if="!auth.user && wishlist.count" class="mt-3 text-ink-soft"><RouterLink class="link text-ink" :to="{ name: 'login', query: { next: '/wishlist' } }">Log in</RouterLink> to keep them on every device.</p>
    <ResourceState class="mt-10" :loading="loading" :problem="problem" :has-data="!!data" :empty="!products.length" @retry="reload">
      <template #loading><div class="product-grid"><CardSkeletons :count="4" /></div></template>
      <template #empty>
        <p class="text-lg">Tap the heart on a product to keep it here.</p>
        <RouterLink class="btn btn-main" :to="shopBy({ sort: 'best_selling' })">See the best sellers</RouterLink>
      </template>
      <TransitionGroup name="fade" tag="div" class="product-grid"><ProductCard v-for="p in products" :key="p.id" :product="p" /></TransitionGroup>
    </ResourceState>
  </section>
</template>
