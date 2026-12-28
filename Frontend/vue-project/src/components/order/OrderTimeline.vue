<script setup lang="ts">
import { computed } from 'vue'
import type { Order, OrderStatus } from '@/api/types'
import { dateTime } from '@/utils/format'

const props = defineProps<{ order: Pick<Order, 'status' | 'history'> }>()

const STEPS: [OrderStatus, string][] = [
  ['pending', 'Order placed'], ['paid', 'Payment received'], ['preparing', 'Getting it ready'], ['shipped', 'On its way'], ['delivered', 'Delivered'],
]
const ENDINGS: Partial<Record<OrderStatus, string>> = { cancelled: 'Cancelled', refunded: 'Refunded' }

const steps = computed(() => {
  const done = new Map(props.order.history.map((h) => [h.status, h]))
  const isClosed = props.order.status in ENDINGS
  const list = STEPS.filter(([status]) => done.has(status) || !isClosed)
  if (isClosed) list.push([props.order.status, ENDINGS[props.order.status]!])
  return list.map(([status, label]) => ({ label, entry: done.get(status) }))
})
</script>

<template>
  <ol class="grid">
    <li v-for="(s, i) in steps" :key="s.label" class="relative grid grid-cols-[1.5rem_minmax(0,1fr)] gap-4 pb-6 last:pb-0">
      <span v-if="i < steps.length - 1" class="absolute top-4 bottom-0 left-[0.6875rem] w-0.5" :class="steps[i + 1]?.entry ? 'bg-lagoon' : 'bg-line'" />
      <span class="relative mt-1 ml-1 size-4 rounded-full border-2" :class="s.entry ? 'border-lagoon bg-lagoon' : 'border-line bg-white'" />
      <div>
        <p :class="s.entry ? 'font-semibold' : 'text-ink-soft'">{{ s.label }}</p>
        <p v-if="s.entry" class="text-[15px] text-ink-soft">{{ dateTime(s.entry.at) }}<template v-if="s.entry.by">, {{ s.entry.by }}</template></p>
      </div>
    </li>
  </ol>
</template>
