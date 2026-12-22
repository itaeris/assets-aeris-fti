import type { UseFetchOptions } from 'nuxt/app'
import type { AsyncData } from '#app'

function authHeaders(extra?: HeadersInit) {
  const { readToken } = useAuth()
  const token = readToken()
  const headers = new Headers(extra)
  if (token) headers.set('Authorization', `Bearer ${token}`)
  return headers
}

export function apiFetch<T>(url: string, options: Parameters<typeof $fetch<T>>[1] = {}) {
  return $fetch<T>(url, {
    ...options,
    headers: authHeaders(options.headers as HeadersInit | undefined)
  })
}

export function useApiFetch<T>(url: string | (() => string), options: UseFetchOptions<T> = {}) {
  const request = useFetch(url, {
    ...options,
    onRequest(context) {
      context.options.headers = authHeaders(context.options.headers as HeadersInit)
    }
  } as UseFetchOptions<T>)

  return request as AsyncData<T | null, Error | null>
}
