<script setup lang="ts">
import { RouterLink } from 'vue-router'
import type { TicketSummary } from '@/api/types'
import { usePanelList } from '@/composables/usePanelList'
import { topicLabel } from '@/config/help'
import { dateTime } from '@/utils/format'
import PanelHeader from '@/components/panel/PanelHeader.vue'
import PanelTable from '@/components/panel/PanelTable.vue'
import StatusTag from '@/components/ui/StatusTag.vue'

const { data, problem, loading, reload, search, filter, goTo } = usePanelList<TicketSummary & { name: string; email: string }>('/admin/support/tickets')
const status = filter('status')
</script>

<template>
  <PanelHeader title="Support">
    <input v-model="search" type="search" class="input w-64!" placeholder="Subject, person or number" aria-label="Search conversations" />
    <select v-model="status" class="input w-auto!" aria-label="Status"><option value="">Any status</option><option value="open">Waiting for us</option><option value="answered">Answered</option><option value="closed">Closed</option></select>
  </PanelHeader>
  <PanelTable :list="data" :loading="loading" :problem="problem" empty="No conversations match." :columns="['Subject', 'Person', 'About', 'Last message', 'Status']" @retry="reload" @go="goTo">
    <template #row="{ item: t }">
      <tr>
        <td class="min-w-64"><RouterLink class="font-semibold hover:text-lagoon" :to="{ name: 'panel-ticket', params: { number: t.number } }">{{ t.subject }}</RouterLink><p class="text-ink-soft">{{ t.number }}</p></td>
        <td><p>{{ t.name }}</p><p class="text-ink-soft">{{ t.email }}</p></td>
        <td class="whitespace-nowrap">{{ topicLabel(t.topic) }}</td>
        <td class="whitespace-nowrap">{{ dateTime(t.updated_at) }}</td>
        <td><StatusTag :status="t.status" /></td>
      </tr>
    </template>
  </PanelTable>
</template>
