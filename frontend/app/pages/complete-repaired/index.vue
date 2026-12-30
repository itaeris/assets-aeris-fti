<script setup lang="ts">
import type { Repair } from '~/types/operations'
import { completeRepairedPath, formatDate, rupiah } from '~/utils/format'

const { apiBase, version } = useOperations()

const { data, status } = useApiFetch<{ data: Repair[] }>(`${apiBase}/repairs`, {
  lazy: true,
  server: false,
  query: { scope: 'completed' },
  watch: [version]
})

useSeoMeta({ title: 'Complete Repaired · Space Asset' })
</script>

<template>
  <ListPageSkeleton v-if="!data && status !== 'error'" />
  <div v-else class="space-y-4 sm:space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
      <div>
        <p class="text-xs text-dimmed">Beranda / Complete Repaired</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight">Complete Repaired</h1>
        <p class="mt-1 text-sm text-muted">Arsip perangkat yang sudah selesai diperbaiki.</p>
      </div>
      <ExportButtons menu="complete-repaired" />
    </div>

    <UCard :ui="{ body: 'p-0 sm:p-0' }">
      <div class="overflow-x-auto">
        <table class="w-full min-w-[44rem] text-left text-sm">
          <thead class="border-b border-default">
            <tr>
              <th class="px-4 py-3.5 font-semibold">Perangkat</th>
              <th class="px-4 py-3.5 font-semibold">Vendor</th>
              <th class="px-4 py-3.5 font-semibold">Selesai</th>
              <th class="px-4 py-3.5 font-semibold">Dibayar</th>
              <th class="px-4 py-3.5 text-right font-semibold">Total biaya</th>
              <th class="px-4 py-3.5 font-semibold">Catatan kerusakan</th>
              <th class="px-4 py-3.5 text-right font-semibold">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="!data?.data.length">
              <td colspan="7" class="px-4 py-12 text-center text-dimmed">Belum ada arsip perbaikan.</td>
            </tr>
            <tr
              v-for="row in data?.data"
              :key="row.id"
              class="cursor-pointer border-b border-default last:border-0 hover:bg-elevated"
              @click="navigateTo(completeRepairedPath(row, 'preview'))"
            >
              <td class="px-4 py-3">
                <div class="font-medium">{{ row.asset.name }}</div>
                <div class="font-mono text-xs text-dimmed">{{ row.asset.code }}</div>
              </td>
              <td class="px-4 py-3">{{ row.vendor }}</td>
              <td class="px-4 py-3">{{ formatDate(row.completed_on) }}</td>
              <td class="px-4 py-3">{{ formatDate(row.paid_on) }}</td>
              <td class="px-4 py-3 text-right font-medium">{{ rupiah.format(row.cost) }}</td>
              <td class="max-w-56 truncate px-4 py-3 text-muted">{{ row.notes || '-' }}</td>
              <td class="px-4 py-3" @click.stop>
                <div class="flex items-center justify-end gap-1">
                  <UButton icon="i-lucide-eye" color="neutral" variant="ghost" size="sm" aria-label="Preview" :to="completeRepairedPath(row, 'preview')" />
                  <UButton icon="i-lucide-pencil" color="neutral" variant="ghost" size="sm" aria-label="Edit" :to="completeRepairedPath(row, 'manage')" />
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </UCard>
  </div>
</template>
