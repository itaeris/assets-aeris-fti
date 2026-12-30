export type ExportMenu =
  | 'overview'
  | 'stock-laptop'
  | 'laptop-pc'
  | 'monitor'
  | 'printer'
  | 'network'
  | 'server'
  | 'ups'
  | 'proyektor'
  | 'peripheral'
  | 'part-stock'
  | 'part-history'
  | 'hardware-asset'
  | 'subscriptions'
  | 'repaired-assets'
  | 'complete-repaired'
  | 'laptop-rental'
  | 'handover-assets'
  | 'trash-bin'

export function useExport() {
  const config = useRuntimeConfig()
  const toast = useToast()
  const exporting = ref<'csv' | 'xlsx' | null>(null)

  async function download(menu: ExportMenu, format: 'csv' | 'xlsx', query: Record<string, string | undefined> = {}) {
    exporting.value = format
    try {
      const params = new URLSearchParams({ format })
      Object.entries(query).forEach(([key, value]) => {
        if (value) params.set(key, value)
      })

      const { readToken } = useAuth()
      const token = readToken()
      const headers: Record<string, string> = {}
      if (token) headers.Authorization = `Bearer ${token}`

      const response = await fetch(`${config.public.apiBase}/exports/${menu}?${params.toString()}`, { headers })

      if (!response.ok) {
        throw new Error('Export gagal')
      }

      const blob = await response.blob()
      const filename = filenameFromHeader(response.headers.get('content-disposition'))
        || `${menu}-${new Date().toISOString().slice(0, 10)}.${format}`
      const url = URL.createObjectURL(blob)
      const link = document.createElement('a')
      link.href = url
      link.download = filename
      link.click()
      URL.revokeObjectURL(url)
    } catch {
      toast.add({ title: `Gagal export ${format === 'xlsx' ? 'Excel' : 'CSV'}`, color: 'error' })
    } finally {
      exporting.value = null
    }
  }

  return { exporting, download }
}

function filenameFromHeader(header: string | null) {
  if (!header) return ''
  const utf = header.match(/filename\*=UTF-8''([^;]+)/i)
  if (utf?.[1]) return decodeURIComponent(utf[1])
  const plain = header.match(/filename="?([^"]+)"?/i)
  return plain?.[1] ?? ''
}
