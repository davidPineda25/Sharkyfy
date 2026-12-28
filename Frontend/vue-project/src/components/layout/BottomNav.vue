<script setup lang="ts">
import { RouterLink, useRoute } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useCartStore } from '@/stores/cart'
import { useWishlistStore } from '@/stores/wishlist'
import IconGlyph from '@/components/ui/IconGlyph.vue'

defineEmits<{ menu: [] }>()
const auth = useAuthStore()
const cart = useCartStore()
const wishlist = useWishlistStore()
const route = useRoute()
const item = 'relative flex flex-col items-center justify-center gap-0.5 text-xs font-medium'
const badge = 'absolute top-1 left-1/2 ml-1 grid h-4.5 min-w-4.5 place-items-center rounded-full bg-foam px-1 text-[0.7rem] font-bold'
</script>

<template>
  <nav class="fixed inset-x-0 bottom-0 z-30 grid h-[calc(4rem+env(safe-area-inset-bottom))] grid-cols-5 border-t border-line bg-white/95 pb-[env(safe-area-inset-bottom)] backdrop-blur lg:hidden" aria-label="Quick access">
    <RouterLink to="/" :class="[item, route.name === 'home' ? 'text-ink' : 'text-ink-soft']"><IconGlyph name="home" :filled="route.name === 'home'" />Home</RouterLink>
    <button :class="[item, 'text-ink-soft']" @click="$emit('menu')"><IconGlyph name="grid" />Categories</button>
    <RouterLink :to="{ name: 'wishlist' }" :class="[item, route.name === 'wishlist' ? 'text-ink' : 'text-ink-soft']"><IconGlyph name="heart" :filled="route.name === 'wishlist'" />Saved<span v-if="wishlist.count" :class="[badge, 'text-ink']">{{ wishlist.count }}</span></RouterLink>
    <button :class="[item, 'text-ink-soft']" @click="cart.isOpen = true"><IconGlyph name="bag" />Bag<span v-if="cart.count" :class="[badge, 'text-ink']">{{ cart.count }}</span></button>
    <RouterLink :to="{ name: auth.user ? 'account' : 'login' }" :class="[item, route.path.startsWith('/account') || route.name === 'login' ? 'text-ink' : 'text-ink-soft']"><IconGlyph name="user" />{{ auth.user ? 'Account' : 'Log in' }}</RouterLink>
  </nav>
</template>
