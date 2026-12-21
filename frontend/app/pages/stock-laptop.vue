<script setup lang="ts">
import type { Asset, Page } from '~/types/inventory'
import { formatDate } from '~/utils/format'

const { apiBase, version, send, toast } = useOperations()
const { createAsset } = useInventory()
const search = ref('')

const { data, status } = useApiFetch<Page<Asset>>(`${apiBase}/stock-laptops`, {
  lazy: true,
  server: false,
  query: computed(() => ({ search: search.value || undefined, per_page: 50 })),
  watch: [version, search]
})

async function remove(asset: Asset) {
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
      <UButton icon="i-lucide-plus" label="Tambah ke stok" @click="createAsset" />
    </div>

    <UCard :ui="{ body: 'p-0 sm:p-0' }">
      <div class="flex flex-col gap-3 border-b border-default p-4 sm:flex-row sm:items-center sm:p-5">
        <p class="text-sm text-dimmed">{{ data?.meta.total ?? 0 }} perangkat tersedia</p>
        <UInput v-model="search" icon="i-lucide-search" placeholder="Cari laptop, serial, barcode..." class="w-full sm:ms-auto sm:w-72" />
      </div>
      <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
          <thead class="border-b border-default text-highlighted">
            <tr>
              <th class="px-4 py-3.5 font-semibold">Perangkat</th>
              <th class="px-4 py-3.5 font-semibold">Barcode</th>
              <th class="px-4 py-3.5 font-semibold">Kondisi</th>
              <th class="px-4 py-3.5 font-semibold">Lokasi</th>
              <th class="px-4 py-3.5 font-semibold">Tanggal beli</th>
              <th class="px-4 py-3.5 text-right font-semibold">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="!data?.data.length">
              <td colspan="6" class="px-4 py-12 text-center text-dimmed">Stok laptop kosong.</td>
            </tr>
            <tr v-for="asset in data?.data" :key="asset.id" class="border-b border-default last:border-0 hover:bg-elevated">
              <td class="px-4 py-3">
                <div class="font-medium">{{ asset.name }}</div>
                <div class="font-mono text-xs text-dimmed">{{ asset.code }} · {{ asset.serial }}</div>
              </td>
              <td class="px-4 py-3 font-mono text-xs">{{ asset.barcode || asset.code }}</td>
              <td class="px-4 py-3">{{ asset.condition }}</td>
              <td class="px-4 py-3">{{ asset.location }}</td>
              <td class="px-4 py-3">{{ formatDate(asset.purchase_date) }}</td>
              <td class="px-4 py-3 text-right">
                <UButton icon="i-lucide-trash-2" color="neutral" variant="ghost" size="sm" @click="remove(asset)" />
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </UCard>
  </div>
</template>
