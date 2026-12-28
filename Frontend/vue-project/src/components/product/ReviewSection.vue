<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import { api, getPage } from '@/api/client'
import type { Review } from '@/api/types'
import { useAction } from '@/composables/useAction'
import { useResource } from '@/composables/useResource'
import { useAuthStore } from '@/stores/auth'
import { useToasts } from '@/stores/toasts'
import { date, plural } from '@/utils/format'
import FormField from '@/components/ui/FormField.vue'
import PageNav from '@/components/ui/PageNav.vue'
import ProblemNote from '@/components/ui/ProblemNote.vue'
import ResourceState from '@/components/ui/ResourceState.vue'
import StarInput from '@/components/ui/StarInput.vue'
import StarRating from '@/components/ui/StarRating.vue'

const props = defineProps<{ slug: string; rating: number | null; total: number }>()
const emit = defineEmits<{ changed: [] }>()

const auth = useAuthStore()
const toasts = useToasts()
const route = useRoute()
const page = ref(1)
const { data, problem, loading, reload } = useResource(
  () => getPage<Review>(`/products/${props.slug}/reviews`, { page: page.value }),
  [page, () => auth.user?.id],
)
const mine = computed(() => data.value?.data.find((r) => r.is_mine))
const form = reactive({ rating: 0, body: '' })
const { busy, problem: formProblem, run } = useAction()

watch(mine, (review) => Object.assign(form, { rating: review?.rating ?? 0, body: review?.body ?? '' }))

async function submit() {
  if (await run(() => api.post(`/products/${props.slug}/reviews`, form))) {
    toasts.show('Thanks, your review is live.')
    page.value = 1
    await reload()
    emit('changed')
  }
}
async function remove(review: Review) {
  if (await run(() => api.delete(`/reviews/${review.id}`))) {
    toasts.show('Review deleted.')
    await reload()
    emit('changed')
  }
}
</script>

<template>
  <section class="grid gap-10 lg:grid-cols-[minmax(0,1fr)_24rem]" aria-labelledby="reviews-title">
    <div>
      <h2 id="reviews-title" class="text-2xl sm:text-3xl">Reviews</h2>
      <p v-if="rating" class="mt-4 mb-8 flex items-center gap-4"><span class="font-display text-5xl font-semibold tracking-tight">{{ rating.toFixed(1) }}</span><span><StarRating class="text-2xl" :rating="rating" /><span class="block text-[15px] text-ink-soft">{{ plural(total, 'review') }}</span></span></p>
      <ResourceState :loading="loading" :problem="problem" :has-data="!!data" :empty="!data?.data.length" @retry="reload">
        <template #empty><p class="text-lg text-ink-soft">No reviews yet. Yours can be the first.</p></template>
        <ul class="divide-y divide-line border-y border-line">
          <li v-for="r in data?.data" :key="r.id" class="py-6">
            <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
              <StarRating :rating="r.rating" />
              <span class="font-semibold">{{ r.author }}</span>
              <span v-if="r.is_verified" class="rounded-md bg-foam/60 px-2 py-0.5 text-sm font-medium">Verified purchase</span>
              <span class="text-sm text-ink-soft">{{ date(r.created_at) }}</span>
              <button v-if="r.is_mine" class="link ml-auto text-sm" :disabled="busy" @click="remove(r)">Delete</button>
            </div>
            <p class="mt-3 max-w-[65ch] leading-relaxed whitespace-pre-line">{{ r.body }}</p>
          </li>
        </ul>
        <PageNav :page="data?.meta.page ?? 1" :last-page="data?.meta.last_page ?? 1" @go="page = $event" />
      </ResourceState>
    </div>

    <form v-if="auth.user" class="self-start rounded-2xl bg-mist p-6 sm:p-8" @submit.prevent="submit">
      <h3 class="mb-5 text-xl">{{ mine ? 'Edit your review' : 'Write a review' }}</h3>
      <fieldset class="mb-5">
        <legend class="mb-2 text-[15px] font-semibold">Rating</legend>
        <StarInput v-model="form.rating" />
      </fieldset>
      <FormField v-model="form.body" label="What should others know?" textarea maxlength="2000" required :error="formProblem?.fields.body" />
      <ProblemNote class="mt-4" :problem="formProblem" />
      <button class="btn btn-main mt-5 w-full" :disabled="busy || !form.rating">{{ mine ? 'Update review' : 'Publish review' }}</button>
    </form>
    <div v-else class="self-start rounded-2xl bg-mist p-6 sm:p-8">
      <h3 class="mb-3 text-xl">Have you used it?</h3>
      <p class="mb-5">Log in to share your opinion with other shoppers.</p>
      <RouterLink class="btn btn-main" :to="{ name: 'login', query: { next: route.fullPath } }">Log in</RouterLink>
    </div>
  </section>
</template>
