<script setup lang="ts">
import { gsap } from 'gsap'
import { onBeforeUnmount, onMounted, useTemplateRef } from 'vue'
import type { RibbonPose } from '@/three/ribbonMotion'
import { prefersCalm } from '@/utils/motion'
import RibbonStage from '@/components/account/RibbonStage.vue'
import IconGlyph from '@/components/ui/IconGlyph.vue'

defineProps<{ pose: RibbonPose }>()

const stage = useTemplateRef('stage')
const panel = useTemplateRef('panel')

const perks = [
  { icon: 'truck', text: 'Follow every order' },
  { icon: 'heart', text: 'Keep what you like' },
  { icon: 'chat', text: 'Talk to support' },
] as const

function rise(selector: string) {
  if (!panel.value || prefersCalm()) return
  gsap.fromTo(panel.value.querySelectorAll(selector), { y: 18, opacity: 0 }, { y: 0, opacity: 1, duration: 0.6, stagger: 0.06, ease: 'expo.out', overwrite: true, clearProps: 'all' })
}

onMounted(() => rise('[data-rise]'))
onBeforeUnmount(() => {
  if (panel.value) gsap.killTweensOf(panel.value.querySelectorAll('[data-rise]'))
})

defineExpose({
  /** Brings in again the parts that changed. */
  swap: () => rise('[data-swap]'),
  refuse: () => stage.value?.refuse(),
  celebrate: () => stage.value?.celebrate(),
})
</script>

<template>
  <section class="ground">
    <div class="scene"><RibbonStage ref="stage" :pose="pose" /></div>

    <div ref="panel" class="panel"><slot /></div>

    <ul class="perks">
      <li v-for="perk in perks" :key="perk.text" class="flex items-center gap-2"><IconGlyph :name="perk.icon" class="size-5! text-foam" />{{ perk.text }}</li>
    </ul>
  </section>
</template>

<style scoped>
/* One column, centered on both axes. It never depends on the width of the screen. */
.ground {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  min-height: calc(100svh - 8rem);
  padding: 0 1rem 2.5rem;
  background: radial-gradient(60rem 32rem at 50% 9rem, var(--color-lagoon), var(--color-abyss) 50%, var(--color-ink));
}
.scene {
  position: relative;
  width: 100%;
  max-width: 60rem;
  height: 13rem;
}
.panel {
  position: relative;
  width: 100%;
  max-width: 30rem;
  padding: 1.25rem;
  border-radius: 1.5rem;
  background: white;
  box-shadow: 0 30px 60px -24px rgb(4 56 74 / 0.7);
}
.perks {
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  gap: 0.75rem 1.75rem;
  margin-top: 1.75rem;
  font-size: 0.9375rem;
  font-weight: 500;
  color: white;
}
@media (min-width: 40rem) {
  .panel {
    padding: 2rem 2.5rem 2.25rem;
  }
}
</style>
