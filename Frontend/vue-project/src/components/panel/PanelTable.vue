<script setup lang="ts" generic="T">
import type { Page, Problem } from '@/api/client'
import PageNav from '@/components/ui/PageNav.vue'
import ResourceState from '@/components/ui/ResourceState.vue'

defineProps<{ list?: Page<T>; loading: boolean; problem: Problem | null; empty: string; columns: string[] }>()
defineEmits<{ retry: []; go: [page: number] }>()
defineSlots<{ row(props: { item: T }): unknown }>()
</script>

<template>
  <ResourceState :loading="loading" :problem="problem" :has-data="!!list" :empty="!list?.data.length" @retry="$emit('retry')">
    <template #empty><p class="text-wine-soft">{{ empty }}</p></template>
    <div class="card overflow-x-auto">
      <table class="table">
        <thead><tr><th v-for="c in columns" :key="c" scope="col">{{ c }}</th></tr></thead>
        <tbody><template v-for="(item, i) in list?.data" :key="i"><slot name="row" :item="item" /></template></tbody>
      </table>
    </div>
    <PageNav :page="list?.meta.page ?? 1" :last-page="list?.meta.last_page ?? 1" @go="$emit('go', $event)" />
  </ResourceState>
</template>
