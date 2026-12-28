<script setup lang="ts">
import { api, toProblem } from '@/api/client'
import { usePanelList } from '@/composables/usePanelList'
import { useAuthStore } from '@/stores/auth'
import { useToasts } from '@/stores/toasts'
import { capitalize, date } from '@/utils/format'
import PanelHeader from '@/components/panel/PanelHeader.vue'
import PanelTable from '@/components/panel/PanelTable.vue'

interface Row { id: number; name: string; email: string; role: string; is_active: boolean; orders_count: number; created_at: string }
const ROLES = ['admin', 'editor', 'customer']

const auth = useAuthStore()
const toasts = useToasts()
const { data, problem, loading, reload, search, filter, goTo } = usePanelList<Row>('/admin/users')
const role = filter('role')

async function update(user: Row, changes: Partial<Pick<Row, 'role' | 'is_active'>>) {
  const access = { role: user.role, is_active: user.is_active, ...changes }
  try {
    await api.put(`/admin/users/${user.id}/access`, access)
    toasts.show(access.is_active ? `${user.name} is now ${access.role}.` : `${user.name} can no longer log in.`)
  } catch (error) {
    toasts.show(toProblem(error).message, true)
  }
  await reload()
}
</script>

<template>
  <PanelHeader title="Users">
    <input v-model="search" type="search" class="input w-56!" placeholder="Name or email" aria-label="Search users" />
    <select v-model="role" class="input w-auto!" aria-label="Role"><option value="">Any role</option><option v-for="r in ROLES" :key="r" :value="r">{{ capitalize(r) }}</option></select>
  </PanelHeader>
  <PanelTable :list="data" :loading="loading" :problem="problem" empty="No users match." :columns="['Person', 'Since', 'Orders', 'Role', '']" @retry="reload" @go="goTo">
    <template #row="{ item: u }">
      <tr>
        <td><p class="font-semibold">{{ u.name }}<span v-if="!u.is_active" class="ml-2 rounded-full bg-line px-2.5 text-sm">Disabled</span></p><p class="text-wine-soft">{{ u.email }}</p></td>
        <td class="whitespace-nowrap">{{ date(u.created_at) }}</td>
        <td class="tabular-nums">{{ u.orders_count }}</td>
        <td><select class="input min-h-10! w-auto!" :value="u.role" :disabled="u.id === auth.user?.id" :aria-label="`Role of ${u.name}`" @change="update(u, { role: ($event.target as HTMLSelectElement).value })"><option v-for="r in ROLES" :key="r" :value="r">{{ capitalize(r) }}</option></select></td>
        <td class="text-right"><button v-if="u.id !== auth.user?.id" class="btn btn-line btn-sm" @click="update(u, { is_active: !u.is_active })">{{ u.is_active ? 'Disable' : 'Enable' }}</button><span v-else class="text-wine-soft">You</span></td>
      </tr>
    </template>
  </PanelTable>
</template>
