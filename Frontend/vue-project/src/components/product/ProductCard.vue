<script setup lang="ts">
import { computed, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { getData, toProblem } from '@/api/client'
import type { Product, ProductSummary } from '@/api/types'
import { useCartStore } from '@/stores/cart'
import { useToasts } from '@/stores/toasts'
import { money } from '@/utils/format'
import IconGlyph from '@/components/ui/IconGlyph.vue'
import ProductThumb from './ProductThumb.vue'
import QuickAdd from './QuickAdd.vue'
import RatingFins from '@/components/ui/RatingFins.vue'

const props = defineProps<{ product: ProductSummary }>()

const cart = useCartStore()
const toasts = useToasts()
const active = ref(false)
const color = ref(props.product.colors[0]?.hex ?? null)
const colorName = computed(() => props.product.colors.find((c) => c.hex === color.value)?.name)
const adding = ref(false)
const choosing = ref<Product | null>(null)

/** One click when the color says it all, and a small dialog when there is still a size to choose. */
async function add() {
  adding.value = true
  try {
    const product = await getData<Product>(`/products/${props.product.slug}`)
    const options = product.variants.filter((v) => v.color_hex === color.value || !color.value)
    if (options.length > 1) choosing.value = product
    else if (options[0]?.stock) cart.add(product, options[0], 1)
    else toasts.show(`${product.name} is sold out in ${colorName.value ?? 'this option'}. Try another color.`, true)
  } catch (error) {
    toasts.show(toProblem(error).message, true)
  } finally {
    adding.value = false
  }
}
</script>

<template>
  <article class="group relative flex flex-col" @pointerenter="active = true" @pointerleave="active = false" @focusin="active = true" @focusout="active = false">
    <div class="shallows relative overflow-hidden rounded-3xl transition-shadow duration-300 group-hover:shadow-lift">
      <svg class="absolute inset-x-0 bottom-0 h-1/3 w-full transition-transform duration-500 group-hover:-translate-y-2 group-hover:scale-y-110" viewBox="0 0 300 100" preserveAspectRatio="none" aria-hidden="true"><path d="M0 50C50 10 95 14 150 44s105 30 150-4v90H0Z" fill="#7fe3d5" opacity=".55" /><path d="M0 76c60-26 100-18 150 0s100 18 150-10v64H0Z" fill="#2dc9b5" opacity=".5" /></svg>
      <ProductThumb class="relative" :model-key="product.model_key" :color="color" :image="product.image" :name="product.name" :spin="active" />
      <span v-if="product.stock === 0" class="absolute top-3 left-3 rounded-full bg-ink px-3 py-1 text-sm font-semibold text-white">Sold out</span>
      <button v-else class="absolute right-3 bottom-3 z-10 grid size-12 place-items-center rounded-full bg-ink text-white transition-[background-color,color,transform] hover:scale-105 hover:bg-foam hover:text-ink disabled:opacity-60" :aria-label="`Add ${product.name} to your bag`" :disabled="adding" @click="add"><IconGlyph name="plus" /></button>
    </div>
    <div class="mt-4 flex items-start justify-between gap-3">
      <h3 class="font-sans text-lg leading-tight tracking-normal">
        <RouterLink :to="{ name: 'product', params: { slug: product.slug }, query: color && color !== product.colors[0]?.hex ? { color: colorName } : {} }" class="after:absolute after:inset-0 after:content-['']">{{ product.name }}</RouterLink>
      </h3>
      <p class="text-lg leading-tight font-semibold whitespace-nowrap"><span v-if="product.min_price_cents !== product.max_price_cents" class="text-[15px] font-normal text-ink-soft">from </span>{{ money(product.min_price_cents) }}</p>
    </div>
    <p class="mt-1 text-[15px] text-ink-soft">{{ product.tagline }}</p>
    <div class="mt-auto flex min-h-10 items-center justify-between gap-3 pt-2">
      <div class="relative z-10 -ml-1.5 flex">
        <button v-for="c in product.colors" :key="c.hex" class="grid size-8 place-items-center rounded-full" :aria-label="`Show in ${c.name}`" :aria-pressed="c.hex === color" @click="color = c.hex">
          <span class="size-4.5 rounded-full ring-offset-2" :class="c.hex === color ? 'ring-2 ring-ink' : 'ring-1 ring-ink/25'" :style="{ backgroundColor: c.hex }" />
        </button>
      </div>
      <span v-if="product.rating" class="flex items-center gap-1.5 text-sm text-ink-soft"><RatingFins :rating="product.rating" />{{ product.reviews_count }}</span>
    </div>
    <QuickAdd v-if="choosing" :product="choosing" :color="colorName" @close="choosing = null" />
  </article>
</template>
