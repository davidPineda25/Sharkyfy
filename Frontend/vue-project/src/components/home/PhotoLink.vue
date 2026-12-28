<script setup lang="ts">
import { RouterLink, type RouteLocationRaw } from 'vue-router'
import IconGlyph from '@/components/ui/IconGlyph.vue'

defineProps<{ photo: string; title: string; text: string; to: RouteLocationRaw }>()
</script>

<template>
  <RouterLink :to="to" class="group relative isolate flex min-h-80 overflow-hidden rounded-2xl text-white">
    <img :src="photo" alt="" class="absolute inset-0 -z-10 h-full w-full object-cover transition-transform duration-700 ease-out group-hover:scale-105" loading="lazy" />
    <span class="mt-auto w-full bg-linear-to-t from-ink/90 via-ink/55 to-transparent p-6 pt-24 lg:p-8 lg:pt-28">
      <span class="flex items-end justify-between gap-4 font-display text-xl font-semibold tracking-tight sm:text-2xl">{{ title }}<IconGlyph name="arrow" class="transition-transform group-hover:translate-x-1.5" /></span>
      <span class="mt-1.5 block">{{ text }}</span>
    </span>
  </RouterLink>
</template>
