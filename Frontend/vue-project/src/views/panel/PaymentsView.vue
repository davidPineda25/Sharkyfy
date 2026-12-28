<script setup lang="ts">
import { RouterLink } from 'vue-router'
import type { Payment } from '@/api/types'
import { usePanelList } from '@/composables/usePanelList'
import { capitalize, dateTime, money, paymentMethod } from '@/utils/format'
import PanelHeader from '@/components/panel/PanelHeader.vue'
import PanelTable from '@/components/panel/PanelTable.vue'
import StatusTag from '@/components/ui/StatusTag.vue'

type Row = Payment & { id: number; provider: string; order_number: string; customer: string }

const { data, problem, loading, reload, search, filter, goTo } = usePanelList<Row>('/admin/payments')
const status = filter('status')
</script>

<template>
  <PanelHeader title="Payments">
    <input v-model="search" type="search" class="input w-56!" placeholder="Reference" aria-label="Search payments by reference" />
    <select v-model="status" class="input w-auto!" aria-label="Status"><option value="">Any status</option><option v-for="s in ['approved', 'declined', 'pending', 'refunded']" :key="s" :value="s">{{ capitalize(s) }}</option></select>
  </PanelHeader>
  <PanelTable :list="data" :loading="loading" :problem="problem" empty="No payments match." :columns="['Order', 'Customer', 'Method', 'Provider', 'Date', 'Amount', 'Status']" @retry="reload" @go="goTo">
    <template #row="{ item: p }">
      <tr>
        <td><RouterLink class="link whitespace-nowrap" :to="{ name: 'panel-order', params: { number: p.order_number } }">{{ p.order_number }}</RouterLink></td>
        <td>{{ p.customer }}</td>
        <td>{{ paymentMethod(p.method) }}</td>
        <td>{{ capitalize(p.provider) }}</td>
        <td class="whitespace-nowrap">{{ dateTime(p.created_at) }}</td>
        <td class="tabular-nums">{{ money(p.amount_cents) }}</td>
        <td><StatusTag :status="p.status" /></td>
      </tr>
    </template>
  </PanelTable>
</template>
