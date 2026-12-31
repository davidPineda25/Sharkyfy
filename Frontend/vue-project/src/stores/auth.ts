import { computed, ref } from 'vue'
import { defineStore } from 'pinia'
import { api, getData, isSignedIn, setSignedIn, whenSessionExpires } from '@/api/client'
import type { User } from '@/api/types'

export const useAuthStore = defineStore('auth', () => {
  const user = ref<User | null>(null)
  let restoring: Promise<void> | null = null

  const isStaff = computed(() => can('panel.view'))

  function can(permission: string) {
    return user.value?.permissions.includes(permission) ?? false
  }

  function forget() {
    setSignedIn(false)
    user.value = null
  }
  whenSessionExpires(forget)

  async function load() {
    user.value = await getData<User>('/me')
  }

  /** Restores the session saved in this browser. Later calls share the first request. */
  function ready() {
    restoring ??= isSignedIn() ? load().catch(() => void (restoring = null)) : Promise.resolve()
    return restoring
  }

  async function enter(path: '/auth/login' | '/auth/register' | '/auth/recover', form: object) {
    await api.post(path, form)
    setSignedIn(true)
    await load()
  }

  async function logOut() {
    await api.post('/auth/logout').catch(() => {})
    forget()
  }

  return { user, isStaff, can, ready, load, enter, logOut }
})
