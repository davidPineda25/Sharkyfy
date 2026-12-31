import axios, { isAxiosError } from 'axios'

/** The session itself is an encrypted cookie that scripts cannot read. This only remembers that there is one. */
const SIGNED_IN_KEY = 'sharkyfy.signed-in'

export const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL || '/api/v1',
  headers: { Accept: 'application/json' },
  withCredentials: true,
})

// Earlier versions kept the token where any script could read it.
localStorage.removeItem('sharkyfy.token')

export const isSignedIn = () => localStorage.getItem(SIGNED_IN_KEY) !== null

export function setSignedIn(value: boolean) {
  if (value) localStorage.setItem(SIGNED_IN_KEY, '1')
  else localStorage.removeItem(SIGNED_IN_KEY)
}

let onExpired = () => {}
export const whenSessionExpires = (handler: () => void) => (onExpired = handler)

api.interceptors.response.use(undefined, (error) => {
  if (isAxiosError(error) && error.response?.status === 401 && isSignedIn()) onExpired()
  return Promise.reject(error)
})

export interface Page<T> {
  data: T[]
  meta: { total: number; page: number; per_page: number; last_page: number }
}

export const getData = async <T>(url: string, params?: object) =>
  (await api.get<{ data: T }>(url, { params })).data.data

export const getPage = async <T>(url: string, params?: object) =>
  (await api.get<Page<T>>(url, { params })).data

export interface Problem {
  message: string
  status?: number
  /** The server could not be reached, so trying again later makes sense. */
  isOffline?: boolean
  /** Validation messages by field name. */
  fields: Record<string, string>
}

export function toProblem(error: unknown): Problem {
  if (!isAxiosError(error)) return { message: 'Something went wrong. Try again.', fields: {} }
  if (!error.response || [502, 503, 504].includes(error.response.status)) {
    return { message: 'We cannot reach the store right now.', isOffline: true, fields: {} }
  }
  const { status, data } = error.response
  const fields = Object.fromEntries(
    Object.entries((data?.errors ?? {}) as Record<string, string[]>).map(([k, v]) => [k, v[0] ?? '']),
  )
  if (status === 429) return { status, fields, message: 'Too many attempts. Wait a minute and try again.' }
  if (status === 403) return { status, fields, message: 'Your role does not allow this action.' }
  if (status >= 500) return { status, fields, message: 'The store server had a problem. Try again in a moment.' }
  return { status, fields, message: data?.message || 'Something went wrong. Try again.' }
}
