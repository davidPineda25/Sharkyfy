<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { RouterLink, type RouteLocationRaw } from 'vue-router'
import { useCatalogStore } from '@/stores/catalog'
import { money, offer } from '@/utils/format'
import { prefersCalm } from '@/utils/motion'
import { shopBy } from '@/config/menu'

const catalog = useCatalogStore()
const index = ref(0)
const held = ref(false)

const messages = computed(() => {
  const { info } = catalog
  const list: { text: string; action: string; to: RouteLocationRaw }[] = []
  if (info) list.push({ text: `Free shipping from ${money(info.free_shipping_from_cents)}`, action: 'See shipping', to: { name: 'legal', params: { page: 'shipping' } } })
  if (info?.welcome_offer) {
    const { code, kind, value } = info.welcome_offer
    list.push({ text: `${offer(kind, value)} your first order with ${code}`, action: 'Start shopping', to: { name: 'shop' } })
  }
  list.push({ text: 'New prices on selected products', action: 'See the deals', to: shopBy({ sale: '1' }) })
  return list
})
const current = computed(() => messages.value[index.value % messages.value.length]!)

let timer: ReturnType<typeof setInterval>
onMounted(() => {
  if (!prefersCalm()) timer = setInterval(() => held.value || index.value++, 5500)
})
onBeforeUnmount(() => clearInterval(timer))
</script>

<template>
  <div class="bg-ink text-sm text-white" role="region" aria-label="Announcements" @pointerenter="held = true" @pointerleave="held = false" @focusin="held = true" @focusout="held = false">
    <div class="wrap flex h-10 items-center justify-center overflow-hidden">
      <Transition name="notice" mode="out-in">
        <p :key="current.text" class="flex gap-2 whitespace-nowrap">{{ current.text }}<RouterLink :to="current.to" class="font-semibold text-foam underline-offset-4 hover:underline">{{ current.action }}</RouterLink></p>
      </Transition>
    </div>
  </div>
</template>

<style scoped>
.notice-enter-active,
.notice-leave-active {
  transition: all 0.28s ease;
}
.notice-enter-from {
  opacity: 0;
  transform: translateY(100%);
}
.notice-leave-to {
  opacity: 0;
  transform: translateY(-100%);
}
</style>
