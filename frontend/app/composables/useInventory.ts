import type { Asset, Dashboard, Meta } from '~/types/inventory'
import { assetPath } from '~/utils/format'

export function useInventory() {
  const version = useState('inventory-version', () => 0)
  const search = useState('asset-search', () => '')
  const formOpen = useState('asset-form-open', () => false)
  const editing = useState<Asset | null>('asset-editing', () => null)

  function bump() {
    version.value++
    useState('operations-version', () => 0).value++
  }

  const createCategory = useState<string | null>('asset-create-category', () => null)

  function createAsset(category?: string) {
    editing.value = null
    createCategory.value = category ?? null
    formOpen.value = true
  }

  function editAsset(asset: Asset) {
    editing.value = asset
    formOpen.value = true
  }

  function showAsset(asset: { id: number, category: string }) {
    return navigateTo(assetPath(asset))
  }

  return { version, search, formOpen, editing, createCategory, bump, createAsset, editAsset, showAsset }
}

export function useDashboardData() {
  const config = useRuntimeConfig()
  const { version } = useInventory()

  return useAsyncData('dashboard', () => apiFetch<Dashboard>(`${config.public.apiBase}/dashboard`), {
    lazy: true,
    server: false,
    watch: [version]
  })
}

export function useMetaData() {
  const config = useRuntimeConfig()
  const { version } = useInventory()

  return useAsyncData('asset-meta', () => apiFetch<Meta>(`${config.public.apiBase}/meta`), {
    lazy: true,
    server: false,
    watch: [version]
  })
}
