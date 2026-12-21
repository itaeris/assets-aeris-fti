<script setup lang="ts">
import { assetPath, formatDate } from '~/utils/format'

interface Job {
  id: number
  kind: string
  scheduled_on: string
  completed_on: string | null
  status: string
  technician: string
  notes: string
  days_late: number
  asset: { id: number, code: string, name: string, category: string }
}

const config = useRuntimeConfig()
const search = ref('')
const status = ref('all')
const debounced = ref('')
let timer: ReturnType<typeof setTimeout> | undefined
watch(search, (value) => {
  clearTimeout(timer)
  timer = setTimeout(() => { debounced.value = value }, 300)
})

const { data, status: loadStatus } = useFetch<{ data: Job[] }>(`${config.public.apiBase}/maintenance-jobs`, {
  lazy: true,
  server: false,
  query: computed(() => ({
    search: debounced.value || undefined,
    status: status.value === 'all' ? undefined : status.value
  }))
})

const tone: Record<string, 'warning' | 'error' | 'success'> = {
  Terjadwal: 'warning',
  Terlambat: 'error',
  Selesai: 'success'
}

useSeoMeta({ title: 'Maintenance · Space Asset' })
</script>

<template>
  <ListPageSkeleton v-if="!data && !error" />

  <div v-else class="space-y-4 sm:space-y-6">
    <div>
      <p class="text-xs text-dimmed">Beranda / Maintenance</p>
      <h1 class="mt-1 text-2xl font-bold tracking-tight">Maintenance</h1>
      <p class="mt-1 text-sm text-muted">Jadwal rutin dan perbaikan perangkat, termasuk yang terlambat.</p>
    </div>

    <UCard :ui="{ body: 'p-0 sm:p-0' }">
      <div class="flex flex-col gap-3 border-b border-default p-4 sm:flex-row sm:items-center sm:p-5">
        <p class="text-sm text-dimmed">{{ data?.data.length ?? 0 }} pekerjaan</p>
        <div class="flex flex-1 flex-wrap gap-2 sm:justify-end">
          <UInput v-model="search" icon="i-lucide-search" placeholder="Cari aset atau teknisi..." class="w-full sm:w-64" />
          <USelect v-model="status" :items="['all', 'Terjadwal', 'Terlambat', 'Selesai'].map(value => ({ label: value === 'all' ? 'Semua status' : value, value }))" class="w-full sm:w-44" />
        </div>
      </div>

      <div v-if="loadStatus === 'pending' && !data" class="divide-y divide-default">
        <div v-for="n in 6" :key="n" class="flex items-center gap-4 px-4 py-3.5">
          <USkeleton class="size-8 rounded-lg" />
          <div class="flex-1 space-y-1.5">
            <USkeleton class="h-3.5 w-48" />
            <USkeleton class="h-3 w-40" />
          </div>
          <USkeleton class="h-5 w-20 rounded-full" />
        </div>
      </div>

      <div v-else class="overflow-x-auto">
        <table class="w-full text-left text-sm">
          <thead class="border-b border-default text-highlighted">
            <tr>
              <th class="px-4 py-3.5 font-semibold">Aset</th>
              <th class="px-4 py-3.5 font-semibold">Jenis</th>
              <th class="px-4 py-3.5 font-semibold">Jadwal</th>
              <th class="px-4 py-3.5 font-semibold">Teknisi</th>
              <th class="px-4 py-3.5 font-semibold">Catatan</th>
              <th class="px-4 py-3.5 font-semibold">Status</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="!data?.data.length">
              <td colspan="6" class="px-4 py-12 text-center text-dimmed">Tidak ada jadwal maintenance.</td>
            </tr>
            <tr v-for="job in data?.data" :key="job.id" class="cursor-pointer border-b border-default transition-colors last:border-0 hover:bg-elevated" @click="navigateTo(assetPath(job.asset))">
              <td class="px-4 py-3">
                <div class="font-medium">{{ job.asset.name }}</div>
                <div class="font-mono text-xs text-dimmed">{{ job.asset.code }}</div>
              </td>
              <td class="px-4 py-3">{{ job.kind }}</td>
              <td class="whitespace-nowrap px-4 py-3">
                {{ formatDate(job.scheduled_on) }}
                <div v-if="job.days_late" class="text-xs text-error">+{{ job.days_late }} hari</div>
                <div v-else-if="job.completed_on" class="text-xs text-dimmed">Selesai {{ formatDate(job.completed_on) }}</div>
              </td>
              <td class="px-4 py-3">{{ job.technician }}</td>
              <td class="max-w-64 px-4 py-3 text-muted">{{ job.notes }}</td>
              <td class="px-4 py-3"><UBadge :color="tone[job.status]" variant="subtle">{{ job.status }}</UBadge></td>
            </tr>
          </tbody>
        </table>
      </div>
    </UCard>
  </div>
</template>
