<script setup lang="ts">
import type { Problem } from '@/api/client'

defineProps<{ loading: boolean; problem: Problem | null; hasData: boolean; empty?: boolean }>()
defineEmits<{ retry: [] }>()
</script>

<template>
  <div v-if="problem && !hasData" class="grid justify-items-center gap-4 py-16 text-center" role="alert">
    <p class="max-w-md text-lg">{{ problem.message }}</p>
    <button class="btn btn-line" @click="$emit('retry')">Try again</button>
  </div>
  <p v-else-if="!hasData" class="py-16 text-center text-wine-soft" role="status">Loading…</p>
  <div v-else-if="empty" class="grid justify-items-center gap-4 py-16 text-center"><slot name="empty" /></div>
  <div v-else class="transition-opacity" :class="{ 'opacity-50': loading }"><slot /></div>
</template>
