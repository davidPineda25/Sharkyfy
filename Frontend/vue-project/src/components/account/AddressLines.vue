<script setup lang="ts">
import type { Address } from '@/api/types'

defineProps<{ address: Omit<Address, 'id' | 'label' | 'is_default'> }>()
</script>

<template>
  <address class="leading-relaxed not-italic">
    {{ address.recipient }}, {{ address.phone }}<br />
    {{ address.line1 }}<template v-if="address.line2">, {{ address.line2 }}</template><br />
    {{ address.city }}, {{ address.state }} {{ address.postal_code }}
  </address>
</template>
