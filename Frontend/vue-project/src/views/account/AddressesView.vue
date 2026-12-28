<script setup lang="ts">
import { ref } from 'vue'
import { api, getData, toProblem } from '@/api/client'
import type { Address } from '@/api/types'
import { useResource } from '@/composables/useResource'
import { useToasts } from '@/stores/toasts'
import AccountShell from '@/components/account/AccountShell.vue'
import AddressForm from '@/components/account/AddressForm.vue'
import AddressLines from '@/components/account/AddressLines.vue'
import ModalDialog from '@/components/ui/ModalDialog.vue'
import ResourceState from '@/components/ui/ResourceState.vue'

const toasts = useToasts()
const { data, problem, loading, reload } = useResource(() => getData<Address[]>('/addresses'))
const editing = ref<Address | 'new' | null>(null)

async function remove(address: Address) {
  try {
    await api.delete(`/addresses/${address.id}`)
    toasts.show(`${address.label} deleted.`)
  } catch (error) {
    toasts.show(toProblem(error).message, true)
  }
  await reload()
}
function saved() {
  editing.value = null
  toasts.show('Address saved.')
  void reload()
}
</script>

<template>
  <AccountShell title="Addresses">
    <ResourceState :loading="loading" :problem="problem" :has-data="!!data" :empty="!data?.length" @retry="reload">
      <template #empty>
        <p class="text-lg">Save an address to check out faster.</p>
        <button class="btn btn-main" @click="editing = 'new'">Add an address</button>
      </template>
      <ul class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        <li v-for="a in data" :key="a.id" class="flex flex-col rounded-fin border-2 p-6" :class="a.is_default ? 'border-wine' : 'border-line'">
          <h2 class="mb-3 flex items-center gap-3 text-xl">{{ a.label }}<span v-if="a.is_default" class="rounded-full bg-lemon px-3 py-1 font-sans text-sm font-semibold tracking-normal">Default</span></h2>
          <AddressLines :address="a" />
          <div class="mt-auto flex gap-5 pt-5">
            <button class="link" @click="editing = a">Edit</button>
            <button class="link hover:text-danger!" @click="remove(a)">Delete</button>
          </div>
        </li>
      </ul>
      <button class="btn btn-main mt-8" @click="editing = 'new'">Add an address</button>
    </ResourceState>
    <ModalDialog v-if="editing" :title="editing === 'new' ? 'New address' : 'Edit address'" @close="editing = null">
      <AddressForm :address="editing === 'new' ? undefined : editing" @saved="saved" />
    </ModalDialog>
  </AccountShell>
</template>
