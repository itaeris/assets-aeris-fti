export function useFormDraft<T extends Record<string, unknown>>(key: string, form: T, enabled?: MaybeRefOrGetter<boolean>) {
  function active() {
    return enabled === undefined ? true : toValue(enabled)
  }

  function save() {
    if (!import.meta.client || !active()) return
    sessionStorage.setItem(key, JSON.stringify(form))
  }

  function restore() {
    if (!import.meta.client) return false
    try {
      const saved = JSON.parse(sessionStorage.getItem(key) || 'null')
      if (!saved || typeof saved !== 'object') return false
      Object.assign(form, saved)
      return true
    } catch {
      return false
    }
  }

  function clear() {
    if (!import.meta.client) return
    sessionStorage.removeItem(key)
  }

  if (import.meta.client) {
    watch(form, save, { deep: true })
  }

  return { save, restore, clear }
}
