import { computed, ref, watch } from 'vue'
import { defineStore } from 'pinia'
import { api, toProblem } from '@/api/client'
import type { Product, Quote, Variant } from '@/api/types'

export interface CartItem {
  variantId: number
  quantity: number
  /** Only for display. Prices always come from the server quote. */
  name: string
  slug: string
  label: string
  modelKey: string | null
  color: string | null
  image: string | null
}

const STORAGE_KEY = 'sharkyfy.cart'

function restore(): CartItem[] {
  try {
    const saved = JSON.parse(localStorage.getItem(STORAGE_KEY) ?? '[]')
    return Array.isArray(saved) ? saved : []
  } catch {
    return []
  }
}

export const useCartStore = defineStore('cart', () => {
  const items = ref<CartItem[]>(restore())
  const quote = ref<Quote | null>(null)
  const problem = ref<string | null>(null)
  const quoting = ref(false)
  const isOpen = ref(false)
  let latest = 0

  const count = computed(() => items.value.reduce((sum, item) => sum + item.quantity, 0))
  const payload = computed(() => items.value.map((i) => ({ variant_id: i.variantId, quantity: i.quantity })))
  const lineOf = (variantId: number) => quote.value?.lines.find((l) => l.variant_id === variantId)

  async function refresh() {
    const request = ++latest
    if (!items.value.length) {
      quote.value = null
      return
    }
    quoting.value = true
    try {
      const { data } = await api.post<{ data: Quote }>('/cart/quote', { items: payload.value })
      if (request !== latest) return
      quote.value = data.data
      problem.value = null
    } catch (error) {
      if (request === latest) problem.value = toProblem(error).message
    } finally {
      if (request === latest) quoting.value = false
    }
  }

  watch(
    items,
    (value) => {
      localStorage.setItem(STORAGE_KEY, JSON.stringify(value))
      void refresh()
    },
    { deep: true },
  )

  function add(product: Product, variant: Variant, quantity: number) {
    const existing = items.value.find((i) => i.variantId === variant.id)
    if (existing) {
      existing.quantity = Math.min(99, variant.stock, existing.quantity + quantity)
    } else {
      items.value.push({
        variantId: variant.id,
        quantity,
        name: product.name,
        slug: product.slug,
        label: [variant.color_name, variant.size].filter(Boolean).join(' / '),
        modelKey: product.model_key,
        color: variant.color_hex,
        image: product.image,
      })
    }
    isOpen.value = true
  }

  function setQuantity(variantId: number, quantity: number) {
    const item = items.value.find((i) => i.variantId === variantId)
    if (item) item.quantity = Math.min(99, Math.max(1, quantity))
  }

  function remove(variantId: number) {
    items.value = items.value.filter((i) => i.variantId !== variantId)
  }

  function clear() {
    items.value = []
  }

  return { items, quote, problem, quoting, isOpen, count, payload, lineOf, refresh, add, setQuantity, remove, clear }
})
