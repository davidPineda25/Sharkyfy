<script setup lang="ts">
import { computed } from 'vue'
import { money } from '@/utils/format'
import { percentOff } from '@/utils/product'

const props = defineProps<{ price: number; before?: number | null; from?: boolean }>()
const percent = computed(() => percentOff(props.price, props.before ?? null))
</script>

<template>
  <p class="flex flex-wrap items-baseline gap-x-2">
    <span class="font-semibold"><span v-if="from" class="font-normal text-ink-soft">From </span>{{ money(price) }}</span>
    <template v-if="percent">
      <s class="text-[0.82em] text-ink-soft"><span class="sr-only">Before </span>{{ money(before!) }}</s>
      <slot />
    </template>
  </p>
</template>
