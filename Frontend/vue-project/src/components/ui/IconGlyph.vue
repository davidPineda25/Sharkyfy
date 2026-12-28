<script setup lang="ts">
const PATHS = {
  bag: 'M5 8h14l1 13H4L5 8Zm3.500 0V6.500a3.500 3.500 0 0 1 7 0V8',
  user: 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-8 9c.600-4 3.800-6 8-6s7.400 2 8 6',
  search: 'M10.500 17a6.500 6.500 0 1 0 0-13 6.500 6.500 0 0 0 0 13Zm5-1.500L21 21',
  close: 'M5 5l14 14M19 5 5 19',
  plus: 'M12 5v14M5 12h14',
  minus: 'M5 12h14',
  menu: 'M4 7h16M4 12h16M4 17h16',
  left: 'M15 5l-7 7 7 7',
  right: 'M9 5l7 7-7 7',
  check: 'M4 12.500 9.500 18 20 6.500',
  trash: 'M4 7h16M9 7V4h6v3m-8 0 1 14h8l1-14',
} as const

defineProps<{ name: keyof typeof PATHS }>()
</script>

<template>
  <svg viewBox="0 0 24 24" class="size-6 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    <path :d="PATHS[name]" />
  </svg>
</template>
