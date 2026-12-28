import { computed, ref } from 'vue'
import { defineStore } from 'pinia'
import { getData, toProblem } from '@/api/client'
import type { Category, StoreInfo } from '@/api/types'

/** What every page needs: the categories for the menus and filters, and what the store announces. */
export const useCatalogStore = defineStore('catalog', () => {
  const categories = ref<Category[]>([])
  const info = ref<StoreInfo | null>(null)

  /** Categories by department, in the order in which they appear in the menu. */
  const departments = computed(() => {
    const groups = new Map<string, Category[]>()
    for (const category of categories.value) {
      const name = category.department ?? 'More'
      groups.set(name, [...(groups.get(name) ?? []), category])
    }
    // The ones without a department go last.
    return [...groups].map(([name, list]) => ({ name, categories: list })).sort((a, b) => Number(a.name === 'More') - Number(b.name === 'More'))
  })

  async function load() {
    try {
      [categories.value, info.value] = await Promise.all([
        getData<Category[]>('/categories'),
        getData<StoreInfo>('/store'),
      ])
    } catch (error) {
      // The menu keeps "Shop all", and that page explains what failed.
      if (toProblem(error).isOffline) setTimeout(load, 4000)
    }
  }

  return { categories, departments, info, load }
})
