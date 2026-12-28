/** Reads a list saved in this browser. Anything damaged counts as empty. */
export function readList<T>(key: string): T[] {
  try {
    const saved = JSON.parse(localStorage.getItem(key) ?? '[]')
    return Array.isArray(saved) ? saved : []
  } catch {
    return []
  }
}

export const saveList = (key: string, list: unknown[]) => localStorage.setItem(key, JSON.stringify(list))
