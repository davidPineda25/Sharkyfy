const pesos = new Intl.NumberFormat('es-CO', { maximumFractionDigits: 0 })
const day = new Intl.DateTimeFormat('en-US', { month: 'short', day: 'numeric', year: 'numeric' })
const moment = new Intl.DateTimeFormat('en-US', { month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit' })

/** Colombian pesos, from cents: 48900000 becomes "$489.000". */
export const money = (cents: number) => `$${pesos.format(cents / 100)}`

export const date = (iso: string) => day.format(new Date(iso))

export const dateTime = (iso: string) => moment.format(new Date(iso))

export const plural = (n: number, one: string, many = `${one}s`) => `${n} ${n === 1 ? one : many}`

const PAYMENT_METHODS: Record<string, string> = { card: 'Card', pse: 'PSE', nequi: 'Nequi' }
export const paymentMethod = (key: string) => PAYMENT_METHODS[key] ?? key

export const capitalize = (text: string) => text.charAt(0).toUpperCase() + text.slice(1)

/** "10% off" or "$50.000 off". */
export const offer = (kind: string, value: number) => `${kind === 'percent' ? `${value}%` : money(value)} off`
