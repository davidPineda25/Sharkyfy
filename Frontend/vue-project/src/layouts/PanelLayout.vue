<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import panelRoutes from '@/router/routes/panel'
import { useAuthStore } from '@/stores/auth'
import { capitalize } from '@/utils/format'
import IconGlyph from '@/components/ui/IconGlyph.vue'
import SharkFin from '@/components/ui/SharkFin.vue'

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()
const menuOpen = ref(false)
watch(() => route.fullPath, () => (menuOpen.value = false))

/** The menu is built from the panel routes, so it always matches what the role can open. */
const links = computed(() =>
  panelRoutes.filter((r) => !r.path.includes(':') && auth.can(r.meta?.can ?? '')),
)
const isCurrent = (path: string) => (path === '/panel' ? route.path === path : route.path.startsWith(path))

async function logOut() {
  await router.push('/')
  await auth.logOut()
}
</script>

<template>
  <div class="min-h-dvh lg:grid lg:grid-cols-[15rem_minmax(0,1fr)]">
    <aside class="bg-wine text-white lg:sticky lg:top-0 lg:flex lg:h-dvh lg:flex-col">
      <div class="flex h-16 items-center justify-between px-5 lg:h-20">
        <RouterLink to="/panel" class="flex items-center gap-2 font-display text-xl font-black text-lemon [font-stretch:135%]"><SharkFin class="h-5 w-6" />Sharkyfy</RouterLink>
        <button class="p-2 lg:hidden" aria-label="Menu" :aria-expanded="menuOpen" @click="menuOpen = !menuOpen"><IconGlyph :name="menuOpen ? 'close' : 'menu'" /></button>
      </div>
      <nav class="gap-1 px-3 pb-4 lg:grid" :class="menuOpen ? 'grid' : 'hidden'" aria-label="Panel">
        <RouterLink v-for="r in links" :key="r.path" :to="r.path" class="rounded-lg px-3 py-2.5 font-semibold" :class="isCurrent(r.path) ? 'bg-lemon text-wine' : 'text-white/85 hover:bg-white/10'" :aria-current="isCurrent(r.path) ? 'page' : undefined">{{ r.meta?.title }}</RouterLink>
      </nav>
      <div class="mt-auto px-6 pb-6 text-[15px] lg:block" :class="menuOpen ? 'block' : 'hidden'">
        <p class="font-semibold">{{ auth.user?.name }}</p>
        <p class="text-white/70">{{ capitalize(auth.user?.role ?? '') }}</p>
        <div class="mt-3 flex gap-4"><RouterLink to="/" class="underline underline-offset-4 hover:text-lemon">View store</RouterLink><button class="underline underline-offset-4 hover:text-lemon" @click="logOut">Log out</button></div>
      </div>
    </aside>
    <main class="min-w-0 px-4 py-8 sm:px-8 lg:px-10"><slot /></main>
  </div>
</template>
