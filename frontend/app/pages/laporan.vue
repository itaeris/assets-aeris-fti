<script setup lang="ts">
import { rupiah, rupiahShort } from '~/utils/format'

const { data: dashboard, error } = useDashboardData()

useSeoMeta({ title: 'Laporan · AsetIT' })
</script>

<template>
  <div class="space-y-4 sm:space-y-6">
    <UAlert v-if="error && !dashboard" color="error" icon="i-lucide-wifi-off" title="Laporan tidak bisa dimuat" :description="String(error)" />

    <div v-else-if="!dashboard" class="space-y-4">
      <div class="space-y-2">
        <USkeleton class="h-3 w-32" />
        <USkeleton class="h-8 w-40" />
        <USkeleton class="h-4 w-full max-w-lg" />
      </div>
      <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
        <UCard v-for="n in 4" :key="n">
          <USkeleton class="h-3 w-24" />
          <USkeleton class="mt-3 h-8 w-20" />
        </UCard>
      </div>
      <UCard>
        <USkeleton class="h-4 w-40" />
        <div class="mt-4 space-y-3">
          <USkeleton v-for="n in 6" :key="n" class="h-8 w-full" />
        </div>
      </UCard>
    </div>

    <template v-else>
      <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
          <p class="text-xs text-dimmed">Beranda / Laporan</p>
          <h1 class="mt-1 text-2xl font-bold tracking-tight">Laporan</h1>
          <p class="mt-1 text-sm text-muted">Ringkasan nilai, kategori, dan kondisi inventaris dari data seeder.</p>
        </div>
        <UButton to="/data-aset" color="neutral" variant="outline" icon="i-lucide-table" label="Lihat data aset" />
      </div>
      <div class="grid grid-cols-2 gap-3 xl:grid-cols-4 sm:gap-4">
        <UCard>
          <p class="text-xs text-dimmed">Total aset aktif</p>
          <p class="mt-1 text-2xl font-bold">{{ dashboard.kpis.total }}</p>
        </UCard>
        <UCard>
          <p class="text-xs text-dimmed">Nilai aset</p>
          <p class="mt-1 text-2xl font-bold">{{ rupiahShort(dashboard.kpis.value) }}</p>
        </UCard>
        <UCard>
          <p class="text-xs text-dimmed">Utilisasi</p>
          <p class="mt-1 text-2xl font-bold">{{ dashboard.kpis.utilization }}%</p>
        </UCard>
        <UCard>
          <p class="text-xs text-dimmed">Perlu perhatian</p>
          <p class="mt-1 text-2xl font-bold">{{ dashboard.kpis.attention }}</p>
        </UCard>
      </div>

      <div class="grid gap-4 lg:grid-cols-2">
        <UCard :ui="{ body: 'p-0 sm:p-0' }">
          <div class="border-b border-default px-4 py-3 font-semibold sm:px-5">Aset per kategori</div>
          <table class="w-full text-left text-sm">
            <tbody>
              <tr v-for="item in dashboard.categories" :key="item.name" class="border-b border-default last:border-0">
                <td class="px-4 py-3 sm:px-5">{{ item.name }}</td>
                <td class="px-4 py-3 text-right font-medium sm:px-5">{{ item.count }}</td>
              </tr>
            </tbody>
          </table>
        </UCard>
        <UCard :ui="{ body: 'p-0 sm:p-0' }">
          <div class="border-b border-default px-4 py-3 font-semibold sm:px-5">Aset dipakai per departemen</div>
          <table class="w-full text-left text-sm">
            <tbody>
              <tr v-for="item in dashboard.departments" :key="item.name" class="border-b border-default last:border-0">
                <td class="px-4 py-3 sm:px-5">{{ item.name }}</td>
                <td class="px-4 py-3 text-right font-medium sm:px-5">{{ item.count }}</td>
              </tr>
            </tbody>
          </table>
        </UCard>
      </div>

      <UCard>
        <p class="text-sm text-muted">
          Nilai rata-rata {{ rupiah.format(dashboard.kpis.average) }} per unit.
          {{ dashboard.warranties.length }} garansi habis dalam 90 hari.
          {{ dashboard.maintenance.length }} jadwal maintenance terlambat.
        </p>
      </UCard>
    </template>
  </div>
</template>
