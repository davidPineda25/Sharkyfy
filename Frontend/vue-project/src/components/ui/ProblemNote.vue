<script setup lang="ts">
import type { Problem } from '@/api/client'
import IconGlyph from './IconGlyph.vue'

defineProps<{ problem: Problem | null }>()
</script>

<template>
  <p v-if="problem" class="flex gap-3 rounded-xl bg-ink px-4 py-3 font-semibold text-white" role="alert"><IconGlyph name="alert" class="text-foam" />{{ problem.message }}</p>
</template>
