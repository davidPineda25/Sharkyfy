<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref, useTemplateRef } from 'vue'
import { useRouter } from 'vue-router'
import type { ProductSummary } from '@/api/types'
import type { HeroProduct, HeroStage } from '@/three/hero'
import { prefersCalm } from '@/utils/motion'

const props = defineProps<{ products: ProductSummary[] }>()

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
    stage = new HeroStage(
      host.value,
      // The shark already wears the headphones.
      props.products
        .filter((p) => p.model_key && p.model_key !== 'headphones')
        .map((p, i) => ({ slug: p.slug, name: p.name, modelKey: p.model_key!, color: p.colors[i % 2]?.hex ?? p.colors[0]?.hex ?? '#dde84a' })),
      prefersCalm(),
      (product) => (hovered.value = product),
      (product) => router.push({ name: 'product', params: { slug: product.slug } }),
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
    <div ref="host" class="absolute inset-0 transition-opacity duration-700" :class="isReady ? 'opacity-100' : 'opacity-0'" role="img" aria-label="A blue shark wearing headphones, with products from the store floating around it" />
    <p class="pointer-events-none absolute inset-x-0 bottom-4 text-center font-semibold transition-opacity" :class="hovered ? 'opacity-100' : 'opacity-0'">See {{ hovered?.name }}</p>
  </div>
</template>
