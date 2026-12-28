<script setup lang="ts">
import { reactive, ref } from 'vue'
import { api, getData } from '@/api/client'
import { useAction } from '@/composables/useAction'
import { usePanelList } from '@/composables/usePanelList'
import { useResource } from '@/composables/useResource'
import { useToasts } from '@/stores/toasts'
import { capitalize, dateTime } from '@/utils/format'
import FormField from '@/components/ui/FormField.vue'
import ModalDialog from '@/components/ui/ModalDialog.vue'
import PanelHeader from '@/components/panel/PanelHeader.vue'
import PanelTable from '@/components/panel/PanelTable.vue'
import ProblemNote from '@/components/ui/ProblemNote.vue'

interface Row { variant_id: number; product_name: string; label: string | null; color_hex: string | null; sku: string; stock: number; is_low: boolean }
interface Movement { id: number; quantity: number; stock_after: number; reason: string; note: string | null; user: string | null; order_number: string | null; created_at: string }

const toasts = useToasts()
const { data, problem, loading, reload, search, filter, goTo } = usePanelList<Row>('/admin/inventory')
const low = filter('low')

const current = ref<Row | null>(null)
const history = useResource(
  () => (current.value ? getData<Movement[]>(`/admin/inventory/${current.value.variant_id}/movements`) : Promise.resolve([])),
  [() => current.value?.variant_id],
)
const form = reactive({ quantity: '' as number | string, reason: 'restock', note: '' })
const saving = useAction()

function open(row: Row) {
  saving.problem.value = null
  Object.assign(form, { quantity: '', reason: 'restock', note: '' })
  current.value = row
}
async function save() {
  const row = current.value
  if (!row) return
  const ok = await saving.run(async () => {
    const { data: response } = await api.post<{ data: { stock: number } }>(`/admin/inventory/${row.variant_id}/movements`, {
      ...form, quantity: Number(form.quantity), note: form.note || null,
    })
    toasts.show(`${row.product_name}: ${response.data.stock} in stock.`)
  })
  if (ok) {
    current.value = null
    await reload()
  }
}
</script>

<template>
  <PanelHeader title="Inventory">
    <input v-model="search" type="search" class="input w-56!" placeholder="Product or SKU" aria-label="Search inventory" />
    <label class="flex min-h-12 cursor-pointer items-center gap-2.5 font-semibold"><input type="checkbox" class="size-5 accent-cobalt" :checked="!!low" @change="low = low ? '' : '1'" />Only low stock</label>
  </PanelHeader>
  <PanelTable :list="data" :loading="loading" :problem="problem" empty="Nothing matches." :columns="['Product', 'Option', 'SKU', 'Stock', '']" @retry="reload" @go="goTo">
    <template #row="{ item: v }">
      <tr>
        <td class="font-semibold">{{ v.product_name }}</td>
        <td class="whitespace-nowrap"><span v-if="v.color_hex" class="mr-2 inline-block size-3.5 rounded-full align-[-2px] ring-1 ring-wine/20" :style="{ backgroundColor: v.color_hex }" />{{ v.label ?? 'Single option' }}</td>
        <td class="whitespace-nowrap">{{ v.sku }}</td>
        <td class="whitespace-nowrap tabular-nums" :class="{ 'font-semibold text-danger': v.is_low }">{{ v.stock }}{{ v.is_low ? ' (low)' : '' }}</td>
        <td class="text-right"><button class="btn btn-line btn-sm" @click="open(v)">Adjust</button></td>
      </tr>
    </template>
  </PanelTable>
  <ModalDialog v-if="current" :title="`${current.product_name} ${current.label ?? ''}`" @close="current = null">
    <form class="grid gap-5 sm:grid-cols-2" @submit.prevent="save">
      <FormField v-model="form.quantity" label="Units to add" type="number" step="1" required :hint="`Now: ${current.stock}. Use a minus sign to remove.`" :error="saving.problem.value?.fields.quantity" />
      <FormField v-model="form.reason" label="Reason" :options="[{ value: 'restock', label: 'New units arrived' }, { value: 'correction', label: 'Count correction' }, { value: 'damage', label: 'Damaged or lost' }]" />
      <FormField v-model="form.note" class="sm:col-span-2" label="Note (optional)" maxlength="160" :error="saving.problem.value?.fields.note" />
      <ProblemNote class="sm:col-span-2" :problem="saving.problem.value" />
      <button class="btn btn-main justify-self-start" :disabled="saving.busy.value">Save change</button>
    </form>
    <h3 class="mt-8 mb-2 text-lg">History</h3>
    <ul class="max-h-60 divide-y divide-line overflow-y-auto text-[15px]">
      <li v-for="m in history.data.value" :key="m.id" class="flex justify-between gap-4 py-2.5">
        <span>{{ capitalize(m.reason) }}<template v-if="m.order_number"> {{ m.order_number }}</template><template v-if="m.note">: {{ m.note }}</template><span class="block text-wine-soft">{{ dateTime(m.created_at) }}<template v-if="m.user">, {{ m.user }}</template></span></span>
        <span class="text-right font-semibold whitespace-nowrap tabular-nums">{{ m.quantity > 0 ? '+' : '' }}{{ m.quantity }}<span class="block font-normal text-wine-soft">{{ m.stock_after }} left</span></span>
      </li>
      <li v-if="history.data.value && !history.data.value.length" class="py-2.5 text-wine-soft">No changes recorded.</li>
    </ul>
  </ModalDialog>
</template>
