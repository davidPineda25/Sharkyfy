<script setup lang="ts">
import { ref } from 'vue'
import { RouterLink } from 'vue-router'
import { api, getData } from '@/api/client'
import type { Ticket } from '@/api/types'
import { useAction } from '@/composables/useAction'
import { useResource } from '@/composables/useResource'
import { topicLabel } from '@/config/help'
import AccountShell from '@/components/account/AccountShell.vue'
import FormField from '@/components/ui/FormField.vue'
import ProblemNote from '@/components/ui/ProblemNote.vue'
import ResourceState from '@/components/ui/ResourceState.vue'
import StatusTag from '@/components/ui/StatusTag.vue'
import TicketThread from '@/components/support/TicketThread.vue'

const props = defineProps<{ number: string }>()
const { data: ticket, problem, loading, reload } = useResource(() => getData<Ticket>(`/support/tickets/${props.number}`))
const message = ref('')
const replying = useAction()

async function reply() {
  if (!(await replying.run(() => api.post(`/support/tickets/${props.number}/messages`, { message: message.value })))) return
  message.value = ''
  await reload()
}
</script>

<template>
  <AccountShell :title="ticket?.subject ?? 'Support'">
    <ResourceState :loading="loading" :problem="problem" :has-data="!!ticket" @retry="reload">
      <div v-if="ticket" class="max-w-3xl">
        <p class="-mt-4 mb-8 flex flex-wrap items-center gap-3 text-ink-soft"><StatusTag :status="ticket.status" />{{ ticket.number }}, {{ topicLabel(ticket.topic) }}<RouterLink v-if="ticket.order_number" class="link text-ink" :to="{ name: 'order', params: { number: ticket.order_number } }">Order {{ ticket.order_number }}</RouterLink></p>
        <TicketThread :messages="ticket.messages" mine="shopper" />
        <form v-if="ticket.status !== 'closed'" class="mt-8 grid gap-4" @submit.prevent="reply">
          <FormField v-model="message" label="Your answer" textarea rows="4" maxlength="4000" required :error="replying.problem.value?.fields.message" />
          <ProblemNote :problem="replying.problem.value" />
          <button class="btn btn-main justify-self-start" :disabled="replying.busy.value">Send</button>
        </form>
        <p v-else class="mt-8 rounded-xl bg-mist p-5">This conversation is closed. <RouterLink class="link" :to="{ name: 'support', hash: '#contact' }">Start a new one</RouterLink> if you still need help.</p>
      </div>
    </ResourceState>
  </AccountShell>
</template>
