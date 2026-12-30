<script lang="ts">
const PATHS = {
  bag: 'M5 8h14l1 13H4L5 8Zm3.5 0V6.5a3.5 3.5 0 0 1 7 0V8',
  user: 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-8 9c.6-4 3.8-6 8-6s7.4 2 8 6',
  search: 'M10.5 17a6.5 6.5 0 1 0 0-13 6.5 6.5 0 0 0 0 13Zm5-1.5L21 21',
  close: 'M5 5l14 14M19 5 5 19',
  plus: 'M12 5v14M5 12h14',
  minus: 'M5 12h14',
  menu: 'M4 7h16M4 12h16M4 17h16',
  left: 'M15 5l-7 7 7 7',
  right: 'M9 5l7 7-7 7',
  alert: 'M12 3 2 20h20L12 3Zm0 7v4m0 3v.01',
  sliders: 'M4 7h9m5 0h2M4 17h2m5 0h9M13 4.5v5M6 14.5v5M18 7h-5M11 17H6',
  truck: 'M2 6h12v11H2V6Zm12 4h4l4 4v3h-8v-7ZM7 20a2 2 0 1 0 0-4 2 2 0 0 0 0 4Zm10 0a2 2 0 1 0 0-4 2 2 0 0 0 0 4Z',
  card: 'M2 6h20v13H2V6Zm0 4h20M6 15h4',
  route: 'M6 21a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM18 9a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM9 18h7a3 3 0 0 0 0-6H8a3 3 0 0 1 0-6h7',
  check: 'M4 12.5 9.5 18 20 6.5',
  heart: 'M12 20.5S3.5 15.6 3.5 9.3A4.8 4.8 0 0 1 12 6.3a4.8 4.8 0 0 1 8.5 3c0 6.3-8.5 11.2-8.5 11.2Z',
  home: 'M4 10.5 12 4l8 6.5V20h-5.5v-5.5h-5V20H4v-9.5Z',
  help: 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18Zm-2.6-11.3a2.6 2.6 0 1 1 3.9 2.3c-.8.5-1.3 1-1.3 2m0 2.8v.01',
  chat: 'M4 5h16v11H11l-4.5 4V16H4V5Zm4 4h8m-8 3.5h5',
  tag: 'M3.5 12.5V4h8.5l8.5 8.5-8 8-9-8Zm4.5-4v.01',
  returns: 'M4 9h11a5 5 0 0 1 0 10H8M8 5 4 9l4 4',
  shield: 'M12 3.5 5 6v5.5c0 4.3 2.9 7.4 7 9 4.1-1.6 7-4.7 7-9V6l-7-2.5Zm-3 8.3 2.2 2.2 4-4.2',
  down: 'M6 9.5l6 6 6-6',
  arrow: 'M4 12h16m-6-6 6 6-6 6',
  mail: 'M3 6h18v13H3V6Zm0 1 9 6.5L21 7',
  pause: 'M9 6v12m6-12v12',
  play: 'M8 5.5v13l10.5-6.5L8 5.5Z',
  grid: 'M4 4h6.5v6.5H4V4Zm9.5 0H20v6.5h-6.5V4ZM4 13.5h6.5V20H4v-6.5Zm9.5 0H20V20h-6.5v-6.5Z',
  eye: 'M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Zm9.5 2.8a2.8 2.8 0 1 0 0-5.6 2.8 2.8 0 0 0 0 5.6Z',
  'eye-off': 'M9.5 5.8A9 9 0 0 1 12 5.5c6 0 9.5 6.5 9.5 6.5a17 17 0 0 1-3 3.6M6.3 7.3A16.5 16.5 0 0 0 2.5 12S6 18.5 12 18.5a9 9 0 0 0 4.6-1.3M4 4l16 16',
  lock: 'M5.5 10.5h13V20.5h-13v-10Zm2.5 0V8a4 4 0 0 1 8 0v2.5m-4 4v2.5',
  trash: 'M4 7h16M9 7V4h6v3m-8 0 1 14h8l1-14',
} as const

export type IconName = keyof typeof PATHS
</script>

<script setup lang="ts">
defineProps<{ name: IconName; filled?: boolean }>()
</script>

<template>
  <svg viewBox="0 0 24 24" class="size-6 shrink-0" :fill="filled ? 'currentColor' : 'none'" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    <path :d="PATHS[name]" />
  </svg>
</template>
