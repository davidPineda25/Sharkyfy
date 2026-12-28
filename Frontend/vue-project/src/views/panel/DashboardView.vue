<script setup lang="ts">
import { RouterLink } from 'vue-router'
import { getData } from '@/api/client'
import { useResource } from '@/composables/useResource'
import { useAuthStore } from '@/stores/auth'
import { money, plural } from '@/utils/format'
import PanelHeader from '@/components/panel/PanelHeader.vue'
import StarRating from '@/components/ui/StarRating.vue'
import ResourceState from '@/components/ui/ResourceState.vue'
import SalesChart from '@/components/panel/SalesChart.vue'
import StatusTag from '@/components/ui/StatusTag.vue'

interface Summary {
  sales: { date: string; cents: number; orders: number }[]
  revenue_cents: number
  orders: number
  orders_by_status: Record<string, number>
  top_products: { id: number; name: string; units: number }[]
  low_stock: { variant_id: number; name: string; label: string | null; stock: number }[]
  open_tickets: number
  latest_reviews: { id: number; author: string; product: string; rating: number; body: string }[]
}

const auth = useAuthStore()
const { data, problem, loading, reload } = useResource(() => getData<Summary>('/admin/dashboard'))
</script>

<template>
  <PanelHeader title="Last 14 days">
    <RouterLink v-if="data?.open_tickets && auth.can('support.manage')" class="btn btn-foam" :to="{ name: 'panel-support', query: { status: 'open' } }">{{ plural(data.open_tickets, 'message') }} waiting for an answer</RouterLink>
  </PanelHeader>
  <ResourceState :loading="loading" :problem="problem" :has-data="!!data" @retry="reload">
    <div v-if="data" class="grid gap-6 xl:grid-cols-3">
      <section class="card p-6 xl:col-span-2">
        <h2 class="text-lg">Sales</h2>
        <p class="mt-1 mb-6 font-display text-4xl font-semibold">{{ money(data.revenue_cents) }} <span class="font-sans text-base font-normal text-ink-soft">from {{ plural(data.orders, 'paid order') }}</span></p>
        <SalesChart :days="data.sales" />
      </section>
      <section class="card p-6">
        <h2 class="mb-4 text-lg">All orders by status</h2>
        <ul class="grid gap-1">
          <li v-for="(n, status) in data.orders_by_status" :key="status"><RouterLink class="-mx-2 flex items-center justify-between rounded-lg p-2 hover:bg-mist" :to="{ name: 'panel-orders', query: { status } }"><StatusTag :status="String(status)" /><span class="font-semibold tabular-nums">{{ n }}</span></RouterLink></li>
        </ul>
      </section>
      <section class="card p-6">
        <h2 class="mb-4 text-lg">Running low</h2>
        <p v-if="!data.low_stock.length" class="text-ink-soft">Every variant has enough stock.</p>
        <ul class="divide-y divide-line"><li v-for="v in data.low_stock" :key="v.variant_id" class="flex justify-between gap-3 py-2.5"><span>{{ v.name }} <span class="text-ink-soft">{{ v.label }}</span></span><span class="font-semibold whitespace-nowrap" :class="{ 'text-ink': !v.stock }">{{ v.stock ? `${v.stock} left` : 'Sold out' }}</span></li></ul>
        <RouterLink v-if="auth.can('stock.manage')" class="link mt-4 inline-block" :to="{ name: 'panel-inventory', query: { low: 1 } }">Restock</RouterLink>
      </section>
      <section class="card p-6">
        <h2 class="mb-4 text-lg">Most sold</h2>
        <p v-if="!data.top_products.length" class="text-ink-soft">No sales in this period.</p>
        <ol class="grid gap-3"><li v-for="p in data.top_products" :key="p.id"><div class="flex justify-between gap-3"><span>{{ p.name }}</span><span class="font-semibold tabular-nums">{{ p.units }}</span></div><div class="mt-1 h-2 rounded-r bg-lagoon" :style="{ width: `${(p.units / data.top_products[0]!.units) * 100}%` }" /></li></ol>
      </section>
      <section class="card p-6">
        <h2 class="mb-4 text-lg">Latest reviews</h2>
        <p v-if="!data.latest_reviews.length" class="text-ink-soft">No reviews yet.</p>
        <ul class="grid gap-4"><li v-for="r in data.latest_reviews" :key="r.id"><p class="flex flex-wrap items-center gap-2 font-semibold"><StarRating :rating="r.rating" />{{ r.product }}</p><p class="line-clamp-2 text-[15px]">{{ r.body }}</p></li></ul>
      </section>
    </div>
  </ResourceState>
</template>
