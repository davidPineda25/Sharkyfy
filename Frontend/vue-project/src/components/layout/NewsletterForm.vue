<script setup lang="ts">
import { ref, useId } from 'vue'
import { api } from '@/api/client'
import { useAction } from '@/composables/useAction'
import IconGlyph from '@/components/ui/IconGlyph.vue'

const id = useId()
const email = ref('')
const done = ref(false)
const { busy, problem, run } = useAction()

async function submit() {
  done.value = await run(() => api.post('/newsletter', { email: email.value }))
}
</script>

<template>
  <p v-if="done" class="flex items-center gap-3 text-lg font-semibold" role="status"><IconGlyph name="check" />Done. The next news will reach {{ email }}.</p>
  <form v-else class="w-full" @submit.prevent="submit">
    <label :for="id" class="sr-only">Your email</label>
    <div class="flex flex-col gap-2 sm:flex-row">
      <input :id="id" v-model.trim="email" type="email" class="input min-h-13! border-transparent!" placeholder="Your email" autocomplete="email" required :aria-invalid="!!problem" />
      <button class="btn btn-main min-h-13 shrink-0" :disabled="busy">Subscribe</button>
    </div>
    <p v-if="problem" class="mt-2 text-sm font-semibold" role="alert">{{ problem.fields.email ?? problem.message }}</p>
  </form>
</template>
