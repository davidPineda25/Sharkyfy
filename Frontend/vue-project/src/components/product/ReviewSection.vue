<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import { api, getPage } from '@/api/client'
import type { Review } from '@/api/types'
import { useAction } from '@/composables/useAction'
import { useResource } from '@/composables/useResource'
import { useAuthStore } from '@/stores/auth'
import { useToasts } from '@/stores/toasts'
import { date } from '@/utils/format'
import FormField from '@/components/ui/FormField.vue'
import PageNav from '@/components/ui/PageNav.vue'
import ProblemNote from '@/components/ui/ProblemNote.vue'
import RatingFins from '@/components/ui/RatingFins.vue'
import ResourceState from '@/components/ui/ResourceState.vue'
import SharkFin from '@/components/ui/SharkFin.vue'

const props = defineProps<{ slug: string }>()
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
      <h2 id="reviews-title" class="mb-6 text-2xl sm:text-3xl">Reviews</h2>
      <ResourceState :loading="loading" :problem="problem" :has-data="!!data" :empty="!data?.data.length" @retry="reload">
        <template #empty><p class="text-lg text-ink-soft">No reviews yet. Yours can be the first.</p></template>
        <ul class="divide-y divide-line border-y border-line">
          <li v-for="r in data?.data" :key="r.id" class="py-6">
            <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
              <RatingFins :rating="r.rating" />
              <span class="font-semibold">{{ r.author }}</span>
              <span v-if="r.is_verified" class="rounded-full bg-foam px-2.5 py-0.5 text-sm font-semibold">Bought it</span>
              <span class="text-sm text-ink-soft">{{ date(r.created_at) }}</span>
              <button v-if="r.is_mine" class="link ml-auto text-sm" :disabled="busy" @click="remove(r)">Delete</button>
            </div>
            <p class="mt-3 max-w-[65ch] leading-relaxed whitespace-pre-line">{{ r.body }}</p>
          </li>
        </ul>
        <PageNav :page="data?.meta.page ?? 1" :last-page="data?.meta.last_page ?? 1" @go="page = $event" />
      </ResourceState>
    </div>

    <form v-if="auth.user" class="self-start rounded-3xl bg-mist p-6 sm:p-8" @submit.prevent="submit">
      <h3 class="mb-5 text-xl">{{ mine ? 'Edit your review' : 'Write a review' }}</h3>
      <fieldset class="mb-5">
        <legend class="mb-2 text-[15px] font-semibold">Rating</legend>
        <div class="-ml-2 flex">
          <label v-for="n in 5" :key="n" class="cursor-pointer rounded p-2 has-focus-visible:outline-3 has-focus-visible:outline-lagoon">
            <input v-model="form.rating" type="radio" name="rating" :value="n" class="sr-only" :aria-label="`${n} out of 5`" required />
            <SharkFin class="h-7 w-8" :class="n <= form.rating ? 'text-lagoon' : 'text-ink/20'" />
          </label>
        </div>
      </fieldset>
      <FormField v-model="form.body" label="What should others know?" textarea maxlength="2000" required :error="formProblem?.fields.body" />
      <ProblemNote class="mt-4" :problem="formProblem" />
      <button class="btn btn-main mt-5 w-full" :disabled="busy || !form.rating">{{ mine ? 'Update review' : 'Publish review' }}</button>
    </form>
    <div v-else class="self-start rounded-3xl bg-mist p-6 sm:p-8">
      <h3 class="mb-3 text-xl">Own this one?</h3>
      <p class="mb-5">Log in to tell others how it went.</p>
      <RouterLink class="btn btn-main" :to="{ name: 'login', query: { next: route.fullPath } }">Log in</RouterLink>
    </div>
  </section>
</template>
