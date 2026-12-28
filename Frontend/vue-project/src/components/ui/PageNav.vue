<script setup lang="ts">
import IconGlyph from './IconGlyph.vue'

defineProps<{ page: number; lastPage: number }>()
defineEmits<{ go: [page: number] }>()
</script>

<template>
  <nav v-if="lastPage > 1" class="flex items-center justify-center gap-4 py-8" aria-label="Pages">
    <button class="btn btn-line btn-sm" :disabled="page <= 1" aria-label="Previous page" @click="$emit('go', page - 1)"><IconGlyph name="left" /></button>
    <span class="text-[15px] font-semibold">Page {{ page }} of {{ lastPage }}</span>
    <button class="btn btn-line btn-sm" :disabled="page >= lastPage" aria-label="Next page" @click="$emit('go', page + 1)"><IconGlyph name="right" /></button>
  </nav>
</template>
