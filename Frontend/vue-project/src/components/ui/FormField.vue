<script setup lang="ts">
import { computed, useAttrs, useId } from 'vue'
import IconGlyph from './IconGlyph.vue'

defineOptions({ inheritAttrs: false })
defineProps<{ label: string; error?: string; hint?: string; textarea?: boolean; options?: { value: string; label: string }[] }>()
const model = defineModel<string | number | null>()
const id = useId()

/** The class places the whole field; everything else belongs to the control. */
const attrs = useAttrs()
const fieldAttrs = computed(() => ({ ...attrs, class: undefined }))
</script>

<template>
  <div class="min-w-0" :class="$attrs.class">
    <label :for="id" class="mb-1.5 block text-[15px] font-semibold">{{ label }}</label>
    <textarea v-if="textarea" :id="id" v-model="model" class="input" rows="4" v-bind="fieldAttrs" :aria-invalid="!!error" :aria-describedby="error || hint ? `${id}-note` : undefined" />
    <select v-else-if="options" :id="id" v-model="model" class="input" v-bind="fieldAttrs" :aria-invalid="!!error" :aria-describedby="error || hint ? `${id}-note` : undefined">
      <option v-for="o in options" :key="o.value" :value="o.value">{{ o.label }}</option>
    </select>
    <input v-else :id="id" v-model="model" class="input" v-bind="fieldAttrs" :aria-invalid="!!error" :aria-describedby="error || hint ? `${id}-note` : undefined" />
    <p v-if="error || hint" :id="`${id}-note`" class="mt-1.5 flex gap-1.5 text-sm" :class="error ? 'font-semibold text-ink' : 'text-ink-soft'"><IconGlyph v-if="error" name="alert" class="size-4.5!" />{{ error || hint }}</p>
  </div>
</template>
