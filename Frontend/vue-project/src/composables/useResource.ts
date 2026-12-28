import { onScopeDispose, ref, shallowRef, watch, type WatchSource } from 'vue'
import { toProblem, type Problem } from '@/api/client'

/**
 * Loads data now and again whenever a source changes. Late answers to old requests are ignored,
 * and while the server cannot be reached it keeps trying by itself.
 */
export function useResource<T>(load: () => Promise<T>, sources: WatchSource[] = []) {
  const data = shallowRef<T>()
  const problem = ref<Problem | null>(null)
  const loading = ref(true)
  let latest = 0
  let retry: ReturnType<typeof setTimeout> | undefined

  async function reload() {
    clearTimeout(retry)
    const request = ++latest
    loading.value = true
    try {
      const result = await load()
      if (request !== latest) return
      data.value = result
      problem.value = null
    } catch (error) {
      if (request !== latest) return
      problem.value = toProblem(error)
      if (problem.value.isOffline) retry = setTimeout(reload, 4000)
    } finally {
      if (request === latest) loading.value = false
    }
  }

  if (sources.length) watch(sources, reload)
  onScopeDispose(() => {
    latest++
    clearTimeout(retry)
  })
  void reload()

  return { data, problem, loading, reload }
}
