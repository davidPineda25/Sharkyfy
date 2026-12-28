<script setup lang="ts">
import { RouterLink } from 'vue-router'
import type { ProductSummary } from '@/api/types'
import { usePanelList } from '@/composables/usePanelList'
import { money } from '@/utils/format'
import PanelHeader from '@/components/panel/PanelHeader.vue'
import PanelTable from '@/components/panel/PanelTable.vue'
import ProductThumb from '@/components/product/ProductThumb.vue'
import StatusTag from '@/components/ui/StatusTag.vue'

const { data, problem, loading, reload, search, filter, goTo } = usePanelList<ProductSummary>('/admin/products')
const status = filter('status')
</script>

<template>
  <PanelHeader title="Products">
    <input v-model="search" type="search" class="input w-56!" placeholder="Search products" aria-label="Search products" />
    <select v-model="status" class="input w-auto!" aria-label="Status"><option value="">Any status</option><option value="active">Active</option><option value="draft">Draft</option><option value="archived">Archived</option></select>
    <RouterLink class="btn btn-lemon" :to="{ name: 'panel-product', params: { id: 'new' } }">New product</RouterLink>
  </PanelHeader>
  <PanelTable :list="data" :loading="loading" :problem="problem" empty="No products match." :columns="['Product', 'Categories', 'Price', 'Stock', 'Status']" @retry="reload" @go="goTo">
    <template #row="{ item: p }">
      <tr>
        <td><RouterLink class="flex min-w-56 items-center gap-3 font-semibold hover:text-cobalt" :to="{ name: 'panel-product', params: { id: p.id } }"><span class="w-14 shrink-0 overflow-hidden rounded-lg text-[0]" :style="{ backgroundColor: p.categories[0]?.color_hex ?? '#f6f1f3' }"><ProductThumb :model-key="p.model_key" :color="p.colors[0]?.hex" :image="p.image" :name="p.name" /></span>{{ p.name }}</RouterLink></td>
        <td>{{ p.categories.map((c) => c.name).join(', ') || 'None' }}</td>
        <td class="whitespace-nowrap tabular-nums">{{ money(p.min_price_cents) }}</td>
        <td class="tabular-nums" :class="{ 'font-semibold text-danger': !p.stock }">{{ p.stock }}</td>
        <td><StatusTag :status="p.status" /></td>
      </tr>
    </template>
  </PanelTable>
</template>
