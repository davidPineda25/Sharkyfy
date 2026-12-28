<script setup lang="ts">
import { computed } from 'vue'
import { capitalize } from '@/utils/format'

const props = defineProps<{ status: string }>()

const LABELS: Record<string, string> = { pending: 'Awaiting payment', open: 'Waiting for us' }
const TONES: Record<string, string> = {
  pending: 'bg-white ring-2 ring-inset ring-reef', paid: 'bg-foam', preparing: 'bg-foam/40', shipped: 'bg-reef/40',
  delivered: 'bg-lagoon text-white', approved: 'bg-lagoon text-white', active: 'bg-lagoon text-white',
  declined: 'bg-ink text-white', cancelled: 'bg-line', refunded: 'bg-line', draft: 'bg-white ring-2 ring-inset ring-reef', archived: 'bg-line',
  open: 'bg-foam', answered: 'bg-lagoon text-white', closed: 'bg-line',
}
const label = computed(() => LABELS[props.status] ?? capitalize(props.status))
</script>

<template>
  <span class="inline-block rounded-md px-2.5 py-1 text-sm font-semibold whitespace-nowrap" :class="TONES[status] ?? 'bg-line'">{{ label }}</span>
</template>
