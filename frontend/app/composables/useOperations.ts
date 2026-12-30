export function useOperations() {
  const config = useRuntimeConfig()
  const toast = useToast()
  const { bump } = useInventory()
  const version = useState('operations-version', () => 0)

  function refresh() {
    version.value++
    bump()
  }

  async function send<T>(path: string, options: { method?: string, body?: unknown } = {}) {
    try {
      const result = await apiFetch<T>(`${config.public.apiBase}${path}`, {
        method: (options.method ?? 'GET') as 'GET' | 'POST' | 'PUT' | 'DELETE',
        body: options.body
      })
      if ((options.method ?? 'GET') !== 'GET') refresh()
      return result
    } catch (err: unknown) {
      const data = (err as { data?: { message?: string, errors?: Record<string, string[]> } }).data
      const message = data?.errors ? Object.values(data.errors)[0]?.[0] : data?.message
      toast.add({ title: message || 'Permintaan gagal', color: 'error' })
      throw err
    }
  }

  return { apiBase: config.public.apiBase, version, refresh, send, toast }
}

export const departments = ['IT', 'Finance', 'HR', 'Marketing', 'Sales', 'Operasional', 'Legal', 'Direksi', 'Umum']
export const conditions = ['Baik', 'Cukup', 'Buruk']
export const statuses = ['Tersedia', 'Dipakai', 'Perbaikan', 'Rusak', 'Dihapus']
export const partCategories = ['RAM', 'SSD', 'HDD', 'GPU', 'Baterai', 'Keyboard', 'Layar', 'Charger', 'Lainnya']
export const processorOptions = ['AMD', 'Intel']
export const gpuOptions = ['NVIDIA', 'AMD', 'Intel']
export const ramOptions = ['4GB', '8GB', '16GB', '32GB', '64GB']
export const storageOptions = ['256GB', '512GB', '1TB']
export const locations = ['Headquarter', 'Warehouse', 'Store & Area']
export const handoverReasons = ['Resign', 'Lainnya']
export const repairStatuses = ['Dalam proses', 'Tidak bisa diperbaiki']

export function locationItems(current?: string | null) {
  const items = useAppSettings().list('locations', locations)
  if (current && !items.includes(current)) return [current, ...items]
  return items
}
