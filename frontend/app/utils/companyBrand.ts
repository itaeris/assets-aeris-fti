export const companyBrands = [
  { value: 'aeris', label: 'Aeris', code: 'AERIS', logo: '/logo-brand/logo-aeris.png' },
  { value: 'fti', label: 'From This Island', code: 'FTI', logo: '/logo-brand/logo-fti.png' }
] as const

export type CompanyBrand = typeof companyBrands[number]['value']

export function companyBrand(value?: string | null) {
  return companyBrands.find(item => item.value === value) ?? companyBrands[0]
}

export function companyValue(value?: string | null): CompanyBrand {
  return value === 'fti' ? 'fti' : 'aeris'
}

export const companySelectItems = companyBrands.map(item => ({ label: item.label, value: item.value }))

export async function trimmedBrandLogo(value?: string | null) {
  const brand = companyBrand(value)
  const image = await new Promise<HTMLImageElement>((resolve, reject) => {
    const logo = new Image()
    logo.onload = () => resolve(logo)
    logo.onerror = () => reject(new Error('Gagal memuat logo brand'))
    logo.src = brand.logo
  })

  const canvas = document.createElement('canvas')
  canvas.width = image.naturalWidth
  canvas.height = image.naturalHeight
  const ctx = canvas.getContext('2d')
  if (!ctx) return brand.logo

  ctx.drawImage(image, 0, 0)
  const pixels = ctx.getImageData(0, 0, canvas.width, canvas.height).data
  let minX = canvas.width
  let minY = canvas.height
  let maxX = 0
  let maxY = 0

  for (let y = 0; y < canvas.height; y++) {
    for (let x = 0; x < canvas.width; x++) {
      if ((pixels[(y * canvas.width + x) * 4 + 3] ?? 0) < 16) continue
      minX = Math.min(minX, x)
      minY = Math.min(minY, y)
      maxX = Math.max(maxX, x)
      maxY = Math.max(maxY, y)
    }
  }

  if (maxX < minX || maxY < minY) return brand.logo

  const pad = 8
  const left = Math.max(0, minX - pad)
  const top = Math.max(0, minY - pad)
  const width = Math.min(canvas.width - left, maxX - minX + 1 + pad * 2)
  const height = Math.min(canvas.height - top, maxY - minY + 1 + pad * 2)
  const cropped = document.createElement('canvas')
  cropped.width = width
  cropped.height = height
  cropped.getContext('2d')?.drawImage(canvas, left, top, width, height, 0, 0, width, height)
  return cropped.toDataURL('image/png')
}

export const companyFilterItems = [
  { label: 'Semua brand', value: 'all' },
  ...companyBrands.map(item => ({ label: item.label, value: item.value }))
]
