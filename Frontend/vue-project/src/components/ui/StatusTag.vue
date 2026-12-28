<script setup lang="ts">
import { computed } from 'vue'
import { capitalize } from '@/utils/format'

const props = defineProps<{ status: string }>()

const LABELS: Record<string, string> = { pending: 'Awaiting payment' }
const TONES: Record<string, string> = {
  pending: 'bg-tiger/35', paid: 'bg-lemon', preparing: 'bg-lemon/50', shipped: 'bg-[#8fb4ff]/50',
  delivered: 'bg-cobalt text-white', approved: 'bg-cobalt text-white', active: 'bg-cobalt text-white',
  declined: 'bg-danger text-white', cancelled: 'bg-line', refunded: 'bg-goblin/50', draft: 'bg-tiger/35', archived: 'bg-line',
}
const label = computed(() => LABELS[props.status] ?? capitalize(props.status))
</script>

<template>
  <span class="inline-block rounded-full px-3 py-1 text-sm font-semibold whitespace-nowrap" :class="TONES[status] ?? 'bg-line'">{{ label }}</span>
</template>
