import { computed, ref, watch } from 'vue'
import { defineStore } from 'pinia'
import { api, toProblem } from '@/api/client'
import type { Product, Quote, Variant } from '@/api/types'
import { photoOf } from '@/utils/product'
import { readList, saveList } from '@/utils/storage'

export interface CartItem {
  variantId: number
  quantity: number
  /** Only for display. Prices always come from the server quote. */
  name: string
  slug: string
  label: string
  image: string | null
}

const STORAGE_KEY = 'sharkyfy.bag'
const COUPON_KEY = 'sharkyfy.coupon'
localStorage.removeItem('sharkyfy.cart') // Held products of the first demo catalog, which are gone.

export const useCartStore = defineStore('cart', () => {
  const items = ref<CartItem[]>(readList(STORAGE_KEY))
  const coupon = ref(localStorage.getItem(COUPON_KEY) ?? '')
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
      const { data } = await api.post<{ data: Quote }>('/cart/quote', { items: payload.value, coupon: coupon.value || undefined })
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
      saveList(STORAGE_KEY, value)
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
        image: photoOf(product, variant.color_name),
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

  function useCoupon(code: string) {
    coupon.value = code.trim().toUpperCase()
    localStorage.setItem(COUPON_KEY, coupon.value)
    return refresh()
  }

  function clear() {
    items.value = []
    coupon.value = ''
    localStorage.removeItem(COUPON_KEY)
  }

  return { items, coupon, quote, problem, quoting, isOpen, count, payload, lineOf, refresh, add, setQuantity, remove, useCoupon, clear }
})
