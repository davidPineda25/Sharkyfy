<script setup lang="ts">
import { onMounted, useTemplateRef } from 'vue'
import IconGlyph from './IconGlyph.vue'

defineProps<{ title: string; wide?: boolean }>()
const emit = defineEmits<{ close: [] }>()
const dialog = useTemplateRef<HTMLDialogElement>('dialog')

onMounted(() => dialog.value?.showModal())
</script>

<template>
  <dialog ref="dialog" class="pop-in rounded-2xl bg-white p-6 backdrop:bg-ink/50 sm:p-8" :class="wide ? 'w-[min(60rem,calc(100vw-2rem))]' : 'w-[min(40rem,calc(100vw-2rem))]'" :aria-label="title" @close="emit('close')" @click.self="dialog?.close()">
    <header class="mb-6 flex items-start justify-between gap-4">
      <h2 class="text-2xl">{{ title }}</h2>
      <button class="-m-2 p-2 hover:text-lagoon" aria-label="Close" @click="dialog?.close()"><IconGlyph name="close" /></button>
    </header>
    <slot :close="() => dialog?.close()" />
  </dialog>
</template>
