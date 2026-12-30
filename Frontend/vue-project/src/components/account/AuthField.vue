<script setup lang="ts">
import { computed, ref, useId } from 'vue'
import IconGlyph, { type IconName } from '@/components/ui/IconGlyph.vue'

defineOptions({ inheritAttrs: false })
const props = defineProps<{ label: string; icon: IconName; type?: string; error?: string; valid?: boolean }>()
const emit = defineEmits<{ secret: [hidden: boolean] }>()
const model = defineModel<string>({ required: true })

const id = useId()
const isPassword = computed(() => props.type === 'password')
const shown = ref(false)
const capsLock = ref(false)
const note = computed(() => props.error ?? (capsLock.value ? 'Caps Lock is on.' : undefined))

function toggle() {
  shown.value = !shown.value
  emit('secret', !shown.value)
}

function leave() {
  capsLock.value = false
  if (isPassword.value) emit('secret', false)
}

function readCapsLock(event: KeyboardEvent) {
  if (isPassword.value) capsLock.value = event.getModifierState?.('CapsLock') ?? false
}
</script>

<template>
  <div>
    <div class="field" :class="{ 'field-error': error }">
      <IconGlyph :name="icon" class="field-icon" />
      <input :id="id" v-model="model" v-bind="$attrs" :type="isPassword && shown ? 'text' : type" placeholder=" " :aria-invalid="!!error" :aria-describedby="note ? `${id}-note` : undefined" @focus="isPassword && emit('secret', !shown)" @blur="leave" @keydown="readCapsLock" @keyup="readCapsLock" />
      <label :for="id">{{ label }}</label>
      <Transition name="tick"><IconGlyph v-if="valid && !error" name="check" class="mr-1 size-5! text-reef" /></Transition>
      <button v-if="isPassword" type="button" class="grid size-11 place-items-center rounded-lg text-ink-soft hover:text-ink" :aria-label="shown ? 'Hide characters' : 'Show characters'" :aria-pressed="shown" @mousedown.prevent @click="toggle">
        <IconGlyph :name="shown ? 'eye-off' : 'eye'" class="size-5.5!" />
      </button>
    </div>
    <p v-if="note" :id="`${id}-note`" class="mt-1.5 flex gap-1.5 text-sm font-semibold" role="status"><IconGlyph name="alert" class="size-4.5!" />{{ note }}</p>
  </div>
</template>

<style scoped>
.field {
  position: relative;
  display: flex;
  align-items: center;
  gap: 0.25rem;
  height: 3.75rem;
  padding: 0 0.5rem 0 3.25rem;
  border: 1px solid rgb(4 56 74 / 0.2);
  border-radius: 0.875rem;
  background: white;
  transition:
    border-color 0.2s ease,
    box-shadow 0.2s ease;
}
.field:hover {
  border-color: rgb(4 56 74 / 0.45);
}
.field:focus-within {
  border-color: var(--color-reef);
  box-shadow: 0 0 0 4px rgb(60 248 213 / 0.28);
}
.field-error {
  border-color: var(--color-ink);
  background: var(--color-mist);
}
.field-icon {
  position: absolute;
  left: 1rem;
  color: var(--color-ink-soft);
  transition: color 0.2s ease;
}
.field:focus-within .field-icon {
  color: var(--color-reef);
}
input {
  align-self: stretch;
  flex: 1;
  min-width: 0;
  padding-top: 1.15rem;
  background: transparent;
  font-size: 1rem;
  outline: none;
}
input:-webkit-autofill {
  box-shadow: 0 0 0 4rem white inset;
  -webkit-text-fill-color: var(--color-ink);
}
label {
  position: absolute;
  left: 3.25rem;
  color: var(--color-ink-soft);
  pointer-events: none;
  transform: translateY(-0.7rem) scale(0.8);
  transform-origin: left center;
  transition: transform 0.2s cubic-bezier(0.16, 1, 0.3, 1);
}
input:placeholder-shown:not(:focus) + label {
  transform: none;
}
.tick-enter-active {
  transition: transform 0.35s cubic-bezier(0.34, 1.56, 0.64, 1);
}
.tick-enter-from {
  transform: scale(0);
}
</style>
