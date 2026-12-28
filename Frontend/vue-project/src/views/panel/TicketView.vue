<script setup lang="ts">
import { ref } from 'vue'
import { RouterLink } from 'vue-router'
import { api, getData } from '@/api/client'
import type { Ticket } from '@/api/types'
import { useAction } from '@/composables/useAction'
import { useResource } from '@/composables/useResource'
import { topicLabel } from '@/config/help'
import { useToasts } from '@/stores/toasts'
import FormField from '@/components/ui/FormField.vue'
import PanelHeader from '@/components/panel/PanelHeader.vue'
import ProblemNote from '@/components/ui/ProblemNote.vue'
import ResourceState from '@/components/ui/ResourceState.vue'
import StatusTag from '@/components/ui/StatusTag.vue'
import TicketThread from '@/components/support/TicketThread.vue'

type StaffTicket = Ticket & { name: string; email: string }

const props = defineProps<{ number: string }>()
const url = `/admin/support/tickets/${props.number}`
const toasts = useToasts()
const { data: ticket, problem, loading, reload } = useResource(() => getData<StaffTicket>(url))
const message = ref('')
const saving = useAction()

const reply = () => saving.run(async () => {
  ticket.value = (await api.post<{ data: StaffTicket }>(`${url}/messages`, { message: message.value })).data.data
  message.value = ''
  toasts.show(`Answer sent to ${ticket.value.email}.`)
})
const close = () => saving.run(async () => {
  ticket.value = (await api.post<{ data: StaffTicket }>(`${url}/close`)).data.data
  toasts.show('Conversation closed.')
})
</script>

<template>
  <PanelHeader :title="ticket?.subject ?? 'Conversation'">
    <RouterLink class="link" :to="{ name: 'panel-support' }">All conversations</RouterLink>
  </PanelHeader>
  <ResourceState :loading="loading" :problem="problem" :has-data="!!ticket" @retry="reload">
    <div v-if="ticket" class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_20rem]">
      <section class="card p-6">
        <TicketThread :messages="ticket.messages" mine="staff" />
        <form class="mt-8 grid gap-4 border-t border-line pt-6" @submit.prevent="reply">
          <FormField v-model="message" label="Answer" textarea rows="5" maxlength="4000" required hint="The person gets it by email and sees it in their account." :error="saving.problem.value?.fields.message" />
          <ProblemNote :problem="saving.problem.value" />
          <div class="flex flex-wrap gap-3">
            <button class="btn btn-main" :disabled="saving.busy.value">Send answer</button>
            <button v-if="ticket.status !== 'closed'" type="button" class="btn btn-line" :disabled="saving.busy.value" @click="close">Close conversation</button>
          </div>
        </form>
      </section>
      <section class="card grid gap-4 p-6">
        <StatusTag class="justify-self-start" :status="ticket.status" />
        <dl class="grid gap-3">
          <div><dt class="text-sm text-ink-soft">Person</dt><dd class="font-semibold">{{ ticket.name }}</dd><dd class="break-words">{{ ticket.email }}</dd></div>
          <div><dt class="text-sm text-ink-soft">About</dt><dd>{{ topicLabel(ticket.topic) }}</dd></div>
          <div v-if="ticket.order_number"><dt class="text-sm text-ink-soft">Order</dt><dd><RouterLink class="link" :to="{ name: 'panel-order', params: { number: ticket.order_number } }">{{ ticket.order_number }}</RouterLink></dd></div>
          <div><dt class="text-sm text-ink-soft">Reference</dt><dd>{{ ticket.number }}</dd></div>
        </dl>
      </section>
    </div>
  </ResourceState>
</template>
