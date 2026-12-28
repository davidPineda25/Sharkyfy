<script setup lang="ts">
import { ref } from 'vue'
import type { Product, Variant } from '@/api/types'
import { useCartStore } from '@/stores/cart'
import { money } from '@/utils/format'
import ModalDialog from '@/components/ui/ModalDialog.vue'
import OptionPicker from './OptionPicker.vue'
import ProductThumb from './ProductThumb.vue'

const props = defineProps<{ product: Product; color?: string }>()
defineEmits<{ close: [] }>()

const cart = useCartStore()
const matches = props.product.variants.filter((v) => !props.color || v.color_name === props.color)
const variant = ref<Variant>(matches.find((v) => v.stock) ?? matches[0] ?? props.product.variants[0]!)

function add(close: () => void) {
  close()
  cart.add(props.product, variant.value, 1)
}
</script>

<template>
  <ModalDialog :title="product.name" @close="$emit('close')">
    <template #default="{ close }">
      <div class="grid items-center gap-6 sm:grid-cols-2">
        <div class="shallows overflow-hidden rounded-2xl"><ProductThumb :model-key="product.model_key" :color="variant.color_hex" :image="product.image" :name="product.name" /></div>
        <div>
          <p class="mb-5 font-display text-2xl font-semibold">{{ money(variant.price_cents) }}</p>
          <OptionPicker v-model="variant" :variants="product.variants" />
          <button class="btn btn-main mt-6 w-full" :disabled="!variant.stock" @click="add(close)">{{ variant.stock ? 'Add to bag' : 'Sold out in this option' }}</button>
        </div>
      </div>
    </template>
  </ModalDialog>
</template>
