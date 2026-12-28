import { computed, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { getPage } from '@/api/client'
import { useResource } from './useResource'

/** Search, filters and paging for a panel table. They live in the URL, so back and reload keep them. */
export function usePanelList<T>(url: string) {
  const route = useRoute()
  const router = useRouter()
  const path = route.path
  const query = computed(() => (route.path === path ? { ...route.query } : null))
  const search = ref(String(route.query.search ?? ''))

  function set(changes: Record<string, string | undefined>) {
    void router.replace({ query: { ...route.query, page: undefined, ...changes } })
  }

  let timer: ReturnType<typeof setTimeout>
  watch(search, (text) => {
    clearTimeout(timer)
    timer = setTimeout(() => route.path === path && set({ search: text || undefined }), 300)
  })

  let last = query.value ?? {}
  const list = useResource(() => getPage<T>(url, (last = query.value ?? last)), [() => JSON.stringify(query.value ?? last)])
  const filter = (name: string) =>
    computed({ get: () => String(route.query[name] ?? ''), set: (value) => set({ [name]: value || undefined }) })

  return { ...list, search, filter, goTo: (page: number) => set({ page: String(page) }) }
}
