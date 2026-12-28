<script setup lang="ts">
import { ref, watch } from 'vue'
import IconGlyph from '@/components/ui/IconGlyph.vue'

const props = defineProps<{ src: string | null | undefined; alt?: string; eager?: boolean }>()
const failed = ref(false)
watch(() => props.src, () => (failed.value = false))
</script>

<template>
  <img v-if="src && !failed" :src="src" :alt="alt ?? ''" width="800" height="800" class="aspect-square h-auto w-full object-contain" :loading="eager ? 'eager' : 'lazy'" decoding="async" @error="failed = true" />
  <span v-else class="grid aspect-square w-full place-items-center text-ink/25" :role="alt ? 'img' : undefined" :aria-label="alt || undefined"><IconGlyph name="bag" class="size-1/3! max-w-16" /></span>
</template>
