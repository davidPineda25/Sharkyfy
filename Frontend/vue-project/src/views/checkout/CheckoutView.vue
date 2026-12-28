<script setup lang="ts">
import { ref, watch } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import { api, getData } from '@/api/client'
import type { Address, Order } from '@/api/types'
import { useAction } from '@/composables/useAction'
import { useResource } from '@/composables/useResource'
import { useCartStore } from '@/stores/cart'
import { money } from '@/utils/format'
import AddressForm from '@/components/account/AddressForm.vue'
import AddressLines from '@/components/account/AddressLines.vue'
import CheckoutSteps from '@/components/order/CheckoutSteps.vue'
import FormField from '@/components/ui/FormField.vue'
import OrderTotals from '@/components/order/OrderTotals.vue'
import ProblemNote from '@/components/ui/ProblemNote.vue'
import CouponField from '@/components/cart/CouponField.vue'
import ProductPhoto from '@/components/product/ProductPhoto.vue'
import ResourceState from '@/components/ui/ResourceState.vue'

const cart = useCartStore()
const router = useRouter()
const { data: addresses, problem, loading, reload } = useResource(() => getData<Address[]>('/addresses'))
const addressId = ref<number>()
const adding = ref(false)
const notes = ref('')
const placing = useAction()

watch(addresses, (list) => {
  addressId.value ??= list?.[0]?.id
  adding.value = !list?.length
})

async function addressSaved(address: Address) {
  addressId.value = address.id
  await reload()
}
async function placeOrder() {
  const ok = await placing.run(async () => {
    const { data } = await api.post<{ data: Order }>('/orders', {
      address_id: addressId.value, items: cart.payload, coupon: cart.coupon || undefined, notes: notes.value.trim() || null,
    })
    await router.replace({ name: 'pay', params: { number: data.data.number } })
    cart.clear()
  })
  // Shows what changed in the catalog since the bag was last checked.
  if (!ok) await cart.refresh()
}
</script>

<template>
  <section class="wrap py-10 lg:py-16">
    <CheckoutSteps :current="1" />
    <h1 class="mb-10 text-3xl sm:text-4xl">Checkout</h1>
    <div v-if="!cart.items.length && !placing.busy.value" class="grid justify-items-start gap-5">
      <p class="text-lg">Your bag is empty.</p>
      <RouterLink class="btn btn-main" to="/shop">Browse the shop</RouterLink>
    </div>
    <div v-else class="grid items-start gap-10 lg:grid-cols-[minmax(0,1fr)_26rem]">
      <div class="grid gap-10">
        <section>
          <h2 class="mb-5 text-2xl">Where should we send it?</h2>
          <ResourceState :loading="loading" :problem="problem" :has-data="!!addresses" @retry="reload">
            <div v-if="!adding" class="grid gap-3">
              <label v-for="a in addresses" :key="a.id" class="flex cursor-pointer gap-4 rounded-xl border-2 p-5" :class="a.id === addressId ? 'border-ink bg-mist' : 'border-line hover:border-ink/40'">
                <input v-model="addressId" type="radio" name="address" :value="a.id" class="mt-1 size-5 shrink-0 accent-lagoon" />
                <span><span class="font-semibold">{{ a.label }}</span><AddressLines :address="a" /></span>
              </label>
              <button class="link justify-self-start py-2" @click="adding = true">Add another address</button>
            </div>
            <div v-else>
              <AddressForm @saved="addressSaved" />
              <button v-if="addresses?.length" class="link mt-5" @click="adding = false">Use a saved address</button>
            </div>
          </ResourceState>
        </section>
        <FormField v-model="notes" label="Note for the delivery (optional)" textarea rows="2" maxlength="500" :error="placing.problem.value?.fields.notes" />
      </div>

      <aside class="rounded-2xl bg-mist p-6 sm:p-8 lg:sticky lg:top-36">
        <h2 class="mb-4 text-xl">Your order</h2>
        <ul class="mb-6 grid gap-3">
          <li v-for="i in cart.items" :key="i.variantId" class="grid grid-cols-[3.5rem_minmax(0,1fr)_auto] items-center gap-3">
            <div class="tile rounded-lg! bg-white! p-1"><ProductPhoto :src="i.image" /></div>
            <div>
              <p class="font-semibold">{{ i.name }} <span class="font-normal">× {{ i.quantity }}</span></p>
              <p class="text-sm text-ink-soft">{{ i.label }}</p>
              <p v-if="cart.lineOf(i.variantId)?.problem" class="text-sm font-semibold text-ink">{{ cart.lineOf(i.variantId)?.problem }}</p>
            </div>
            <span class="tabular-nums">{{ money(cart.lineOf(i.variantId)?.total_cents ?? 0) }}</span>
          </li>
        </ul>
        <CouponField class="mb-5" />
        <OrderTotals v-if="cart.quote" :discount="cart.quote.discount_cents" :coupon="cart.coupon" :subtotal="cart.quote.subtotal_cents" :shipping="cart.quote.shipping_cents" :total="cart.quote.total_cents" />
        <ProblemNote class="mt-5" :problem="placing.problem.value" />
        <button class="btn btn-main mt-6 w-full" :disabled="placing.busy.value || !addressId || adding || !cart.quote?.can_checkout" @click="placeOrder">Continue to payment</button>
        <p v-if="cart.quote && !cart.quote.can_checkout" class="mt-3 text-[15px]">Something in your bag needs a change. <button class="link" @click="cart.isOpen = true">Open your bag</button></p>
      </aside>
    </div>
  </section>
</template>
