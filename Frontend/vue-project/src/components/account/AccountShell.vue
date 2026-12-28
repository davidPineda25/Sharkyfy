<script setup lang="ts">
import { RouterLink, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

defineProps<{ title: string }>()
const auth = useAuthStore()
const router = useRouter()

async function logOut() {
  await router.push('/')
  await auth.logOut()
}
</script>

<template>
  <section class="wrap py-10 lg:py-16">
    <nav class="mb-10 flex flex-wrap items-center gap-2" aria-label="Your account">
      <RouterLink v-for="[to, label] in [['/account', 'Profile'], ['/account/orders', 'Orders'], ['/account/addresses', 'Addresses']]" :key="to" :to="to!" class="rounded-full border-2 border-line px-5 py-2 font-semibold hover:border-wine" exact-active-class="border-wine! bg-wine text-white">{{ label }}</RouterLink>
      <button class="link ml-auto" @click="logOut">Log out</button>
    </nav>
    <h1 class="mb-8 text-4xl sm:text-5xl">{{ title }}</h1>
    <slot />
  </section>
</template>
