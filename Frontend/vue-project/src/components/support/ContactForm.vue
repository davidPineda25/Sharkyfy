<script setup lang="ts">
import { reactive, ref, watch } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import { api } from '@/api/client'
import { useAction } from '@/composables/useAction'
import { TOPICS } from '@/config/help'
import { useAuthStore } from '@/stores/auth'
import FormField from '@/components/ui/FormField.vue'
import ProblemNote from '@/components/ui/ProblemNote.vue'

const auth = useAuthStore()
const route = useRoute()
const given = (key: string) => (typeof route.query[key] === 'string' ? (route.query[key] as string) : '')

const form = reactive({
  name: '', email: '', topic: TOPICS.some((t) => t.value === given('topic')) ? given('topic') : 'order',
  order_number: given('order'), subject: given('subject'), message: '',
})
watch(() => auth.user, (user) => user && Object.assign(form, { name: user.name, email: user.email }), { immediate: true })

const sent = ref<string | null>(null)
const { busy, problem, run } = useAction()
const send = () => run(async () => {
  const { data } = await api.post<{ data: { number: string } }>('/support/tickets', { ...form, order_number: form.order_number.trim() || null })
  sent.value = data.data.number
  Object.assign(form, { subject: '', message: '', order_number: '' })
})
</script>

<template>
  <div v-if="sent" class="grid content-center justify-items-start gap-4 rounded-2xl bg-white p-6 sm:p-9" role="status">
    <h3 class="text-2xl">We have your message</h3>
    <p class="text-lg">Your reference is <strong>{{ sent }}</strong>. We answer to {{ form.email }}.</p>
    <div class="flex flex-wrap gap-3">
      <RouterLink v-if="auth.user" class="btn btn-main" :to="{ name: 'ticket', params: { number: sent } }">Open the conversation</RouterLink>
      <button class="btn btn-line" @click="sent = null">Send another message</button>
    </div>
  </div>
  <form v-else class="grid gap-5 rounded-2xl bg-white p-6 sm:grid-cols-2 sm:p-9" @submit.prevent="send">
    <FormField v-model="form.name" label="Name" autocomplete="name" maxlength="120" required :error="problem?.fields.name" />
    <FormField v-model="form.email" label="Email" type="email" autocomplete="email" required :error="problem?.fields.email" />
    <FormField v-model="form.topic" label="What is it about?" :options="TOPICS" :error="problem?.fields.topic" />
    <FormField v-model="form.order_number" label="Order number (optional)" placeholder="SHK-…" maxlength="24" :error="problem?.fields.order_number" />
    <FormField v-model="form.subject" class="sm:col-span-2" label="Subject" maxlength="140" required :error="problem?.fields.subject" />
    <FormField v-model="form.message" class="sm:col-span-2" label="Message" textarea rows="5" minlength="10" maxlength="4000" required :error="problem?.fields.message" />
    <ProblemNote class="sm:col-span-2" :problem="problem" />
    <button class="btn btn-main justify-self-start" :disabled="busy">Send message</button>
  </form>
</template>
