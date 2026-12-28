<script setup lang="ts">
import { computed, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { QUESTIONS } from '@/config/help'
import { HELP } from '@/config/menu'
import photo from '@/assets/photos/hero-support.webp'
import ContactForm from '@/components/support/ContactForm.vue'
import IconGlyph from '@/components/ui/IconGlyph.vue'

const search = ref('')
const topic = ref(QUESTIONS[0]!.topic)

const found = computed(() => {
  const words = search.value.toLowerCase().split(/\s+/).filter((w) => w.length > 1)
  if (!words.length) return QUESTIONS.filter((g) => g.topic === topic.value).flatMap((g) => g.items)
  return QUESTIONS.flatMap((g) => g.items).filter(([question, answer]) => words.every((w) => `${question} ${answer}`.toLowerCase().includes(w)))
})
const shortcuts = HELP.filter((l) => ['Track an order', 'Shipping', 'Returns'].includes(l.label))
const NOTES: Record<string, string> = {
  'Track an order': 'See where it is, with or without an account.',
  Shipping: 'Prices, coverage and delivery notes.',
  Returns: 'What you can return, and how.',
}
</script>

<template>
  <section class="grid bg-ink text-white lg:grid-cols-[minmax(0,7fr)_minmax(0,5fr)]">
    <div class="px-4 py-12 sm:px-6 lg:py-24 lg:pr-20 lg:pl-[max(2.5rem,calc((100vw-80rem)/2+2.5rem))]">
      <h1 class="text-4xl sm:text-5xl">How can we help?</h1>
      <form class="relative mt-8" role="search" @submit.prevent>
        <IconGlyph name="search" class="absolute top-1/2 left-4 -translate-y-1/2 text-ink-soft" />
        <input v-model="search" type="search" class="input min-h-14! border-transparent! pl-13!" placeholder="Search: refund, coupon, address…" aria-label="Search the help center" />
      </form>
      <p class="mt-4 text-white/85">Or <a href="#contact" class="font-semibold text-foam underline underline-offset-4">write to us</a> and a person will answer.</p>
    </div>
    <img :src="photo" alt="" class="hidden h-full max-h-[30rem] w-full object-cover object-[50%_60%] lg:block" />
  </section>

  <div class="wrap grid gap-4 py-8 sm:grid-cols-3 lg:py-12">
    <RouterLink v-for="l in shortcuts" :key="l.label" :to="l.to" class="group flex items-start gap-4 rounded-2xl border border-line p-5 transition-colors hover:border-ink"><IconGlyph :name="l.icon" class="text-reef" /><span><span class="block font-semibold">{{ l.label }}</span><span class="text-[15px] text-ink-soft">{{ NOTES[l.label] }}</span></span></RouterLink>
  </div>

  <section class="wrap grid gap-8 pb-16 lg:grid-cols-[15rem_minmax(0,1fr)] lg:gap-14 lg:pb-24" aria-labelledby="questions-title">
    <h2 id="questions-title" class="text-2xl sm:text-3xl lg:col-span-2">{{ search.trim().length > 1 ? 'What we found' : 'Common questions' }}</h2>
    <div class="-mx-4 flex gap-1 overflow-x-auto px-4 [scrollbar-width:none] lg:mx-0 lg:flex-col lg:px-0" role="group" aria-label="Topics">
      <button v-for="g in QUESTIONS" :key="g.topic" class="flex items-center gap-3 rounded-lg px-4 py-3 font-medium whitespace-nowrap hover:bg-mist aria-pressed:bg-mist aria-pressed:font-semibold" :aria-pressed="topic === g.topic && search.trim().length < 2" @click="((topic = g.topic), (search = ''))"><IconGlyph :name="g.icon" class="size-5! text-lagoon" />{{ g.title }}</button>
    </div>
    <div class="divide-y divide-line border-y border-line">
      <details v-for="[question, answer] in found" :key="question" name="faq" class="group">
        <summary class="flex list-none items-center justify-between gap-4 py-5 text-lg font-semibold [&::-webkit-details-marker]:hidden">{{ question }}<IconGlyph name="plus" class="size-5! transition-transform duration-300 group-open:rotate-45" /></summary>
        <p class="max-w-[65ch] pb-6 leading-relaxed">{{ answer }}</p>
      </details>
      <p v-if="!found.length" class="py-8 text-lg">We have no answer for that yet. <a class="link" href="#contact">Ask us</a>.</p>
    </div>
  </section>

  <section id="contact" class="bg-mist py-14 lg:py-20">
    <div class="wrap grid gap-8 lg:grid-cols-[minmax(0,2fr)_minmax(0,3fr)] lg:gap-16">
      <div>
        <h2 class="text-3xl sm:text-4xl">Write to us</h2>
        <p class="mt-4 max-w-sm text-lg">Tell us what happened. If it is about an order, add its number and we will find it faster.</p>
        <p class="mt-6 max-w-sm text-ink-soft">With an account, the whole conversation stays under <RouterLink class="link" :to="{ name: 'tickets' }">Your account, Support</RouterLink>.</p>
      </div>
      <ContactForm />
    </div>
  </section>
</template>
