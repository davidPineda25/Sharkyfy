# Sharkyfy storefront

Vue 3, TypeScript and Tailwind 4. See the [main README](../../README.md) to run the whole project.

- `src/router/routes`: one file per feature, loaded automatically.
- `src/config`: menus, help center questions and support topics.
- `src/components/layout`: header, department menu, phone navigation and footer.
- `src/directives/reveal.ts`: `v-reveal`, which shows a section with a soft rise when it enters the screen.
- `src/three`: the 3D brand mark of the login, loaded only on that page. `ribbonScene.ts` uses WebGL, `ribbonCanvas.ts` replaces it when WebGL is off, and `ribbonMotion.ts` moves both.
- `src/styles/main.css`: colors, type, transitions and shared classes.

Set `VUE_DEVTOOLS=1` in `.env` to turn on the Vue DevTools button.
