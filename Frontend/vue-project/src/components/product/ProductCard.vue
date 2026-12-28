<script setup lang="ts">
import { computed, ref } from 'vue'
import { RouterLink } from 'vue-router'
import type { ProductSummary } from '@/api/types'
import { money } from '@/utils/format'
import ProductThumb from './ProductThumb.vue'
import RatingFins from '@/components/ui/RatingFins.vue'

const props = defineProps<{ product: ProductSummary }>()

const active = ref(false)
const color = ref(props.product.colors[0]?.hex ?? null)
const field = computed(() => props.product.categories[0]?.color_hex ?? '#f6f1f3')
</script>

<template>
  <article class="group relative" @pointerenter="active = true" @pointerleave="active = false" @focusin="active = true" @focusout="active = false">
    <div class="relative overflow-hidden rounded-fin transition-[border-radius] duration-300 group-hover:rounded-[6px_120px_6px_6px]" :style="{ backgroundColor: field }">
      <ProductThumb :model-key="product.model_key" :color="color" :image="product.image" :name="product.name" :spin="active" />
      <span v-if="product.stock === 0" class="absolute bottom-3 left-3 rounded-full bg-wine px-3 py-1 text-sm font-semibold text-white">Sold out</span>
    </div>
    <div class="mt-4 flex items-start justify-between gap-3">
      <h3 class="text-lg leading-tight">
        <RouterLink :to="{ name: 'product', params: { slug: product.slug }, query: color && color !== product.colors[0]?.hex ? { color: product.colors.find((c) => c.hex === color)?.name } : {} }" class="after:absolute after:inset-0 after:content-['']">{{ product.name }}</RouterLink>
      </h3>
      <p class="font-semibold whitespace-nowrap"><span v-if="product.min_price_cents !== product.max_price_cents" class="font-normal text-wine-soft">from </span>{{ money(product.min_price_cents) }}</p>
    </div>
    <p class="mt-1 text-[15px] text-wine-soft">{{ product.tagline }}</p>
    <div class="mt-2 flex min-h-8 items-center justify-between gap-3">
      <div class="relative z-10 -ml-1.5 flex">
        <button v-for="c in product.colors" :key="c.hex" class="grid size-8 place-items-center rounded-full" :aria-label="`Show in ${c.name}`" :aria-pressed="c.hex === color" @click="color = c.hex">
          <span class="size-4.5 rounded-full ring-offset-2" :class="c.hex === color ? 'ring-2 ring-wine' : 'ring-1 ring-wine/25'" :style="{ backgroundColor: c.hex }" />
        </button>
      </div>
      <span v-if="product.rating" class="flex items-center gap-1.5 text-sm text-wine-soft"><RatingFins :rating="product.rating" />{{ product.reviews_count }}</span>
    </div>
  </article>
</template>
