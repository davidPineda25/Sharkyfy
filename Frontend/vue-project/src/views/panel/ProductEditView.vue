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
import ProductThumb from '@/components/product/ProductThumb.vue'
import ResourceState from '@/components/ui/ResourceState.vue'
import { capitalize } from '@/utils/format'

const props = defineProps<{ id: string }>()

/** Same keys as BUILDERS in three/models.ts, listed here so the editor does not load Three.js to show a menu. */
const MODELS = ['headphones', 'speaker', 'turntable', 'keyboard', 'lamp', 'planter', 'bottle', 'watch', 'sunglasses', 'skateboard', 'mug', 'kettle']

interface VariantRow {
  key: number
  id?: number
  sku: string
  color_name: string
  color_hex: string
  size: string
  price: number | string
  stock: number | string
}

const router = useRouter()
const toasts = useToasts()
const isNew = props.id === 'new'
let nextKey = 0
const blankVariant = (): VariantRow => ({ key: nextKey++, sku: '', color_name: '', color_hex: '#f0788c', size: '', price: '', stock: 0 })

const form = reactive({
  name: '', tagline: '', description: '', status: 'draft', model_key: '', is_featured: false,
  category_ids: [] as number[], variants: [blankVariant()],
})
const images = ref<ProductImage[]>([])
const categories = ref<Category[]>([])

function fill(p: Product) {
  Object.assign(form, {
    name: p.name, tagline: p.tagline ?? '', description: p.description, status: p.status, model_key: p.model_key ?? '',
    is_featured: p.is_featured, category_ids: p.categories.map((c) => c.id),
    variants: p.variants.map((v) => ({
      key: nextKey++, id: v.id, sku: v.sku, color_name: v.color_name ?? '', color_hex: v.color_hex ?? '#f0788c',
      size: v.size ?? '', price: v.price_cents / 100, stock: v.stock,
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

const saving = useAction()
const errors = computed(() => saving.problem.value?.fields ?? {})
const previewColor = computed(() => form.variants[0]?.color_hex)

async function save() {
  const body = {
    ...form,
    model_key: form.model_key || null,
    variants: form.variants.map(({ price, id, stock, ...v }) => ({
      sku: v.sku, color_name: v.color_name, size: v.size, id, price_cents: Math.round(Number(price) * 100), color_hex: v.color_name ? v.color_hex : null,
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
          <p class="mt-1 mb-5 text-[15px] text-wine-soft">One row for each combination a customer can buy. Without options, keep a single row and leave color and size empty.</p>
          <div class="grid gap-4">
            <fieldset v-for="(v, i) in form.variants" :key="v.key" class="grid grid-cols-2 items-end gap-3 rounded-lg bg-mist p-4 md:grid-cols-[3rem_1fr_0.9fr_1.9fr_1.1fr_4.5rem_1.5rem]">
              <legend class="sr-only">Variant {{ i + 1 }}</legend>
              <label class="block"><span class="mb-1.5 block text-sm font-semibold">Color</span><input v-model="v.color_hex" type="color" class="h-12 w-full cursor-pointer rounded-lg border-2 border-line bg-white p-1" /></label>
              <FormField v-model="v.color_name" label="Color name" maxlength="40" :error="errors[`variants.${i}.color_name`]" />
              <FormField v-model="v.size" label="Size" maxlength="40" :error="errors[`variants.${i}.size`]" />
              <FormField v-model="v.sku" label="SKU" required maxlength="60" :error="errors[`variants.${i}.sku`]" />
              <FormField v-model="v.price" label="Price (COP)" type="number" min="1" step="1" required :error="errors[`variants.${i}.price_cents`]" />
              <FormField v-model="v.stock" label="Stock" type="number" min="0" step="1" :disabled="!!v.id" :title="v.id ? 'Change it from Inventory' : undefined" :error="errors[`variants.${i}.stock`]" />
              <button type="button" class="grid h-12 place-items-center text-wine-soft hover:text-danger disabled:opacity-30" :aria-label="`Remove variant ${i + 1}`" :disabled="form.variants.length === 1" @click="form.variants.splice(i, 1)"><IconGlyph name="trash" class="size-5!" /></button>
            </fieldset>
          </div>
          <div class="mt-4 flex flex-wrap items-center gap-4">
            <button type="button" class="btn btn-line btn-sm" @click="form.variants.push(blankVariant())"><IconGlyph name="plus" class="size-4!" />Add variant</button>
            <span class="text-[15px] text-wine-soft">Stock of saved variants changes from Inventory, so every change is recorded.</span>
          </div>
        </section>

        <section class="card p-6">
          <h2 class="mb-4 text-lg">Photos</h2>
          <p v-if="isNew" class="text-[15px] text-wine-soft">Save the product first, then add its photos.</p>
          <div v-else class="flex flex-wrap gap-3">
            <div v-for="img in images" :key="img.id" class="relative size-28 overflow-hidden rounded-lg border border-line"><img :src="img.url" :alt="img.alt ?? ''" class="h-full w-full object-cover" /><button type="button" class="absolute top-1 right-1 grid size-8 place-items-center rounded-full bg-white hover:text-danger" aria-label="Remove photo" @click="removeImage(img)"><IconGlyph name="close" class="size-4!" /></button></div>
            <label class="grid size-28 cursor-pointer place-items-center rounded-lg border-2 border-dashed border-wine/30 text-center text-sm font-semibold hover:border-wine has-focus-visible:outline-3 has-focus-visible:outline-cobalt">Add photo<input type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="upload" /></label>
          </div>
        </section>
      </div>

      <div class="grid gap-6 xl:sticky xl:top-8">
        <section class="card grid gap-5 p-6">
          <FormField v-model="form.status" label="Status" :options="['draft', 'active', 'archived'].map((s) => ({ value: s, label: capitalize(s) }))" :error="errors.status" />
          <label class="flex cursor-pointer items-center gap-2.5 font-semibold"><input v-model="form.is_featured" type="checkbox" class="size-5 accent-cobalt" />Feature on the home page</label>
          <fieldset>
            <legend class="mb-2 text-[15px] font-semibold">Categories</legend>
            <label v-for="c in categories" :key="c.id" class="flex cursor-pointer items-center gap-2.5 py-1.5"><input v-model="form.category_ids" type="checkbox" :value="c.id" class="size-5 accent-cobalt" />{{ c.name }}</label>
          </fieldset>
          <ProblemNote :problem="saving.problem.value" />
          <button class="btn btn-lemon" :disabled="saving.busy.value">Save product</button>
          <button v-if="!isNew" type="button" class="link justify-self-center text-[15px] hover:text-danger!" @click="remove">{{ confirming ? 'Click again to delete' : 'Delete product' }}</button>
        </section>
        <section class="card p-6">
          <FormField v-model="form.model_key" label="3D model" hint="Without a model, the store shows your photos." :options="[{ value: '', label: 'None' }, ...MODELS.map((m) => ({ value: m, label: capitalize(m) }))]" />
          <div v-if="form.model_key" class="mt-4 overflow-hidden rounded-fin-sm bg-mist"><ProductThumb :key="form.model_key" :model-key="form.model_key" :color="previewColor" name="Preview" /></div>
        </section>
      </div>
    </form>
  </ResourceState>
</template>
