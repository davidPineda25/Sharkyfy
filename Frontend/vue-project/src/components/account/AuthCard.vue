<script setup lang="ts">
import { computed, onMounted, reactive } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import { useAction } from '@/composables/useAction'
import { useAuthStore } from '@/stores/auth'
import FormField from '@/components/ui/FormField.vue'
import ProblemNote from '@/components/ui/ProblemNote.vue'
import ProductThumb from '@/components/product/ProductThumb.vue'
import WaveLayers from '@/components/layout/WaveLayers.vue'

const props = defineProps<{ mode: 'login' | 'register' }>()

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()
const { busy, problem, run } = useAction()
const form = reactive({ name: '', email: '', password: '' })
const isLogin = computed(() => props.mode === 'login')

/** Only paths inside the store are followed, so a crafted link cannot send people elsewhere. */
const next = computed(() => {
  const value = route.query.next
  return typeof value === 'string' && /^\/(?![/\\])/.test(value) ? value : '/account'
})

onMounted(async () => {
  await auth.ready()
  if (auth.user) void router.replace(next.value)
})

async function submit() {
  const { name, ...credentials } = form
  const ok = await run(() =>
    isLogin.value ? auth.enter('/auth/login', credentials) : auth.enter('/auth/register', { name, ...credentials }),
  )
  if (ok) void router.replace(next.value)
}
</script>

<template>
  <section class="grid min-h-[calc(100svh-4.5rem)] lg:grid-cols-2">
    <div class="water relative isolate hidden items-center justify-center overflow-hidden lg:flex">
      <WaveLayers set="far" class="absolute inset-0 -z-10" />
      <ProductThumb class="max-w-xl" :model-key="isLogin ? 'headphones' : 'skateboard'" :color="'#3cf8d5'" name="" aria-hidden="true" spin />
      <WaveLayers set="near" class="absolute inset-x-0 -bottom-px h-1/4" />
    </div>
    <div class="mx-auto flex w-full max-w-md flex-col justify-center px-4 py-14">
      <h1 class="text-3xl sm:text-4xl">{{ isLogin ? 'Welcome back' : 'Create your account' }}</h1>
      <p class="mt-3 mb-8 text-ink-soft">
        {{ isLogin ? 'New here?' : 'Already have one?' }}
        <RouterLink class="link text-ink" :to="{ name: isLogin ? 'register' : 'login', query: route.query }">{{ isLogin ? 'Create an account' : 'Log in' }}</RouterLink>
      </p>
      <form class="grid gap-5" @submit.prevent="submit">
        <FormField v-if="!isLogin" v-model="form.name" label="Name" autocomplete="name" maxlength="120" required :error="problem?.fields.name" />
        <FormField v-model="form.email" label="Email" type="email" autocomplete="email" required :error="problem?.fields.email" />
        <FormField v-model="form.password" label="Password" type="password" :autocomplete="isLogin ? 'current-password' : 'new-password'" required :minlength="isLogin ? undefined : 8" :hint="isLogin ? undefined : 'At least 8 characters, with letters and numbers.'" :error="problem?.fields.password" />
        <ProblemNote :problem="problem" />
        <button class="btn btn-main" :disabled="busy">{{ isLogin ? 'Log in' : 'Create account' }}</button>
      </form>
    </div>
  </section>
</template>
