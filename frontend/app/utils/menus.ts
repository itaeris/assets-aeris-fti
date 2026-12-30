export const appMenus = [
  { key: 'overview', label: 'Overview Dashboard', icon: 'i-lucide-layout-dashboard', to: '/' },
  { key: 'laptop-pc', label: 'Laptop/PC', icon: 'i-lucide-laptop', to: '/inventaris/laptop-pc' },
  { key: 'monitor', label: 'Monitor', icon: 'i-lucide-monitor', to: '/inventaris/monitor' },
  { key: 'printer', label: 'Printer', icon: 'i-lucide-printer', to: '/inventaris/printer' },
  { key: 'network', label: 'Network', icon: 'i-lucide-network', to: '/inventaris/network' },
  { key: 'server', label: 'Server', icon: 'i-lucide-server', to: '/inventaris/server' },
  { key: 'ups', label: 'UPS', icon: 'i-lucide-battery-charging', to: '/inventaris/ups' },
  { key: 'proyektor', label: 'Proyektor', icon: 'i-lucide-projector', to: '/inventaris/proyektor' },
  { key: 'peripheral', label: 'Peripheral', icon: 'i-lucide-keyboard', to: '/inventaris/peripheral' },
  { key: 'part-stock', label: 'Part Stock', icon: 'i-lucide-cpu', to: '/part-stock' },
  { key: 'part-history', label: 'Part History', icon: 'i-lucide-history', to: '/part-history' },
  { key: 'subscriptions', label: 'Subscription & Licenses', icon: 'i-lucide-badge-check', to: '/subscriptions' },
  { key: 'repaired-assets', label: 'Repaired Assets', icon: 'i-lucide-wrench', to: '/repaired-assets' },
  { key: 'complete-repaired', label: 'Complete Repaired', icon: 'i-lucide-circle-check', to: '/complete-repaired' },
  { key: 'laptop-rental', label: 'Laptop Rental', icon: 'i-lucide-arrow-left-right', to: '/laptop-rental' },
  { key: 'handover-assets', label: 'Handover Assets', icon: 'i-lucide-handshake', to: '/handover-assets' },
  { key: 'trash-bin', label: 'Trash Bin', icon: 'i-lucide-trash-2', to: '/trash-bin' }
] as const

export type MenuKey = typeof appMenus[number]['key']

export const appMenuGroups: { label?: string, icon?: string, items: MenuKey[] }[] = [
  { items: ['overview'] },
  { label: 'Inventaris', icon: 'i-lucide-boxes', items: ['laptop-pc', 'monitor', 'printer', 'network', 'server', 'ups', 'proyektor', 'peripheral'] },
  { label: 'Part', icon: 'i-lucide-cpu', items: ['part-stock', 'part-history'] },
  { items: ['subscriptions'] },
  { label: 'Perbaikan', icon: 'i-lucide-wrench', items: ['repaired-assets', 'complete-repaired'] },
  { label: 'Serah Terima', icon: 'i-lucide-handshake', items: ['laptop-rental', 'handover-assets'] },
  { items: ['trash-bin'] }
]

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
  if (path === '/stock-laptop' || path === '/hardware-asset') return 'laptop-pc'
  const match = appMenus.find(menu => menu.to !== '/' && (path === menu.to || path.startsWith(`${menu.to}/`)))
  return match?.key ?? null
}

export function firstAllowedPath(user: AuthUser | null) {
  const menu = appMenus.find(item => user?.menu_permissions.includes(item.key))
  return menu?.to ?? '/pengaturan'
}
