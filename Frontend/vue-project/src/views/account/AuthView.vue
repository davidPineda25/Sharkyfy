<script setup lang="ts">
import { gsap } from 'gsap'
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref, useTemplateRef, watch } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import { useAction } from '@/composables/useAction'
import { useAuthStore } from '@/stores/auth'
import { looksLikeEmail, passwordRules } from '@/utils/credentials'
import { prefersCalm } from '@/utils/motion'
import AuthField from '@/components/account/AuthField.vue'
import PasswordRules from '@/components/account/PasswordRules.vue'
import RibbonStage from '@/components/account/RibbonStage.vue'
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
const panel = useTemplateRef('panel')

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
const perks = [
  { icon: 'truck', text: 'Follow every order' },
  { icon: 'heart', text: 'Keep what you like' },
  { icon: 'chat', text: 'Talk to support' },
] as const

/** Only paths inside the store are followed, so a crafted link cannot send people elsewhere. */
const next = computed(() => {
  const value = route.query.next
  return typeof value === 'string' && /^\/(?![/\\])/.test(value) ? value : '/account'
})

function rise(selector: string) {
  if (!panel.value || prefersCalm()) return
  gsap.fromTo(panel.value.querySelectorAll(selector), { y: 18, opacity: 0 }, { y: 0, opacity: 1, duration: 0.6, stagger: 0.06, ease: 'expo.out', overwrite: true, clearProps: 'all' })
}

onMounted(async () => {
  rise('[data-rise]')
  await auth.ready()
  if (auth.user && !busy.value) void router.replace(next.value)
})
onBeforeUnmount(() => {
  if (panel.value) gsap.killTweensOf(panel.value.querySelectorAll('[data-rise]'))
})

watch(() => route.name, async (name) => {
  if (name !== 'login' && name !== 'register') return
  isLogin.value = name === 'login'
  problem.value = null
  secret.value = false
  await nextTick()
  rise('[data-swap]')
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
  <section class="ground">
    <div class="scene"><RibbonStage ref="stage" :pose="pose" /></div>

    <div ref="panel" class="panel">
      <nav data-rise class="switch" :class="{ 'switch-right': !isLogin }" aria-label="Account access">
        <RouterLink v-for="mode in modes" :key="mode.name" :to="{ name: mode.name, query: route.query }" replace>{{ mode.label }}</RouterLink>
      </nav>

      <h1 data-rise data-swap class="mt-7 text-center text-2xl sm:text-3xl">{{ isLogin ? 'Welcome back' : 'Create your account' }}</h1>
      <p data-rise data-swap class="mt-2.5 mb-6 text-center text-ink-soft">{{ isLogin ? 'Use the email and password of your account.' : 'Three details and it is ready.' }}</p>

      <form class="grid gap-4" @submit.prevent="submit">
        <AuthField v-if="!isLogin" v-model="form.name" label="Name" icon="user" autocomplete="name" maxlength="120" required :valid="valid.name" :error="problem?.fields.name" />
        <AuthField v-model="form.email" label="Email" icon="mail" type="email" autocomplete="email" required :valid="valid.email" :error="problem?.fields.email" />
        <AuthField :key="String(isLogin)" v-model="form.password" label="Password" icon="lock" type="password" :autocomplete="isLogin ? 'current-password' : 'new-password'" required :minlength="isLogin ? undefined : 8" :error="problem?.fields.password" @secret="secret = $event" />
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
    </div>

    <ul class="perks">
      <li v-for="perk in perks" :key="perk.text" class="flex items-center gap-2"><IconGlyph :name="perk.icon" class="size-5! text-foam" />{{ perk.text }}</li>
    </ul>
  </section>
</template>

<style scoped>
/* One column, centered on both axes. It never depends on the width of the screen. */
.ground {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  min-height: calc(100svh - 8rem);
  padding: 0 1rem 2.5rem;
  background: radial-gradient(60rem 32rem at 50% 9rem, var(--color-lagoon), var(--color-abyss) 50%, var(--color-ink));
}
.scene {
  position: relative;
  width: 100%;
  max-width: 60rem;
  height: 13rem;
}
.panel {
  position: relative;
  width: 100%;
  max-width: 30rem;
  padding: 1.25rem;
  border-radius: 1.5rem;
  background: white;
  box-shadow: 0 30px 60px -24px rgb(4 56 74 / 0.7);
}
.perks {
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  gap: 0.75rem 1.75rem;
  margin-top: 1.75rem;
  font-size: 0.9375rem;
  font-weight: 500;
  color: white;
}
@media (min-width: 40rem) {
  .panel {
    padding: 2rem 2.5rem 2.25rem;
  }
}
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
