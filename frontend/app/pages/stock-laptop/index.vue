<script setup lang="ts">
import type { Asset, Page } from '~/types/inventory'
import { formatDate, stockLaptopPath } from '~/utils/format'
import { companyBrand, companyFilterItems } from '~/utils/companyBrand'

const { apiBase, version, send, toast } = useOperations()
const { confirmDelete } = useConfirmDelete()
const { createAsset } = useInventory()
const search = ref('')
const location = ref('all')
const company = ref('all')
const { list } = useAppSettings()
const locationFilterItems = computed(() => [{ label: 'Semua lokasi', value: 'all' }, ...list('locations').map(value => ({ label: value, value }))])

const { data, status } = useApiFetch<Page<Asset>>(`${apiBase}/stock-laptops`, {
  lazy: true,
  server: false,
  query: computed(() => ({
    search: search.value || undefined,
    location: location.value === 'all' ? undefined : location.value,
    company: company.value === 'all' ? undefined : company.value,
    per_page: 50
  })),
  watch: [version, search, location, company]
})

async function remove(asset: Asset) {
  const ok = await confirmDelete({
    title: 'Hapus laptop?',
    description: `${asset.name} akan dipindahkan ke Trash Bin.`
  })
  if (!ok) return
  await send(`/stock-laptops/${asset.id}`, { method: 'DELETE' })
  toast.add({ title: 'Laptop dipindahkan ke Trash Bin', color: 'success' })
}

useSeoMeta({ title: 'Stock Laptop · Space Asset' })
</script>

<template>
  <ListPageSkeleton v-if="!data && status !== 'error'" />
  <div v-else class="space-y-4 sm:space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
      <div>
        <p class="text-xs text-dimmed">Beranda / Stock Laptop</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight">Stock Laptop</h1>
        <p class="mt-1 text-sm text-muted">Perangkat cadangan yang belum dipakai siapa pun.</p>
      </div>
      <div class="flex flex-wrap gap-2">
        <ExportButtons
          menu="stock-laptop"
          :query="{
            search: search || undefined,
            location: location === 'all' ? undefined : location,
            company: company === 'all' ? undefined : company
          }"
        />
        <UButton icon="i-lucide-plus" label="Tambah ke stok" @click="createAsset" />
      </div>
    </div>

    <UCard :ui="{ body: 'p-0 sm:p-0' }">
      <div class="flex flex-col gap-3 border-b border-default p-4 sm:flex-row sm:items-center sm:p-5">
        <p class="text-sm text-dimmed">{{ data?.meta.total ?? 0 }} perangkat tersedia</p>
        <div class="flex w-full flex-col gap-3 sm:ms-auto sm:w-auto sm:flex-row">
          <USelect v-model="company" :items="companyFilterItems" class="w-full sm:w-48" />
          <USelect v-model="location" :items="locationFilterItems" class="w-full sm:w-48" />
          <UInput v-model="search" icon="i-lucide-search" placeholder="Cari laptop, serial, barcode..." class="w-full sm:w-72" />
        </div>
      </div>
      <div class="overflow-x-auto">
        <table class="w-full min-w-[44rem] text-left text-sm">
          <thead class="border-b border-default text-highlighted">
            <tr>
              <th class="px-4 py-3.5 font-semibold">Perangkat</th>
              <th class="px-4 py-3.5 font-semibold">Serial number</th>
              <th class="px-4 py-3.5 font-semibold">Brand</th>
              <th class="px-4 py-3.5 font-semibold">Barcode</th>
              <th class="px-4 py-3.5 font-semibold">Kondisi</th>
              <th class="px-4 py-3.5 font-semibold">Lokasi</th>
              <th class="px-4 py-3.5 font-semibold">Tanggal beli</th>
              <th class="px-4 py-3.5 text-right font-semibold">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="!data?.data.length">
              <td colspan="8" class="px-4 py-12 text-center text-dimmed">Stok laptop kosong.</td>
            </tr>
            <tr
              v-for="asset in data?.data"
              :key="asset.id"
              class="cursor-pointer border-b border-default last:border-0 hover:bg-elevated"
              @click="navigateTo(stockLaptopPath(asset, 'preview'))"
            >
              <td class="px-4 py-3">
                <div class="flex items-center gap-3">
                  <RowThumb :images="asset.images" :alt="asset.name" />
                  <div>
                    <div class="font-medium">{{ asset.name }}</div>
                    <div class="font-mono text-xs text-dimmed">{{ asset.code }}</div>
                  </div>
                </div>
              </td>
              <td class="px-4 py-3 font-mono text-xs">{{ asset.serial }}</td>
              <td class="px-4 py-3">{{ companyBrand(asset.company).label }}</td>
              <td class="px-4 py-3 font-mono text-xs">{{ asset.barcode || asset.code }}</td>
              <td class="px-4 py-3">{{ asset.condition }}</td>
              <td class="px-4 py-3">{{ asset.location }}</td>
              <td class="px-4 py-3">{{ formatDate(asset.purchase_date) }}</td>
              <td class="px-4 py-3" @click.stop>
                <div class="flex items-center justify-end gap-3">
                  <UButton icon="i-lucide-eye" color="neutral" variant="ghost" size="sm" aria-label="Preview" :to="stockLaptopPath(asset, 'preview')" />
                  <UButton icon="i-lucide-pencil" color="neutral" variant="ghost" size="sm" aria-label="Edit" :to="stockLaptopPath(asset, 'manage')" />
                  <UButton icon="i-lucide-trash-2" color="neutral" variant="ghost" size="sm" aria-label="Hapus" @click="remove(asset)" />
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </UCard>
  </div>
</template>
