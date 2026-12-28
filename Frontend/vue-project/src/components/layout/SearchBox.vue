<script setup lang="ts">
import { computed, ref, useId, watch } from 'vue'
import { useRouter } from 'vue-router'
import { getPage } from '@/api/client'
import type { ProductSummary } from '@/api/types'
import { money } from '@/utils/format'
import IconGlyph from '@/components/ui/IconGlyph.vue'
import ProductThumb from '@/components/product/ProductThumb.vue'

defineProps<{ light?: boolean }>()

const router = useRouter()
const listId = useId()
const text = ref('')
const results = ref<ProductSummary[]>([])
const searched = ref('')
const isOpen = ref(false)
const active = ref(-1)
const shows = computed(() => isOpen.value && !!text.value.trim() && !!searched.value)
let timer: ReturnType<typeof setTimeout>

watch(text, (value) => {
  clearTimeout(timer)
  active.value = -1
  const search = value.trim()
  if (search.length < 2) {
    searched.value = ''
    return
  }
  timer = setTimeout(async () => {
    const found = await getPage<ProductSummary>('/products', { search, per_page: 5 }).catch(() => null)
    if (search !== text.value.trim() || !found) return
    results.value = found.data
    searched.value = search
  }, 180)
})

function leave() {
  text.value = ''
  isOpen.value = false
}
function submit() {
  const picked = shows.value ? results.value[active.value] : undefined
  const search = text.value.trim()
  void router.push(picked ? { name: 'product', params: { slug: picked.slug } } : { name: 'shop', query: search ? { search } : {} })
  leave()
}
function move(step: number) {
  if (shows.value && results.value.length) active.value = (active.value + step + results.value.length) % results.value.length
}
</script>

<template>
  <form class="relative" role="search" @submit.prevent="submit" @focusin="isOpen = true" @focusout="!($event.currentTarget as HTMLElement).contains($event.relatedTarget as Node) && (isOpen = false)">
    <input
      v-model="text" type="search" placeholder="Search products" aria-label="Search products" autocomplete="off" role="combobox" aria-autocomplete="list" :aria-controls="listId" :aria-expanded="shows" :aria-activedescendant="active >= 0 ? `${listId}-${active}` : undefined"
      class="h-11 w-full rounded-full border-2 pr-4 pl-11 transition-colors focus:border-foam focus:bg-white focus:text-ink focus:outline-none focus:placeholder:text-ink-soft" :class="light ? 'border-white/30 bg-white/10 text-white placeholder:text-white/85' : 'border-line bg-mist placeholder:text-ink-soft'"
      @keydown.down.prevent="move(1)" @keydown.up.prevent="move(-1)" @keydown.esc="isOpen = false"
    />
    <IconGlyph name="search" class="pointer-events-none absolute top-3 left-3.5 size-5!" :class="light && !isOpen ? 'text-white' : 'text-ink'" />
    <div v-show="shows" class="absolute top-13 right-0 z-40 w-[min(26rem,calc(100vw-2rem))] overflow-hidden rounded-2xl bg-white p-2 text-ink shadow-lift ring-1 ring-line">
      <ul :id="listId" role="listbox" aria-label="Products">
        <li v-for="(p, i) in results" :id="`${listId}-${i}`" :key="p.id" role="option" :aria-selected="i === active" class="flex cursor-pointer items-center gap-3 rounded-xl p-2" :class="{ 'bg-mist': i === active }" @pointerenter="active = i" @pointerdown.prevent @click="submit">
          <span class="shallows size-14 shrink-0 overflow-hidden rounded-lg"><ProductThumb :model-key="p.model_key" :color="p.colors[0]?.hex" :image="p.image" name="" /></span>
          <span class="min-w-0 flex-1"><span class="block font-semibold">{{ p.name }}</span><span class="block truncate text-sm text-ink-soft">{{ p.tagline }}</span></span>
          <span class="font-semibold">{{ money(p.min_price_cents) }}</span>
        </li>
      </ul>
      <p v-if="!results.length" class="p-3">Nothing matches “{{ searched }}”.</p>
      <button v-else class="w-full rounded-xl p-3 text-left font-semibold hover:bg-mist" @click="active = -1">See all results</button>
    </div>
  </form>
</template>
