export const inventoryGroups = [
  { key: 'laptop-pc', label: 'Laptop/PC', icon: 'i-lucide-laptop', categories: ['Laptop', 'PC Desktop'] },
  { key: 'monitor', label: 'Monitor', icon: 'i-lucide-monitor', categories: ['Monitor'] },
  { key: 'printer', label: 'Printer', icon: 'i-lucide-printer', categories: ['Printer'] },
  { key: 'network', label: 'Network', icon: 'i-lucide-network', categories: ['Network'] },
  { key: 'server', label: 'Server', icon: 'i-lucide-server', categories: ['Server'] },
  { key: 'ups', label: 'UPS', icon: 'i-lucide-battery-charging', categories: ['UPS'] },
  { key: 'proyektor', label: 'Proyektor', icon: 'i-lucide-projector', categories: ['Proyektor'] },
  { key: 'peripheral', label: 'Peripheral', icon: 'i-lucide-keyboard', categories: ['Peripheral'] }
] as const

export type InventoryGroupKey = typeof inventoryGroups[number]['key']

export function inventoryGroupByKey(key: string) {
  return inventoryGroups.find(group => group.key === key) ?? null
}

export function inventoryGroupForCategory(category?: string | null) {
  return inventoryGroups.find(group => group.categories.includes(category as never)) ?? inventoryGroups[inventoryGroups.length - 1]
}

export function inventoryListPath(asset: { category?: string | null }) {
  return `/inventaris/${inventoryGroupForCategory(asset.category).key}`
}

export function isComputerCategory(category?: string | null) {
  return category === 'Laptop' || category === 'PC Desktop'
}

export function isSharedCategory(category?: string | null) {
  return ['Printer', 'Network', 'Server', 'UPS', 'Proyektor', 'Peripheral'].includes(category ?? '')
}

export function needsAssignment(category?: string | null) {
  return !isSharedCategory(category)
}
