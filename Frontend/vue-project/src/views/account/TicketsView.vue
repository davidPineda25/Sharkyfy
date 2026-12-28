<script setup lang="ts">
import { ref } from 'vue'
import { RouterLink } from 'vue-router'
import { getPage } from '@/api/client'
import type { TicketSummary } from '@/api/types'
import { useResource } from '@/composables/useResource'
import { topicLabel } from '@/config/help'
import { date } from '@/utils/format'
import AccountShell from '@/components/account/AccountShell.vue'
import PageNav from '@/components/ui/PageNav.vue'
import ResourceState from '@/components/ui/ResourceState.vue'
import StatusTag from '@/components/ui/StatusTag.vue'

const page = ref(1)
const { data, problem, loading, reload } = useResource(() => getPage<TicketSummary>('/support/tickets', { page: page.value }), [page])
const contact = { name: 'support', hash: '#contact' }
</script>

<template>
  <AccountShell title="Support messages">
    <ResourceState :loading="loading" :problem="problem" :has-data="!!data" :empty="!data?.data.length" @retry="reload">
      <template #empty><p class="text-lg">You have not written to us yet.</p><RouterLink class="btn btn-main" :to="contact">Write to us</RouterLink></template>
      <ul class="divide-y divide-line border-y border-line">
        <li v-for="t in data?.data" :key="t.number">
          <RouterLink :to="{ name: 'ticket', params: { number: t.number } }" class="flex flex-wrap items-center gap-x-6 gap-y-2 py-5 hover:text-lagoon">
            <span class="min-w-56 flex-1"><span class="block font-semibold">{{ t.subject }}</span><span class="text-[15px] text-ink-soft">{{ topicLabel(t.topic) }}, {{ t.number }}, {{ date(t.updated_at) }}</span></span>
            <StatusTag :status="t.status" />
          </RouterLink>
        </li>
      </ul>
      <PageNav :page="data?.meta.page ?? 1" :last-page="data?.meta.last_page ?? 1" @go="page = $event" />
      <RouterLink class="btn btn-line mt-8" :to="contact">New message</RouterLink>
    </ResourceState>
  </AccountShell>
</template>
