<script setup lang="ts">
import { computed, onBeforeUnmount, ref, useTemplateRef, watch } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import { getData } from '@/api/client'
import type { Product, Variant } from '@/api/types'
import { useResource } from '@/composables/useResource'
import { useCartStore } from '@/stores/cart'
import { shopBy } from '@/config/menu'
import { useCatalogStore } from '@/stores/catalog'
import { money, plural } from '@/utils/format'
import { percentOff } from '@/utils/product'
import { recentProducts, rememberProduct } from '@/utils/recent'
import IconGlyph from '@/components/ui/IconGlyph.vue'
import OptionPicker from '@/components/product/OptionPicker.vue'
import PriceTag from '@/components/product/PriceTag.vue'
import ProductGallery from '@/components/product/ProductGallery.vue'
import ProductRail from '@/components/product/ProductRail.vue'
import QuantityStepper from '@/components/product/QuantityStepper.vue'
import ResourceState from '@/components/ui/ResourceState.vue'
import ReviewSection from '@/components/product/ReviewSection.vue'
import SaveButton from '@/components/product/SaveButton.vue'
import StarRating from '@/components/ui/StarRating.vue'
import NotFoundView from './NotFoundView.vue'

const props = defineProps<{ slug: string }>()

const route = useRoute()
const cart = useCartStore()
const catalog = useCatalogStore()
const { data: product, problem, loading, reload } = useResource(() => getData<Product>(`/products/${props.slug}`))
const variant = ref<Variant>()
const quantity = ref(1)
/** Read before this product joins the list. */
const recent = recentProducts().filter((s) => s !== props.slug)

watch(product, (p) => {
  if (!p) return
  rememberProduct(p.slug)
  document.title = `${p.name} | Sharkyfy`
  variant.value =
    p.variants.find((v) => v.id === variant.value?.id) ??
    p.variants.find((v) => v.color_name === route.query.color) ??
    p.variants.find((v) => v.stock > 0) ??
    p.variants[0]
})
watch(variant, (v) => (quantity.value = Math.max(1, Math.min(quantity.value, v?.stock ?? 1))))

const category = computed(() => product.value?.categories[0])
const percent = computed(() => variant.value && percentOff(variant.value.price_cents, variant.value.compare_at_cents))

/** On a phone, the price and the button stay at hand once the main button scrolls away. */
const buyButton = useTemplateRef<HTMLElement>('buyButton')
const buyBar = ref(false)
const watcher = new IntersectionObserver(([entry]) => (buyBar.value = !entry!.isIntersecting && entry!.boundingClientRect.top < 0))
watch(buyButton, (element, previous) => {
  if (previous) watcher.unobserve(previous)
  if (element) watcher.observe(element)
})
onBeforeUnmount(() => watcher.disconnect())
</script>

<template>
  <NotFoundView v-if="problem?.status === 404" />
  <ResourceState v-else :loading="loading" :problem="problem" :has-data="!!product" @retry="reload">
    <template #loading><div class="wrap grid gap-10 py-8 lg:grid-cols-[7fr_5fr] lg:py-16"><div class="bone aspect-square" /><div class="grid content-start gap-5"><div class="bone h-10 w-4/5" /><div class="bone h-6 w-1/2" /><div class="bone h-9 w-1/3" /><div class="bone h-40" /><div class="bone h-14" /></div></div></template>
    <template v-if="product && variant">
      <section class="wrap pb-6 lg:pt-8">
        <nav class="hidden flex-wrap items-center gap-1.5 pb-6 text-sm text-ink-soft lg:flex" aria-label="Breadcrumb">
          <RouterLink class="hover:text-ink" to="/shop">Shop</RouterLink><IconGlyph name="right" class="size-3.5!" />
          <template v-if="category">
            <template v-if="category.department"><RouterLink class="hover:text-ink" :to="shopBy({ department: category.department })">{{ category.department }}</RouterLink><IconGlyph name="right" class="size-3.5!" /></template>
            <RouterLink class="hover:text-ink" :to="shopBy({ category: category.slug })">{{ category.name }}</RouterLink><IconGlyph name="right" class="size-3.5!" />
          </template>
          <span class="text-ink" aria-current="page">{{ product.name }}</span>
        </nav>

        <div class="grid items-start gap-x-14 gap-y-7 lg:grid-cols-[minmax(0,7fr)_minmax(0,5fr)]">
          <ProductGallery class="lg:sticky lg:top-24" :product="product" :color="variant.color_name" />

          <div>
            <div class="flex items-start justify-between gap-4">
              <h1 class="text-2xl sm:text-3xl xl:text-4xl">{{ product.name }}</h1>
              <SaveButton class="shrink-0 border border-line" :product="product" />
            </div>
            <p class="mt-3 text-lg text-ink-soft">{{ product.tagline }}</p>
            <a v-if="product.rating" href="#reviews" class="mt-3 flex items-center gap-2 text-[15px] underline-offset-4 hover:underline"><StarRating class="text-lg" :rating="product.rating" />{{ product.rating.toFixed(1) }} ({{ plural(product.reviews_count, 'review') }})</a>

            <PriceTag class="mt-6 text-3xl" :price="variant.price_cents" :before="variant.compare_at_cents"><span class="self-center rounded-md bg-foam px-2 py-0.5 text-sm font-semibold">{{ percent }}% off</span></PriceTag>
            <p class="mt-1 text-[15px] text-ink-soft">Taxes included.</p>

            <OptionPicker v-model="variant" class="mt-7" :variants="product.variants" :photos="product.colors" />

            <p class="mt-6 flex items-center gap-2 text-[15px] font-medium" role="status">
              <span class="size-2.5 rounded-full" :class="variant.stock ? 'bg-reef' : 'bg-ink/30'" />
              {{ variant.stock > 5 ? 'In stock' : variant.stock ? `Only ${variant.stock} left` : 'Sold out in this option' }}
            </p>
            <div ref="buyButton" class="mt-3 flex flex-wrap items-center gap-3">
              <QuantityStepper v-if="variant.stock > 0" v-model="quantity" class="min-h-14" :max="variant.stock" :name="product.name" />
              <button class="btn btn-main min-h-14 flex-1 text-lg" :disabled="variant.stock === 0" @click="cart.add(product, variant, quantity)">{{ variant.stock ? 'Add to bag' : 'Sold out' }}</button>
            </div>

            <ul class="mt-7 grid gap-3.5 border-y border-line py-6 text-[15px]">
              <li class="flex gap-3"><IconGlyph name="truck" class="size-5.5! text-reef" /><span>Delivery across Colombia<template v-if="catalog.info">, free from {{ money(catalog.info.free_shipping_from_cents) }}</template></span></li>
              <li class="flex gap-3"><IconGlyph name="returns" class="size-5.5! text-reef" /><RouterLink class="underline-offset-4 hover:underline" :to="{ name: 'legal', params: { page: 'returns' } }">How returns work</RouterLink></li>
              <li class="flex gap-3"><IconGlyph name="chat" class="size-5.5! text-reef" /><RouterLink class="underline-offset-4 hover:underline" :to="{ name: 'support', query: { topic: 'product', subject: product.name }, hash: '#contact' }">Ask us about this product</RouterLink></li>
            </ul>

            <details class="fold" open>
              <summary>Description<IconGlyph name="down" class="size-5!" /></summary>
              <p class="max-w-[62ch] pb-6 leading-relaxed whitespace-pre-line">{{ product.description }}</p>
            </details>
            <details v-if="product.details.length" class="fold" open>
              <summary>Details<IconGlyph name="down" class="size-5!" /></summary>
              <dl class="grid grid-cols-[minmax(7rem,2fr)_3fr] gap-x-4 gap-y-2.5 pb-6"><template v-for="d in product.details" :key="d.label"><dt class="text-ink-soft">{{ d.label }}</dt><dd>{{ d.value }}</dd></template></dl>
            </details>
          </div>
        </div>
      </section>

      <div id="reviews" class="wrap py-14 lg:py-20"><ReviewSection :slug="slug" :rating="product.rating" :total="product.reviews_count" @changed="reload" /></div>
      <ProductRail v-if="category" v-reveal :title="`More in ${category.name}`" :query="{ category: category.slug, in_stock: 1, per_page: 10 }" :exclude="slug" />
      <ProductRail v-if="recent.length" v-reveal class="pt-14 lg:pt-20" title="Recently viewed" :query="{ slugs: recent.join(',') }" />

      <Transition name="bar">
        <div v-if="buyBar" class="fixed inset-x-0 bottom-0 z-20 flex items-center gap-4 border-t border-line bg-white px-4 pt-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))] lg:hidden">
          <p class="min-w-0 flex-1 text-[15px]"><span class="block truncate">{{ product.name }}</span><span class="font-semibold">{{ money(variant.price_cents) }}</span></p>
          <button class="btn btn-main" :disabled="variant.stock === 0" @click="cart.add(product, variant, quantity)">{{ variant.stock ? 'Add to bag' : 'Sold out' }}</button>
        </div>
      </Transition>
    </template>
  </ResourceState>
</template>

<style scoped>
@reference '../styles/main.css';

.fold {
  @apply border-b border-line;
}
.fold summary {
  @apply flex list-none items-center justify-between py-4 font-display font-semibold;
}
.fold summary::-webkit-details-marker {
  display: none;
}
.fold summary svg {
  transition: rotate 0.25s ease;
}
.fold[open] summary svg {
  rotate: 180deg;
}
.bar-enter-active,
.bar-leave-active {
  transition: transform 0.3s ease-out;
}
.bar-enter-from,
.bar-leave-to {
  transform: translateY(100%);
}
</style>
