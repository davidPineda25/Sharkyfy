<script setup lang="ts">
import { computed, nextTick, onMounted, reactive, ref, useTemplateRef, watch } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import { useAction } from '@/composables/useAction'
import { useAuthStore } from '@/stores/auth'
import { looksLikeEmail, passwordRules } from '@/utils/credentials'
import AuthField from '@/components/account/AuthField.vue'
import AuthStage from '@/components/account/AuthStage.vue'
import PasswordRules from '@/components/account/PasswordRules.vue'
import IconGlyph from '@/components/ui/IconGlyph.vue'
import ProblemNote from '@/components/ui/ProblemNote.vue'

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()
const { busy, problem, run } = useAction()

const form = reactive({ name: '', email: '', password: '' })
const secret = ref(false)
const welcome = ref(false)
const stage = useTemplateRef('stage')

/** The route is still /login while a finished form leaves, so the last known mode is kept. */
const isLogin = ref(route.name !== 'register')
const valid = computed(() => ({
  name: !!form.name.trim(),
  email: looksLikeEmail(form.email),
  password: passwordRules(form.password).every((rule) => rule.met),
}))
/** A new account puts the brand mark together, one ribbon step per finished field. */
const joined = computed(() => (isLogin.value ? 1 : Object.values(valid.value).filter(Boolean).length / 3))
const pose = computed(() => ({ joined: joined.value, away: secret.value }))

const modes = [
  { name: 'login', label: 'Log in' },
  { name: 'register', label: 'Create account' },
] as const

/** Only paths inside the store are followed, so a crafted link cannot send people elsewhere. */
const next = computed(() => {
  const value = route.query.next
  return typeof value === 'string' && /^\/(?![/\\])/.test(value) ? value : '/account'
})

onMounted(async () => {
  await auth.ready()
  if (auth.user && !busy.value) void router.replace(next.value)
})

watch(() => route.name, async (name) => {
  if (name !== 'login' && name !== 'register') return
  isLogin.value = name === 'login'
  problem.value = null
  secret.value = false
  await nextTick()
  stage.value?.swap()
})

async function submit() {
  const { name, ...credentials } = form
  const ok = await run(async () => {
    await (isLogin.value ? auth.enter('/auth/login', credentials) : auth.enter('/auth/register', { name, ...credentials }))
    welcome.value = true
    await stage.value?.celebrate()
  })
  if (ok) void router.replace(next.value)
  else stage.value?.refuse()
}
</script>

<template>
  <AuthStage ref="stage" :pose="pose">
    <nav data-rise class="switch" :class="{ 'switch-right': !isLogin }" aria-label="Account access">
      <RouterLink v-for="mode in modes" :key="mode.name" :to="{ name: mode.name, query: route.query }" replace>{{ mode.label }}</RouterLink>
    </nav>

    <h1 data-rise data-swap class="mt-7 text-center text-2xl sm:text-3xl">{{ isLogin ? 'Welcome back' : 'Create your account' }}</h1>
    <p data-rise data-swap class="mt-2.5 mb-6 text-center text-ink-soft">{{ isLogin ? 'Use the email and password of your account.' : 'Three details and it is ready.' }}</p>

    <form class="grid gap-4" @submit.prevent="submit">
      <AuthField v-if="!isLogin" v-model="form.name" label="Name" icon="user" autocomplete="name" maxlength="120" required :valid="valid.name" :error="problem?.fields.name" />
      <AuthField v-model="form.email" label="Email" icon="mail" type="email" autocomplete="email" required :valid="valid.email" :error="problem?.fields.email" />
      <AuthField :key="String(isLogin)" v-model="form.password" label="Password" icon="lock" type="password" :autocomplete="isLogin ? 'current-password' : 'new-password'" required :minlength="isLogin ? undefined : 8" :error="problem?.fields.password" @secret="secret = $event" />
      <RouterLink v-if="isLogin" class="link -mt-1 justify-self-end py-1 text-[15px] text-ink" :to="{ name: 'recover', state: { email: form.email } }">Forgot your password?</RouterLink>
      <PasswordRules v-if="!isLogin" data-swap :password="form.password" />
      <ProblemNote :problem="problem" />
      <button data-rise class="btn btn-main group mt-1 min-h-14! rounded-[0.875rem]!" :disabled="busy">
        <template v-if="welcome"><IconGlyph name="check" class="text-foam" />You are in</template>
        <template v-else>{{ isLogin ? 'Log in' : 'Create account' }}<IconGlyph name="arrow" class="size-5! transition-transform group-hover:translate-x-1" /></template>
      </button>
    </form>

    <p data-rise class="mt-6 text-center text-[15px] text-ink-soft">
      <template v-if="isLogin">Bought without an account? <RouterLink class="link text-ink" :to="{ name: 'track' }">Track your order</RouterLink></template>
      <template v-else>By creating an account, the <RouterLink class="link text-ink" to="/legal/terms">terms</RouterLink> and <RouterLink class="link text-ink" to="/legal/privacy">privacy policy</RouterLink> apply.</template>
    </p>
  </AuthStage>
</template>

<style scoped>
.switch {
  position: relative;
  display: grid;
  grid-template-columns: 1fr 1fr;
  padding: 0.25rem;
  border-radius: 0.875rem;
  background: var(--color-mist);
}
.switch::before {
  content: '';
  position: absolute;
  inset: 0.25rem 50% 0.25rem 0.25rem;
  border-radius: 0.65rem;
  background: white;
  box-shadow: 0 4px 14px -6px rgb(4 56 74 / 0.4);
  transition: transform 0.45s cubic-bezier(0.16, 1, 0.3, 1);
}
.switch-right::before {
  transform: translateX(100%);
}
.switch a {
  position: relative;
  display: grid;
  min-height: 2.75rem;
  place-items: center;
  font-weight: 600;
  color: var(--color-ink-soft);
  transition: color 0.2s ease;
}
.switch a:hover,
.switch a[aria-current] {
  color: var(--color-ink);
}
</style>
