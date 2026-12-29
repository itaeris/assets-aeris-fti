import type { AuthUser } from '~/utils/menus'

const tokenKey = 'space-asset-token'

export function useAuth() {
  const config = useRuntimeConfig()
  const token = useState<string | null>('auth-token', () => null)
  const user = useState<AuthUser | null>('auth-user', () => null)
  const tokenCookie = useCookie<string | null>(tokenKey, {
    sameSite: 'lax',
    path: '/',
    maxAge: 60 * 60 * 24 * 30
  })

  function writeCookie(value: string | null) {
    tokenCookie.value = value
  }

  function readToken() {
    if (token.value) return token.value

    if (tokenCookie.value) {
      token.value = tokenCookie.value
      return token.value
    }

    if (import.meta.client) {
      token.value = localStorage.getItem(tokenKey) || sessionStorage.getItem(tokenKey)
      if (token.value) writeCookie(token.value)
    }

    return token.value
  }

  function setSession(nextToken: string, nextUser: AuthUser, remember = true) {
    token.value = nextToken
    user.value = nextUser
    writeCookie(nextToken)
    if (!import.meta.client) return
    localStorage.removeItem(tokenKey)
    sessionStorage.removeItem(tokenKey)
    const storage = remember ? localStorage : sessionStorage
    storage.setItem(tokenKey, nextToken)
  }

  function clearSession() {
    token.value = null
    user.value = null
    writeCookie(null)
    if (!import.meta.client) return
    localStorage.removeItem(tokenKey)
    sessionStorage.removeItem(tokenKey)
  }

  async function load() {
    const current = readToken()
    if (!current) {
      user.value = null
      return null
    }

    try {
      user.value = await $fetch<AuthUser>(`${config.public.apiBase}/me`, {
        headers: { Authorization: `Bearer ${current}` }
      })
      return user.value
    } catch (err: unknown) {
      const status = (err as { statusCode?: number, status?: number }).statusCode
        ?? (err as { status?: number }).status
      if (status === 401) clearSession()
      return null
    }
  }

  async function login(email: string, password: string, remember = true) {
    const result = await $fetch<{ token: string, user: AuthUser }>(`${config.public.apiBase}/login`, {
      method: 'POST',
      body: { email, password }
    })
    setSession(result.token, result.user, remember)
    return result.user
  }

  async function loginWithGoogleCode(code: string, remember = true) {
    const result = await $fetch<{ token: string, user: AuthUser }>(`${config.public.apiBase}/auth/google/exchange`, {
      method: 'POST',
      body: { code }
    })
    setSession(result.token, result.user, remember)
    return result.user
  }

  async function googleAuthUrl() {
    const result = await $fetch<{ url: string }>(`${config.public.apiBase}/auth/google/url`)
    return result.url
  }

  async function logout() {
    const current = readToken()
    if (current) {
      try {
        await $fetch(`${config.public.apiBase}/logout`, {
          method: 'POST',
          headers: { Authorization: `Bearer ${current}` }
        })
      } catch {
        // Session is cleared locally even if the API call fails.
      }
    }
    clearSession()
  }

  function can(menu: string) {
    return !!user.value?.menu_permissions.includes(menu as AuthUser['menu_permissions'][number])
  }

  return { token, user, readToken, load, login, loginWithGoogleCode, googleAuthUrl, logout, can, clearSession }
}
