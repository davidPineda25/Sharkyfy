<script setup lang="ts">
import { reactive, ref } from 'vue'
import { api } from '@/api/client'
import type { Tracking } from '@/api/types'
import { useAction } from '@/composables/useAction'
import { date } from '@/utils/format'
import FormField from '@/components/ui/FormField.vue'
import OrderTimeline from '@/components/order/OrderTimeline.vue'
import ProblemNote from '@/components/ui/ProblemNote.vue'
import ProductPhoto from '@/components/product/ProductPhoto.vue'
import StatusTag from '@/components/ui/StatusTag.vue'

const form = reactive({ number: '', email: '' })
const order = ref<Tracking | null>(null)
const { busy, problem, run } = useAction()

const find = () => run(async () => {
  order.value = null
  order.value = (await api.post<{ data: Tracking }>('/orders/track', { number: form.number.trim().toUpperCase(), email: form.email })).data.data
})
</script>

<template>
  <section class="wrap grid items-start gap-10 py-10 lg:grid-cols-[minmax(0,2fr)_minmax(0,3fr)] lg:gap-16 lg:py-20">
    <div>
      <h1 class="text-3xl sm:text-4xl">Track an order</h1>
      <p class="mt-3 text-ink-soft">The number is in your confirmation email, and it starts with SHK.</p>
      <form class="mt-8 grid gap-5" @submit.prevent="find">
        <FormField v-model="form.number" label="Order number" placeholder="SHK-…" autocapitalize="characters" required :error="problem?.fields.number" />
        <FormField v-model="form.email" label="Email of the order" type="email" autocomplete="email" required :error="problem?.fields.email" />
        <ProblemNote v-if="problem?.status !== 404" :problem="problem" />
        <p v-else class="rounded-xl bg-mist p-4 font-medium" role="alert">We found no order with that number and email. Check both and try again.</p>
        <button class="btn btn-main justify-self-start" :disabled="busy">Find my order</button>
      </form>
    </div>
    <Transition name="page">
      <article v-if="order" class="rounded-2xl bg-mist p-6 sm:p-9">
        <header class="flex flex-wrap items-center justify-between gap-3">
          <h2 class="text-2xl">{{ order.number }}</h2><StatusTag :status="order.status" />
          <p class="w-full text-ink-soft">Placed on {{ date(order.placed_at) }}, going to {{ order.city }}</p>
        </header>
        <div class="mt-8 grid gap-8 sm:grid-cols-2">
          <OrderTimeline :order="order" />
          <ul class="grid content-start gap-4"><li v-for="(i, n) in order.items" :key="n" class="flex items-center gap-3"><span class="tile w-16 shrink-0 rounded-lg! p-1"><ProductPhoto :src="i.image" /></span><span><span class="font-semibold">{{ i.product_name }}</span><span class="block text-[15px] text-ink-soft">{{ i.variant_label ? `${i.variant_label}, ` : '' }}{{ i.quantity }}</span></span></li></ul>
        </div>
      </article>
    </Transition>
  </section>
</template>
