<script setup lang="ts">
import { RouterLink, useRoute } from 'vue-router'
import { api, getData } from '@/api/client'
import type { Order } from '@/api/types'
import { useAction } from '@/composables/useAction'
import { useResource } from '@/composables/useResource'
import AccountShell from '@/components/account/AccountShell.vue'
import AddressLines from '@/components/account/AddressLines.vue'
import OrderLines from '@/components/order/OrderLines.vue'
import OrderTimeline from '@/components/order/OrderTimeline.vue'
import OrderTotals from '@/components/order/OrderTotals.vue'
import ProblemNote from '@/components/ui/ProblemNote.vue'
import ResourceState from '@/components/ui/ResourceState.vue'

const props = defineProps<{ number: string }>()
const route = useRoute()
const { data: order, problem, loading, reload } = useResource(() => getData<Order>(`/orders/${props.number}`))
const cancelling = useAction()

const cancel = () => cancelling.run(async () => {
  order.value = (await api.post<{ data: Order }>(`/orders/${props.number}/cancel`)).data.data
})
</script>

<template>
  <AccountShell :title="route.query.paid ? 'Thank you for your order' : `Order ${number}`">
    <ResourceState :loading="loading" :problem="problem" :has-data="!!order" @retry="reload">
      <div v-if="order" class="grid items-start gap-10 lg:grid-cols-[minmax(0,1fr)_24rem]">
        <div>
          <div v-if="route.query.paid" class="mb-8 rounded-2xl bg-foam p-6 sm:p-8">
            <p class="text-lg font-semibold">We received your payment for order {{ order.number }}.</p>
            <p class="mt-1">A confirmation is on its way to {{ order.customer.email }}. This page shows every step until it reaches you.</p>
          </div>
          <div v-if="order.status === 'pending'" class="mb-8 flex flex-wrap items-center gap-4 rounded-2xl bg-tide/30 p-6">
            <p class="min-w-52 flex-1 font-semibold">This order is waiting for your payment. Its products are set aside for a limited time.</p>
            <RouterLink class="btn btn-main" :to="{ name: 'pay', params: { number: order.number } }">Pay now</RouterLink>
            <button class="link" :disabled="cancelling.busy.value" @click="cancel">Cancel order</button>
            <ProblemNote class="w-full" :problem="cancelling.problem.value" />
          </div>
          <h2 class="mb-2 text-2xl">Products</h2>
          <OrderLines :items="order.items" />
          <OrderTotals class="mt-6 sm:ml-auto sm:w-80" :subtotal="order.subtotal_cents" :discount="order.discount_cents" :coupon="order.coupon_code" :shipping="order.shipping_cents" :total="order.total_cents" />
        </div>
        <aside class="grid gap-8 rounded-2xl bg-mist p-6 sm:p-8">
          <section><h2 class="mb-5 text-xl">Progress</h2><OrderTimeline :order="order" /></section>
          <section><h2 class="mb-3 text-xl">Shipping to</h2><AddressLines :address="order.shipping_address" /></section>
          <section v-if="order.notes"><h2 class="mb-3 text-xl">Your note</h2><p>{{ order.notes }}</p></section>
          <RouterLink class="btn btn-line" :to="{ name: 'support', query: { topic: 'order', order: order.number }, hash: '#contact' }">Get help with this order</RouterLink>
        </aside>
      </div>
    </ResourceState>
  </AccountShell>
</template>
