<script setup lang="ts">
import { ref } from 'vue'
import { RouterLink } from 'vue-router'
import { getPage } from '@/api/client'
import type { CustomerOrder } from '@/api/types'
import { useResource } from '@/composables/useResource'
import { date, money } from '@/utils/format'
import AccountShell from '@/components/account/AccountShell.vue'
import PageNav from '@/components/ui/PageNav.vue'
import ProductThumb from '@/components/product/ProductThumb.vue'
import ResourceState from '@/components/ui/ResourceState.vue'
import StatusTag from '@/components/ui/StatusTag.vue'

const page = ref(1)
const { data, problem, loading, reload } = useResource(() => getPage<CustomerOrder>('/orders', { page: page.value }), [page])
</script>

<template>
  <AccountShell title="Orders">
    <ResourceState :loading="loading" :problem="problem" :has-data="!!data" :empty="!data?.data.length" @retry="reload">
      <template #empty>
        <p class="text-lg">You have not ordered anything yet.</p>
        <RouterLink class="btn btn-main" to="/shop">Browse the shop</RouterLink>
      </template>
      <ul class="grid gap-4">
        <li v-for="o in data?.data" :key="o.number">
          <RouterLink :to="{ name: 'order', params: { number: o.number } }" class="flex flex-wrap items-center gap-x-6 gap-y-3 rounded-fin border-2 border-line p-5 hover:border-wine">
            <div class="flex -space-x-4"><div v-for="i in o.items.slice(0, 3)" :key="i.sku" class="w-18 overflow-hidden rounded-full border-2 border-white bg-mist"><ProductThumb :model-key="i.model_key" :color="i.color_hex" name="" /></div></div>
            <div class="min-w-48 flex-1">
              <p class="font-semibold">{{ o.items.map((i) => i.product_name).join(', ') }}</p>
              <p class="text-[15px] text-wine-soft">{{ o.number }}, {{ date(o.placed_at) }}</p>
            </div>
            <StatusTag :status="o.status" />
            <span class="font-semibold tabular-nums">{{ money(o.total_cents) }}</span>
          </RouterLink>
        </li>
      </ul>
      <PageNav :page="data?.meta.page ?? 1" :last-page="data?.meta.last_page ?? 1" @go="page = $event" />
    </ResourceState>
  </AccountShell>
</template>
