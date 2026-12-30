export type LarkUser = {
  open_id: string
  name: string
  email: string
}

export function useLarkUsers() {
  const config = useRuntimeConfig()
  const users = useState<LarkUser[]>('lark-users', () => [])
  const status = useState<'idle' | 'pending' | 'ready' | 'error'>('lark-users-status', () => 'idle')

  async function load(force = false) {
    if (!force && (status.value === 'pending' || status.value === 'ready')) {
      return
    }

    status.value = 'pending'
    try {
      const result = await apiFetch<{ data: LarkUser[] }>(`${config.public.apiBase}/lark/users`)
      users.value = result.data
      status.value = 'ready'
    } catch {
      status.value = users.value.length ? 'ready' : 'error'
    }
  }

  return { users, status, load }
}
