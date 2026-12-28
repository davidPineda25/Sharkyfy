<script setup lang="ts">
import { ref } from 'vue'
import { RouterLink } from 'vue-router'
import { HELP, HIGHLIGHTS, shopBy } from '@/config/menu'
import { useAuthStore } from '@/stores/auth'
import { useCatalogStore } from '@/stores/catalog'
import BrandLogo from './BrandLogo.vue'
import IconGlyph from '@/components/ui/IconGlyph.vue'
import SideSheet from '@/components/ui/SideSheet.vue'

const open = defineModel<boolean>({ required: true })
const auth = useAuthStore()
const catalog = useCatalogStore()
const shown = ref<string | null>('Home & living')
</script>

<template>
  <SideSheet v-model="open" side="left" label="Menu">
    <header class="flex items-center justify-between border-b border-line px-5 py-4">
      <BrandLogo />
      <button class="-m-2 p-2" aria-label="Close menu" @click="open = false"><IconGlyph name="close" /></button>
    </header>
    <div class="flex-1 overflow-y-auto px-5 pb-8">
      <section v-for="d in catalog.departments" :key="d.name" class="border-b border-line">
        <button class="flex w-full items-center justify-between py-4 text-left font-display text-lg font-semibold" :aria-expanded="shown === d.name" @click="shown = shown === d.name ? null : d.name">{{ d.name }}<IconGlyph name="down" class="size-5! transition-transform" :class="{ 'rotate-180': shown === d.name }" /></button>
        <div class="grid transition-[grid-template-rows] duration-300 ease-out" :class="shown === d.name ? 'grid-rows-[1fr]' : 'grid-rows-[0fr]'">
          <div class="overflow-hidden" :inert="shown !== d.name">
            <RouterLink v-for="c in d.categories" :key="c.id" :to="shopBy({ category: c.slug })" class="flex items-center gap-3.5 py-1.5 last:pb-5"><img v-if="c.image" :src="c.image" alt="" class="size-12 rounded-lg object-cover" loading="lazy" />{{ c.name }}<span class="ml-auto text-sm text-ink-soft">{{ c.products_count }}</span></RouterLink>
          </div>
        </div>
      </section>
      <RouterLink v-for="l in HIGHLIGHTS" :key="l.label" :to="l.to" class="flex items-center justify-between border-b border-line py-4 font-display text-lg font-semibold">{{ l.label }}<IconGlyph name="right" class="size-5!" /></RouterLink>
      <div class="mt-6 grid gap-1">
        <RouterLink v-for="l in HELP" :key="l.label" :to="l.to" class="flex items-center gap-3 py-2.5"><IconGlyph :name="l.icon" class="size-5! text-lagoon" />{{ l.label }}</RouterLink>
        <RouterLink v-if="auth.isStaff" to="/panel" class="flex items-center gap-3 py-2.5"><IconGlyph name="grid" class="size-5! text-lagoon" />Admin panel</RouterLink>
      </div>
    </div>
    <RouterLink v-if="!auth.user" class="btn btn-main m-5" :to="{ name: 'login' }">Log in or create an account</RouterLink>
  </SideSheet>
</template>
