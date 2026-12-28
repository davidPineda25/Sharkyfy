<script setup lang="ts">
import type { Problem } from '@/api/client'
import IconGlyph from './IconGlyph.vue'

defineProps<{ loading: boolean; problem: Problem | null; hasData: boolean; empty?: boolean }>()
defineEmits<{ retry: [] }>()
const isDevelopment = import.meta.env.DEV
</script>

<template>
  <div v-if="problem && !hasData" class="mx-auto my-10 grid max-w-xl justify-items-center gap-4 rounded-3xl bg-mist px-6 py-12 text-center" role="alert">
    <IconGlyph name="alert" class="size-9! text-lagoon" />
    <p class="font-display text-xl font-semibold">{{ problem.message }}</p>
    <template v-if="problem.isOffline">
      <p>This page fills in by itself as soon as the connection is back.</p>
      <p v-if="isDevelopment" class="rounded-xl bg-white px-4 py-3 text-[15px]">Laravel is not running. Stop this terminal with Ctrl + C and use <code class="font-semibold">npm run dev</code>, which starts both services.</p>
    </template>
    <button class="btn btn-main" :disabled="loading" @click="$emit('retry')">Try again</button>
  </div>
  <div v-else-if="!hasData" role="status"><span class="sr-only">Loading</span><slot name="loading"><div class="grid gap-3 py-4"><div v-for="n in 4" :key="n" class="bone h-14" /></div></slot></div>
  <div v-else-if="empty" class="grid justify-items-center gap-4 py-16 text-center"><slot name="empty" /></div>
  <div v-else class="transition-opacity" :class="{ 'opacity-50': loading }"><slot /></div>
</template>
