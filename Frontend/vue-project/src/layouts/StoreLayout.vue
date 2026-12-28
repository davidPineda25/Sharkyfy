<script setup lang="ts">
import { onMounted, ref, watch } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useCartStore } from '@/stores/cart'
import { useCatalogStore } from '@/stores/catalog'
import CartDrawer from '@/components/cart/CartDrawer.vue'
import IconGlyph from '@/components/ui/IconGlyph.vue'
import SharkFin from '@/components/ui/SharkFin.vue'

const auth = useAuthStore()
const cart = useCartStore()
const catalog = useCatalogStore()
const route = useRoute()
const router = useRouter()
const search = ref('')
const menuOpen = ref(false)

onMounted(() => {
  void auth.ready()
  void catalog.load()
})
watch(() => route.fullPath, () => (menuOpen.value = false))

function submitSearch() {
  void router.push({ name: 'shop', query: search.value.trim() ? { search: search.value.trim() } : {} })
  search.value = ''
}
</script>

<template>
  <a href="#content" class="btn btn-main fixed top-2 left-2 z-50 -translate-y-20 focus:translate-y-0">Skip to content</a>
  <header class="sticky top-0 z-30 transition-colors" :class="route.name === 'home' ? 'bg-goblin' : 'bg-white shadow-[0_1px_0_var(--color-line)]'">
    <div class="wrap flex h-18 items-center gap-4 lg:gap-8">
      <RouterLink to="/" class="flex items-center gap-2 font-display text-2xl font-black tracking-tight [font-stretch:140%]" aria-label="Sharkyfy, home"><SharkFin class="h-6 w-7" />Sharkyfy</RouterLink>
      <nav class="hidden gap-1 lg:flex" aria-label="Categories">
        <RouterLink :to="{ name: 'shop' }" class="rounded-full px-4 py-2.5 font-semibold hover:bg-wine/10">Shop all</RouterLink>
        <RouterLink v-for="c in catalog.categories" :key="c.id" :to="{ name: 'shop', query: { category: c.slug } }" class="rounded-full px-4 py-2.5 font-semibold hover:bg-wine/10">{{ c.name }}</RouterLink>
      </nav>
      <form class="relative ml-auto hidden w-52 md:block" role="search" @submit.prevent="submitSearch">
        <input v-model="search" type="search" placeholder="Search" aria-label="Search products" class="h-11 w-full rounded-full border-2 border-wine/15 bg-white/50 pr-4 pl-11 placeholder:text-wine/70 focus:border-wine focus:bg-white focus:outline-none" />
        <IconGlyph name="search" class="pointer-events-none absolute top-3 left-3.5 size-5!" />
      </form>
      <div class="ml-auto flex items-center gap-1 md:ml-0">
        <RouterLink v-if="auth.isStaff" to="/panel" class="hidden rounded-full px-4 py-2.5 font-semibold hover:bg-wine/10 sm:block">Panel</RouterLink>
        <RouterLink :to="auth.user ? { name: 'account' } : { name: 'login' }" class="grid size-11 place-items-center rounded-full hover:bg-wine/10" :aria-label="auth.user ? 'Your account' : 'Log in'"><IconGlyph name="user" /></RouterLink>
        <button class="relative grid size-11 place-items-center rounded-full hover:bg-wine/10" :aria-label="`Your bag, ${cart.count} items`" @click="cart.isOpen = true">
          <IconGlyph name="bag" />
          <span v-if="cart.count" class="absolute top-0 right-0 grid h-5 min-w-5 place-items-center rounded-full bg-cobalt px-1 text-xs font-bold text-white">{{ cart.count }}</span>
        </button>
        <button class="grid size-11 place-items-center rounded-full hover:bg-wine/10 lg:hidden" aria-label="Menu" :aria-expanded="menuOpen" @click="menuOpen = !menuOpen"><IconGlyph :name="menuOpen ? 'close' : 'menu'" /></button>
      </div>
    </div>
    <div v-if="menuOpen" class="wrap grid gap-1 pb-6 lg:hidden">
      <form role="search" class="mb-2 md:hidden" @submit.prevent="submitSearch"><input v-model="search" type="search" placeholder="Search products" aria-label="Search products" class="input" /></form>
      <RouterLink :to="{ name: 'shop' }" class="py-2 font-display text-2xl font-extrabold">Shop all</RouterLink>
      <RouterLink v-for="c in catalog.categories" :key="c.id" :to="{ name: 'shop', query: { category: c.slug } }" class="py-2 font-display text-2xl font-extrabold">{{ c.name }}</RouterLink>
      <RouterLink v-if="auth.isStaff" to="/panel" class="link py-2">Open the panel</RouterLink>
    </div>
  </header>

  <main id="content" class="min-h-[70vh]"><slot /></main>

  <footer class="bg-wine text-white">
    <div class="wrap grid gap-10 py-16 sm:grid-cols-2 lg:grid-cols-[2fr_1fr_1fr]">
      <div>
        <p class="flex items-center gap-3 font-display text-4xl font-black text-lemon [font-stretch:140%]"><SharkFin class="h-9 w-11" />Sharkyfy</p>
        <p class="mt-4 max-w-sm text-white/80">Gear for listening, working, going out and making coffee. Shipped across Colombia.</p>
      </div>
      <nav aria-label="Shop">
        <h2 class="mb-3 text-lg">Shop</h2>
        <RouterLink v-for="c in catalog.categories" :key="c.id" :to="{ name: 'shop', query: { category: c.slug } }" class="block py-1.5 text-white/80 hover:text-lemon">{{ c.name }}</RouterLink>
      </nav>
      <nav aria-label="Account">
        <h2 class="mb-3 text-lg">Account</h2>
        <RouterLink :to="{ name: 'account' }" class="block py-1.5 text-white/80 hover:text-lemon">Profile</RouterLink>
        <RouterLink to="/account/orders" class="block py-1.5 text-white/80 hover:text-lemon">Orders</RouterLink>
        <RouterLink :to="{ name: 'addresses' }" class="block py-1.5 text-white/80 hover:text-lemon">Addresses</RouterLink>
      </nav>
    </div>
  </footer>
  <CartDrawer />
</template>
