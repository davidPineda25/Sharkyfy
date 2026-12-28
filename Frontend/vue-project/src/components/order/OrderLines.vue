<script setup lang="ts">
import { RouterLink } from 'vue-router'
import type { OrderItem } from '@/api/types'
import { money } from '@/utils/format'
import ProductThumb from '@/components/product/ProductThumb.vue'

defineProps<{ items: OrderItem[] }>()
</script>

<template>
  <ul class="divide-y divide-line">
    <li v-for="i in items" :key="i.sku" class="grid grid-cols-[4.5rem_minmax(0,1fr)_auto] items-center gap-4 py-4">
      <div class="overflow-hidden rounded-fin-sm bg-mist"><ProductThumb :model-key="i.model_key" :color="i.color_hex" name="" /></div>
      <div>
        <RouterLink class="font-semibold hover:text-cobalt" :to="{ name: 'product', params: { slug: i.product_slug } }">{{ i.product_name }}</RouterLink>
        <p class="text-[15px] text-wine-soft"><template v-if="i.variant_label">{{ i.variant_label }}, </template>{{ i.quantity }} × {{ money(i.unit_price_cents) }}</p>
      </div>
      <span class="font-semibold tabular-nums">{{ money(i.unit_price_cents * i.quantity) }}</span>
    </li>
  </ul>
</template>
