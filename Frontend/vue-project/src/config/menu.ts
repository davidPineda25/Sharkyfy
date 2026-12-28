import type { RouteLocationRaw } from 'vue-router'
import type { IconName } from '@/components/ui/IconGlyph.vue'

export interface MenuLink {
  label: string
  to: RouteLocationRaw
}

export const shopBy = (query: Record<string, string>): RouteLocationRaw => ({ name: 'shop', query })

export const HIGHLIGHTS: MenuLink[] = [
  { label: 'New in', to: shopBy({ sort: 'newest' }) },
  { label: 'Best sellers', to: shopBy({ sort: 'best_selling' }) },
  { label: 'Deals', to: shopBy({ sale: '1' }) },
]

export const HELP: (MenuLink & { icon: IconName })[] = [
  { label: 'Help center', to: { name: 'support' }, icon: 'help' },
  { label: 'Track an order', to: { name: 'track' }, icon: 'route' },
  { label: 'Shipping', to: { name: 'legal', params: { page: 'shipping' } }, icon: 'truck' },
  { label: 'Returns', to: { name: 'legal', params: { page: 'returns' } }, icon: 'returns' },
  { label: 'Contact us', to: { name: 'support', hash: '#contact' }, icon: 'chat' },
]

export const ABOUT: MenuLink[] = [
  { label: 'Privacy', to: { name: 'legal', params: { page: 'privacy' } } },
  { label: 'Terms', to: { name: 'legal', params: { page: 'terms' } } },
  { label: 'Photo credits', to: { name: 'legal', params: { page: 'photo-credits' } } },
]
