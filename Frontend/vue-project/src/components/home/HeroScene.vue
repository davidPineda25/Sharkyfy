<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref, useTemplateRef } from 'vue'
import { useRouter } from 'vue-router'
import type { ProductSummary } from '@/api/types'
import type { HeroProduct, HeroStage } from '@/three/hero'
import { prefersCalm } from '@/utils/motion'

const props = defineProps<{ products: ProductSummary[] }>()

/** Keeps the scene complete while the catalog is empty or out of reach. */
const DECORATION: HeroProduct[] = [
  { slug: '', name: '', modelKey: 'speaker', color: '#f1fbf9' },
  { slug: '', name: '', modelKey: 'keyboard', color: '#3cf8d5' },
  { slug: '', name: '', modelKey: 'lamp', color: '#3cf8d5' },
  { slug: '', name: '', modelKey: 'bottle', color: '#f1fbf9' },
  { slug: '', name: '', modelKey: 'watch', color: '#3cf8d5' },
]
const router = useRouter()
const host = useTemplateRef<HTMLElement>('host')
const hovered = ref<HeroProduct | null>(null)
const isReady = ref(false)
let stage: HeroStage | null = null
let isGone = false

onMounted(async () => {
  try {
    const { HeroStage } = await import('@/three/hero')
    if (isGone || !host.value) return
    // The shark already wears the headphones.
    const products = props.products
      .filter((p) => p.model_key && p.model_key !== 'headphones')
      .map((p, i) => ({ slug: p.slug, name: p.name, modelKey: p.model_key!, color: p.colors[i % 2]?.hex ?? p.colors[0]?.hex ?? '#3cf8d5' }))
    stage = new HeroStage(
      host.value,
      products.length ? products : DECORATION,
      prefersCalm(),
      (product) => (hovered.value = product?.name ? product : null),
      (product) => product.slug && router.push({ name: 'product', params: { slug: product.slug } }),
    )
    isReady.value = true
  } catch {
    // Without WebGL the hero keeps its text and color, and the shop works the same.
  }
})
onBeforeUnmount(() => {
  isGone = true
  stage?.dispose()
})
</script>

<template>
  <div class="relative">
    <div ref="host" class="absolute inset-0 transition-opacity duration-700" :class="isReady ? 'opacity-100' : 'opacity-0'" role="img" aria-label="A mint green shark wearing headphones, with products from the store floating around it" />
    <p class="pointer-events-none absolute inset-x-0 top-2 text-center font-semibold transition-opacity" :class="hovered ? 'opacity-100' : 'opacity-0'">See {{ hovered?.name }}</p>
  </div>
</template>
