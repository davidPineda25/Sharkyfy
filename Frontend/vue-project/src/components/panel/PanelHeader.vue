<script setup lang="ts">
defineProps<{ title: string }>()
</script>

<template>
  <header class="mb-6 flex flex-wrap items-center justify-between gap-4">
    <h1 class="text-2xl sm:text-3xl">{{ title }}</h1>
    <div class="flex flex-wrap items-center gap-3"><slot /></div>
  </header>
</template>
