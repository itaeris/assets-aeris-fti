import type { UseFetchOptions } from 'nuxt/app'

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
  return useFetch<T>(url, {
    ...options,
    $fetch: ((request, requestOptions) => apiFetch(request as string, requestOptions)) as typeof $fetch
  })
}
