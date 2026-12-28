import type { IconName } from '@/components/ui/IconGlyph.vue'

/** Same keys as the topics the API accepts. */
export const TOPICS = [
  { value: 'order', label: 'An order' },
  { value: 'shipping', label: 'Shipping' },
  { value: 'returns', label: 'Returns and exchanges' },
  { value: 'payment', label: 'Payments' },
  { value: 'product', label: 'A product' },
  { value: 'account', label: 'My account' },
  { value: 'other', label: 'Something else' },
]
export const topicLabel = (value: string) => TOPICS.find((t) => t.value === value)?.label ?? value

export const QUESTIONS: { topic: string; icon: IconName; title: string; items: [question: string, answer: string][] }[] = [
  {
    topic: 'order', icon: 'bag', title: 'Orders',
    items: [
      ['Where is my order?', 'Open Track an order and enter the order number and the email you used. If you have an account, every order also shows its steps under Your account, Orders.'],
      ['Can I change or cancel an order?', 'You can cancel it yourself from the order page while it is waiting for payment. After that, write to us with the order number: we can still change it until it ships.'],
      ['Why did my order cancel itself?', 'Products are set aside while you pay. If the payment does not arrive in time, the order is cancelled and the products go back on sale. Nothing is charged.'],
    ],
  },
  {
    topic: 'shipping', icon: 'truck', title: 'Shipping',
    items: [
      ['How much does shipping cost?', 'Your bag shows the exact cost before you pay, and how much is missing for free shipping.'],
      ['Where do you deliver?', 'Anywhere in Colombia. You can save several addresses in your account and choose one for each order.'],
      ['Can I add instructions for the delivery?', 'Yes. Checkout has a field for a note, for example for the building reception.'],
    ],
  },
  {
    topic: 'returns', icon: 'returns', title: 'Returns',
    items: [
      ['How do I return a product?', 'Write to us from this page, choose Returns and exchanges, and include the order number. We answer with the steps and the address.'],
      ['When do I get my money back?', 'The refund goes to the payment method of the order, and the order page shows it as refunded.'],
      ['Something arrived damaged. What now?', 'Tell us as soon as you can, with the order number and what is wrong. A defect is covered by the legal warranty.'],
    ],
  },
  {
    topic: 'payment', icon: 'card', title: 'Payments',
    items: [
      ['How can I pay?', 'With a credit or debit card, with PSE from your bank account, or with Nequi.'],
      ['My payment was declined. Did I lose the order?', 'No. The order stays saved, so you can try again or pick another method from its page.'],
      ['How do coupons work?', 'Enter the code in your bag or at checkout. One coupon applies to each order, and the discount shows before you pay.'],
    ],
  },
  {
    topic: 'account', icon: 'user', title: 'Account',
    items: [
      ['Do I need an account to buy?', 'Yes, to place an order. It keeps your addresses, orders and support messages in one place. You can browse, save products and fill your bag without one.'],
      ['Do my saved products follow me?', 'Yes. What you save before logging in moves to your account, and you see it on every device.'],
      ['How do I change my password?', 'Open Your account, Profile, and use the password form.'],
    ],
  },
]
