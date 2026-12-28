<script setup lang="ts">
import { computed, ref } from 'vue'
import { api, getData } from '@/api/client'
import type { Order } from '@/api/types'
import { useAction } from '@/composables/useAction'
import { useResource } from '@/composables/useResource'
import { useAuthStore } from '@/stores/auth'
import { useToasts } from '@/stores/toasts'
import { dateTime, money, paymentMethod } from '@/utils/format'
import AddressLines from '@/components/account/AddressLines.vue'
import OrderLines from '@/components/order/OrderLines.vue'
import OrderTimeline from '@/components/order/OrderTimeline.vue'
import OrderTotals from '@/components/order/OrderTotals.vue'
import PanelHeader from '@/components/panel/PanelHeader.vue'
import ProblemNote from '@/components/ui/ProblemNote.vue'
import ResourceState from '@/components/ui/ResourceState.vue'
import StatusTag from '@/components/ui/StatusTag.vue'

const props = defineProps<{ number: string }>()
const auth = useAuthStore()
const toasts = useToasts()
const { data: order, problem, loading, reload } = useResource(() => getData<Order>(`/admin/orders/${props.number}`))
const acting = useAction()
const confirmingRefund = ref(false)

const canRefund = computed(() => auth.can('payments.refund') && ['paid', 'preparing', 'delivered'].includes(order.value?.status ?? ''))
const canCancel = computed(() => auth.can('orders.manage') && order.value?.status === 'pending')

async function act(work: () => Promise<{ data: { data: Order } }>, message: string) {
  const ok = await acting.run(async () => {
    order.value = (await work()).data.data
  })
  if (ok) toasts.show(message)
  confirmingRefund.value = false
}
const advance = (status: string) => act(() => api.put(`/admin/orders/${props.number}/status`, { status }), `Order marked as ${status}.`)
const cancel = () => act(() => api.post(`/admin/orders/${props.number}/cancel`), 'Order cancelled. Its units are back in stock.')
const refund = () => (confirmingRefund.value ? act(() => api.post(`/admin/orders/${props.number}/refund`), 'Payment refunded.') : (confirmingRefund.value = true))
</script>

<template>
  <PanelHeader :title="number"><StatusTag v-if="order" :status="order.status" /></PanelHeader>
  <ResourceState :loading="loading" :problem="problem" :has-data="!!order" @retry="reload">
    <div v-if="order" class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_22rem]">
      <div class="grid gap-6">
        <section class="card p-6"><h2 class="text-lg">Products</h2><OrderLines :items="order.items" /><OrderTotals class="mt-4 sm:ml-auto sm:w-80" :subtotal="order.subtotal_cents" :discount="order.discount_cents" :coupon="order.coupon_code" :shipping="order.shipping_cents" :total="order.total_cents" /></section>
        <section class="card p-6">
          <h2 class="mb-3 text-lg">Payment attempts</h2>
          <p v-if="!order.payments.length" class="text-ink-soft">None yet.</p>
          <ul class="divide-y divide-line"><li v-for="p in order.payments" :key="p.reference" class="flex flex-wrap items-center justify-between gap-3 py-3"><span>{{ paymentMethod(p.method) }}, {{ dateTime(p.created_at) }}<span class="block text-sm text-ink-soft">{{ p.failure_reason ?? p.reference }}</span></span><span class="flex items-center gap-3 tabular-nums">{{ money(p.amount_cents) }}<StatusTag :status="p.status" /></span></li></ul>
        </section>
      </div>
      <div class="grid gap-6">
        <section v-if="auth.can('orders.manage') || canRefund" class="card grid gap-3 p-6">
          <h2 class="text-lg">Next step</h2>
          <button v-for="s in auth.can('orders.manage') ? order.next_statuses : []" :key="s" class="btn btn-main" :disabled="acting.busy.value" @click="advance(s)">Mark as {{ s }}</button>
          <button v-if="canCancel" class="btn btn-line" :disabled="acting.busy.value" @click="cancel">Cancel order</button>
          <button v-if="canRefund" class="btn btn-line" :disabled="acting.busy.value" @click="refund">{{ confirmingRefund ? `Confirm refund of ${money(order.total_cents)}` : 'Refund payment' }}</button>
          <p v-if="!order.next_statuses.length && !canCancel && !canRefund" class="text-ink-soft">Nothing left to do here.</p>
          <ProblemNote :problem="acting.problem.value" />
        </section>
        <section class="card p-6"><h2 class="mb-3 text-lg">Customer</h2><p class="font-semibold">{{ order.customer.name }}</p><p class="mb-4 break-words text-ink-soft">{{ order.customer.email }}</p><AddressLines :address="order.shipping_address" /><p v-if="order.notes" class="mt-4 rounded-lg bg-mist p-3">{{ order.notes }}</p></section>
        <section class="card p-6"><h2 class="mb-4 text-lg">History</h2><OrderTimeline :order="order" /></section>
      </div>
    </div>
  </ResourceState>
</template>
