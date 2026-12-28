<script setup lang="ts">
import { reactive, ref } from 'vue'
import { api, getData, toProblem } from '@/api/client'
import { useAction } from '@/composables/useAction'
import { useResource } from '@/composables/useResource'
import { useToasts } from '@/stores/toasts'
import { date, money, offer, plural } from '@/utils/format'
import FormField from '@/components/ui/FormField.vue'
import ModalDialog from '@/components/ui/ModalDialog.vue'
import PanelHeader from '@/components/panel/PanelHeader.vue'
import ProblemNote from '@/components/ui/ProblemNote.vue'
import ResourceState from '@/components/ui/ResourceState.vue'

interface Coupon {
  id: number
  code: string
  kind: 'percent' | 'amount'
  value: number
  min_subtotal_cents: number
  max_uses: number | null
  once_per_customer: boolean
  ends_at: string | null
  is_active: boolean
  uses: number
  discounted_cents: number
}

const toasts = useToasts()
const { data, problem, loading, reload } = useResource(() => getData<Coupon[]>('/admin/coupons'))
const editing = ref<number | 'new' | null>(null)
const saving = useAction()
/** Amounts are typed in pesos and sent in cents. */
const form = reactive({
  code: '', kind: 'percent', value: '' as number | string, min: '' as number | string, max_uses: '' as number | string,
  once_per_customer: true, ends_at: '', is_active: true,
})
/** The last day as the store counts it, wherever this panel is opened. */
const lastDay = (c: Coupon) => `${c.ends_at?.slice(0, 10)}T12:00:00`
const hasEnded = (c: Coupon) => !!c.ends_at && new Date(c.ends_at) < new Date()

function open(c?: Coupon) {
  saving.problem.value = null
  editing.value = c?.id ?? 'new'
  Object.assign(form, {
    code: c?.code ?? '', kind: c?.kind ?? 'percent', value: c ? (c.kind === 'amount' ? c.value / 100 : c.value) : '',
    min: c?.min_subtotal_cents ? c.min_subtotal_cents / 100 : '', max_uses: c?.max_uses ?? '',
    once_per_customer: c?.once_per_customer ?? true, ends_at: c?.ends_at?.slice(0, 10) ?? '', is_active: c?.is_active ?? true,
  })
}
async function save() {
  const body = {
    code: form.code, kind: form.kind, once_per_customer: form.once_per_customer, is_active: form.is_active,
    value: form.kind === 'amount' ? Math.round(Number(form.value) * 100) : Number(form.value),
    min_subtotal_cents: Math.round(Number(form.min || 0) * 100), max_uses: form.max_uses ? Number(form.max_uses) : null,
    ends_at: form.ends_at ? `${form.ends_at} 23:59:59` : null,
  }
  if (!(await saving.run(() => (editing.value === 'new' ? api.post('/admin/coupons', body) : api.put(`/admin/coupons/${editing.value}`, body))))) return
  editing.value = null
  toasts.show('Coupon saved.')
  await reload()
}
async function remove(c: Coupon) {
  try {
    await api.delete(`/admin/coupons/${c.id}`)
    toasts.show(`${c.code} deleted. Past orders keep their discount.`)
    await reload()
  } catch (error) {
    toasts.show(toProblem(error).message, true)
  }
}
</script>

<template>
  <PanelHeader title="Coupons"><button class="btn btn-main" @click="open()">New coupon</button></PanelHeader>
  <ResourceState :loading="loading" :problem="problem" :has-data="!!data" :empty="!data?.length" @retry="reload">
    <template #empty><p>Create the first coupon to offer a discount.</p></template>
    <div class="card overflow-x-auto">
      <table class="table">
        <thead><tr><th v-for="c in ['Code', 'Discount', 'Conditions', 'Used', 'State', '']" :key="c" scope="col">{{ c }}</th></tr></thead>
        <tbody>
          <tr v-for="c in data" :key="c.id">
            <td class="font-semibold">{{ c.code }}</td>
            <td class="whitespace-nowrap">{{ offer(c.kind, c.value) }}</td>
            <td class="min-w-52">
              <p v-if="c.min_subtotal_cents">From {{ money(c.min_subtotal_cents) }}</p>
              <p v-if="c.once_per_customer">Once per customer</p>
              <p v-if="c.max_uses">{{ plural(c.max_uses, 'use') }} at most</p>
              <p v-if="c.ends_at">Until {{ date(lastDay(c)) }}</p>
              <p v-if="!c.min_subtotal_cents && !c.once_per_customer && !c.max_uses && !c.ends_at" class="text-ink-soft">None</p>
            </td>
            <td class="whitespace-nowrap">{{ plural(c.uses, 'order') }}<p v-if="c.uses" class="text-ink-soft">{{ money(c.discounted_cents) }} off in total</p></td>
            <td><span class="rounded-md px-2.5 py-1 text-sm font-semibold" :class="c.is_active && !hasEnded(c) ? 'bg-foam' : 'bg-line'">{{ hasEnded(c) ? 'Ended' : c.is_active ? 'Active' : 'Paused' }}</span></td>
            <td class="text-right whitespace-nowrap"><button class="btn btn-line btn-sm" @click="open(c)">Edit</button><button class="link ml-4 text-[15px]" @click="remove(c)">Delete</button></td>
          </tr>
        </tbody>
      </table>
    </div>
  </ResourceState>
  <ModalDialog v-if="editing" :title="editing === 'new' ? 'New coupon' : 'Edit coupon'" @close="editing = null">
    <form class="grid gap-5 sm:grid-cols-2" @submit.prevent="save">
      <FormField v-model="form.code" class="sm:col-span-2 [&_input]:uppercase" label="Code" required maxlength="30" hint="Letters, numbers and dashes." :error="saving.problem.value?.fields.code" />
      <FormField v-model="form.kind" label="Type" :options="[{ value: 'percent', label: 'Percentage' }, { value: 'amount', label: 'Fixed amount' }]" />
      <FormField v-model="form.value" :label="form.kind === 'percent' ? 'Percent off' : 'Amount off (COP)'" type="number" min="1" :max="form.kind === 'percent' ? 100 : undefined" required :error="saving.problem.value?.fields.value" />
      <FormField v-model="form.min" label="Minimum purchase (optional)" type="number" min="0" :error="saving.problem.value?.fields.min_subtotal_cents" />
      <FormField v-model="form.max_uses" label="Total uses (optional)" type="number" min="1" :error="saving.problem.value?.fields.max_uses" />
      <FormField v-model="form.ends_at" label="Last day (optional)" type="date" :error="saving.problem.value?.fields.ends_at" />
      <div class="grid content-end gap-3 pb-1">
        <label class="flex cursor-pointer items-center gap-2.5 font-medium"><input v-model="form.once_per_customer" type="checkbox" class="size-5 accent-lagoon" />Once per customer</label>
        <label class="flex cursor-pointer items-center gap-2.5 font-medium"><input v-model="form.is_active" type="checkbox" class="size-5 accent-lagoon" />Active</label>
      </div>
      <ProblemNote class="sm:col-span-2" :problem="saving.problem.value" />
      <button class="btn btn-main justify-self-start" :disabled="saving.busy.value">Save coupon</button>
    </form>
  </ModalDialog>
</template>
