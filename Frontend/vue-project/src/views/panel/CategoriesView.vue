<script setup lang="ts">
import { reactive, ref } from 'vue'
import { api, getData, toProblem } from '@/api/client'
import type { Category } from '@/api/types'
import { useAction } from '@/composables/useAction'
import { useResource } from '@/composables/useResource'
import { useCatalogStore } from '@/stores/catalog'
import { useToasts } from '@/stores/toasts'
import { plural } from '@/utils/format'
import FormField from '@/components/ui/FormField.vue'
import ModalDialog from '@/components/ui/ModalDialog.vue'
import PanelHeader from '@/components/panel/PanelHeader.vue'
import ProblemNote from '@/components/ui/ProblemNote.vue'
import ResourceState from '@/components/ui/ResourceState.vue'

const toasts = useToasts()
const catalog = useCatalogStore()
const { data, problem, loading, reload } = useResource(() => getData<Category[]>('/admin/categories'))
const editing = ref<number | 'new' | null>(null)
const form = reactive({ name: '', description: '', color_hex: '#b9f3e8', position: 0, is_active: true })
const saving = useAction()

function open(category?: Category) {
  saving.problem.value = null
  editing.value = category?.id ?? 'new'
  Object.assign(form, {
    name: category?.name ?? '', description: category?.description ?? '', color_hex: category?.color_hex ?? '#b9f3e8',
    position: category?.position ?? data.value?.length ?? 0, is_active: category?.is_active ?? true,
  })
}
async function refresh(message: string) {
  toasts.show(message)
  await Promise.all([reload(), catalog.load()])
}
async function save() {
  const ok = await saving.run(() => (editing.value === 'new' ? api.post('/admin/categories', form) : api.put(`/admin/categories/${editing.value}`, form)))
  if (!ok) return
  editing.value = null
  await refresh('Category saved.')
}
async function remove(category: Category) {
  try {
    await api.delete(`/admin/categories/${category.id}`)
    await refresh(`${category.name} deleted.`)
  } catch (error) {
    toasts.show(toProblem(error).message, true)
  }
}
</script>

<template>
  <PanelHeader title="Categories"><button class="btn btn-main" @click="open()">New category</button></PanelHeader>
  <ResourceState :loading="loading" :problem="problem" :has-data="!!data" :empty="!data?.length" @retry="reload">
    <template #empty><p>Create the first category to publish products.</p></template>
    <ul class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
      <li v-for="c in data" :key="c.id" class="flex min-h-52 flex-col rounded-2xl p-6" :style="{ backgroundColor: c.color_hex }">
        <h2 class="text-2xl">{{ c.name }}</h2>
        <p class="mt-2 text-[15px]">{{ c.description }}</p>
        <p class="mt-auto pt-4 font-semibold">{{ plural(c.products_count ?? 0, 'product') }}{{ c.is_active ? '' : ', hidden' }}</p>
        <div class="mt-2 flex gap-5"><button class="font-semibold underline underline-offset-4" @click="open(c)">Edit</button><button class="font-semibold underline underline-offset-4" @click="remove(c)">Delete</button></div>
      </li>
    </ul>
  </ResourceState>
  <ModalDialog v-if="editing" :title="editing === 'new' ? 'New category' : 'Edit category'" @close="editing = null">
    <form class="grid gap-5" @submit.prevent="save">
      <FormField v-model="form.name" label="Name" required maxlength="80" :error="saving.problem.value?.fields.name" />
      <FormField v-model="form.description" label="Description" maxlength="255" :error="saving.problem.value?.fields.description" />
      <div class="grid grid-cols-2 gap-5">
        <FormField v-model="form.color_hex" label="Background color" type="color" hint="Pick a light one: the text on it is dark." class="[&_input]:p-1!" />
        <FormField v-model.number="form.position" label="Order in the menu" type="number" min="0" max="999" :error="saving.problem.value?.fields.position" />
      </div>
      <label class="flex cursor-pointer items-center gap-2.5 font-semibold"><input v-model="form.is_active" type="checkbox" class="size-5 accent-lagoon" />Show in the store</label>
      <ProblemNote :problem="saving.problem.value" />
      <button class="btn btn-main justify-self-start" :disabled="saving.busy.value">Save category</button>
    </form>
  </ModalDialog>
</template>
