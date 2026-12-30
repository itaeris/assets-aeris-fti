import { companyValue, type CompanyBrand } from '~/utils/companyBrand'

export type SettingsListKey
  = | 'categories'
  | 'statuses'
  | 'conditions'
  | 'departments'
  | 'locations'
  | 'part_categories'
  | 'processors'
  | 'processor_types'
  | 'gpus'
  | 'gpu_types'
  | 'rams'
  | 'storages'
  | 'handover_reasons'
  | 'repair_statuses'

export interface AppSettings {
  default_company: CompanyBrand
  default_location: string
  default_department: string
  default_status: string
  default_condition: string
  default_part_category: string
  default_currency: 'IDR' | 'USD'
  default_payment_method: 'cc' | 'va' | 'qris'
  warranty_years: number
  warranty_alert_days: number
  subscription_reminder_days: number[]
  maintenance_days: number
  maintenance_days_critical: number
  lists: Record<SettingsListKey, string[]>
  can_edit: boolean
}

export const settingsListGroups: { key: SettingsListKey, label: string }[] = [
  { key: 'categories', label: 'Kategori aset' },
  { key: 'statuses', label: 'Status aset' },
  { key: 'conditions', label: 'Kondisi' },
  { key: 'departments', label: 'Divisi' },
  { key: 'locations', label: 'Lokasi' },
  { key: 'part_categories', label: 'Kategori part' },
  { key: 'processors', label: 'Prosesor' },
  { key: 'processor_types', label: 'Tipe prosesor' },
  { key: 'gpus', label: 'GPU' },
  { key: 'gpu_types', label: 'Tipe GPU' },
  { key: 'rams', label: 'RAM' },
  { key: 'storages', label: 'Storage' },
  { key: 'handover_reasons', label: 'Alasan handover' },
  { key: 'repair_statuses', label: 'Status perbaikan' }
]

export const defaultSettingsLists: Record<SettingsListKey, string[]> = {
  categories: ['Laptop', 'PC Desktop', 'Monitor', 'Printer', 'Server', 'Network', 'Proyektor', 'Peripheral'],
  statuses: ['Tersedia', 'Dipakai', 'Perbaikan', 'Rusak', 'Dihapus'],
  conditions: ['Baik', 'Cukup', 'Buruk'],
  departments: ['IT', 'Finance', 'HR', 'Marketing', 'Sales', 'Operasional', 'Legal', 'Direksi', 'Umum'],
  locations: ['Headquarter', 'Warehouse', 'Store & Area'],
  part_categories: ['RAM', 'SSD', 'HDD', 'GPU', 'Baterai', 'Keyboard', 'Layar', 'Charger', 'Lainnya'],
  processors: ['AMD', 'Intel'],
  processor_types: [],
  gpus: ['NVIDIA', 'AMD', 'Intel'],
  gpu_types: [],
  rams: ['4GB', '8GB', '16GB', '32GB', '64GB'],
  storages: ['256GB', '512GB', '1TB'],
  handover_reasons: ['Resign', 'Lainnya'],
  repair_statuses: ['Dalam proses', 'Tidak bisa diperbaiki']
}

const storageKeyMap: Record<string, SettingsListKey> = {
  'asset-statuses': 'statuses',
  'asset-conditions': 'conditions',
  'asset-departments': 'departments',
  'asset-locations': 'locations',
  'asset-processors': 'processors',
  'asset-processor-types': 'processor_types',
  'asset-rams': 'rams',
  'asset-gpus': 'gpus',
  'asset-gpu-types': 'gpu_types',
  'asset-storages': 'storages',
  'part-categories': 'part_categories',
  'repair-statuses': 'repair_statuses',
  'handover-reasons': 'handover_reasons'
}

export function settingsListKey(storageKey: string): SettingsListKey | null {
  return storageKeyMap[storageKey] ?? null
}

export function fallbackSettings(): AppSettings {
  return {
    default_company: 'aeris',
    default_location: 'Warehouse',
    default_department: 'IT',
    default_status: 'Tersedia',
    default_condition: 'Baik',
    default_part_category: 'RAM',
    default_currency: 'IDR',
    default_payment_method: 'cc',
    warranty_years: 3,
    warranty_alert_days: 90,
    subscription_reminder_days: [30, 14, 7],
    maintenance_days: 180,
    maintenance_days_critical: 90,
    lists: { ...defaultSettingsLists },
    can_edit: false
  }
}

export function useAppSettings() {
  const config = useRuntimeConfig()
  const settings = useState<AppSettings | null>('app-settings', () => null)
  const loading = useState('app-settings-loading', () => false)
  const pending = useState<Promise<AppSettings> | null>('app-settings-pending', () => null)

  function current() {
    return settings.value ?? fallbackSettings()
  }

  function list(group: SettingsListKey, fallback: string[] = defaultSettingsLists[group]) {
    const values = settings.value?.lists[group]
    return values?.length ? values : fallback
  }

  async function load(force = false) {
    if (!force && settings.value) return settings.value
    if (!force && pending.value) return pending.value
    loading.value = true
    pending.value = apiFetch<AppSettings>(`${config.public.apiBase}/settings`)
    try {
      settings.value = await pending.value
      return settings.value
    } finally {
      pending.value = null
      loading.value = false
    }
  }

  async function save(payload: Omit<AppSettings, 'can_edit'>) {
    settings.value = await apiFetch<AppSettings>(`${config.public.apiBase}/settings`, {
      method: 'PUT',
      body: payload
    })
    useInventory().bump()
    return settings.value
  }

  async function addOption(group: SettingsListKey, value: string) {
    settings.value = await apiFetch<AppSettings>(`${config.public.apiBase}/settings/options`, {
      method: 'POST',
      body: { group, value }
    })
    return settings.value
  }

  async function removeOption(group: SettingsListKey, value: string) {
    settings.value = await apiFetch<AppSettings>(`${config.public.apiBase}/settings/options`, {
      method: 'DELETE',
      body: { group, value }
    })
    return settings.value
  }

  function warrantyEnd(from = new Date()) {
    const end = new Date(from)
    end.setFullYear(end.getFullYear() + current().warranty_years)
    return end.toISOString().slice(0, 10)
  }

  return {
    settings,
    loading,
    current,
    list,
    load,
    save,
    addOption,
    removeOption,
    warrantyEnd,
    defaultCompany: () => companyValue(current().default_company)
  }
}
