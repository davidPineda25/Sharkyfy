<script setup lang="ts">
import { money } from '@/utils/format'

defineProps<{ subtotal: number; shipping: number; total: number }>()
</script>

<template>
  <dl class="grid grid-cols-2 gap-y-2 tabular-nums">
    <dt>Subtotal</dt>
    <dd class="text-right">{{ money(subtotal) }}</dd>
    <dt>Shipping</dt>
    <dd class="text-right">{{ shipping ? money(shipping) : 'Free' }}</dd>
    <dt class="border-t border-line pt-3 text-lg font-semibold">Total</dt>
    <dd class="border-t border-line pt-3 text-right text-lg font-semibold">{{ money(total) }}</dd>
  </dl>
</template>
