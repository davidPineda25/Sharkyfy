import type { Product, ProductSummary } from '@/api/types'

/** The photo of a color, or the main one when that color has none of its own. */
export const photoOf = (product: ProductSummary | Product, color: string | null | undefined) =>
  product.colors.find((c) => c.name === color)?.image ?? product.image

/** Percentage off a previous price, or null when there is no real discount. */
export const percentOff = (price: number, before: number | null) => {
  const percent = before && before > price ? Math.round((1 - price / before) * 100) : 0
  return percent > 0 ? percent : null
}
