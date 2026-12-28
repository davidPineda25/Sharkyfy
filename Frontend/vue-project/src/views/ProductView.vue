<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import { getData } from '@/api/client'
import type { Product, Variant } from '@/api/types'
import { useResource } from '@/composables/useResource'
import { useCartStore } from '@/stores/cart'
import { money } from '@/utils/format'
import OptionPicker from '@/components/product/OptionPicker.vue'
import ProductThumb from '@/components/product/ProductThumb.vue'
import ProductViewer from '@/components/product/ProductViewer.vue'
import QuantityStepper from '@/components/product/QuantityStepper.vue'
import RatingFins from '@/components/ui/RatingFins.vue'
import ResourceState from '@/components/ui/ResourceState.vue'
import ReviewSection from '@/components/product/ReviewSection.vue'
import NotFoundView from './NotFoundView.vue'

const props = defineProps<{ slug: string }>()

const route = useRoute()
const cart = useCartStore()
const { data: product, problem, loading, reload } = useResource(() => getData<Product>(`/products/${props.slug}`))
const variant = ref<Variant>()
const quantity = ref(1)
const has3d = ref(true)
/** Index in the photo strip, or null while the 3D view is showing. */
const photo = ref<number | null>(null)

watch(product, (p) => {
  if (!p) return
  document.title = `${p.name} | Sharkyfy`
  variant.value =
    p.variants.find((v) => v.id === variant.value?.id) ??
    p.variants.find((v) => v.color_name === route.query.color) ??
    p.variants.find((v) => v.stock > 0) ??
    p.variants[0]
  if (!p.model_key) photo.value = 0
})
watch(variant, (v) => (quantity.value = Math.max(1, Math.min(quantity.value, v?.stock ?? 1))))

const field = computed(() => product.value?.categories[0]?.color_hex ?? '#f6f1f3')
const image = computed(() => (photo.value === null ? undefined : product.value?.images[photo.value]))
</script>

<template>
  <NotFoundView v-if="problem?.status === 404" />
  <ResourceState v-else :loading="loading" :problem="problem" :has-data="!!product" @retry="reload">
    <template v-if="product && variant">
      <section class="grid lg:min-h-[calc(100svh-4.5rem)] lg:grid-cols-[minmax(0,7fr)_minmax(0,5fr)]">
        <div class="relative h-[62svh] min-h-96 overflow-hidden lg:sticky lg:top-18 lg:h-[calc(100svh-4.5rem)]" :style="{ backgroundColor: field }">
          <img v-if="image" :src="image.url" :alt="image.alt ?? product.name" class="h-full w-full object-contain p-6" />
          <ProductViewer v-else-if="product.model_key && has3d" class="h-full" :model-key="product.model_key" :color="variant.color_hex ?? '#f0788c'" :name="product.name" @unavailable="has3d = false" />
          <ProductThumb v-else :model-key="null" :image="product.image" :name="product.name" />
          <div v-if="product.images.length" class="absolute top-4 left-4 flex flex-col gap-2">
            <button v-if="product.model_key" class="grid size-16 place-items-center rounded-lg border-2 bg-white/80 font-semibold" :class="photo === null ? 'border-wine' : 'border-transparent'" @click="photo = null">3D</button>
            <button v-for="(img, i) in product.images" :key="img.id" class="size-16 overflow-hidden rounded-lg border-2 bg-white" :class="photo === i ? 'border-wine' : 'border-transparent'" :aria-label="`Photo ${i + 1}`" @click="photo = i"><img :src="img.url" alt="" class="h-full w-full object-cover" /></button>
          </div>
        </div>

        <div class="flex flex-col justify-center px-4 py-10 sm:px-10 lg:px-14 lg:py-16">
          <nav class="mb-6 flex flex-wrap gap-x-4 gap-y-1 text-[15px]" aria-label="Categories of this product">
            <RouterLink v-for="c in product.categories" :key="c.id" class="link" :to="{ name: 'shop', query: { category: c.slug } }">{{ c.name }}</RouterLink>
          </nav>
          <h1 class="text-4xl sm:text-5xl xl:text-6xl">{{ product.name }}</h1>
          <p class="mt-3 text-lg text-wine-soft">{{ product.tagline }}</p>
          <a v-if="product.rating" href="#reviews" class="mt-4 flex items-center gap-2 text-[15px] font-semibold hover:text-cobalt"><RatingFins :rating="product.rating" />{{ product.rating }} ({{ product.reviews_count }})</a>
          <p class="mt-6 font-display text-3xl font-extrabold tabular-nums">{{ money(variant.price_cents) }}</p>
          <p class="mt-1 text-[15px] text-wine-soft">Taxes included. Shipping is calculated in your bag.</p>

          <OptionPicker v-model="variant" class="mt-8" :variants="product.variants" />

          <div class="mt-8 flex flex-wrap items-center gap-4">
            <QuantityStepper v-if="variant.stock > 0" v-model="quantity" :max="variant.stock" :name="product.name" />
            <button class="btn btn-lemon min-h-14 flex-1 text-lg" :disabled="variant.stock === 0" @click="cart.add(product, variant, quantity)">{{ variant.stock ? 'Add to bag' : 'Sold out in this option' }}</button>
          </div>
          <p v-if="variant.stock > 0 && variant.stock <= 5" class="mt-3 font-semibold">Only {{ variant.stock }} left in this option.</p>

          <div class="mt-10 max-w-[60ch] border-t border-line pt-8 leading-relaxed whitespace-pre-line">{{ product.description }}</div>
        </div>
      </section>
      <div id="reviews" class="wrap py-20"><ReviewSection :slug="slug" @changed="reload" /></div>
    </template>
  </ResourceState>
</template>
