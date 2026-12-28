<script setup lang="ts">
import type { Problem } from '@/api/client'

defineProps<{ problem: Problem | null }>()
</script>

<template>
  <p v-if="problem" class="rounded-lg bg-danger/10 px-4 py-3 font-semibold text-danger" role="alert">{{ problem.message }}</p>
</template>
