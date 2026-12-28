<script setup lang="ts">
import { ref } from 'vue'

const model = defineModel<number>({ required: true })
const preview = ref(0)
const LABELS = ['Poor', 'Fair', 'Good', 'Very good', 'Excellent']
</script>

<template>
  <div class="flex items-center gap-3">
    <div class="-ml-1.5 flex" @pointerleave="preview = 0">
      <label v-for="n in 5" :key="n" class="cursor-pointer rounded p-1.5 has-focus-visible:outline-3 has-focus-visible:outline-reef" @pointerenter="preview = n">
        <input v-model="model" type="radio" name="rating" :value="n" class="sr-only" :aria-label="`${n} out of 5 stars`" required />
        <svg viewBox="0 0 20 20" class="size-8 transition-colors" :class="n <= (preview || model) ? 'text-reef' : 'text-ink/15'" fill="currentColor" aria-hidden="true"><path d="M10 1.6l2.6 5.3 5.8.8-4.2 4.1 1 5.8L10 14.9l-5.2 2.7 1-5.8L1.6 7.7l5.8-.8z" /></svg>
      </label>
    </div>
    <span class="text-[15px] font-medium">{{ LABELS[(preview || model) - 1] }}</span>
  </div>
</template>
