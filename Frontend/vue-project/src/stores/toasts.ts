import { ref } from 'vue'
import { defineStore } from 'pinia'

export const useToasts = defineStore('toasts', () => {
  const items = ref<{ id: number; text: string; isError: boolean }[]>([])
  let nextId = 0

  function show(text: string, isError = false) {
    const id = nextId++
    items.value.push({ id, text, isError })
    setTimeout(() => (items.value = items.value.filter((t) => t.id !== id)), isError ? 7000 : 3500)
  }

  return { items, show }
})
