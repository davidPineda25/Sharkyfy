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
    <nav class="-mx-4 mb-10 flex items-center gap-1 overflow-x-auto border-b border-line px-4 sm:mx-0 sm:px-0" aria-label="Your account">
      <RouterLink v-for="[to, label] in [['/account', 'Profile'], ['/account/orders', 'Orders'], ['/account/addresses', 'Addresses'], ['/wishlist', 'Saved'], ['/account/support', 'Support']]" :key="to" :to="to!" class="-mb-px border-b-2 border-transparent px-4 py-3 font-medium whitespace-nowrap text-ink-soft hover:text-ink" exact-active-class="border-reef! text-ink!">{{ label }}</RouterLink>
      <button class="ml-auto px-4 py-3 whitespace-nowrap text-ink-soft hover:text-ink" @click="logOut">Log out</button>
    </nav>
    <h1 class="mb-8 text-3xl sm:text-4xl">{{ title }}</h1>
    <slot />
  </section>
</template>
