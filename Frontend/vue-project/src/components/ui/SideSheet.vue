<script setup lang="ts">
import { onMounted, useTemplateRef, watch } from 'vue'
import { useRoute } from 'vue-router'

const props = defineProps<{ label: string; side: 'left' | 'right' | 'bottom' }>()
const open = defineModel<boolean>({ required: true })
const dialog = useTemplateRef<HTMLDialogElement>('dialog')
const route = useRoute()

const PLACES = {
  left: 'sheet-left m-0 mr-auto h-dvh w-[min(24rem,90vw)]',
  right: 'sheet-right m-0 ml-auto h-dvh w-[min(28rem,100vw)]',
  bottom: 'sheet-bottom m-0 mt-auto max-h-[88dvh] w-full rounded-t-2xl',
}
function sync() {
  if (open.value) dialog.value?.showModal()
  else dialog.value?.close()
}
onMounted(() => open.value && sync())
watch(open, sync)
watch(() => route.fullPath, () => props.side !== 'bottom' && (open.value = false))
</script>

<template>
  <dialog ref="dialog" class="sheet max-w-none overscroll-contain bg-white open:flex open:flex-col" :class="[PLACES[side], side === 'bottom' ? '' : 'max-h-none']" :aria-label="label" @close="open = false" @click.self="open = false">
    <slot />
  </dialog>
</template>
