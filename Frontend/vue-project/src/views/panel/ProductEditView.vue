<script setup lang="ts">
import { computed, reactive, ref } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import { api, getData, toProblem } from '@/api/client'
import type { Category, Product, ProductImage } from '@/api/types'
import { useAction } from '@/composables/useAction'
import { useResource } from '@/composables/useResource'
import { useToasts } from '@/stores/toasts'
import FormField from '@/components/ui/FormField.vue'
import IconGlyph from '@/components/ui/IconGlyph.vue'
import PanelHeader from '@/components/panel/PanelHeader.vue'
import ProblemNote from '@/components/ui/ProblemNote.vue'
import ResourceState from '@/components/ui/ResourceState.vue'
import { capitalize } from '@/utils/format'

const props = defineProps<{ id: string }>()

interface VariantRow {
  key: number
  id?: number
  sku: string
  color_name: string
  color_hex: string
  size: string
  price: number | string
  before: number | string
  stock: number | string
}

const router = useRouter()
const toasts = useToasts()
const isNew = props.id === 'new'
let nextKey = 0
const blankVariant = (): VariantRow => ({ key: nextKey++, sku: '', color_name: '', color_hex: '#2dc9b5', size: '', price: '', before: '', stock: 0 })

const form = reactive({
  name: '', tagline: '', description: '', status: 'draft', is_featured: false,
  category_ids: [] as number[], details: [] as { label: string; value: string }[], variants: [blankVariant()],
})
const images = ref<ProductImage[]>([])
const categories = ref<Category[]>([])

function fill(p: Product) {
  Object.assign(form, {
    name: p.name, tagline: p.tagline ?? '', description: p.description, status: p.status,
    is_featured: p.is_featured, category_ids: p.categories.map((c) => c.id), details: p.details.map((d) => ({ ...d })),
    variants: p.variants.map((v) => ({
      key: nextKey++, id: v.id, sku: v.sku, color_name: v.color_name ?? '', color_hex: v.color_hex ?? '#2dc9b5',
      size: v.size ?? '', price: v.price_cents / 100, before: v.compare_at_cents ? v.compare_at_cents / 100 : '', stock: v.stock,
    })),
  })
  images.value = p.images
}

const { data, problem, loading, reload } = useResource(async () => {
  const [list, product] = await Promise.all([
    getData<Category[]>('/admin/categories'),
    isNew ? null : getData<Product>(`/admin/products/${props.id}`),
  ])
  categories.value = list
  if (product) fill(product)
  return { slug: product?.slug }
})

/** A photo can belong to one color, so the store shows it when that color is chosen. */
const photoColor = ref('')
const colorNames = computed(() => [...new Set(form.variants.map((v) => v.color_name).filter(Boolean))])

const saving = useAction()
const errors = computed(() => saving.problem.value?.fields ?? {})

async function save() {
  const body = {
    ...form,
    variants: form.variants.map(({ price, before, id, stock, ...v }) => ({
      sku: v.sku, color_name: v.color_name, size: v.size, id, price_cents: Math.round(Number(price) * 100), compare_at_cents: before ? Math.round(Number(before) * 100) : null, color_hex: v.color_name ? v.color_hex : null,
      ...(id ? {} : { stock: Number(stock) || 0 }),
    })),
  }
  await saving.run(async () => {
    const { data: response } = isNew
      ? await api.post<{ data: Product }>('/admin/products', body)
      : await api.put<{ data: Product }>(`/admin/products/${props.id}`, body)
    toasts.show('Product saved.')
    if (isNew) await router.replace({ name: 'panel-product', params: { id: response.data.id } })
    else fill(response.data)
  })
}

async function upload(event: Event) {
  const input = event.target as HTMLInputElement
  const file = input.files?.[0]
  if (!file) return
  const body = new FormData()
  body.append('image', file)
  if (photoColor.value) body.append('color', photoColor.value)
  try {
    images.value = (await api.post<{ data: ProductImage[] }>(`/admin/products/${props.id}/images`, body)).data.data
  } catch (error) {
    toasts.show(toProblem(error).message, true)
  }
  input.value = ''
}
async function removeImage(image: ProductImage) {
  try {
    await api.delete(`/admin/products/${props.id}/images/${image.id}`)
    images.value = images.value.filter((i) => i.id !== image.id)
  } catch (error) {
    toasts.show(toProblem(error).message, true)
  }
}

const confirming = ref(false)
async function remove() {
  if (!confirming.value) {
    confirming.value = true
    return
  }
  if (await saving.run(() => api.delete(`/admin/products/${props.id}`))) {
    toasts.show('Product deleted. Past orders keep it.')
    void router.push({ name: 'panel-products' })
  }
}
</script>

<template>
  <PanelHeader :title="isNew ? 'New product' : form.name || 'Edit product'">
    <RouterLink v-if="data?.slug && form.status === 'active'" class="link" :to="{ name: 'product', params: { slug: data.slug } }">View in store</RouterLink>
  </PanelHeader>
  <ResourceState :loading="loading" :problem="problem" :has-data="!!data" @retry="reload">
    <form class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_20rem]" @submit.prevent="save">
      <div class="grid gap-6">
        <section class="card grid gap-5 p-6">
          <FormField v-model="form.name" label="Name" required maxlength="120" :error="errors.name" />
          <FormField v-model="form.tagline" label="Short line under the name" maxlength="160" :error="errors.tagline" />
          <FormField v-model="form.description" label="Description" textarea rows="6" required maxlength="5000" :error="errors.description" />
        </section>

        <section class="card p-6">
          <h2 class="text-lg">Variants</h2>
          <p class="mt-1 mb-5 text-[15px] text-ink-soft">One row for each combination a customer can buy. Without options, keep a single row and leave color and size empty.</p>
          <div class="grid gap-4">
            <fieldset v-for="(v, i) in form.variants" :key="v.key" class="grid grid-cols-2 items-end gap-3 rounded-lg bg-mist p-4 md:grid-cols-[3rem_1fr_1fr_1.6fr_1.5rem]">
              <legend class="sr-only">Variant {{ i + 1 }}</legend>
              <label class="block"><span class="mb-1.5 block text-sm font-semibold">Color</span><input v-model="v.color_hex" type="color" class="h-12 w-full cursor-pointer rounded-lg border-2 border-line bg-white p-1" /></label>
              <FormField v-model="v.color_name" label="Color name" maxlength="40" :error="errors[`variants.${i}.color_name`]" />
              <FormField v-model="v.size" label="Size" maxlength="40" :error="errors[`variants.${i}.size`]" />
              <FormField v-model="v.sku" label="SKU" required maxlength="60" :error="errors[`variants.${i}.sku`]" />
              <button type="button" class="grid h-12 place-items-center text-ink-soft hover:text-lagoon disabled:opacity-30" :aria-label="`Remove variant ${i + 1}`" :disabled="form.variants.length === 1" @click="form.variants.splice(i, 1)"><IconGlyph name="trash" class="size-5!" /></button>
              <FormField v-model="v.price" class="md:col-start-2" label="Price (COP)" type="number" min="1" step="1" required :error="errors[`variants.${i}.price_cents`]" />
              <FormField v-model="v.before" label="Before (COP)" type="number" min="1" step="1" title="A higher previous price shows the option on sale" :error="errors[`variants.${i}.compare_at_cents`]" />
              <FormField v-model="v.stock" label="Stock" type="number" min="0" step="1" :disabled="!!v.id" :title="v.id ? 'Change it from Inventory' : undefined" :error="errors[`variants.${i}.stock`]" />
            </fieldset>
          </div>
          <div class="mt-4 flex flex-wrap items-center gap-4">
            <button type="button" class="btn btn-line btn-sm" @click="form.variants.push(blankVariant())"><IconGlyph name="plus" class="size-4!" />Add variant</button>
            <span class="text-[15px] text-ink-soft">Stock of saved variants changes from Inventory, so every change is recorded.</span>
          </div>
        </section>

        <section class="card p-6">
          <h2 class="text-lg">Details</h2>
          <p class="mt-1 mb-5 text-[15px] text-ink-soft">Short facts for the product page, such as material, size or weight.</p>
          <div class="grid gap-3">
            <div v-for="(d, i) in form.details" :key="i" class="grid grid-cols-[minmax(0,1fr)_minmax(0,2fr)_2rem] items-end gap-3">
              <FormField v-model="d.label" label="Name" maxlength="40" required :error="errors[`details.${i}.label`]" />
              <FormField v-model="d.value" label="Value" maxlength="160" required :error="errors[`details.${i}.value`]" />
              <button type="button" class="grid h-12 place-items-center text-ink-soft hover:text-lagoon" :aria-label="`Remove detail ${i + 1}`" @click="form.details.splice(i, 1)"><IconGlyph name="trash" class="size-5!" /></button>
            </div>
          </div>
          <button type="button" class="btn btn-line btn-sm mt-4" @click="form.details.push({ label: '', value: '' })"><IconGlyph name="plus" class="size-4!" />Add detail</button>
        </section>

        <section class="card p-6">
          <h2 class="mb-4 text-lg">Photos</h2>
          <label v-if="!isNew && colorNames.length > 1" class="mb-4 flex flex-wrap items-center gap-3 text-[15px]">New photos show<select v-model="photoColor" class="input min-h-10! w-auto!"><option value="">every color</option><option v-for="c in colorNames" :key="c" :value="c">{{ c }}</option></select></label>
          <p v-if="isNew" class="text-[15px] text-ink-soft">Save the product first, then add its photos.</p>
          <div v-else class="flex flex-wrap gap-3">
            <div v-for="img in images" :key="img.id" class="relative size-28 overflow-hidden rounded-lg border border-line"><img :src="img.url" :alt="img.alt ?? ''" class="h-full w-full object-contain" /><span v-if="img.color_name" class="absolute inset-x-0 bottom-0 truncate bg-white/90 px-1.5 py-0.5 text-center text-xs">{{ img.color_name }}</span><button type="button" class="absolute top-1 right-1 grid size-8 place-items-center rounded-full bg-white hover:text-lagoon" aria-label="Remove photo" @click="removeImage(img)"><IconGlyph name="close" class="size-4!" /></button></div>
            <label class="grid size-28 cursor-pointer place-items-center rounded-lg border-2 border-dashed border-ink/30 text-center text-sm font-semibold hover:border-ink has-focus-visible:outline-3 has-focus-visible:outline-lagoon">Add photo<input type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="upload" /></label>
          </div>
        </section>
      </div>

      <div class="grid gap-6 xl:sticky xl:top-8">
        <section class="card grid gap-5 p-6">
          <FormField v-model="form.status" label="Status" :options="['draft', 'active', 'archived'].map((s) => ({ value: s, label: capitalize(s) }))" :error="errors.status" />
          <label class="flex cursor-pointer items-center gap-2.5 font-semibold"><input v-model="form.is_featured" type="checkbox" class="size-5 accent-lagoon" />Feature on the home page</label>
          <fieldset>
            <legend class="mb-2 text-[15px] font-semibold">Categories</legend>
            <label v-for="c in categories" :key="c.id" class="flex cursor-pointer items-center gap-2.5 py-1.5"><input v-model="form.category_ids" type="checkbox" :value="c.id" class="size-5 accent-lagoon" />{{ c.name }}</label>
          </fieldset>
          <ProblemNote :problem="saving.problem.value" />
          <button class="btn btn-main" :disabled="saving.busy.value">Save product</button>
          <button v-if="!isNew" type="button" class="link justify-self-center text-[15px] hover:text-lagoon" @click="remove">{{ confirming ? 'Click again to delete' : 'Delete product' }}</button>
        </section>
      </div>
    </form>
  </ResourceState>
</template>
