<script setup lang="ts">
import { getPage } from '@/api/client'
import type { ProductSummary } from '@/api/types'
import { useResource } from '@/composables/useResource'
import CardSkeletons from './CardSkeletons.vue'
import ProductCard from './ProductCard.vue'
import ScrollRail from '@/components/ui/ScrollRail.vue'

/** A row of products chosen by a query. It disappears when nothing matches. */
const props = defineProps<{ title: string; note?: string; query: Record<string, string | number>; exclude?: string }>()

const { data, problem } = useResource(async () => {
  const { data: found } = await getPage<ProductSummary>('/products', props.query)
  const wanted = String(props.query.slugs ?? '').split(',')
  // A list of slugs keeps its own order.
  if (props.query.slugs) found.sort((a, b) => wanted.indexOf(a.slug) - wanted.indexOf(b.slug))
  return found.filter((p) => p.slug !== props.exclude)
}, [() => JSON.stringify(props.query)])
</script>

<template>
  <ScrollRail v-if="data?.length || (!data && !problem)" :title="title" :note="note">
    <template #link><slot name="link" /></template>
    <template v-if="data"><ProductCard v-for="p in data" :key="p.id" :product="p" /></template>
    <CardSkeletons v-else :count="5" />
  </ScrollRail>
</template>
