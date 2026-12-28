import { computed, ref, watch } from 'vue'
import { defineStore } from 'pinia'
import { api, getData, toProblem } from '@/api/client'
import { readList, saveList } from '@/utils/storage'
import { useAuthStore } from './auth'
import { useToasts } from './toasts'

const STORAGE_KEY = 'sharkyfy.wishlist'

/** Saved products. Guests keep them in this browser, and they move to the account on login. */
export const useWishlistStore = defineStore('wishlist', () => {
  const auth = useAuthStore()
  const toasts = useToasts()
  const slugs = ref<string[]>(readList(STORAGE_KEY))
  const count = computed(() => slugs.value.length)
  const has = (slug: string) => slugs.value.includes(slug)

  const send = async (list: string[]) => (await api.post<{ data: string[] }>('/wishlist', { slugs: list })).data.data

  watch(() => auth.user?.id, async (id, previous) => {
    if (id) slugs.value = await (slugs.value.length ? send(slugs.value) : getData<string[]>('/wishlist')).catch(() => slugs.value)
    else if (previous) slugs.value = []
  }, { immediate: true })
  watch(slugs, (list) => saveList(STORAGE_KEY, auth.user ? [] : list))

  async function toggle(product: { slug: string; name: string }) {
    const before = slugs.value
    const removing = has(product.slug)
    slugs.value = removing ? before.filter((s) => s !== product.slug) : [product.slug, ...before]
    try {
      if (auth.user) {
        if (removing) await api.delete(`/wishlist/${product.slug}`)
        else await send([product.slug])
      }
      toasts.show(removing ? `${product.name} is no longer saved.` : `${product.name} is saved.`)
    } catch (error) {
      slugs.value = before
      toasts.show(toProblem(error).message, true)
    }
  }

  return { slugs, count, has, toggle }
})
