<script setup lang="ts">
import { onMounted, useTemplateRef, watch } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import { useCartStore } from '@/stores/cart'
import { money } from '@/utils/format'
import IconGlyph from '@/components/ui/IconGlyph.vue'
import QuantityStepper from '@/components/product/QuantityStepper.vue'
import ProductThumb from '@/components/product/ProductThumb.vue'

const cart = useCartStore()
const route = useRoute()
const dialog = useTemplateRef<HTMLDialogElement>('dialog')

onMounted(() => cart.refresh())
watch(() => cart.isOpen, (open) => {
  if (open) {
    dialog.value?.showModal()
    void cart.refresh()
  } else dialog.value?.close()
})
watch(() => route.fullPath, () => (cart.isOpen = false))
</script>

<template>
  <dialog ref="dialog" class="m-0 ml-auto h-dvh max-h-none w-[min(28rem,100vw)] max-w-none bg-white backdrop:bg-wine/40 open:flex open:flex-col" aria-label="Your bag" @close="cart.isOpen = false" @click.self="cart.isOpen = false">
    <header class="flex items-center justify-between px-6 pt-6 pb-4">
      <h2 class="text-2xl">Your bag</h2>
      <button class="-m-2 p-2 hover:text-cobalt" aria-label="Close bag" @click="cart.isOpen = false"><IconGlyph name="close" /></button>
    </header>

    <div v-if="!cart.items.length" class="grid flex-1 content-center justify-items-center gap-5 px-6 text-center">
      <p class="text-lg">Nothing in here yet.</p>
      <RouterLink class="btn btn-main" :to="{ name: 'shop' }">Browse the shop</RouterLink>
    </div>

    <template v-else>
      <ul class="flex-1 divide-y divide-line overflow-y-auto px-6">
        <li v-for="item in cart.items" :key="item.variantId" class="grid grid-cols-[5.5rem_minmax(0,1fr)] gap-4 py-5">
          <RouterLink :to="{ name: 'product', params: { slug: item.slug } }" class="overflow-hidden rounded-fin-sm bg-mist" tabindex="-1" aria-hidden="true">
            <ProductThumb :model-key="item.modelKey" :color="item.color" :image="item.image" :name="item.name" />
          </RouterLink>
          <div class="min-w-0">
            <div class="flex justify-between gap-3">
              <RouterLink :to="{ name: 'product', params: { slug: item.slug } }" class="font-semibold hover:text-cobalt">{{ item.name }}</RouterLink>
              <span class="font-semibold tabular-nums">{{ cart.lineOf(item.variantId) ? money(cart.lineOf(item.variantId)!.total_cents) : '' }}</span>
            </div>
            <p class="text-[15px] text-wine-soft">{{ item.label }}</p>
            <p v-if="cart.lineOf(item.variantId)?.problem" class="mt-1 text-[15px] font-semibold text-danger">{{ cart.lineOf(item.variantId)?.problem }}</p>
            <div class="mt-2 flex items-center justify-between">
              <QuantityStepper :model-value="item.quantity" :max="cart.lineOf(item.variantId)?.available ?? 99" :name="item.name" @update:model-value="cart.setQuantity(item.variantId, $event)" />
              <button class="-mr-2 p-2 text-wine-soft hover:text-danger" :aria-label="`Remove ${item.name}`" @click="cart.remove(item.variantId)"><IconGlyph name="trash" class="size-5!" /></button>
            </div>
          </div>
        </li>
      </ul>

      <footer class="border-t border-line bg-mist px-6 py-5">
        <p v-if="cart.problem" class="mb-3 font-semibold text-danger" role="alert">{{ cart.problem }}</p>
        <template v-if="cart.quote">
          <p v-if="cart.quote.shipping_cents" class="mb-3 text-[15px]">Add {{ money(cart.quote.free_shipping_from_cents - cart.quote.subtotal_cents) }} more for free shipping.</p>
          <dl class="mb-4 grid grid-cols-2 gap-y-1">
            <dt>Shipping</dt>
            <dd class="text-right tabular-nums">{{ cart.quote.shipping_cents ? money(cart.quote.shipping_cents) : 'Free' }}</dd>
            <dt class="text-lg font-semibold">Total</dt>
            <dd class="text-right text-lg font-semibold tabular-nums">{{ money(cart.quote.total_cents) }}</dd>
          </dl>
        </template>
        <RouterLink v-if="cart.quote?.can_checkout" class="btn btn-lemon w-full" to="/checkout">Check out</RouterLink>
        <button v-else class="btn btn-lemon w-full" disabled>Check out</button>
      </footer>
    </template>
  </dialog>
</template>
