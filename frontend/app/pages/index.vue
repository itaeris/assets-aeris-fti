<script setup lang="ts">
const { data: dashboard, error } = useDashboardData()
const { search, createAsset } = useInventory()
const today = useState('dashboard-today', () => new Date().toLocaleDateString('id-ID', {
  weekday: 'long',
  day: 'numeric',
  month: 'long',
  year: 'numeric'
}))
const year = useState('dashboard-year', () => new Date().getFullYear())

useSeoMeta({ title: 'Dashboard · Space Asset', description: 'Manajemen aset inventaris IT hardware kantor' })
</script>

<template>
  <div class="space-y-4 sm:space-y-6">
    <UAlert v-if="error && !dashboard" color="error" icon="i-lucide-wifi-off" title="API tidak terjangkau" :description="String(error)" />

    <DashboardSkeleton v-else-if="!dashboard" />

    <template v-else>
      <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
          <p class="text-xs text-dimmed">Beranda / Dashboard</p>
          <h1 class="mt-1 text-2xl font-bold tracking-tight">Dashboard Space Asset</h1>
          <p class="mt-1 text-sm text-muted">Ringkasan inventaris perangkat keras kantor · diperbarui {{ today }}</p>
        </div>
        <div class="flex gap-2">
          <UInput v-model="search" icon="i-lucide-search" placeholder="Cari aset, serial, pengguna..." class="hidden w-72 md:block" />
          <UButton icon="i-lucide-plus" label="Tambah" class="sm:hidden" @click="createAsset" />
        </div>
      </div>
      <KpiCards :kpis="dashboard.kpis" />
      <ClientOnly>
        <DashboardCharts :dashboard="dashboard" />
        <template #fallback>
          <DashboardSkeleton charts-only />
        </template>
      </ClientOnly>
      <AttentionPanels :dashboard="dashboard" />
      <AssetTable />
    </template>

    <p class="pb-2 text-center text-xs text-dimmed">© {{ year }} PT Contoh Nusantara · Space Asset</p>
  </div>
</template>
