<script setup lang="ts">
import SharkFin from './SharkFin.vue'

defineProps<{ rating: number }>()
</script>

<template>
  <span class="inline-flex gap-0.5" role="img" :aria-label="`${rating} out of 5`">
    <SharkFin v-for="n in 5" :key="n" class="h-3.5 w-4" :class="n <= Math.round(rating) ? 'text-lagoon' : 'text-line'" />
  </span>
</template>
