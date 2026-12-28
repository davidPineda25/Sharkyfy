import { ref } from 'vue'
import { defineStore } from 'pinia'
import { getData } from '@/api/client'
import type { Category } from '@/api/types'

/** Categories appear in the header, the footer, the home page and the filters: one request serves all. */
export const useCatalogStore = defineStore('catalog', () => {
  const categories = ref<Category[]>([])

  async function load() {
    try {
      categories.value = await getData<Category[]>('/categories')
    } catch {
      // The menu keeps "Shop all", and that page explains what failed.
    }
  }

  return { categories, load }
})
