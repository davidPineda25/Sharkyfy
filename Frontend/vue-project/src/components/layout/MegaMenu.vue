<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import { HIGHLIGHTS, shopBy } from '@/config/menu'
import { useCatalogStore } from '@/stores/catalog'
import { plural } from '@/utils/format'
import IconGlyph from '@/components/ui/IconGlyph.vue'

const catalog = useCatalogStore()
const route = useRoute()
const open = ref<string | null>(null)
const department = computed(() => catalog.departments.find((d) => d.name === open.value))
const inDepartment = (name: string) => route.name === 'shop'
  && (route.query.department === name || catalog.departments.find((d) => d.name === name)?.categories.some((c) => c.slug === route.query.category))

// A short wait keeps the panel from flashing while the pointer only passes by.
let timer: ReturnType<typeof setTimeout>
function plan(name: string | null) {
  clearTimeout(timer)
  timer = setTimeout(() => (open.value = name), open.value && name ? 60 : 160)
}
function close() {
  clearTimeout(timer)
  open.value = null
}
watch(() => route.fullPath, close)
</script>

<template>
  <nav class="border-b border-line bg-white" aria-label="Departments" @pointerleave="plan(null)" @keydown.esc="close" @focusout="!($event.currentTarget as HTMLElement).contains($event.relatedTarget as Node) && close()">
    <div class="wrap flex h-12 items-center gap-1 text-[15px] font-medium">
      <div v-for="d in catalog.departments" :key="d.name" class="flex h-full items-center first:-ml-3" @pointerenter="plan(d.categories.length > 1 ? d.name : null)">
        <RouterLink :to="d.categories.length > 1 ? shopBy({ department: d.name }) : shopBy({ category: d.categories[0]!.slug })" class="tab" :class="{ 'is-on': open === d.name || inDepartment(d.name) }">{{ d.name }}</RouterLink>
        <button v-if="d.categories.length > 1" class="-ml-2.5 grid size-7 place-items-center" :aria-label="`${d.name} categories`" :aria-expanded="open === d.name" @click="open = open === d.name ? null : d.name"><IconGlyph name="down" class="size-3.5! transition-transform" :class="{ 'rotate-180': open === d.name }" /></button>
      </div>
      <span v-if="catalog.departments.length" class="mx-2 h-5 w-px bg-line" />
      <RouterLink v-for="l in HIGHLIGHTS" :key="l.label" :to="l.to" class="tab" :class="{ 'max-xl:hidden!': l.label !== 'Deals' }" @pointerenter="plan(null)">{{ l.label }}</RouterLink>
      <div class="-mr-3 ml-auto flex h-full items-center" @pointerenter="plan(null)">
        <RouterLink :to="{ name: 'track' }" class="tab max-2xl:hidden!">Track an order</RouterLink>
        <RouterLink :to="{ name: 'support' }" class="tab" :class="{ 'is-on': route.name === 'support' }">Support</RouterLink>
      </div>
    </div>

    <Transition name="panel">
      <div v-if="department" class="absolute inset-x-0 top-full border-b border-line bg-white shadow-lift" @pointerenter="plan(open)">
        <div class="wrap grid grid-cols-[13rem_minmax(0,1fr)] gap-10 py-8">
          <div class="flex flex-col">
            <p class="font-display text-xl font-semibold tracking-tight">{{ department.name }}</p>
            <RouterLink v-for="c in department.categories" :key="c.id" :to="shopBy({ category: c.slug })" class="mt-2 hover:text-lagoon first-of-type:mt-4">{{ c.name }}</RouterLink>
            <RouterLink :to="shopBy({ department: department.name })" class="link mt-auto pt-5">Shop all {{ department.name.toLowerCase() }}</RouterLink>
          </div>
          <div class="grid gap-4" :style="{ gridTemplateColumns: `repeat(${Math.max(4, department.categories.length)}, minmax(0, 1fr))` }">
            <RouterLink v-for="c in department.categories" :key="c.id" :to="shopBy({ category: c.slug })" class="group" tabindex="-1">
              <span class="block overflow-hidden rounded-xl bg-mist"><img v-if="c.image" :src="c.image" alt="" width="900" height="900" class="aspect-[4/5] h-auto w-full object-cover transition-transform duration-500 group-hover:scale-105" /><span v-else class="block aspect-[4/5]" :style="{ backgroundColor: c.color_hex }" /></span>
              <span class="mt-2.5 block text-[15px] font-semibold">{{ c.name }}</span>
              <span class="block text-sm text-ink-soft">{{ plural(c.products_count ?? 0, 'product') }}</span>
            </RouterLink>
          </div>
        </div>
      </div>
    </Transition>
  </nav>
</template>

<style scoped>
.tab {
  position: relative;
  display: flex;
  align-items: center;
  height: 100%;
  padding: 0 0.75rem;
  white-space: nowrap;
}
.tab::after {
  content: '';
  position: absolute;
  inset: auto 0.75rem -1px;
  height: 2px;
  background: var(--color-reef);
  transform: scaleX(0);
  transform-origin: left;
  transition: transform 0.25s ease;
}
.tab:hover::after,
.tab.is-on::after {
  transform: scaleX(1);
}
.panel-enter-active,
.panel-leave-active {
  transition:
    opacity 0.18s ease,
    transform 0.22s ease;
}
.panel-enter-from,
.panel-leave-to {
  opacity: 0;
  transform: translateY(-6px);
}
</style>
