<script setup lang="ts">
import { computed } from 'vue'
import { passwordRules } from '@/utils/credentials'
import IconGlyph from '@/components/ui/IconGlyph.vue'

const props = defineProps<{ password: string }>()
const rules = computed(() => passwordRules(props.password))
</script>

<template>
  <ul class="grid grid-cols-3 gap-2 text-sm" aria-label="Password requirements">
    <li v-for="rule in rules" :key="rule.label" class="transition-colors" :class="rule.met ? 'font-semibold text-ink' : 'text-ink-soft'">
      <span class="mb-2 block h-1 overflow-hidden rounded-full bg-line"><span class="block h-full origin-left rounded-full bg-reef transition-transform duration-500 ease-out" :class="rule.met ? 'scale-x-100' : 'scale-x-0'" /></span>
      <span class="flex items-center gap-1"><IconGlyph v-if="rule.met" name="check" class="size-4!" />{{ rule.label }}<span class="sr-only">{{ rule.met ? 'done' : 'missing' }}</span></span>
    </li>
  </ul>
</template>
