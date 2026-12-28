import type { Directive } from 'vue'
import { prefersCalm } from '@/utils/motion'

const observer = new IntersectionObserver(
  (entries) => {
    for (const { isIntersecting, target } of entries) {
      if (!isIntersecting) continue
      observer.unobserve(target)
      target.classList.add('reveal-in')
      target.addEventListener('transitionend', () => target.classList.remove('reveal', 'reveal-in'), { once: true })
    }
  },
  { rootMargin: '0px 0px -6% 0px' },
)

/** `v-reveal` shows an element with a soft rise when it enters the screen; `v-reveal="80"` waits 80 ms. */
export const vReveal: Directive<HTMLElement, number | undefined> = {
  beforeMount(element, { value }) {
    if (prefersCalm()) return
    element.classList.add('reveal')
    if (value) element.style.setProperty('--reveal-delay', `${value}ms`)
  },
  mounted(element) {
    if (element.classList.contains('reveal')) observer.observe(element)
  },
  unmounted: (element) => observer.unobserve(element),
}

declare module 'vue' {
  interface GlobalDirectives {
    vReveal: typeof vReveal
  }
}
