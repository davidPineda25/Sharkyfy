<script setup lang="ts">
import { onMounted, watch } from 'vue'
import { RouterLink } from 'vue-router'
import { useCartStore } from '@/stores/cart'
import { money, plural } from '@/utils/format'
import IconGlyph from '@/components/ui/IconGlyph.vue'
import QuantityStepper from '@/components/product/QuantityStepper.vue'
import CouponField from './CouponField.vue'
import ProductPhoto from '@/components/product/ProductPhoto.vue'
import SideSheet from '@/components/ui/SideSheet.vue'

const cart = useCartStore()

onMounted(() => cart.refresh())
watch(() => cart.isOpen, (open) => open && cart.refresh())
</script>

<template>
  <SideSheet v-model="cart.isOpen" side="right" label="Your bag">
    <header class="flex items-center justify-between px-6 pt-6 pb-4">
      <h2 class="text-2xl">Your bag<span v-if="cart.count" class="ml-2 font-sans text-base font-normal tracking-normal text-ink-soft">{{ plural(cart.count, 'item') }}</span></h2>
      <button class="-m-2 p-2 hover:text-lagoon" aria-label="Close bag" @click="cart.isOpen = false"><IconGlyph name="close" /></button>
    </header>

    <div v-if="!cart.items.length" class="grid flex-1 content-center justify-items-center gap-5 px-6 text-center">
      <p class="text-lg">Your bag is empty.</p>
      <RouterLink class="btn btn-main" :to="{ name: 'shop' }">Browse the shop</RouterLink>
    </div>

    <template v-else>
      <ul class="flex-1 divide-y divide-line overflow-y-auto px-6">
        <li v-for="item in cart.items" :key="item.variantId" class="grid grid-cols-[5.5rem_minmax(0,1fr)] gap-4 py-5">
          <RouterLink :to="{ name: 'product', params: { slug: item.slug } }" class="tile self-start p-1.5" tabindex="-1" aria-hidden="true">
            <ProductPhoto :src="item.image" />
          </RouterLink>
          <div class="min-w-0">
            <div class="flex justify-between gap-3">
              <RouterLink :to="{ name: 'product', params: { slug: item.slug } }" class="font-semibold hover:text-lagoon">{{ item.name }}</RouterLink>
              <span class="font-semibold tabular-nums">{{ cart.lineOf(item.variantId) ? money(cart.lineOf(item.variantId)!.total_cents) : '' }}</span>
            </div>
            <p class="text-[15px] text-ink-soft">{{ item.label }}</p>
            <p v-if="cart.lineOf(item.variantId)?.problem" class="mt-1 text-[15px] font-semibold text-ink">{{ cart.lineOf(item.variantId)?.problem }}</p>
            <div class="mt-2 flex items-center justify-between">
              <QuantityStepper :model-value="item.quantity" :max="cart.lineOf(item.variantId)?.available ?? 99" :name="item.name" @update:model-value="cart.setQuantity(item.variantId, $event)" />
              <button class="-mr-2 p-2 text-ink-soft hover:text-lagoon" :aria-label="`Remove ${item.name}`" @click="cart.remove(item.variantId)"><IconGlyph name="trash" class="size-5!" /></button>
            </div>
          </div>
        </li>
      </ul>

      <footer class="border-t border-line bg-mist px-6 py-5">
        <p v-if="cart.problem" class="mb-3 font-semibold text-ink" role="alert">{{ cart.problem }}</p>
        <template v-if="cart.quote">
          <div class="mb-4">
            <p class="mb-2 flex items-center gap-2 text-[15px] font-semibold"><IconGlyph name="truck" class="size-5! text-lagoon" />{{ cart.quote.shipping_cents ? `Add ${money(cart.quote.free_shipping_from_cents - cart.quote.subtotal_cents)} more for free shipping.` : 'Your shipping is free.' }}</p>
            <div class="h-2 overflow-hidden rounded-full bg-line"><div class="h-full rounded-full bg-reef transition-[width] duration-500" :style="{ width: `${Math.min(100, (cart.quote.subtotal_cents / (cart.quote.free_shipping_from_cents || 1)) * 100)}%` }" /></div>
          </div>
          <CouponField class="mb-4" />
          <dl class="mb-4 grid grid-cols-2 gap-y-1">
            <template v-if="cart.quote.discount_cents"><dt>Discount</dt><dd class="text-right tabular-nums">−{{ money(cart.quote.discount_cents) }}</dd></template>
            <dt>Shipping</dt>
            <dd class="text-right tabular-nums">{{ cart.quote.shipping_cents ? money(cart.quote.shipping_cents) : 'Free' }}</dd>
            <dt class="text-lg font-semibold">Total</dt>
            <dd class="text-right text-lg font-semibold tabular-nums">{{ money(cart.quote.total_cents) }}</dd>
          </dl>
        </template>
        <RouterLink v-if="cart.quote?.can_checkout" class="btn btn-main w-full" to="/checkout">Check out</RouterLink>
        <button v-else class="btn btn-main w-full" disabled>Check out</button>
      </footer>
    </template>
  </SideSheet>
</template>
