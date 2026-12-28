<script setup lang="ts">
import { ref } from 'vue'
import { useCartStore } from '@/stores/cart'
import IconGlyph from '@/components/ui/IconGlyph.vue'

const cart = useCartStore()
const code = ref('')

async function apply() {
  await cart.useCoupon(code.value)
  code.value = ''
}
</script>

<template>
  <div>
    <p v-if="cart.coupon" class="flex items-center gap-2 rounded-lg bg-white px-3 py-2 text-[15px]">
      <IconGlyph name="tag" class="size-5! text-lagoon" /><strong>{{ cart.coupon }}</strong><span v-if="cart.quote?.discount_cents">applied</span>
      <button type="button" class="link ml-auto text-sm" @click="cart.useCoupon('')">Remove</button>
    </p>
    <form v-else class="flex gap-2" @submit.prevent="apply">
      <input v-model.trim="code" class="input min-h-11! uppercase placeholder:normal-case" placeholder="Coupon code" aria-label="Coupon code" maxlength="40" required />
      <button class="btn btn-line btn-sm min-h-11!">Apply</button>
    </form>
    <p v-if="cart.coupon && cart.quote?.coupon_problem" class="mt-1.5 text-sm font-semibold" role="alert">{{ cart.quote.coupon_problem }}</p>
  </div>
</template>
