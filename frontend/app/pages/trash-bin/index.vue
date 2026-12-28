<script setup lang="ts">
import type { TrashItem } from '~/types/operations'
import { formatDate } from '~/utils/format'

const { apiBase, version, send, toast } = useOperations()
const { data, status } = useApiFetch<{ data: TrashItem[] }>(`${apiBase}/trash`, {
  lazy: true,
  server: false,
  watch: [version]
})

const labels: Record<string, string> = {
  hardware: 'Hardware Asset',
  stock: 'Stock Laptop',
  part: 'Part Stock',
  part_history: 'Riwayat pemasangan part',
  subscription: 'Langganan software',
  repair: 'Arsip perbaikan',
  handover: 'Serah terima perangkat',
  rental: 'Peminjaman laptop'
}

function previewPath(item: TrashItem) {
  return `/trash-bin/preview/${item.type}/${item.id}`
}

async function restore(item: TrashItem) {
  await send('/trash/restore', { method: 'POST', body: { type: item.type, id: item.id } })
  toast.add({ title: 'Data dikembalikan', color: 'success' })
}

useSeoMeta({ title: 'Trash Bin · Space Asset' })
</script>

<template>
  <ListPageSkeleton v-if="!data && status !== 'error'" />
  <div v-else class="space-y-4 sm:space-y-6">
    <div>
      <p class="text-xs text-dimmed">Beranda / Trash Bin</p>
      <h1 class="mt-1 text-2xl font-bold tracking-tight">Trash Bin</h1>
      <p class="mt-1 text-sm text-muted">Data yang dihapus masih bisa dikembalikan selama 30 hari. Setelah itu terhapus permanen.</p>
    </div>

    <UCard :ui="{ body: 'p-0 sm:p-0' }">
      <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
          <thead class="border-b border-default">
            <tr>
              <th class="px-4 py-3.5 font-semibold">Jenis</th>
              <th class="px-4 py-3.5 font-semibold">Data</th>
              <th class="px-4 py-3.5 font-semibold">Dihapus</th>
              <th class="px-4 py-3.5 font-semibold">Batas restore</th>
              <th class="px-4 py-3.5 text-right font-semibold">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="!data?.data.length">
              <td colspan="5" class="px-4 py-12 text-center text-dimmed">Trash Bin kosong.</td>
            </tr>
            <tr
              v-for="item in data?.data"
              :key="`${item.type}-${item.id}`"
              class="cursor-pointer border-b border-default last:border-0 hover:bg-elevated"
              @click="navigateTo(previewPath(item))"
            >
              <td class="px-4 py-3">{{ labels[item.type] || item.type }}</td>
              <td class="px-4 py-3">
                <div class="flex items-center gap-3">
                  <RowThumb :images="item.images" :alt="item.label" />
                  <span>{{ item.label }}</span>
                </div>
              </td>
              <td class="px-4 py-3">{{ formatDate(item.deleted_at.slice(0, 10)) }}</td>
              <td class="px-4 py-3">{{ formatDate(item.expires_at) }}</td>
              <td class="px-4 py-3" @click.stop>
                <div class="flex items-center justify-end gap-1">
                  <UButton icon="i-lucide-eye" color="neutral" variant="ghost" size="sm" aria-label="Preview" :to="previewPath(item)" />
                  <UButton icon="i-lucide-rotate-ccw" color="neutral" variant="ghost" size="sm" aria-label="Restore" @click="restore(item)" />
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </UCard>
  </div>
</template>
