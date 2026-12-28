<script setup lang="ts">
import { RouterLink } from 'vue-router'
import type { OrderSummary } from '@/api/types'
import { usePanelList } from '@/composables/usePanelList'
import { capitalize, dateTime, money } from '@/utils/format'
import PanelHeader from '@/components/panel/PanelHeader.vue'
import PanelTable from '@/components/panel/PanelTable.vue'
import StatusTag from '@/components/ui/StatusTag.vue'

type Row = OrderSummary & { customer: { name: string; email: string }; units: number }
const STATUSES = ['paid', 'preparing', 'shipped', 'delivered', 'cancelled', 'refunded']

const { data, problem, loading, reload, search, filter, goTo } = usePanelList<Row>('/admin/orders')
const status = filter('status')
</script>

<template>
  <PanelHeader title="Orders">
    <input v-model="search" type="search" class="input w-64!" placeholder="Number, name or email" aria-label="Search orders" />
    <select v-model="status" class="input w-auto!" aria-label="Status"><option value="">Any status</option><option value="pending">Awaiting payment</option><option v-for="s in STATUSES" :key="s" :value="s">{{ capitalize(s) }}</option></select>
  </PanelHeader>
  <PanelTable :list="data" :loading="loading" :problem="problem" empty="No orders match." :columns="['Order', 'Customer', 'Placed', 'Units', 'Total', 'Status']" @retry="reload" @go="goTo">
    <template #row="{ item: o }">
      <tr>
        <td><RouterLink class="link whitespace-nowrap" :to="{ name: 'panel-order', params: { number: o.number } }">{{ o.number }}</RouterLink></td>
        <td>{{ o.customer.name }}</td>
        <td class="whitespace-nowrap">{{ dateTime(o.placed_at) }}</td>
        <td class="tabular-nums">{{ o.units }}</td>
        <td class="tabular-nums">{{ money(o.total_cents) }}</td>
        <td><StatusTag :status="o.status" /></td>
      </tr>
    </template>
  </PanelTable>
</template>
