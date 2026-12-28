<script setup lang="ts">
import { onMounted, useTemplateRef } from 'vue'
import IconGlyph from './IconGlyph.vue'

defineProps<{ title: string }>()
const emit = defineEmits<{ close: [] }>()
const dialog = useTemplateRef<HTMLDialogElement>('dialog')

onMounted(() => dialog.value?.showModal())
</script>

<template>
  <dialog ref="dialog" class="w-[min(40rem,calc(100vw-2rem))] rounded-2xl bg-white p-6 backdrop:bg-wine/50 sm:p-8" :aria-label="title" @close="emit('close')" @click.self="dialog?.close()">
    <header class="mb-6 flex items-start justify-between gap-4">
      <h2 class="text-2xl">{{ title }}</h2>
      <button class="-m-2 p-2 hover:text-cobalt" aria-label="Close" @click="dialog?.close()"><IconGlyph name="close" /></button>
    </header>
    <slot :close="() => dialog?.close()" />
  </dialog>
</template>
