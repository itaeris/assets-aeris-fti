<script setup lang="ts">
import type { Repair } from '~/types/operations'
import { formatDate, rupiah } from '~/utils/format'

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
    <div>
      <p class="text-xs text-dimmed">Beranda / Complete Repaired</p>
      <h1 class="mt-1 text-2xl font-bold tracking-tight">Complete Repaired</h1>
      <p class="mt-1 text-sm text-muted">Arsip perangkat yang sudah selesai diperbaiki.</p>
    </div>

    <UCard :ui="{ body: 'p-0 sm:p-0' }">
      <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
          <thead class="border-b border-default">
            <tr>
              <th class="px-4 py-3.5 font-semibold">Perangkat</th>
              <th class="px-4 py-3.5 font-semibold">Vendor</th>
              <th class="px-4 py-3.5 font-semibold">Selesai</th>
              <th class="px-4 py-3.5 font-semibold">Dibayar</th>
              <th class="px-4 py-3.5 text-right font-semibold">Total biaya</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="!data?.data.length">
              <td colspan="5" class="px-4 py-12 text-center text-dimmed">Belum ada arsip perbaikan.</td>
            </tr>
            <tr v-for="row in data?.data" :key="row.id" class="border-b border-default last:border-0">
              <td class="px-4 py-3">
                <div class="font-medium">{{ row.asset.name }}</div>
                <div class="font-mono text-xs text-dimmed">{{ row.asset.code }}</div>
              </td>
              <td class="px-4 py-3">{{ row.vendor }}</td>
              <td class="px-4 py-3">{{ formatDate(row.completed_on) }}</td>
              <td class="px-4 py-3">{{ formatDate(row.paid_on) }}</td>
              <td class="px-4 py-3 text-right font-medium">{{ rupiah.format(row.cost) }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </UCard>
  </div>
</template>
