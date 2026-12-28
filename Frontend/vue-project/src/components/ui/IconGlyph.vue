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
  alert: 'M12 3 2 20h20L12 3Zm0 7v4m0 3v.01',
  sliders: 'M4 7h9m5 0h2M4 17h2m5 0h9M13 4.500v5M6 14.500v5M18 7h-5M11 17H6',
  truck: 'M2 6h12v11H2V6Zm12 4h4l4 4v3h-8v-7ZM7 20a2 2 0 1 0 0-4 2 2 0 0 0 0 4Zm10 0a2 2 0 1 0 0-4 2 2 0 0 0 0 4Z',
  card: 'M2 6h20v13H2V6Zm0 4h20M6 15h4',
  route: 'M6 21a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM18 9a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM9 18h7a3 3 0 0 0 0-6H8a3 3 0 0 1 0-6h7',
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
