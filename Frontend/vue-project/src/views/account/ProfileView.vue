<script setup lang="ts">
import { reactive } from 'vue'
import { api, setToken } from '@/api/client'
import type { User } from '@/api/types'
import { useAction } from '@/composables/useAction'
import { useAuthStore } from '@/stores/auth'
import { useToasts } from '@/stores/toasts'
import AccountShell from '@/components/account/AccountShell.vue'
import FormField from '@/components/ui/FormField.vue'
import ProblemNote from '@/components/ui/ProblemNote.vue'

const auth = useAuthStore()
const toasts = useToasts()
const { name = '', email = '', phone = '', birthday = '' } = auth.user ?? {}
const profile = reactive({ name, email, phone, birthday })
const password = reactive({ current_password: '', password: '' })
const saving = useAction()
const changing = useAction()

async function saveProfile() {
  const body = { ...profile, phone: profile.phone || null, birthday: profile.birthday || null }
  const ok = await saving.run(async () => {
    auth.user = (await api.put<{ data: User }>('/me', body)).data.data
  })
  if (ok) toasts.show('Profile saved.')
}
async function changePassword() {
  const ok = await changing.run(async () => {
    const { data } = await api.put<{ data: { token: string } }>('/me/password', password)
    setToken(data.data.token)
  })
  if (ok) {
    Object.assign(password, { current_password: '', password: '' })
    toasts.show('Password changed. Other devices were logged out.')
  }
}
</script>

<template>
  <AccountShell :title="`Hi, ${auth.user?.name.split(' ')[0] ?? ''}`">
    <div class="grid items-start gap-10 lg:grid-cols-2">
      <form class="grid gap-5" @submit.prevent="saveProfile">
        <h2 class="text-2xl">Your details</h2>
        <FormField v-model="profile.name" label="Name" autocomplete="name" maxlength="120" required :error="saving.problem.value?.fields.name" />
        <FormField v-model="profile.email" label="Email" type="email" autocomplete="email" required :error="saving.problem.value?.fields.email" />
        <div class="grid gap-5 sm:grid-cols-2">
          <FormField v-model="profile.phone" label="Phone (optional)" type="tel" autocomplete="tel" maxlength="30" :error="saving.problem.value?.fields.phone" />
          <FormField v-model="profile.birthday" label="Birthday (optional)" type="date" autocomplete="bday" :error="saving.problem.value?.fields.birthday" />
        </div>
        <ProblemNote :problem="saving.problem.value" />
        <button class="btn btn-main justify-self-start" :disabled="saving.busy.value">Save details</button>
      </form>
      <form class="grid gap-5 rounded-3xl bg-mist p-6 sm:p-8" @submit.prevent="changePassword">
        <h2 class="text-2xl">Change password</h2>
        <FormField v-model="password.current_password" label="Current password" type="password" autocomplete="current-password" required />
        <FormField v-model="password.password" label="New password" type="password" autocomplete="new-password" minlength="8" required hint="At least 8 characters, with letters and numbers." :error="changing.problem.value?.fields.password" />
        <ProblemNote :problem="changing.problem.value" />
        <button class="btn btn-line justify-self-start" :disabled="changing.busy.value">Change password</button>
      </form>
    </div>
  </AccountShell>
</template>
