<script setup lang="ts">
defineProps<{ count: number }>()
</script>

<template>
  <div v-for="n in count" :key="n" class="grid gap-3" aria-hidden="true">
    <div class="bone aspect-square rounded-3xl!" />
    <div class="bone h-5 w-3/4" />
    <div class="bone h-4 w-1/2" />
  </div>
</template>
