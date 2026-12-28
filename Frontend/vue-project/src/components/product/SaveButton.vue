<script setup lang="ts">
import { computed } from 'vue'
import { useWishlistStore } from '@/stores/wishlist'
import IconGlyph from '@/components/ui/IconGlyph.vue'

const props = defineProps<{ product: { slug: string; name: string } }>()
const wishlist = useWishlistStore()
const saved = computed(() => wishlist.has(props.product.slug))
</script>

<template>
  <button type="button" class="grid size-11 place-items-center rounded-full bg-white text-ink transition-[color,scale] hover:text-lagoon active:scale-90" :aria-pressed="saved" :aria-label="saved ? `Remove ${product.name} from saved` : `Save ${product.name}`" @click="wishlist.toggle(product)">
    <IconGlyph name="heart" class="size-5.5!" :class="{ 'text-lagoon': saved }" :filled="saved" />
  </button>
</template>
