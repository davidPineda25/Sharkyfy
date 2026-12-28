<script setup lang="ts">
import type { Ticket } from '@/api/types'
import { dateTime } from '@/utils/format'

/** `mine` tells whose messages sit on the right: the shopper's in the store, the team's in the panel. */
defineProps<{ messages: Ticket['messages']; mine: 'shopper' | 'staff' }>()
</script>

<template>
  <ol class="grid gap-4">
    <li v-for="m in messages" :key="m.id" class="max-w-[min(38rem,88%)] rounded-2xl px-5 py-4" :class="m.is_staff === (mine === 'staff') ? 'justify-self-end bg-foam/45' : 'bg-mist'">
      <p class="mb-1 text-sm"><span class="font-semibold">{{ m.author }}</span> <span class="text-ink-soft">{{ dateTime(m.created_at) }}</span></p>
      <p class="leading-relaxed break-words whitespace-pre-line">{{ m.body }}</p>
    </li>
  </ol>
</template>
