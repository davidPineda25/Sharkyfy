<script setup lang="ts">
import { computed, watch } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import { ABOUT, HELP } from '@/config/menu'
import { useCatalogStore } from '@/stores/catalog'
import { money } from '@/utils/format'
import NotFoundView from './NotFoundView.vue'

const props = defineProps<{ page: string }>()
const catalog = useCatalogStore()
const route = useRoute()
const links = [...HELP.filter((l) => ['Shipping', 'Returns'].includes(l.label)), ...ABOUT]

/** Starting texts: have them reviewed before selling for real. */
const pages = computed<Record<string, { title: string; sections: [heading: string, text: string][] }>>(() => {
  const info = catalog.info
  return {
    shipping: {
      title: 'Shipping',
      sections: [
        ['Price', info ? `Shipping costs ${money(info.shipping_fee_cents)} per order, and it is free when your products add up to ${money(info.free_shipping_from_cents)} or more. Your bag always shows the exact amount before you pay.` : 'Your bag shows the exact amount before you pay.'],
        ['Where we deliver', 'Any address in Colombia. If you need us to leave the package with someone else, say so in the delivery note at checkout.'],
        ['Following your order', 'We email you when the order is confirmed and when it ships. You can also see each step in your account, or in Track an order with the order number and your email.'],
      ],
    },
    returns: {
      title: 'Returns and warranty',
      sections: [
        ['Changing your mind', 'For purchases online, Colombian law (Law 1480 of 2011) gives you five business days from delivery to withdraw. Send the product back unused and in its original condition. You pay for the return shipping, and we refund the price.'],
        ['Defects', 'Every product has the legal warranty. If something is broken or does not work as described, write to us with the order number and we will repair it, replace it or refund it, as the law establishes.'],
        ['How to start', 'Write to us from the help center and choose Returns and exchanges. We answer with the steps.'],
      ],
    },
    privacy: {
      title: 'Privacy',
      sections: [
        ['What we keep', 'Your name, email, phone and addresses, your orders and payments, the products you save, your reviews and your messages to support. Card details never reach our servers.'],
        ['What we use it for', 'To prepare and deliver your orders, to answer you, and to send you news only if you subscribed.'],
        ['On this device', 'Your bag, your saved products and the products you viewed are kept in your browser. Clearing its data removes them.'],
        ['Your rights', 'You can see, correct or delete your data. Write to us from the help center and choose My account.'],
      ],
    },
    terms: {
      title: 'Terms of sale',
      sections: [
        ['Prices', 'Prices are in Colombian pesos and include taxes. The price that counts is the one shown when you confirm the order.'],
        ['Payment', `Products are set aside while you pay. ${info ? `An order without payment is cancelled after ${info.unpaid_order_minutes} minutes` : 'An order without payment is cancelled after a while'}, and nothing is charged.`],
        ['Reviews', 'Reviews are the opinion of the person who writes them. We hide the ones that insult someone or have nothing to do with the product.'],
      ],
    },
    'photo-credits': { title: 'Photo credits', sections: [] },
  }
})
const content = computed(() => pages.value[props.page])
watch(content, (c) => route.name === 'legal' && c && (document.title = `${c.title} | Sharkyfy`), { immediate: true })
</script>

<template>
  <NotFoundView v-if="!content" />
  <div v-else class="wrap grid items-start gap-10 py-10 lg:grid-cols-[14rem_minmax(0,1fr)] lg:gap-16 lg:py-20">
    <nav class="-mx-4 flex gap-1 overflow-x-auto px-4 [scrollbar-width:none] lg:sticky lg:top-36 lg:mx-0 lg:flex-col lg:px-0" aria-label="Policies">
      <RouterLink v-for="l in links" :key="l.label" :to="l.to" class="rounded-lg px-4 py-2.5 font-medium whitespace-nowrap hover:bg-mist" active-class="bg-mist font-semibold!">{{ l.label }}</RouterLink>
    </nav>
    <article class="max-w-[68ch] leading-relaxed">
      <h1 class="mb-8 text-3xl sm:text-5xl">{{ content.title }}</h1>
      <section v-for="[heading, text] in content.sections" :key="heading" class="mb-8"><h2 class="mb-2 text-xl">{{ heading }}</h2><p class="text-lg">{{ text }}</p></section>
      <div v-if="page === 'photo-credits'" class="grid gap-5 text-lg">
        <p>The photos in this store come from the <a class="link" href="https://amazon-berkeley-objects.s3.amazonaws.com/index.html" target="_blank" rel="noopener">Amazon Berkeley Objects dataset</a>, shared under the <a class="link" href="https://creativecommons.org/licenses/by/4.0/" target="_blank" rel="noopener">Creative Commons Attribution 4.0</a> license.</p>
        <p>Images and data: Amazon.com. Dataset and archive: Matthieu Guillaumin, Thomas Dideriksen, Kenan Deng and Himanshu Arora (Amazon.com), Jasmine Collins and Jitendra Malik (UC Berkeley).</p>
        <p>We cropped the photos, centred them on a white square, resized them and converted them to WebP. Neither Amazon nor UC Berkeley sponsors or endorses this store.</p>
      </div>
    </article>
  </div>
</template>
