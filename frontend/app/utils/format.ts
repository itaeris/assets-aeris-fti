export const rupiah = new Intl.NumberFormat('id-ID', {
  style: 'currency',
  currency: 'IDR',
  maximumFractionDigits: 0
})

export const dollar = new Intl.NumberFormat('en-US', {
  style: 'currency',
  currency: 'USD',
  minimumFractionDigits: 2,
  maximumFractionDigits: 2
})

export function formatMoney(amount: number, currency: string | null | undefined) {
  return currency === 'USD' ? dollar.format(amount) : rupiah.format(amount)
}

export function formatPrice(price: number | null | undefined) {
  return price == null ? '-' : rupiah.format(price)
}

export function parseMoney(value: number | string | null | undefined, currency: string | null | undefined = 'IDR') {
  if (currency === 'USD') {
    const amount = Number(String(value ?? '').replace(/,/g, ''))
    return Number.isFinite(amount) ? amount : 0
  }
  return Number(String(value ?? '').replace(/\D/g, '')) || 0
}

export function categorySlug(category: string) {
  return category
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .toLowerCase()
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/(^-|-$)/g, '')
}

export function assetPath(asset: { id: number, category: string }) {
  return `/asets/${categorySlug(asset.category)}/${asset.id}`
}

export function stockLaptopSlug(asset: { name: string, barcode?: string | null, code: string }) {
  const name = asset.name.trim().replace(/\s+/g, '-')
  return `${name}+${asset.barcode || asset.code}`
}

export function barcodeFromStockSlug(slug: string) {
  const decoded = decodeURIComponent(slug)
  const index = decoded.lastIndexOf('+')
  return index === -1 ? decoded : decoded.slice(index + 1)
}

export function stockLaptopPath(asset: { name: string, barcode?: string | null, code: string }, page: 'preview' | 'manage') {
  return `/stock-laptop/${page}/${encodeURIComponent(stockLaptopSlug(asset))}`
}

export function hardwareAssetPath(asset: { name: string, barcode?: string | null, code: string }, page: 'preview' | 'manage') {
  return `/hardware-asset/${page}/${encodeURIComponent(stockLaptopSlug(asset))}`
}

export function inventoryAssetPath(asset: { name: string, barcode?: string | null, code: string, placement?: string | null }, page: 'preview' | 'manage') {
  return asset.placement === 'stock' ? stockLaptopPath(asset, page) : hardwareAssetPath(asset, page)
}

export function partStockSlug(part: { name: string, barcode?: string | null, serial?: string | null, code: string }) {
  const name = part.name.trim().replace(/\s+/g, '-')
  return `${name}+${part.barcode || part.serial || part.code}`
}

export function serialFromPartSlug(slug: string) {
  return barcodeFromStockSlug(slug)
}

export function partStockPath(part: { name: string, barcode?: string | null, serial?: string | null, code: string }, page: 'preview' | 'manage') {
  return `/part-stock/${page}/${encodeURIComponent(partStockSlug(part))}`
}

export function subscriptionSlug(subscription: { name: string, id: number }) {
  const name = subscription.name
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .trim()
    .replace(/\s+/g, '-')
    .replace(/[^A-Za-z0-9._-]+/g, '-')
    .replace(/-+/g, '-')
    .replace(/(^-|-$)/g, '') || 'langganan'
  return `${name}+${subscription.id}`
}

export function subscriptionIdFromSlug(slug: string) {
  return barcodeFromStockSlug(slug)
}

export function subscriptionPath(subscription: { name: string, id: number }, page: 'preview' | 'manage') {
  return `/subscriptions/${page}/${encodeURIComponent(subscriptionSlug(subscription))}`
}

export function completeRepairedSlug(repair: { id: number, asset: { name: string } }) {
  const name = repair.asset.name
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .trim()
    .replace(/\s+/g, '-')
    .replace(/[^A-Za-z0-9._-]+/g, '-')
    .replace(/-+/g, '-')
    .replace(/(^-|-$)/g, '') || 'perbaikan'
  return `${name}+${repair.id}`
}

export function completeRepairedIdFromSlug(slug: string) {
  return barcodeFromStockSlug(slug)
}

export function completeRepairedPath(repair: { id: number, asset: { name: string } }, page: 'preview' | 'manage') {
  return `/complete-repaired/${page}/${encodeURIComponent(completeRepairedSlug(repair))}`
}

export function rupiahShort(value: number) {
  if (value >= 1e9) return `Rp ${(value / 1e9).toLocaleString('id-ID', { maximumFractionDigits: 2 })} M`
  if (value >= 1e6) return `Rp ${(value / 1e6).toLocaleString('id-ID', { maximumFractionDigits: 1 })} jt`
  return rupiah.format(value)
}

export function assetSpecs(asset: { processor?: string | null, processor_type?: string | null, gpu?: string | null, gpu_type?: string | null, ram?: string | null, storage?: string | null, specs?: string | null }) {
  const parts = [
    specPart('Prosesor', asset.processor_type || asset.processor),
    specPart('GPU', asset.gpu_type || asset.gpu),
    specPart('RAM', asset.ram),
    specPart('Storage', asset.storage)
  ].filter(Boolean)

  return parts.length ? parts.join(' · ') : (asset.specs || '-')
}

function specPart(label: string, value?: string | null) {
  return value ? `${label} ${value}` : ''
}

export function repairStatusLabel(value: string | null | undefined) {
  if (value === 'completed') return 'Selesai'
  if (value === 'unrepairable' || value === 'Tidak bisa diperbaiki') return 'Tidak bisa diperbaiki'
  if (!value || value === 'in_progress') return 'Dalam proses'
  return value
}

export function formatDate(iso: string | null | undefined) {
  if (!iso) return '-'
  const date = iso.includes('T') ? new Date(iso) : new Date(`${iso}T00:00:00`)
  if (Number.isNaN(date.getTime())) return '-'
  return date.toLocaleDateString('id-ID', {
    day: '2-digit',
    month: 'short',
    year: 'numeric'
  })
}

export function formatPrintDateTime(iso: string | null | undefined) {
  if (!iso) return '-'
  const date = new Date(iso)
  if (Number.isNaN(date.getTime())) return '-'
  const weekday = date.toLocaleDateString('id-ID', { weekday: 'long' })
  const day = date.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' })
  const hours = String(date.getHours()).padStart(2, '0')
  const minutes = String(date.getMinutes()).padStart(2, '0')
  return `${weekday}, ${day}, ${hours}:${minutes}`
}

export function relativeDay(iso: string) {
  const target = new Date(`${iso}T00:00:00`)
  const today = new Date()
  today.setHours(0, 0, 0, 0)
  const days = Math.round((today.getTime() - target.getTime()) / 86400000)
  if (days <= 0) return 'Hari ini'
  if (days === 1) return 'Kemarin'
  if (days < 30) return `${days} hari lalu`
  if (days < 365) return `${Math.floor(days / 30)} bln lalu`
  return `${Math.floor(days / 365)} thn lalu`
}

export function ageLabel(days: number) {
  const months = Math.floor(days / 30.44)
  if (months < 1) return `${days} hari`
  const years = Math.floor(months / 12)
  return `${years ? `${years} thn ` : ''}${months % 12} bln`
}

export const categoryIcon: Record<string, string> = {
  Laptop: 'i-lucide-laptop',
  'PC Desktop': 'i-lucide-cpu',
  Monitor: 'i-lucide-monitor',
  Printer: 'i-lucide-printer',
  Server: 'i-lucide-server',
  Network: 'i-lucide-network',
  Proyektor: 'i-lucide-projector',
  Peripheral: 'i-lucide-mouse'
}

export const categoryColor: Record<string, string> = {
  Laptop: '#3b82f6',
  'PC Desktop': '#6366f1',
  Monitor: '#06b6d4',
  Printer: '#f59e0b',
  Server: '#ef4444',
  Network: '#10b981',
  Proyektor: '#ec4899',
  Peripheral: '#8b5cf6'
}

export const statusColor: Record<string, 'success' | 'primary' | 'warning' | 'error' | 'neutral'> = {
  Tersedia: 'success',
  Dipakai: 'primary',
  Perbaikan: 'warning',
  Rusak: 'error',
  Dihapus: 'neutral'
}

export const activityIcon: Record<string, string> = {
  new: 'i-lucide-package-plus',
  assign: 'i-lucide-user-check',
  return: 'i-lucide-undo-2',
  maintenance: 'i-lucide-wrench',
  repair: 'i-lucide-hammer',
  broken: 'i-lucide-octagon-alert',
  dispose: 'i-lucide-trash-2',
  edit: 'i-lucide-pencil'
}
