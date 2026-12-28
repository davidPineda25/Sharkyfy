<script setup lang="ts">
import { reactive } from 'vue'
import { api } from '@/api/client'
import type { Address } from '@/api/types'
import { useAction } from '@/composables/useAction'
import { useAuthStore } from '@/stores/auth'
import FormField from '@/components/ui/FormField.vue'
import ProblemNote from '@/components/ui/ProblemNote.vue'

const props = defineProps<{ address?: Address }>()
const emit = defineEmits<{ saved: [address: Address] }>()

const auth = useAuthStore()
const { busy, problem, run } = useAction()
const form = reactive({
  label: props.address?.label ?? 'Home',
  recipient: props.address?.recipient ?? auth.user?.name ?? '',
  phone: props.address?.phone ?? auth.user?.phone ?? '',
  line1: props.address?.line1 ?? '',
  line2: props.address?.line2 ?? '',
  city: props.address?.city ?? '',
  state: props.address?.state ?? '',
  postal_code: props.address?.postal_code ?? '',
  is_default: props.address?.is_default ?? false,
})

async function submit() {
  await run(async () => {
    const { data } = props.address
      ? await api.put<{ data: Address }>(`/addresses/${props.address.id}`, form)
      : await api.post<{ data: Address }>('/addresses', form)
    emit('saved', data.data)
  })
}
</script>

<template>
  <form class="grid gap-5 sm:grid-cols-2" @submit.prevent="submit">
    <FormField v-model="form.recipient" label="Who receives it" autocomplete="name" maxlength="120" required :error="problem?.fields.recipient" />
    <FormField v-model="form.phone" label="Phone" type="tel" autocomplete="tel" maxlength="30" required :error="problem?.fields.phone" />
    <FormField v-model="form.line1" class="sm:col-span-2" label="Address" autocomplete="address-line1" placeholder="Calle 85 # 11-53" maxlength="160" required :error="problem?.fields.line1" />
    <FormField v-model="form.line2" label="Apartment, tower (optional)" autocomplete="address-line2" maxlength="160" :error="problem?.fields.line2" />
    <FormField v-model="form.city" label="City" autocomplete="address-level2" maxlength="80" required :error="problem?.fields.city" />
    <FormField v-model="form.state" label="Department" autocomplete="address-level1" maxlength="80" required :error="problem?.fields.state" />
    <FormField v-model="form.postal_code" label="Postal code (optional)" autocomplete="postal-code" maxlength="20" :error="problem?.fields.postal_code" />
    <FormField v-model="form.label" label="Name for this address" maxlength="40" required :error="problem?.fields.label" />
    <label v-if="!address?.is_default" class="flex min-h-12 cursor-pointer items-center gap-2.5 self-end font-semibold"><input v-model="form.is_default" type="checkbox" class="size-5 accent-cobalt" />Use by default</label>
    <ProblemNote class="sm:col-span-2" :problem="problem" />
    <button class="btn btn-main justify-self-start sm:col-span-2" :disabled="busy">Save address</button>
  </form>
</template>
