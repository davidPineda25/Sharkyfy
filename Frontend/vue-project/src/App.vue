<script setup lang="ts">
import { computed, watch } from 'vue'
import { RouterView, useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import StoreLayout from '@/layouts/StoreLayout.vue'
import PanelLayout from '@/layouts/PanelLayout.vue'
import ToastStack from '@/components/ui/ToastStack.vue'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()
const layout = computed(() => (route.meta.panel ? PanelLayout : StoreLayout))

// A session that ends on a private page leads back to the login, and then to the same page.
watch(() => auth.user, (user) => {
  if (!user && route.meta.auth) void router.push({ name: 'login', query: { next: route.fullPath } })
})
</script>

<template>
  <component :is="layout">
    <RouterView v-slot="{ Component }">
      <Transition name="page" mode="out-in">
        <div :key="route.meta.keyByPath ? route.path : (route.meta.page ?? route.name)">
          <component :is="Component" />
        </div>
      </Transition>
    </RouterView>
  </component>
  <ToastStack />
</template>
