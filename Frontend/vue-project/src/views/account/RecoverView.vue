<script setup lang="ts">
import { computed, nextTick, reactive, ref, useTemplateRef } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import { api } from '@/api/client'
import { useAction } from '@/composables/useAction'
import { useAuthStore } from '@/stores/auth'
import { looksLikeEmail, passwordRules } from '@/utils/credentials'
import AuthField from '@/components/account/AuthField.vue'
import AuthStage from '@/components/account/AuthStage.vue'
import PasswordRules from '@/components/account/PasswordRules.vue'
import IconGlyph from '@/components/ui/IconGlyph.vue'
import ProblemNote from '@/components/ui/ProblemNote.vue'

const auth = useAuthStore()
const router = useRouter()
const { busy, problem, run } = useAction()
const stage = useTemplateRef('stage')

const typed: unknown = history.state?.email
const form = reactive({ email: typeof typed === 'string' ? typed : '', code: '', password: '' })
const sent = ref(false)
const again = ref(false)
const secret = ref(false)

/** Codes are often pasted with spaces around or in the middle. */
const code = computed({ get: () => form.code, set: (value) => (form.code = value.replace(/\D/g, '').slice(0, 6)) })
const valid = computed(() => ({
  email: looksLikeEmail(form.email),
  code: form.code.length === 6,
  password: passwordRules(form.password).every((rule) => rule.met),
}))
/** The brand mark comes together as the steps are finished. */
const joined = computed(() => [sent.value, valid.value.code, valid.value.password].filter(Boolean).length / 3)
const pose = computed(() => ({ joined: joined.value, away: secret.value }))

async function show(step: boolean) {
  sent.value = step
  problem.value = null
  await nextTick()
  stage.value?.swap()
}

async function sendCode() {
  const isRepeat = sent.value
  if (!(await run(() => api.post('/auth/recovery-code', { email: form.email })))) return stage.value?.refuse()
  form.code = ''
  again.value = isRepeat
  if (!isRepeat) await show(true)
  document.querySelector<HTMLInputElement>('[autocomplete="one-time-code"]')?.focus()
}

async function recover() {
  const ok = await run(async () => {
    await auth.enter('/auth/recover', form)
    await stage.value?.celebrate()
  })
  if (ok) void router.replace({ name: 'account' })
  else stage.value?.refuse()
}
</script>

<template>
  <AuthStage ref="stage" :pose="pose">
    <RouterLink data-rise class="link inline-flex items-center gap-1 py-1 text-[15px] text-ink" :to="{ name: 'login' }"><IconGlyph name="left" class="size-5!" />Log in</RouterLink>

    <h1 data-rise data-swap class="mt-5 text-center text-2xl sm:text-3xl">{{ sent ? 'Check your email' : 'Forgot your password?' }}</h1>
    <p v-if="!sent" data-rise class="mt-2.5 mb-6 text-center text-ink-soft">Write the email of your account and we will send you a code.</p>
    <p v-else data-swap class="mt-2.5 mb-6 text-center text-ink-soft" role="status">
      If <strong class="break-all text-ink">{{ form.email }}</strong> has an account, {{ again ? 'a new code' : 'a code' }} is on its way. It works for 10 minutes.
    </p>

    <form v-if="!sent" class="grid gap-4" @submit.prevent="sendCode">
      <AuthField v-model="form.email" label="Email" icon="mail" type="email" autocomplete="email" required :valid="valid.email" :error="problem?.fields.email" />
      <ProblemNote :problem="problem" />
      <button data-rise class="btn btn-main group mt-1 min-h-14! rounded-[0.875rem]!" :disabled="busy">Send the code<IconGlyph name="arrow" class="size-5! transition-transform group-hover:translate-x-1" /></button>
    </form>

    <form v-else class="grid gap-4" @submit.prevent="recover">
      <!-- Password managers need the email to know which account they are saving. -->
      <input class="hidden" type="email" autocomplete="username" :value="form.email" readonly />
      <AuthField v-model="code" label="6-digit code" icon="shield" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" title="The six digits of the email" class="text-xl! font-semibold tracking-[0.3em]" required :valid="valid.code" :error="problem?.fields.code" />
      <AuthField v-model="form.password" label="New password" icon="lock" type="password" autocomplete="new-password" minlength="8" required :error="problem?.fields.password" @secret="secret = $event" />
      <PasswordRules data-swap :password="form.password" />
      <ProblemNote :problem="problem" />
      <button class="btn btn-main mt-1 min-h-14! rounded-[0.875rem]!" :disabled="busy">Save and log in</button>
    </form>

    <p v-if="sent" class="mt-6 text-center text-[15px] text-ink-soft">
      Nothing after a minute? Look in spam, <button type="button" class="link text-ink" :disabled="busy" @click="sendCode">send a new code</button> or <button type="button" class="link text-ink" @click="show(false)">change the email</button>.
    </p>
  </AuthStage>
</template>
