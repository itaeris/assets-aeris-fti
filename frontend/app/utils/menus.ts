export const appMenus = [
  { key: 'overview', label: 'Overview Dashboard', icon: 'i-lucide-layout-dashboard', to: '/' },
  { key: 'stock-laptop', label: 'Stock Laptop', icon: 'i-lucide-laptop', to: '/stock-laptop' },
  { key: 'part-stock', label: 'Part Stock', icon: 'i-lucide-cpu', to: '/part-stock' },
  { key: 'part-history', label: 'Part History', icon: 'i-lucide-history', to: '/part-history' },
  { key: 'hardware-asset', label: 'Hardware Asset', icon: 'i-lucide-monitor-smartphone', to: '/hardware-asset' },
  { key: 'subscriptions', label: 'Subscription & Licenses', icon: 'i-lucide-badge-check', to: '/subscriptions' },
  { key: 'repaired-assets', label: 'Repaired Assets', icon: 'i-lucide-wrench', to: '/repaired-assets' },
  { key: 'complete-repaired', label: 'Complete Repaired', icon: 'i-lucide-circle-check', to: '/complete-repaired' },
  { key: 'laptop-rental', label: 'Laptop Rental', icon: 'i-lucide-arrow-left-right', to: '/laptop-rental' },
  { key: 'handover-assets', label: 'Handover Assets', icon: 'i-lucide-handshake', to: '/handover-assets' },
  { key: 'trash-bin', label: 'Trash Bin', icon: 'i-lucide-trash-2', to: '/trash-bin' }
] as const

export type MenuKey = typeof appMenus[number]['key']

export interface AuthUser {
  id: number
  name: string
  email: string
  role: 'admin' | 'user'
  is_active: boolean
  menu_permissions: MenuKey[]
}

export function menuForPath(path: string): MenuKey | null {
  if (path === '/') return 'overview'
  if (path.startsWith('/asets/')) return null
  const match = appMenus.find(menu => menu.to !== '/' && (path === menu.to || path.startsWith(`${menu.to}/`)))
  return match?.key ?? null
}

export function firstAllowedPath(user: AuthUser | null) {
  const menu = appMenus.find(item => user?.menu_permissions.includes(item.key))
  return menu?.to ?? '/pengaturan'
}
