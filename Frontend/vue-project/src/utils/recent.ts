import { readList, saveList } from './storage'

const KEY = 'sharkyfy.recent'

/** Slugs of the products opened in this browser, the latest first. */
export const recentProducts = () => readList<string>(KEY)

export const rememberProduct = (slug: string) => saveList(KEY, [slug, ...recentProducts().filter((s) => s !== slug)].slice(0, 12))
