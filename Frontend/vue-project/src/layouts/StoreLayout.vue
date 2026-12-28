<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useCartStore } from '@/stores/cart'
import { useCatalogStore } from '@/stores/catalog'
import CartDrawer from '@/components/cart/CartDrawer.vue'
import IconGlyph from '@/components/ui/IconGlyph.vue'
import SearchBox from '@/components/layout/SearchBox.vue'
import SharkFin from '@/components/ui/SharkFin.vue'
import WaveLayers from '@/components/layout/WaveLayers.vue'

const auth = useAuthStore()
const cart = useCartStore()
const catalog = useCatalogStore()
const route = useRoute()
const menuOpen = ref(false)
const scrolled = ref(false)

/** Over the water of the home page the header has no background of its own. */
const isClear = computed(() => route.name === 'home' && !scrolled.value && !menuOpen.value)
const onScroll = () => (scrolled.value = scrollY > 40)

onMounted(() => {
  void auth.ready()
  void catalog.load()
  onScroll()
  addEventListener('scroll', onScroll, { passive: true })
})
onBeforeUnmount(() => removeEventListener('scroll', onScroll))
watch(() => route.fullPath, () => (menuOpen.value = false))
</script>

<template>
  <a href="#content" class="btn btn-foam fixed top-2 left-2 z-50 -translate-y-20 focus:translate-y-0">Skip to content</a>
  <header class="sticky top-0 z-30 transition-colors duration-300" :class="[route.name === 'home' ? '-mb-18' : '', isClear ? 'text-white' : 'bg-white/95 text-ink shadow-[0_1px_0_var(--color-line)] backdrop-blur']">
    <div class="wrap flex h-18 items-center gap-3 lg:gap-6">
      <RouterLink to="/" class="flex items-center gap-2 font-display text-lg font-bold tracking-tight sm:text-xl" aria-label="Sharkyfy, home"><SharkFin class="h-6 w-7" :class="isClear ? 'text-foam' : 'text-reef'" />Sharkyfy</RouterLink>
      <nav class="hidden lg:flex" aria-label="Categories">
        <RouterLink :to="{ name: 'shop' }" class="rounded-full px-3.5 py-2.5 font-semibold hover:bg-reef/20">Shop all</RouterLink>
        <RouterLink v-for="c in catalog.categories" :key="c.id" :to="{ name: 'shop', query: { category: c.slug } }" class="rounded-full px-3.5 py-2.5 font-semibold hover:bg-reef/20" :class="{ 'bg-reef/20': route.query.category === c.slug }">{{ c.name }}</RouterLink>
      </nav>
      <SearchBox class="ml-auto hidden w-60 md:block" :light="isClear" />
      <div class="ml-auto flex items-center gap-1 md:ml-0">
        <RouterLink v-if="auth.isStaff" to="/panel" class="hidden rounded-full px-3.5 py-2.5 font-semibold hover:bg-reef/20 sm:block">Panel</RouterLink>
        <RouterLink :to="auth.user ? { name: 'account' } : { name: 'login' }" class="grid size-11 place-items-center rounded-full hover:bg-reef/20" :aria-label="auth.user ? 'Your account' : 'Log in'"><IconGlyph name="user" /></RouterLink>
        <button class="relative grid size-11 place-items-center rounded-full hover:bg-reef/20" :aria-label="`Your bag, ${cart.count} items`" @click="cart.isOpen = true">
          <IconGlyph name="bag" />
          <span v-if="cart.count" class="absolute top-0 right-0 grid h-5 min-w-5 place-items-center rounded-full bg-foam px-1 text-xs font-bold text-ink">{{ cart.count }}</span>
        </button>
        <button class="grid size-11 place-items-center rounded-full hover:bg-reef/20 lg:hidden" aria-label="Menu" :aria-expanded="menuOpen" @click="menuOpen = !menuOpen"><IconGlyph :name="menuOpen ? 'close' : 'menu'" /></button>
      </div>
    </div>
    <div v-if="menuOpen" class="wrap grid gap-1 pb-6 lg:hidden">
      <SearchBox class="mb-2 md:hidden" />
      <RouterLink :to="{ name: 'shop' }" class="py-2.5 font-display text-xl font-semibold">Shop all</RouterLink>
      <RouterLink v-for="c in catalog.categories" :key="c.id" :to="{ name: 'shop', query: { category: c.slug } }" class="py-2.5 font-display text-xl font-semibold">{{ c.name }}</RouterLink>
      <RouterLink v-if="auth.isStaff" to="/panel" class="link py-2">Open the panel</RouterLink>
    </div>
  </header>

  <main id="content" class="min-h-[70vh]"><slot /></main>

  <footer class="relative mt-24 text-white">
    <WaveLayers set="intoDeep" class="absolute inset-x-0 -top-28 h-32" />
    <div class="bg-abyss">
      <div class="wrap grid gap-10 pt-12 pb-14 sm:grid-cols-2 lg:grid-cols-[2fr_1fr_1fr]">
        <div>
          <p class="flex items-center gap-3 font-display text-3xl font-bold tracking-tight"><SharkFin class="h-8 w-10 text-foam" />Sharkyfy</p>
          <p class="mt-4 max-w-sm text-white/85">Gear for listening, working, going out and making coffee. Shipped across Colombia.</p>
        </div>
        <nav aria-label="Shop">
          <h2 class="mb-3 text-base">Shop</h2>
          <RouterLink v-for="c in catalog.categories" :key="c.id" :to="{ name: 'shop', query: { category: c.slug } }" class="block py-1.5 text-white/85 hover:text-foam">{{ c.name }}</RouterLink>
        </nav>
        <nav aria-label="Account">
          <h2 class="mb-3 text-base">Account</h2>
          <RouterLink :to="{ name: 'account' }" class="block py-1.5 text-white/85 hover:text-foam">Profile</RouterLink>
          <RouterLink to="/account/orders" class="block py-1.5 text-white/85 hover:text-foam">Orders</RouterLink>
          <RouterLink :to="{ name: 'addresses' }" class="block py-1.5 text-white/85 hover:text-foam">Addresses</RouterLink>
        </nav>
      </div>
    </div>
  </footer>
  <CartDrawer />
</template>
