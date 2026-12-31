<script setup lang="ts">
import { RouterLink, type RouteLocationRaw } from 'vue-router'

defineProps<{ photo: string; title: string; text: string; to: RouteLocationRaw }>()
</script>

<template>
  <RouterLink :to="to" class="group relative isolate flex min-h-80 overflow-hidden rounded-2xl text-white">
    <img :src="photo" alt="" class="absolute inset-0 -z-10 h-full w-full object-cover transition-transform duration-700 ease-out group-hover:scale-105" loading="lazy" />
    <span class="mt-auto w-full bg-linear-to-t from-ink/90 via-ink/55 to-transparent p-6 pt-24 lg:p-8 lg:pt-28">
      <span class="block font-display text-xl font-semibold tracking-tight sm:text-2xl">{{ title }}</span>
      <span class="mt-1.5 block">{{ text }}</span>
    </span>
  </RouterLink>
</template>
