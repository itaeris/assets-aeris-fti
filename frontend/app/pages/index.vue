<script setup lang="ts">
import type { Overview } from '~/types/operations'
import { rupiah, rupiahShort } from '~/utils/format'
import { inventoryGroupByKey } from '~/utils/inventory'

const { apiBase, version } = useOperations()
const today = useState('dashboard-today', () => new Date().toLocaleDateString('id-ID', {
  weekday: 'long',
  day: 'numeric',
  month: 'long',
  year: 'numeric'
}))
const { data: overview, error } = useApiFetch<Overview>(`${apiBase}/overview`, {
  lazy: true,
  server: false,
  watch: [version]
})

useSeoMeta({ title: 'Overview Dashboard · Space Asset', description: 'Ringkasan kondisi aset IT perusahaan' })
</script>

<template>
  <div class="space-y-4 sm:space-y-6">
    <UAlert v-if="error && !overview" color="error" icon="i-lucide-wifi-off" title="API tidak terjangkau" :description="String(error)" />
    <DashboardSkeleton v-else-if="!overview" />

    <template v-else>
      <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
          <p class="text-xs text-dimmed">Beranda / Overview Dashboard</p>
          <h1 class="mt-1 text-2xl font-bold tracking-tight">Overview Dashboard</h1>
          <p class="mt-1 text-sm text-muted">Gambaran cepat kondisi aset IT perusahaan · {{ today }}</p>
        </div>
        <ExportButtons menu="overview" />
      </div>

      <div class="grid grid-cols-2 gap-3 xl:grid-cols-5 sm:gap-4">
        <UCard>
          <p class="text-xs text-muted sm:text-sm">Dipakai karyawan</p>
          <p class="mt-2 text-2xl font-bold sm:text-3xl">{{ overview.kpis.in_use }}</p>
          <p class="mt-2 text-xs text-dimmed">Perangkat aktif di karyawan</p>
        </UCard>
        <UCard>
          <p class="text-xs text-muted sm:text-sm">Stok inventaris</p>
          <p class="mt-2 text-2xl font-bold sm:text-3xl">{{ overview.kpis.stock }}</p>
          <p class="mt-2 text-xs text-dimmed">Siap dipakai atau dipinjam</p>
        </UCard>
        <UCard>
          <p class="text-xs text-muted sm:text-sm">Stok part</p>
          <p class="mt-2 text-2xl font-bold sm:text-3xl">{{ overview.kpis.part_stock }}</p>
          <p class="mt-2 text-xs text-dimmed">Jumlah part yang masih tersedia</p>
        </UCard>
        <UCard>
          <p class="text-xs text-muted sm:text-sm">Langganan software</p>
          <p class="mt-2 text-2xl font-bold sm:text-3xl">{{ overview.kpis.subscriptions }}</p>
          <p class="mt-2 text-xs text-dimmed">Masih aktif atau menunggu keputusan</p>
        </UCard>
        <UCard>
          <p class="text-xs text-muted sm:text-sm">Sedang diperbaiki</p>
          <p class="mt-2 text-2xl font-bold sm:text-3xl">{{ overview.kpis.repairs }}</p>
          <p class="mt-2 text-xs text-dimmed">Termasuk yang tidak bisa diperbaiki</p>
        </UCard>
      </div>

      <OverviewCharts :overview="overview" />

      <UCard :ui="{ body: 'p-0 sm:p-0' }">
        <div class="border-b border-default px-4 py-3 font-semibold sm:px-5">Inventaris per kategori</div>
        <div class="grid grid-cols-2 sm:grid-cols-4">
          <NuxtLink
            v-for="item in overview.assets_by_category"
            :key="item.key"
            :to="`/inventaris/${item.key}`"
            class="border-b border-default p-4 hover:bg-elevated sm:border-e sm:p-5 sm:nth-[4n]:border-e-0"
          >
            <div class="flex items-center gap-2 text-sm text-muted">
              <UIcon :name="inventoryGroupByKey(item.key)?.icon ?? 'i-lucide-box'" class="size-4" />
              <span>{{ item.name }}</span>
            </div>
            <p class="mt-2 text-2xl font-bold tracking-tight">{{ item.total }}</p>
            <p class="mt-1 text-xs text-dimmed">{{ item.in_use }} dipakai · {{ item.stock }} stok</p>
          </NuxtLink>
        </div>
      </UCard>

      <div class="grid gap-4 lg:grid-cols-2">
        <UCard :ui="{ body: 'p-0 sm:p-0' }">
          <div class="border-b border-default px-4 py-3 font-semibold sm:px-5">Perangkat per divisi</div>
          <table class="w-full text-left text-sm">
            <tbody>
              <tr v-if="!overview.devices_by_division.length">
                <td class="px-4 py-10 text-center text-dimmed sm:px-5">Belum ada perangkat yang dipakai.</td>
              </tr>
              <tr v-for="item in overview.devices_by_division" :key="item.name" class="border-b border-default last:border-0">
                <td class="px-4 py-3 sm:px-5">{{ item.name }}</td>
                <td class="px-4 py-3 text-right font-medium sm:px-5">{{ item.count }}</td>
              </tr>
            </tbody>
          </table>
        </UCard>

        <UCard :ui="{ body: 'p-0 sm:p-0' }">
          <div class="border-b border-default px-4 py-3 font-semibold sm:px-5">Biaya software per divisi</div>
          <div class="overflow-x-auto">
          <table class="w-full min-w-[22rem] text-left text-sm">
            <thead class="border-b border-default text-dimmed">
              <tr>
                <th class="px-4 py-3 font-medium sm:px-5">Divisi</th>
                <th class="px-4 py-3 text-right font-medium">Bulanan</th>
                <th class="px-4 py-3 text-right font-medium sm:px-5">Tahunan</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="!overview.software_by_division.length">
                <td colspan="3" class="px-4 py-10 text-center text-dimmed sm:px-5">Belum ada langganan software.</td>
              </tr>
              <tr v-for="item in overview.software_by_division" :key="item.name" class="border-b border-default last:border-0">
                <td class="px-4 py-3 sm:px-5">{{ item.name }}</td>
                <td class="px-4 py-3 text-right">{{ rupiahShort(item.monthly) }}</td>
                <td class="px-4 py-3 text-right font-medium sm:px-5">{{ rupiah.format(item.yearly) }}</td>
              </tr>
            </tbody>
          </table>
          </div>
        </UCard>
      </div>

      <UCard v-if="overview.reminders.length">
        <h2 class="font-semibold">Pengingat langganan</h2>
        <ul class="mt-3 space-y-2 text-sm">
          <li v-for="item in overview.reminders" :key="item.id" class="flex justify-between gap-3">
            <span>{{ item.subscription }} · {{ item.days_before }} hari sebelum jatuh tempo</span>
            <span class="text-dimmed">{{ item.due_on }}</span>
          </li>
        </ul>
      </UCard>
    </template>
  </div>
</template>
