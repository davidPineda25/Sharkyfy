<script setup lang="ts">
import { RouterLink } from 'vue-router'
</script>

<template>
  <section class="wrap grid min-h-[70vh] content-center justify-items-start gap-6 py-20">
    <h1 class="text-3xl sm:text-5xl">We cannot find this page</h1>
    <p class="max-w-md text-lg">The link may be old, or the product may no longer be on sale.</p>
    <RouterLink class="btn btn-main" to="/shop">Browse the shop</RouterLink>
  </section>
</template>
