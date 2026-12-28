<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useCartStore } from '@/stores/cart'
import { useCatalogStore } from '@/stores/catalog'
import { useWishlistStore } from '@/stores/wishlist'
import AnnouncementBar from '@/components/layout/AnnouncementBar.vue'
import BottomNav from '@/components/layout/BottomNav.vue'
import BrandLogo from '@/components/layout/BrandLogo.vue'
import CartDrawer from '@/components/cart/CartDrawer.vue'
import IconGlyph from '@/components/ui/IconGlyph.vue'
import MegaMenu from '@/components/layout/MegaMenu.vue'
import MobileMenu from '@/components/layout/MobileMenu.vue'
import SearchBox from '@/components/layout/SearchBox.vue'
import SiteFooter from '@/components/layout/SiteFooter.vue'

const auth = useAuthStore()
const cart = useCartStore()
const catalog = useCatalogStore()
const wishlist = useWishlistStore()
const route = useRoute()
const menuOpen = ref(false)

/** The second row of the header leaves while reading down, and comes back on the way up. */
const tucked = ref(false)
let last = 0
function onScroll() {
  if (Math.abs(scrollY - last) < 8) return
  tucked.value = scrollY > last && scrollY > 260
  last = scrollY
}
/** These pages keep their own buttons at the bottom of a phone screen. */
const hasBottomNav = computed(() => !['product', 'checkout', 'pay'].includes(String(route.name)))

onMounted(() => {
  void auth.ready()
  void catalog.load()
  addEventListener('scroll', onScroll, { passive: true })
})
onBeforeUnmount(() => removeEventListener('scroll', onScroll))
watch(() => route.path, () => (tucked.value = false))
</script>

<template>
  <a href="#content" class="btn btn-foam fixed top-2 left-2 z-50 -translate-y-20 focus:translate-y-0">Skip to content</a>
  <AnnouncementBar />
  <!-- The box keeps its height, so tucking the second row away never moves the page. -->
  <header class="pointer-events-none sticky top-0 z-30">
    <div class="pointer-events-auto relative z-10 border-b border-line bg-white">
      <div class="wrap flex h-16 items-center gap-2 lg:h-20 lg:gap-8">
        <button class="-ml-2 grid size-11 place-items-center lg:hidden" aria-label="Menu" @click="menuOpen = true"><IconGlyph name="menu" /></button>
        <RouterLink to="/" class="flex" aria-label="Sharkyfy, home"><BrandLogo /></RouterLink>
        <SearchBox class="mx-auto hidden w-full max-w-2xl lg:block" />
        <div class="ml-auto flex items-center lg:ml-0 lg:gap-1">
          <RouterLink v-if="auth.isStaff" to="/panel" class="mr-1 hidden rounded-lg bg-mist px-4 py-2.5 text-[15px] font-semibold hover:bg-line lg:block">Panel</RouterLink>
          <RouterLink :to="{ name: auth.user ? 'account' : 'login' }" class="hidden h-11 items-center gap-2 rounded-lg px-2.5 text-[15px] font-medium whitespace-nowrap hover:bg-mist lg:flex"><IconGlyph name="user" />{{ auth.user ? auth.user.name.split(' ')[0] : 'Log in' }}</RouterLink>
          <RouterLink :to="{ name: 'wishlist' }" class="relative grid size-11 place-items-center rounded-lg hover:bg-mist" :aria-label="`Saved products, ${wishlist.count}`"><IconGlyph name="heart" /><span v-if="wishlist.count" class="count">{{ wishlist.count }}</span></RouterLink>
          <button class="relative grid size-11 place-items-center rounded-lg hover:bg-mist" :aria-label="`Your bag, ${cart.count} items`" @click="cart.isOpen = true"><IconGlyph name="bag" /><span v-if="cart.count" :key="cart.count" class="count pop">{{ cart.count }}</span></button>
        </div>
      </div>
    </div>
    <div class="transition-transform duration-300 ease-out" :class="tucked ? '-translate-y-full' : 'pointer-events-auto'" :inert="tucked">
      <MegaMenu class="relative hidden lg:block" />
      <div class="border-b border-line bg-white px-4 py-2 lg:hidden"><SearchBox /></div>
    </div>
  </header>

  <main id="content" class="min-h-[70vh]"><slot /></main>
  <SiteFooter />
  <div v-if="hasBottomNav" class="h-16 bg-[#d5f5ef] lg:hidden" />
  <BottomNav v-if="hasBottomNav" @menu="menuOpen = true" />
  <MobileMenu v-model="menuOpen" />
  <CartDrawer />
</template>

<style scoped>
.count {
  position: absolute;
  top: 0.125rem;
  right: 0;
  display: grid;
  place-items: center;
  height: 1.125rem;
  min-width: 1.125rem;
  padding: 0 0.25rem;
  border-radius: 999px;
  background: var(--color-foam);
  font-size: 0.72rem;
  font-weight: 700;
}
.pop {
  animation: pop 0.35s cubic-bezier(0.34, 1.56, 0.64, 1);
}
@keyframes pop {
  from {
    transform: scale(0.4);
  }
}
</style>
