<script setup lang="ts">
import type { Asset, Page } from '~/types/inventory'
import { assetSpecs, formatDate, inventoryAssetPath } from '~/utils/format'
import { companyBrand, companyFilterItems } from '~/utils/companyBrand'
import { inventoryGroupByKey, isComputerCategory, needsAssignment } from '~/utils/inventory'

const route = useRoute()
const { apiBase, version, send, toast } = useOperations()
const { confirmDelete } = useConfirmDelete()
const { createAsset } = useInventory()
const search = ref('')
const location = ref('all')
const company = ref('all')
const placement = ref('all')
const { list } = useAppSettings()

const group = computed(() => inventoryGroupByKey(String(route.params.group)))
const showAssignment = computed(() => needsAssignment(group.value?.categories[0]))
const locationFilterItems = computed(() => [{ label: 'Semua lokasi', value: 'all' }, ...list('locations').map(value => ({ label: value, value }))])
const placementItems = [
  { label: 'Semua status', value: 'all' },
  { label: 'Stok', value: 'stock' },
  { label: 'Dipakai', value: 'assigned' }
]

watch(group, (value) => {
  if (!value) navigateTo('/')
}, { immediate: true })

const { data, status } = useApiFetch<Page<Asset>>(
  () => `${apiBase}/inventory/${group.value?.key ?? 'laptop-pc'}`,
  {
    lazy: true,
    server: false,
    query: computed(() => ({
      search: search.value || undefined,
      location: location.value === 'all' ? undefined : location.value,
      company: company.value === 'all' ? undefined : company.value,
      placement: placement.value === 'all' ? undefined : placement.value,
      per_page: 50
    })),
    watch: [version, search, location, company, placement, () => route.params.group]
  }
)

async function remove(asset: Asset) {
  const ok = await confirmDelete({
    title: `Hapus ${group.value?.label ?? 'perangkat'}?`,
    description: `${asset.name} akan dipindahkan ke Trash Bin.`
  })
  if (!ok) return
  await send(asset.placement === 'stock' ? `/stock-laptops/${asset.id}` : `/hardware-assets/${asset.id}`, { method: 'DELETE' })
  toast.add({ title: 'Perangkat dipindahkan ke Trash Bin', color: 'success' })
}

useSeoMeta({ title: () => `${group.value?.label ?? 'Inventaris'} · Space Asset` })
</script>

<template>
  <ListPageSkeleton v-if="!data && status !== 'error'" />
  <div v-else-if="group" class="space-y-4 sm:space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
      <div>
        <p class="text-xs text-dimmed">Beranda / Inventaris / {{ group.label }}</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight">{{ group.label }}</h1>
        <p class="mt-1 text-sm text-muted">Stok dan perangkat {{ group.label }} yang sedang dipakai.</p>
      </div>
      <div class="flex flex-wrap gap-2">
        <ExportButtons
          :menu="group.key"
          :query="{
            search: search || undefined,
            location: location === 'all' ? undefined : location,
            company: company === 'all' ? undefined : company,
            placement: placement === 'all' ? undefined : placement
          }"
        />
        <UButton icon="i-lucide-plus" label="Tambah perangkat" @click="createAsset(group.categories[0])" />
      </div>
    </div>

    <UCard :ui="{ body: 'p-0 sm:p-0' }">
      <div class="flex flex-col gap-3 border-b border-default p-4 sm:flex-row sm:items-center sm:p-5">
        <p class="text-sm text-dimmed">{{ data?.meta.total ?? 0 }} perangkat</p>
        <div class="flex w-full flex-col gap-3 sm:ms-auto sm:w-auto sm:flex-row">
          <USelect v-if="showAssignment" v-model="placement" :items="placementItems" class="w-full sm:w-40" />
          <USelect v-model="company" :items="companyFilterItems" class="w-full sm:w-44" />
          <USelect v-model="location" :items="locationFilterItems" class="w-full sm:w-44" />
          <UInput v-model="search" icon="i-lucide-search" :placeholder="showAssignment ? 'Cari nama, serial, barcode, pemegang...' : 'Cari nama, serial, barcode...'" class="w-full sm:w-72" />
        </div>
      </div>
      <div class="overflow-x-auto">
        <table class="w-full min-w-[52rem] text-left text-sm">
          <thead class="border-b border-default text-highlighted">
            <tr>
              <th class="px-4 py-3.5 font-semibold">Perangkat</th>
              <th v-if="showAssignment" class="px-4 py-3.5 font-semibold">Pemegang</th>
              <th class="px-4 py-3.5 font-semibold">Serial number</th>
              <th v-if="isComputerCategory(group.categories[0])" class="px-4 py-3.5 font-semibold">Spesifikasi</th>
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
              <td :colspan="(isComputerCategory(group.categories[0]) ? 10 : 9) - (showAssignment ? 0 : 1)" class="px-4 py-12 text-center text-dimmed">Belum ada {{ group.label }}.</td>
            </tr>
            <tr
              v-for="asset in data?.data"
              :key="asset.id"
              class="cursor-pointer border-b border-default last:border-0 hover:bg-elevated"
              @click="navigateTo(inventoryAssetPath(asset, 'preview'))"
            >
              <td class="px-4 py-3">
                <div class="flex items-center gap-3">
                  <RowThumb :images="asset.images" :alt="asset.name" />
                  <div>
                    <div class="font-medium">{{ asset.name }}</div>
                    <div class="font-mono text-xs text-dimmed">{{ asset.code }} · {{ asset.category }}</div>
                  </div>
                </div>
              </td>
              <td v-if="showAssignment" class="px-4 py-3">{{ asset.assigned_to || 'Stok' }}</td>
              <td class="px-4 py-3 font-mono text-xs">{{ asset.serial }}</td>
              <td v-if="isComputerCategory(group.categories[0])" class="max-w-48 truncate px-4 py-3 text-muted">{{ assetSpecs(asset) }}</td>
              <td class="px-4 py-3">{{ companyBrand(asset.company).label }}</td>
              <td class="px-4 py-3 font-mono text-xs">{{ asset.barcode || asset.code }}</td>
              <td class="px-4 py-3">{{ asset.condition }}</td>
              <td class="px-4 py-3">{{ asset.location }}</td>
              <td class="px-4 py-3">{{ formatDate(asset.purchase_date) }}</td>
              <td class="px-4 py-3" @click.stop>
                <div class="flex items-center justify-end gap-3">
                  <UButton icon="i-lucide-eye" color="neutral" variant="ghost" size="sm" aria-label="Preview" :to="inventoryAssetPath(asset, 'preview')" />
                  <UButton icon="i-lucide-pencil" color="neutral" variant="ghost" size="sm" aria-label="Edit" :to="inventoryAssetPath(asset, 'manage')" />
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
