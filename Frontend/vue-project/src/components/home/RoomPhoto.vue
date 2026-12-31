<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import type { ProductSummary } from '@/api/types'
import PriceTag from '@/components/product/PriceTag.vue'

/** A square photo of a room that fills its box, with a dot on each product that is for sale. */
const props = defineProps<{
  photo: string
  alt: string
  focus: number[]
  spots: { slug: string; x: number; y: number }[]
  products?: ProductSummary[]
  eager?: boolean
}>()

const marked = computed(() => props.spots.flatMap((spot) => {
  const product = props.products?.find((p) => p.slug === spot.slug)
  return product ? [{ ...spot, product }] : []
}))
</script>

<template>
  <div class="room">
    <div class="photo" :style="{ '--x': focus[0]! / 100, '--y': focus[1]! / 100 }">
      <img :src="photo" :alt="alt" width="1400" height="1400" class="size-full" :loading="eager ? 'eager' : 'lazy'" :fetchpriority="eager ? 'high' : undefined" />
      <RouterLink v-for="{ product, x, y } in marked" :key="product.id" :to="{ name: 'product', params: { slug: product.slug } }" class="spot group" :style="{ left: `${x}%`, top: `${y}%` }">
        <span class="dot" />
        <span class="tag" :class="x > 60 ? 'right-1/2' : 'left-1/2'"><span class="block font-semibold">{{ product.name }}</span><PriceTag :price="product.min_price_cents" :before="product.compare_at_cents" :from="product.min_price_cents !== product.max_price_cents" /></span>
      </RouterLink>
    </div>
  </div>
</template>

<style scoped>
@reference '../../styles/main.css';

.room {
  position: absolute;
  inset: 0;
  overflow: hidden;
  container-type: size;
}
/* Same result as object-fit: cover, but the dots stay on their products whatever the crop. */
.photo {
  --side: max(100cqw, 100cqh);

  position: absolute;
  left: calc((100cqw - var(--side)) * var(--x));
  top: calc((100cqh - var(--side)) * var(--y));
  width: var(--side);
  height: var(--side);
}
.spot {
  @apply absolute grid size-11 -translate-1/2 place-items-center rounded-full;
}
.spot:hover,
.spot:focus-visible {
  z-index: 1;
}
.dot {
  @apply size-5 rounded-full border-[5px] border-white bg-lagoon shadow-[0_2px_10px_rgb(4_56_74/0.5)] transition-transform duration-200 group-hover:scale-125 group-focus-visible:scale-125;
}
.tag {
  @apply pointer-events-none absolute top-full w-max max-w-56 rounded-lg bg-white px-4 py-3 text-[15px] leading-snug text-ink opacity-0 shadow-lift transition-opacity duration-200 group-hover:opacity-100 group-focus-visible:opacity-100;
}
</style>
