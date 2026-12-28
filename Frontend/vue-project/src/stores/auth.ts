import { computed, ref } from 'vue'
import { defineStore } from 'pinia'
import { api, getData, getToken, setToken, whenSessionExpires } from '@/api/client'
import type { User } from '@/api/types'

export const useAuthStore = defineStore('auth', () => {
  const user = ref<User | null>(null)
  let restoring: Promise<void> | null = null

  const isStaff = computed(() => can('panel.view'))

  function can(permission: string) {
    return user.value?.permissions.includes(permission) ?? false
  }

  function forget() {
    setToken(null)
    user.value = null
  }
  whenSessionExpires(forget)

  async function load() {
    user.value = await getData<User>('/me')
  }

  /** Restores the session saved in this browser. Later calls share the first request. */
  function ready() {
    restoring ??= getToken() ? load().catch(() => void (restoring = null)) : Promise.resolve()
    return restoring
  }

  async function enter(path: '/auth/login' | '/auth/register', form: object) {
    const { data } = await api.post<{ data: { token: string } }>(path, form)
    setToken(data.data.token)
    await load()
  }

  async function logOut() {
    await api.post('/auth/logout').catch(() => {})
    forget()
  }

  return { user, isStaff, can, ready, load, enter, logOut }
})
