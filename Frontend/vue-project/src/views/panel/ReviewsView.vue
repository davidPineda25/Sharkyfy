<script setup lang="ts">
import { RouterLink } from 'vue-router'
import { api, toProblem } from '@/api/client'
import type { Review } from '@/api/types'
import { usePanelList } from '@/composables/usePanelList'
import { useToasts } from '@/stores/toasts'
import { date } from '@/utils/format'
import PanelHeader from '@/components/panel/PanelHeader.vue'
import PanelTable from '@/components/panel/PanelTable.vue'
import RatingFins from '@/components/ui/RatingFins.vue'

type Row = Review & { product_name: string; product_slug: string; is_visible: boolean }

const toasts = useToasts()
const { data, problem, loading, reload, filter, goTo } = usePanelList<Row>('/admin/reviews')
const visible = filter('visible')

async function toggle(review: Row) {
  try {
    await api.put(`/admin/reviews/${review.id}/visibility`, { is_visible: !review.is_visible })
    toasts.show(review.is_visible ? 'Review hidden from the store.' : 'Review visible again.')
  } catch (error) {
    toasts.show(toProblem(error).message, true)
  }
  await reload()
}
</script>

<template>
  <PanelHeader title="Reviews"><select v-model="visible" class="input w-auto!" aria-label="Visibility"><option value="">All</option><option value="1">Visible</option><option value="0">Hidden</option></select></PanelHeader>
  <PanelTable :list="data" :loading="loading" :problem="problem" empty="No reviews here." :columns="['Review', 'Product', 'Date', '']" @retry="reload" @go="goTo">
    <template #row="{ item: r }">
      <tr :class="{ 'text-wine-soft': !r.is_visible }">
        <td class="max-w-xl min-w-72"><p class="flex items-center gap-2 font-semibold"><RatingFins :rating="r.rating" />{{ r.author }}<span v-if="!r.is_visible" class="rounded-full bg-line px-2.5 text-sm">Hidden</span></p><p class="mt-1">{{ r.body }}</p></td>
        <td><RouterLink class="link" :to="{ name: 'product', params: { slug: r.product_slug } }">{{ r.product_name }}</RouterLink></td>
        <td class="whitespace-nowrap">{{ date(r.created_at) }}</td>
        <td class="text-right"><button class="btn btn-line btn-sm" @click="toggle(r)">{{ r.is_visible ? 'Hide' : 'Show' }}</button></td>
      </tr>
    </template>
  </PanelTable>
</template>
