import { ref } from 'vue'
import { toProblem, type Problem } from '@/api/client'

/** Runs something the person asked for, and keeps track of whether it is busy or failed. */
export function useAction() {
  const busy = ref(false)
  const problem = ref<Problem | null>(null)

  async function run(work: () => Promise<unknown>): Promise<boolean> {
    if (busy.value) return false
    busy.value = true
    problem.value = null
    try {
      await work()
      return true
    } catch (error) {
      problem.value = toProblem(error)
      return false
    } finally {
      busy.value = false
    }
  }

  return { busy, problem, run }
}
