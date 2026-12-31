<script setup lang="ts">
import { computed, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { shopBy } from '@/config/menu'
import { useCatalogStore } from '@/stores/catalog'
import { plural } from '@/utils/format'

/** The categories of one department side by side. The one under the pointer opens and the others make room. */
const catalog = useCatalogStore()
const picked = ref<string>()
const department = computed(() => catalog.departments.find((d) => d.name === picked.value) ?? catalog.departments[0])
</script>

<template>
  <section v-if="department" class="wrap" aria-labelledby="shelf-title">
    <header class="mb-7 flex flex-wrap items-end justify-between gap-x-8 gap-y-5">
      <h2 id="shelf-title" class="text-2xl sm:text-3xl">Shop by department</h2>
      <div class="-mx-4 flex gap-1.5 overflow-x-auto px-4 [scrollbar-width:none] sm:mx-0 sm:flex-wrap sm:px-0">
        <button v-for="d in catalog.departments" :key="d.name" class="chip shrink-0" :aria-pressed="d === department" @click="picked = d.name">{{ d.name }}</button>
      </div>
    </header>
    <div :key="department.name" class="shelf pop-in">
      <RouterLink v-for="c in department.categories" :key="c.id" :to="shopBy({ category: c.slug })" class="door">
        <img v-if="c.image" :src="c.image" alt="" loading="lazy" class="absolute inset-0 size-full object-cover" />
        <span class="relative mt-auto w-full bg-linear-to-t from-ink/90 via-ink/60 to-transparent px-4 pt-20 pb-4 text-white">
          <span class="block text-base leading-tight font-semibold sm:text-lg">{{ c.name }}</span>
          <span class="mt-0.5 block text-sm">{{ plural(c.products_count ?? 0, 'product') }}</span>
        </span>
      </RouterLink>
    </div>
  </section>
</template>

<style scoped>
.shelf {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 0.75rem;
}
.door {
  position: relative;
  display: flex;
  overflow: hidden;
  aspect-ratio: 4 / 5;
  border-radius: 0.75rem;
  background: var(--color-abyss);
}
.door:first-child:nth-last-child(odd) {
  grid-column: span 2;
  aspect-ratio: 8 / 5;
}
@media (min-width: 64rem) {
  .shelf {
    display: flex;
    height: 27rem;
  }
  .door,
  .door:first-child:nth-last-child(odd) {
    flex: 1 1 0;
    aspect-ratio: auto;
    transition: flex-grow 0.55s cubic-bezier(0.16, 1, 0.3, 1);
  }
  /* While nothing is under the pointer, the first one is open. */
  .shelf:not(:hover) .door:first-child,
  .shelf .door:hover,
  .shelf .door:focus-visible {
    flex-grow: 2.4;
  }
}
</style>
