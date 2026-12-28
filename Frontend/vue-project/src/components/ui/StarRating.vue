<script setup lang="ts">
defineProps<{ rating: number }>()
const STAR = 'M10 1.6l2.6 5.3 5.8.8-4.2 4.1 1 5.8L10 14.9l-5.2 2.7 1-5.8L1.6 7.7l5.8-.8z'
</script>

<template>
  <span class="relative inline-flex align-middle text-ink/15" role="img" :aria-label="`${rating} out of 5 stars`">
    <svg v-for="n in 5" :key="n" viewBox="0 0 20 20" class="size-[1.05em]" fill="currentColor" aria-hidden="true"><path :d="STAR" /></svg>
    <!-- The same five stars in color, cut at the exact rating. -->
    <span class="absolute inset-0 flex overflow-hidden text-reef" :style="{ width: `${(rating / 5) * 100}%` }" aria-hidden="true">
      <svg v-for="n in 5" :key="n" viewBox="0 0 20 20" class="size-[1.05em] shrink-0" fill="currentColor"><path :d="STAR" /></svg>
    </span>
  </span>
</template>
