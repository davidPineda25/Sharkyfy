<script setup lang="ts">
import { ref, watch } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import { api, getData } from '@/api/client'
import type { Order } from '@/api/types'
import { useAction } from '@/composables/useAction'
import { useResource } from '@/composables/useResource'
import { money } from '@/utils/format'
import CheckoutSteps from '@/components/order/CheckoutSteps.vue'
import OrderLines from '@/components/order/OrderLines.vue'
import OrderTotals from '@/components/order/OrderTotals.vue'
import ProblemNote from '@/components/ui/ProblemNote.vue'
import ResourceState from '@/components/ui/ResourceState.vue'

const props = defineProps<{ number: string }>()
const router = useRouter()
const { data: order, problem, loading, reload } = useResource(() => getData<Order>(`/orders/${props.number}`))
const method = ref('card')
const declined = ref<string | null>(null)
const paying = useAction()

const METHODS = [
  ['card', 'Credit or debit card', 'Visa, Mastercard, American Express'],
  ['pse', 'PSE', 'Straight from your bank account'],
  ['nequi', 'Nequi', 'Approve it from your phone'],
] as const

const goToOrder = (paid?: boolean) =>
  router.replace({ name: 'order', params: { number: props.number }, query: paid ? { paid: 1 } : {} })

// Coming back to a paid order must not show the payment form again.
watch(order, (o) => o && o.status !== 'pending' && !paying.busy.value && goToOrder())

const pay = (simulate: 'approve' | 'decline') => paying.run(async () => {
  declined.value = null
  const { data } = await api.post<{ data: Order }>(`/orders/${props.number}/pay`, { method: method.value, simulate })
  if (data.data.status === 'pending') declined.value = data.data.payments.at(-1)?.failure_reason ?? 'The payment was declined.'
  else await goToOrder(true)
})
</script>

<template>
  <section class="wrap py-10 lg:py-16">
    <CheckoutSteps :current="2" />
    <h1 class="mb-10 text-3xl sm:text-4xl">Payment</h1>
    <ResourceState :loading="loading" :problem="problem" :has-data="!!order" @retry="reload">
      <div v-if="order" class="grid items-start gap-10 lg:grid-cols-[minmax(0,1fr)_26rem]">
        <div>
          <h2 class="mb-5 text-2xl">How do you want to pay?</h2>
          <div class="grid gap-3">
            <label v-for="[value, label, hint] in METHODS" :key="value" class="flex cursor-pointer items-center gap-4 rounded-xl border-2 p-5" :class="method === value ? 'border-ink bg-mist' : 'border-line hover:border-ink/40'">
              <input v-model="method" type="radio" name="method" :value="value" class="size-5 accent-lagoon" />
              <span><span class="block font-semibold">{{ label }}</span><span class="text-[15px] text-ink-soft">{{ hint }}</span></span>
            </label>
          </div>
          <div class="mt-6 rounded-xl border-2 border-dashed border-ink/30 p-5">
            <p class="font-semibold">Test mode: no real money moves.</p>
            <p class="mt-1 text-[15px]">A payment provider is not connected yet, so you choose the result. Never enter real card details here.</p>
          </div>
          <p v-if="declined" class="mt-6 rounded-xl bg-ink px-4 py-3 font-semibold text-white" role="alert">{{ declined }} Your order is saved, so you can try again.</p>
          <ProblemNote class="mt-6" :problem="paying.problem.value" />
          <div class="mt-6 flex flex-wrap gap-3">
            <button class="btn btn-main min-h-14 text-lg" :disabled="paying.busy.value" @click="pay('approve')">Pay {{ money(order.total_cents) }}</button>
            <button class="btn btn-line min-h-14" :disabled="paying.busy.value" @click="pay('decline')">Simulate a decline</button>
          </div>
        </div>
        <aside class="rounded-2xl bg-mist p-6 sm:p-8">
          <h2 class="text-xl">Order {{ order.number }}</h2>
          <OrderLines :items="order.items" />
          <OrderTotals class="mt-4" :subtotal="order.subtotal_cents" :discount="order.discount_cents" :coupon="order.coupon_code" :shipping="order.shipping_cents" :total="order.total_cents" />
          <RouterLink class="link mt-6 inline-block" :to="{ name: 'order', params: { number: order.number } }">Pay later</RouterLink>
        </aside>
      </div>
    </ResourceState>
  </section>
</template>
