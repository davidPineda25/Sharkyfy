<script setup lang="ts">
import { watch } from 'vue'
import { RouterView, useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import StoreLayout from '@/layouts/StoreLayout.vue'
import ToastStack from '@/components/ui/ToastStack.vue'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()

// A session that ends on a private page leads back to the login, and then to the same page.
watch(() => auth.user, (user) => {
  if (!user && route.meta.auth) void router.push({ name: 'login', query: { next: route.fullPath } })
})
</script>

<template>
  <StoreLayout>
    <RouterView v-slot="{ Component }">
      <component :is="Component" :key="route.meta.keyByPath ? route.path : undefined" />
    </RouterView>
  </StoreLayout>
  <ToastStack />
</template>
