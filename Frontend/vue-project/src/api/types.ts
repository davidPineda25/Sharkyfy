export interface Category {
  id: number
  name: string
  slug: string
  description: string | null
  color_hex: string
  position: number
  is_active: boolean
  products_count?: number
}

export type ProductStatus = 'draft' | 'active' | 'archived'

export interface ProductSummary {
  id: number
  name: string
  slug: string
  tagline: string | null
  status: ProductStatus
  model_key: string | null
  is_featured: boolean
  image: string | null
  min_price_cents: number
  max_price_cents: number
  stock: number
  rating: number | null
  reviews_count: number
  categories: Category[]
  colors: { name: string; hex: string }[]
}

export interface Variant {
  id: number
  sku: string
  color_name: string | null
  color_hex: string | null
  size: string | null
  price_cents: number
  stock: number
}

export interface ProductImage {
  id: number
  url: string
  alt: string | null
}

export interface Product extends ProductSummary {
  description: string
  images: ProductImage[]
  variants: Variant[]
}

export interface Review {
  id: number
  author: string
  rating: number
  body: string
  created_at: string
  is_verified: boolean
  is_mine: boolean
}

export interface User {
  id: number
  name: string
  email: string
  phone: string | null
  birthday: string | null
  role: string
  permissions: string[]
}

export interface Address {
  id: number
  label: string
  recipient: string
  phone: string
  line1: string
  line2: string | null
  city: string
  state: string
  country: string
  postal_code: string | null
  is_default: boolean
}

export interface QuoteLine {
  variant_id: number
  quantity: number
  available: number
  unit_price_cents: number
  total_cents: number
  problem: string | null
}

export interface Quote {
  lines: QuoteLine[]
  subtotal_cents: number
  shipping_cents: number
  total_cents: number
  free_shipping_from_cents: number
  can_checkout: boolean
}

export type OrderStatus = 'pending' | 'paid' | 'preparing' | 'shipped' | 'delivered' | 'cancelled' | 'refunded'

export interface OrderItem {
  product_name: string
  product_slug: string
  model_key: string | null
  color_hex: string | null
  variant_label: string | null
  sku: string
  unit_price_cents: number
  quantity: number
}

export interface OrderSummary {
  number: string
  status: OrderStatus
  total_cents: number
  placed_at: string
}

export interface CustomerOrder extends OrderSummary {
  items: OrderItem[]
}

export interface Payment {
  reference: string
  method: string
  status: string
  amount_cents: number
  failure_reason: string | null
  created_at: string
}

export interface Order extends CustomerOrder {
  subtotal_cents: number
  shipping_cents: number
  shipping_address: Omit<Address, 'id' | 'label' | 'is_default'>
  notes: string | null
  customer: { name: string; email: string }
  next_statuses: OrderStatus[]
  payments: Payment[]
  history: { status: OrderStatus; at: string; by?: string | null }[]
}
