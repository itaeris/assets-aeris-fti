<script setup lang="ts">
import type { Asset } from '~/types/inventory'
import { activityIcon, ageLabel, assetSpecs, categoryIcon, categorySlug, formatDate, relativeDay, rupiah, statusColor } from '~/utils/format'

const route = useRoute()
const config = useRuntimeConfig()
const toast = useToast()
const { editAsset } = useInventory()

const { data: asset, error } = useApiFetch<Asset>(
  () => `${config.public.apiBase}/assets/${route.params.id}`,
  {
    lazy: true,
    server: false,
    watch: [() => route.params.id]
  }
)

watch(asset, (value) => {
  if (!value) return
  const slug = categorySlug(value.category)
  if (route.params.category !== slug) {
    navigateTo(`/asets/${slug}/${value.id}`, { replace: true })
  }
})

useSeoMeta({
  title: () => asset.value ? `${asset.value.code} · ${asset.value.name}` : 'Detail aset'
})

function qr(text: string) {
  text = String(text || '')
  const size = 25
  let hash = 2166136261
  for (const char of text) hash = Math.imul(hash ^ char.charCodeAt(0), 16777619) >>> 0
  let seed = hash
  const next = () => {
    seed = (seed + 0x6D2B79F5) | 0
    let t = Math.imul(seed ^ (seed >>> 15), 1 | seed)
    t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t
    return ((t ^ (t >>> 14)) >>> 0) / 4294967296
  }
  const inFinder = (x: number, y: number) => (x < 8 && y < 8) || (x >= size - 8 && y < 8) || (x < 8 && y >= size - 8)
  let rects = ''
  for (let y = 0; y < size; y++) {
    for (let x = 0; x < size; x++) {
      if (!inFinder(x, y) && next() < 0.48) rects += `<rect x="${x}" y="${y}" width="1" height="1"/>`
    }
  }
  const finder = (x: number, y: number) => `<rect x="${x}" y="${y}" width="7" height="7"/><rect x="${x + 1}" y="${y + 1}" width="5" height="5" fill="#fff"/><rect x="${x + 2}" y="${y + 2}" width="3" height="3"/>`
  return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="-2 -2 ${size + 4} ${size + 4}" width="160" height="160" preserveAspectRatio="xMidYMid meet" shape-rendering="crispEdges" style="display:block;width:100%;height:auto"><rect x="-2" y="-2" width="${size + 4}" height="${size + 4}" fill="#fff"/><g fill="#171717">${rects}${finder(0, 0)}${finder(size - 7, 0)}${finder(0, size - 7)}</g></svg>`
}
</script>

<template>
  <div class="space-y-6">
    <div>
      <p class="text-xs text-dimmed">
        <NuxtLink to="/" class="hover:text-highlighted">Dashboard</NuxtLink>
        <span> / </span>
        <span v-if="asset">{{ asset.category }} / {{ asset.code }}</span>
        <USkeleton v-else class="inline-block h-3 w-28 align-middle" />
      </p>
    </div>

    <UAlert v-if="error && !asset" color="error" icon="i-lucide-search-x" title="Aset tidak ditemukan" description="ID ini tidak ada di inventaris." />

    <div v-else-if="!asset" class="space-y-6">
      <div class="flex items-start justify-between gap-4">
        <div class="space-y-2">
          <USkeleton class="h-8 w-72" />
          <USkeleton class="h-4 w-40" />
        </div>
        <USkeleton class="h-9 w-28 rounded-md" />
      </div>
      <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_16rem]">
        <UCard>
          <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div v-for="n in 8" :key="n" class="space-y-1.5">
              <USkeleton class="h-3 w-16" />
              <USkeleton class="h-4 w-32" />
            </div>
          </div>
          <USkeleton class="mt-8 h-4 w-28" />
          <div class="mt-4 space-y-4">
            <div v-for="n in 3" :key="n" class="flex gap-3">
              <USkeleton class="size-7 rounded-full" />
              <div class="flex-1 space-y-1.5">
                <USkeleton class="h-3.5 w-2/3" />
                <USkeleton class="h-3 w-24" />
              </div>
            </div>
          </div>
        </UCard>
        <UCard>
          <USkeleton class="mx-auto h-3 w-20" />
          <USkeleton class="mx-auto mt-4 size-40 rounded-lg" />
          <USkeleton class="mx-auto mt-3 h-4 w-24" />
        </UCard>
      </div>
    </div>

    <template v-else-if="asset">
      <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div class="min-w-0">
          <div class="flex flex-wrap items-center gap-2">
            <UIcon :name="categoryIcon[asset.category] || 'i-lucide-box'" class="size-5 text-primary" />
            <h1 class="text-2xl font-bold tracking-tight">{{ asset.name }}</h1>
            <UBadge :color="statusColor[asset.status]" variant="subtle">{{ asset.status }}</UBadge>
            <UBadge color="neutral" variant="subtle">{{ asset.condition }}</UBadge>
          </div>
          <p class="mt-1 font-mono text-sm text-dimmed">{{ asset.code }} · {{ asset.serial }}</p>
        </div>
        <div class="flex gap-2">
          <UButton to="/" color="neutral" variant="outline" icon="i-lucide-arrow-left" label="Kembali" />
          <UButton icon="i-lucide-pencil" label="Edit Aset" @click="editAsset(asset)" />
        </div>
      </div>

      <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_16rem]">
        <UCard>
          <dl class="grid grid-cols-1 gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
            <div><dt class="text-xs text-dimmed">Kategori</dt><dd class="font-medium">{{ asset.category }}</dd></div>
            <div><dt class="text-xs text-dimmed">Merek</dt><dd class="font-medium">{{ asset.brand }}</dd></div>
            <div><dt class="text-xs text-dimmed">Prosesor</dt><dd class="font-medium">{{ asset.processor || '-' }}</dd></div>
            <div><dt class="text-xs text-dimmed">RAM</dt><dd class="font-medium">{{ asset.ram || '-' }}</dd></div>
            <div><dt class="text-xs text-dimmed">Storage</dt><dd class="font-medium">{{ asset.storage || '-' }}</dd></div>
            <div v-if="!asset.processor && !asset.ram && !asset.storage"><dt class="text-xs text-dimmed">Spesifikasi</dt><dd class="font-medium">{{ assetSpecs(asset) }}</dd></div>
            <div><dt class="text-xs text-dimmed">Serial</dt><dd class="break-all font-mono font-medium">{{ asset.serial }}</dd></div>
            <div><dt class="text-xs text-dimmed">Departemen</dt><dd class="font-medium">{{ asset.department }}</dd></div>
            <div><dt class="text-xs text-dimmed">Pengguna</dt><dd class="font-medium">{{ asset.assigned_to || 'Belum di-assign' }}</dd></div>
            <div><dt class="text-xs text-dimmed">Lokasi</dt><dd class="font-medium">{{ asset.location }}</dd></div>
            <div><dt class="text-xs text-dimmed">Tanggal beli</dt><dd class="font-medium">{{ formatDate(asset.purchase_date) }} ({{ ageLabel(asset.age_days) }})</dd></div>
            <div><dt class="text-xs text-dimmed">Harga beli</dt><dd class="font-medium">{{ rupiah.format(asset.price) }}</dd></div>
            <div><dt class="text-xs text-dimmed">Nilai buku</dt><dd class="font-medium">{{ rupiah.format(asset.book_value) }}</dd></div>
            <div>
              <dt class="text-xs text-dimmed">Garansi s/d</dt>
              <dd class="font-medium">
                {{ formatDate(asset.warranty_end) }}
                <span v-if="asset.warranty_days !== null" :class="asset.warranty_days < 0 ? 'text-error' : asset.warranty_days <= 90 ? 'text-warning' : 'text-dimmed'">
                  ({{ asset.warranty_days < 0 ? 'habis' : `${asset.warranty_days} hari lagi` }})
                </span>
              </dd>
            </div>
            <div class="sm:col-span-2">
              <dt class="text-xs text-dimmed">Maintenance</dt>
              <dd class="font-medium">
                {{ formatDate(asset.last_maintenance) }} → {{ formatDate(asset.next_maintenance) }}
                <span v-if="asset.maintenance_days !== null && asset.maintenance_days < 0" class="text-error">(terlambat)</span>
              </dd>
            </div>
          </dl>

          <h2 class="mb-3 mt-6 text-sm font-semibold">Riwayat Aset</h2>
          <ol class="space-y-3">
            <li v-for="(item, index) in asset.activities" :key="index" class="flex gap-3">
              <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-elevated text-muted">
                <UIcon :name="activityIcon[item.type] || 'i-lucide-circle'" class="size-3.5" />
              </span>
              <span>
                <span class="block text-sm">{{ item.text }}</span>
                <span class="text-xs text-dimmed">{{ formatDate(item.occurred_on) }} · {{ relativeDay(item.occurred_on) }}</span>
              </span>
            </li>
          </ol>
        </UCard>

        <UCard>
          <p class="text-center text-[10px] font-semibold tracking-widest text-dimmed uppercase">Label Aset</p>
          <div class="mx-auto my-3 size-40" v-html="qr(asset.code + asset.serial)" />
          <p class="text-center font-mono text-sm font-bold">{{ asset.code }}</p>
          <p class="truncate text-center text-xs text-muted">{{ asset.name }}</p>
          <p class="mt-2 text-center text-[11px] text-dimmed">QR ini placeholder untuk preview.</p>
          <UButton class="mt-4 w-full justify-center" color="neutral" variant="outline" icon="i-lucide-qr-code" label="Cetak Label" @click="toast.add({ title: 'Label dikirim ke printer (simulasi)', color: 'info' })" />
        </UCard>
      </div>
    </template>
  </div>
</template>
