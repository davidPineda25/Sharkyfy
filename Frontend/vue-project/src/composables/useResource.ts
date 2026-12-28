import { ref, shallowRef, watch, type WatchSource } from 'vue'
import { toProblem, type Problem } from '@/api/client'

/** Loads data now and again whenever a source changes. Late answers to old requests are ignored. */
export function useResource<T>(load: () => Promise<T>, sources: WatchSource[] = []) {
  const data = shallowRef<T>()
  const problem = ref<Problem | null>(null)
  const loading = ref(true)
  let latest = 0

  async function reload() {
    const request = ++latest
    loading.value = true
    try {
      const result = await load()
      if (request !== latest) return
      data.value = result
      problem.value = null
    } catch (error) {
      if (request === latest) problem.value = toProblem(error)
    } finally {
      if (request === latest) loading.value = false
    }
  }

  if (sources.length) watch(sources, reload)
  void reload()

  return { data, problem, loading, reload }
}
