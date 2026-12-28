<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import { ABOUT, HELP, HIGHLIGHTS, shopBy } from '@/config/menu'
import { useAuthStore } from '@/stores/auth'
import { useCatalogStore } from '@/stores/catalog'
import { offer } from '@/utils/format'
import BrandLogo from './BrandLogo.vue'
import NewsletterForm from './NewsletterForm.vue'

const auth = useAuthStore()
const catalog = useCatalogStore()
const welcome = computed(() => catalog.info?.welcome_offer)
const year = new Date().getFullYear()

const columns = computed(() => [
  { title: 'Shop', links: [...catalog.departments.map((d) => ({ label: d.name, to: shopBy({ department: d.name }) })), ...HIGHLIGHTS] },
  { title: 'Support', links: HELP },
  {
    title: 'Your account',
    links: [
      { label: auth.user ? 'Profile' : 'Log in', to: { name: 'account' } },
      { label: 'Orders', to: { name: 'orders' } },
      { label: 'Saved products', to: { name: 'wishlist' } },
      { label: 'Support messages', to: { name: 'tickets' } },
    ],
  },
])
</script>

<template>
  <footer class="mt-20 lg:mt-28">
    <div class="wrap">
      <section class="relative z-10 grid items-center gap-6 rounded-2xl bg-linear-100 from-foam to-tide p-6 sm:p-10 lg:grid-cols-[1.1fr_1fr] lg:gap-16 lg:px-14">
        <div>
          <h2 class="text-2xl sm:text-3xl">New products and deals, by email</h2>
          <p class="mt-2">
            <template v-if="welcome">Use <strong>{{ welcome.code }}</strong> for {{ offer(welcome.kind, welcome.value) }} your first order. </template>Unsubscribe whenever you want.
          </p>
        </div>
        <NewsletterForm />
      </section>
    </div>

    <div class="-mt-16 bg-linear-to-b from-mist to-[#d5f5ef] pt-28">
      <div class="wrap grid grid-cols-2 gap-x-6 gap-y-10 pb-12 md:grid-cols-[1.5fr_1fr_1fr_1fr]">
        <div class="col-span-2 md:col-span-1">
          <RouterLink to="/" aria-label="Sharkyfy, home"><BrandLogo /></RouterLink>
          <p class="mt-4 max-w-xs text-ink-soft">Things for the home, the wardrobe and the days outside, delivered across Colombia.</p>
          <p class="mt-6 text-sm font-semibold">Pay with</p>
          <ul class="mt-2 flex gap-2 text-sm font-semibold"><li v-for="m in ['Card', 'PSE', 'Nequi']" :key="m" class="rounded-md bg-white px-3 py-1.5">{{ m }}</li></ul>
        </div>
        <nav v-for="c in columns" :key="c.title" :aria-label="c.title">
          <h2 class="mb-3 font-sans text-base tracking-normal">{{ c.title }}</h2>
          <RouterLink v-for="l in c.links" :key="l.label" :to="l.to" class="block w-fit py-1.5 text-ink-soft underline-offset-4 hover:text-ink hover:underline">{{ l.label }}</RouterLink>
        </nav>
      </div>
      <div class="wrap"><div class="flex flex-wrap items-center gap-x-6 gap-y-2 border-t border-ink/10 py-6 text-sm text-ink-soft">
        <span class="mr-auto">© {{ year }} Sharkyfy</span>
        <RouterLink v-for="l in ABOUT" :key="l.label" :to="l.to" class="underline-offset-4 hover:text-ink hover:underline">{{ l.label }}</RouterLink>
      </div></div>
    </div>
  </footer>
</template>
