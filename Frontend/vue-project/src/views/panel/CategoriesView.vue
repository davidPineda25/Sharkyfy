<script setup lang="ts">
import { computed, reactive, ref } from 'vue'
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
const departments = computed(() => [...new Set(data.value?.flatMap((c) => c.department ?? []))])
const editing = ref<number | 'new' | null>(null)
const form = reactive({ name: '', description: '', department: '', color_hex: '#b9f3e8', position: 0, is_active: true })
const saving = useAction()

function open(category?: Category) {
  saving.problem.value = null
  editing.value = category?.id ?? 'new'
  Object.assign(form, {
    name: category?.name ?? '', description: category?.description ?? '', department: category?.department ?? '', color_hex: category?.color_hex ?? '#b9f3e8',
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
async function upload(category: Category, event: Event) {
  const input = event.target as HTMLInputElement
  const file = input.files?.[0]
  if (!file) return
  const body = new FormData()
  body.append('image', file)
  try {
    await api.post(`/admin/categories/${category.id}/image`, body)
    await refresh('Photo saved.')
  } catch (error) {
    toasts.show(toProblem(error).message, true)
  }
  input.value = ''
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
      <li v-for="c in data" :key="c.id" class="card flex flex-col overflow-hidden">
        <img v-if="c.image" :src="c.image" alt="" class="aspect-[16/10] w-full object-cover" loading="lazy" />
        <div v-else class="aspect-[16/10]" :style="{ backgroundColor: c.color_hex }" />
        <div class="flex flex-1 flex-col p-5">
          <p class="text-sm text-ink-soft">{{ c.department ?? 'No department' }}</p>
          <h2 class="text-xl">{{ c.name }}</h2>
          <p class="mt-2 text-[15px]">{{ c.description }}</p>
          <p class="mt-auto pt-4 font-semibold">{{ plural(c.products_count ?? 0, 'product') }}{{ c.is_active ? '' : ', hidden' }}</p>
          <div class="mt-3 flex flex-wrap gap-x-5 gap-y-2 text-[15px]">
            <button class="link" @click="open(c)">Edit</button>
            <label class="link cursor-pointer has-focus-visible:outline-3 has-focus-visible:outline-reef">{{ c.image ? 'Change photo' : 'Add photo' }}<input type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="upload(c, $event)" /></label>
            <button class="link" @click="remove(c)">Delete</button>
          </div>
        </div>
      </li>
    </ul>
  </ResourceState>
  <ModalDialog v-if="editing" :title="editing === 'new' ? 'New category' : 'Edit category'" @close="editing = null">
    <form class="grid gap-5" @submit.prevent="save">
      <FormField v-model="form.name" label="Name" required maxlength="80" :error="saving.problem.value?.fields.name" />
      <FormField v-model="form.description" label="Description" maxlength="255" :error="saving.problem.value?.fields.description" />
      <FormField v-model="form.department" label="Department" maxlength="40" list="departments" hint="The group in the main menu. Write a new one to create it." :error="saving.problem.value?.fields.department" />
      <datalist id="departments"><option v-for="d in departments" :key="d" :value="d" /></datalist>
      <div class="grid grid-cols-2 gap-5">
        <FormField v-model="form.color_hex" label="Color" type="color" hint="Shown while the category has no photo." class="[&_input]:p-1!" />
        <FormField v-model.number="form.position" label="Order in the menu" type="number" min="0" max="999" :error="saving.problem.value?.fields.position" />
      </div>
      <label class="flex cursor-pointer items-center gap-2.5 font-semibold"><input v-model="form.is_active" type="checkbox" class="size-5 accent-lagoon" />Show in the store</label>
      <ProblemNote :problem="saving.problem.value" />
      <button class="btn btn-main justify-self-start" :disabled="saving.busy.value">Save category</button>
    </form>
  </ModalDialog>
</template>
