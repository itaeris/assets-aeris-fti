<script setup lang="ts">
import type { Asset, Meta, Page } from '~/types/inventory'
import { categoryIcon, formatDate, formatPrice, rupiah, statusColor } from '~/utils/format'

const config = useRuntimeConfig()
const { version, search, showAsset, editAsset } = useInventory()
const { data: meta } = useMetaData()

const page = ref(1)
const category = ref('all')
const status = ref('all')
const location = ref('all')
const sort = ref('code')
const dir = ref<'asc' | 'desc'>('asc')
const debouncedSearch = ref(search.value)

let timer: ReturnType<typeof setTimeout> | undefined
watch(search, (value) => {
  clearTimeout(timer)
  timer = setTimeout(() => {
    debouncedSearch.value = value
    page.value = 1
  }, 300)
})

const query = computed(() => ({
  page: page.value,
  per_page: 10,
  search: debouncedSearch.value || undefined,
  category: category.value === 'all' ? undefined : category.value,
  status: status.value === 'all' ? undefined : status.value,
  location: location.value === 'all' ? undefined : location.value,
  sort: sort.value,
  dir: dir.value
}))

const emit = defineEmits<{ loaded: [] }>()

const { data: table, status: tableStatus } = useApiFetch<Page<Asset>>(`${config.public.apiBase}/assets`, {
  lazy: true,
  server: false,
  query,
  watch: [query, version]
})

watch([table, tableStatus], () => {
  if (table.value || tableStatus.value === 'error') emit('loaded')
})

function options(label: string, values?: unknown) {
  const list = Array.isArray(values) ? values : []
  return [{ label, value: 'all' }, ...list.map(value => ({ label: String(value), value: String(value) }))]
}

const categoryItems = computed(() => options('Semua kategori', (meta.value as Meta | null)?.categories))
const statusItems = computed(() => options('Semua status', (meta.value as Meta | null)?.statuses))
const locationItems = computed(() => options('Semua lokasi', (meta.value as Meta | null)?.locations))

function resetFilters() {
  category.value = 'all'
  status.value = 'all'
  location.value = 'all'
  search.value = ''
  debouncedSearch.value = ''
  page.value = 1
}

function toggleSort(key: string) {
  if (sort.value === key) dir.value = dir.value === 'asc' ? 'desc' : 'asc'
  else {
    sort.value = key
    dir.value = 'asc'
  }
}

function sortMark(key: string) {
  if (sort.value !== key) return '↕'
  return dir.value === 'asc' ? '↑' : '↓'
}

const sortColumns = [
  { key: 'code', label: 'ID' },
  { key: 'name', label: 'Nama Aset' },
  { key: 'category', label: 'Kategori' },
  { key: 'status', label: 'Status' },
  { key: 'assigned_to', label: 'Pengguna / Lokasi' },
  { key: 'purchase_date', label: 'Tgl Beli' },
  { key: 'price', label: 'Harga' },
  { key: 'warranty_end', label: 'Garansi' }
] as const

function exportCsv() {
  const params = new URLSearchParams()
  Object.entries(query.value).forEach(([key, value]) => {
    if (value !== undefined && key !== 'page' && key !== 'per_page') params.set(key, String(value))
  })
  window.open(`${config.public.apiBase}/assets/export?${params.toString()}`, '_blank')
}

watch([category, status, location], () => {
  page.value = 1
})

defineExpose({ exportCsv })
</script>

<template>
  <UCard id="daftar-aset" :ui="{ body: 'p-0 sm:p-0' }">
    <div class="flex flex-col gap-3 border-b border-default p-4 sm:p-5 2xl:flex-row 2xl:items-center">
      <div>
        <h2 class="font-semibold">Daftar Aset</h2>
        <p class="text-xs text-dimmed">{{ table?.meta.total ?? 0 }} sesuai filter</p>
      </div>
      <div class="grid flex-1 grid-cols-2 gap-2 sm:flex sm:flex-wrap sm:items-center 2xl:justify-end">
        <UInput v-model="search" icon="i-lucide-search" placeholder="Cari di tabel..." class="col-span-2 sm:w-64" />
        <USelect v-model="category" :items="categoryItems" class="w-full sm:w-44" />
        <USelect v-model="status" :items="statusItems" class="w-full sm:w-40" />
        <USelect v-model="location" :items="locationItems" class="col-span-2 w-full sm:w-52" />
        <UButton color="neutral" variant="ghost" label="Reset" @click="resetFilters" />
        <UButton color="neutral" variant="outline" icon="i-lucide-download" label="CSV" @click="exportCsv" />
      </div>
    </div>

    <div v-if="tableStatus === 'pending'" class="divide-y divide-default">
      <div v-for="n in 8" :key="n" class="flex items-center gap-4 px-4 py-3.5">
        <USkeleton class="hidden h-3 w-16 md:block" />
        <USkeleton class="size-8 shrink-0 rounded-lg" />
        <div class="min-w-0 flex-1 space-y-1.5">
          <USkeleton class="h-3.5 w-40" />
          <USkeleton class="h-3 w-28" />
        </div>
        <USkeleton class="hidden h-5 w-16 rounded-full sm:block" />
        <USkeleton class="hidden h-3 w-24 lg:block" />
        <USkeleton class="h-3 w-20" />
      </div>
    </div>

    <template v-else>
      <div class="divide-y divide-default md:hidden">
        <div v-if="!table?.data.length" class="px-4 py-12 text-center text-sm text-dimmed">Tidak ada aset yang cocok dengan filter.</div>
        <div v-for="asset in table?.data" :key="asset.id" class="flex cursor-pointer items-start gap-3 px-4 py-3.5 transition-colors hover:bg-elevated" @click="showAsset(asset)">
          <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
            <UIcon :name="categoryIcon[asset.category] || 'i-lucide-box'" class="size-4" />
          </span>
          <button class="min-w-0 flex-1 text-left" @click="showAsset(asset)">
            <span class="flex items-start justify-between gap-2">
              <span class="truncate text-sm font-medium">{{ asset.name }}</span>
              <UBadge :color="statusColor[asset.status]" variant="subtle">{{ asset.status }}</UBadge>
            </span>
            <span class="block truncate font-mono text-xs text-dimmed">{{ asset.code }} · {{ asset.serial }}</span>
            <span class="mt-1.5 flex flex-wrap gap-x-3 text-xs text-muted">
              <span>{{ asset.assigned_to || 'Belum di-assign' }}</span>
              <span>{{ asset.location }}</span>
            </span>
            <span class="mt-1 block text-xs font-semibold">{{ formatPrice(asset.price) }}</span>
          </button>
          <UButton icon="i-lucide-pencil" color="neutral" variant="ghost" size="sm" @click.stop="editAsset(asset)" />
        </div>
      </div>

      <div class="hidden overflow-x-auto md:block">
        <table class="w-full text-left text-sm">
          <thead class="border-b border-default text-sm text-highlighted">
            <tr>
              <th v-for="column in sortColumns" :key="column.key" class="px-4 py-3.5 font-semibold" :class="column.key === 'price' ? 'text-right' : 'text-start'">
                <button type="button" class="inline-flex cursor-pointer items-center gap-1" @click="toggleSort(column.key)">
                  {{ column.label }} <span class="text-dimmed">{{ sortMark(column.key) }}</span>
                </button>
              </th>
              <th class="px-4 py-3.5 text-right font-semibold">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="!table?.data.length">
              <td colspan="9" class="px-4 py-12 text-center text-sm text-dimmed">Tidak ada aset yang cocok dengan filter.</td>
            </tr>
            <tr v-for="asset in table?.data" :key="asset.id" class="cursor-pointer border-b border-default transition-colors last:border-0 hover:bg-elevated" @click="showAsset(asset)">
              <td class="px-4 py-3 font-mono text-xs text-dimmed">{{ asset.code }}</td>
              <td class="px-4 py-3">
                <button class="flex items-center gap-3 text-left" @click="showAsset(asset)">
                  <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
                    <UIcon :name="categoryIcon[asset.category] || 'i-lucide-box'" class="size-4" />
                  </span>
                  <span class="min-w-0">
                    <span class="block max-w-56 truncate font-medium">{{ asset.name }}</span>
                    <span class="block font-mono text-xs text-dimmed">{{ asset.serial }}</span>
                  </span>
                </button>
              </td>
              <td class="px-4 py-3">{{ asset.category }}</td>
              <td class="px-4 py-3"><UBadge :color="statusColor[asset.status]" variant="subtle">{{ asset.status }}</UBadge></td>
              <td class="px-4 py-3">
                <span class="block whitespace-nowrap font-medium">{{ asset.assigned_to || 'Belum di-assign' }}</span>
                <span class="block text-xs text-dimmed">{{ asset.location }}</span>
              </td>
              <td class="whitespace-nowrap px-4 py-3">{{ formatDate(asset.purchase_date) }}</td>
              <td class="whitespace-nowrap px-4 py-3 text-right font-medium tabular-nums">{{ formatPrice(asset.price) }}</td>
              <td class="whitespace-nowrap px-4 py-3">
                <UBadge v-if="asset.warranty_days !== null && asset.warranty_days >= 0 && asset.warranty_days <= 90" color="warning" variant="subtle">
                  {{ asset.warranty_days }} hari lagi
                </UBadge>
                <span v-else-if="asset.warranty_days !== null && asset.warranty_days < 0" class="text-xs text-dimmed">Sudah habis</span>
                <span v-else>{{ formatDate(asset.warranty_end) }}</span>
              </td>
              <td class="px-4 py-3">
                <div class="flex justify-end">
                  <UButton icon="i-lucide-eye" color="neutral" variant="ghost" size="sm" @click.stop="showAsset(asset)" />
                  <UButton icon="i-lucide-pencil" color="neutral" variant="ghost" size="sm" @click.stop="editAsset(asset)" />
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </template>

    <div class="flex flex-col items-center justify-between gap-3 border-t border-default px-4 py-4 text-sm sm:flex-row sm:px-5">
      <p class="text-dimmed">
        <template v-if="table?.meta.total">Menampilkan {{ table.meta.from }}–{{ table.meta.to }} dari {{ table.meta.total }} aset</template>
        <template v-else>Tidak ada data</template>
      </p>
      <UPagination v-if="(table?.meta.last_page ?? 1) > 1" v-model:page="page" :total="table?.meta.total ?? 0" :items-per-page="10" />
    </div>
  </UCard>
</template>
