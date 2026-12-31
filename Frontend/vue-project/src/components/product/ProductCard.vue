<script setup lang="ts">
import { computed, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { getData, toProblem } from '@/api/client'
import type { Product, ProductSummary } from '@/api/types'
import { useCartStore } from '@/stores/cart'
import { useToasts } from '@/stores/toasts'
import { percentOff } from '@/utils/product'
import PriceTag from './PriceTag.vue'
import ProductPhoto from './ProductPhoto.vue'
import QuickAdd from './QuickAdd.vue'
import SaveButton from './SaveButton.vue'
import StarRating from '@/components/ui/StarRating.vue'

const props = defineProps<{ product: ProductSummary }>()

const cart = useCartStore()
const toasts = useToasts()
/** Null until the shopper picks a color; until then the main photo is shown. */
const picked = ref<string | null>(null)
const color = computed(() => picked.value ?? props.product.colors[0]?.name)
const photo = computed(() => props.product.colors.find((c) => c.name === picked.value)?.image ?? props.product.image)
const percent = computed(() => percentOff(props.product.min_price_cents, props.product.compare_at_cents))
/** The second photo is only downloaded for a card that the pointer reaches. */
const visited = ref(false)
const hoverReady = ref(false)
const adding = ref(false)
const choosing = ref<Product | null>(null)

/** One click when the color says it all, and a small dialog when there is still a size to choose. */
async function add() {
  adding.value = true
  try {
    const product = await getData<Product>(`/products/${props.product.slug}`)
    const options = product.variants.filter((v) => !color.value || v.color_name === color.value)
    if (options.length > 1) choosing.value = product
    else if (options[0]?.stock) cart.add(product, options[0], 1)
    else toasts.show(`${product.name} is sold out in ${color.value ?? 'this option'}. Try another color.`, true)
  } catch (error) {
    toasts.show(toProblem(error).message, true)
  } finally {
    adding.value = false
  }
}
</script>

<template>
  <article class="group relative flex flex-col" @pointerenter="visited = true">
    <div class="tile">
      <ProductPhoto :src="photo" :alt="product.name" class="p-[7%] transition-[opacity,scale] duration-500 ease-out" :class="hoverReady && !picked ? 'can-hover:group-hover:opacity-0' : 'can-hover:group-hover:scale-105'" />
      <ProductPhoto v-if="visited && product.hover_image && !picked" :src="product.hover_image" class="absolute inset-0 hidden p-[7%] opacity-0 transition-opacity duration-500 can-hover:block" :class="{ 'can-hover:group-hover:opacity-100': hoverReady }" @load="hoverReady = true" />
      <p class="absolute top-2.5 left-2.5 flex flex-col items-start gap-1 text-sm font-semibold">
        <span v-if="product.stock === 0" class="rounded-md bg-ink px-2 py-0.5 text-white">Sold out</span>
        <span v-else-if="percent" class="rounded-md bg-foam px-2 py-0.5">{{ percent }}% off</span>
      </p>
      <SaveButton :product="product" class="absolute top-1.5 right-1.5 z-10 size-10! bg-white/75!" />
      <button v-if="product.stock" class="btn btn-main btn-sm absolute inset-x-2.5 bottom-2.5 z-10 hidden translate-y-2 opacity-0 transition-all group-focus-within:translate-y-0 group-focus-within:opacity-100 can-hover:inline-flex can-hover:group-hover:translate-y-0 can-hover:group-hover:opacity-100" :aria-label="`Add ${product.name} to your bag`" :disabled="adding" @click="add">Add to bag</button>
    </div>
    <div class="mt-3 flex flex-1 flex-col">
      <h3 class="line-clamp-2 font-sans text-base leading-snug font-medium tracking-normal">
        <RouterLink :to="{ name: 'product', params: { slug: product.slug }, query: picked ? { color: picked } : {} }" class="after:absolute after:inset-0 after:content-['']">{{ product.name }}</RouterLink>
      </h3>
      <PriceTag class="mt-1" :price="product.min_price_cents" :before="product.compare_at_cents" :from="product.min_price_cents !== product.max_price_cents" />
      <p v-if="product.rating" class="mt-1 flex items-center gap-1.5 text-sm text-ink-soft"><StarRating :rating="product.rating" />{{ product.rating.toFixed(1) }} ({{ product.reviews_count }})</p>
      <div v-if="product.colors.length > 1" class="relative z-10 mt-auto -ml-1.5 flex flex-wrap items-center pt-1.5">
        <button v-for="c in product.colors.slice(0, 5)" :key="c.name" class="grid size-8 place-items-center rounded-full" :aria-label="`Show in ${c.name}`" :aria-pressed="c.name === color" @click="picked = c.name">
          <span class="size-4 rounded-full ring-offset-2" :class="c.name === color ? 'ring-[1.5px] ring-ink' : 'ring-1 ring-ink/25'" :style="{ backgroundColor: c.hex }" />
        </button>
        <span v-if="product.colors.length > 5" class="pl-1 text-sm text-ink-soft">+{{ product.colors.length - 5 }}</span>
      </div>
    </div>
    <QuickAdd v-if="choosing" :product="choosing" :color="color" @close="choosing = null" />
  </article>
</template>
