<script setup lang="ts">
import { assetPath, formatDate } from '~/utils/format'

interface Loan {
  id: number
  borrower: string
  department: string
  purpose: string
  borrowed_on: string
  due_on: string
  returned_on: string | null
  status: string
  days_left: number | null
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

const { data, status: loadStatus } = useFetch<{ data: Loan[] }>(`${config.public.apiBase}/loans`, {
  lazy: true,
  server: false,
  query: computed(() => ({
    search: debounced.value || undefined,
    status: status.value === 'all' ? undefined : status.value
  }))
})

const tone: Record<string, 'primary' | 'success' | 'error'> = {
  Dipinjam: 'primary',
  Dikembalikan: 'success',
  Terlambat: 'error'
}

useSeoMeta({ title: 'Peminjaman · Space Asset' })
</script>

<template>
  <ListPageSkeleton v-if="!data && !error" />

  <div v-else class="space-y-4 sm:space-y-6">
    <div>
      <p class="text-xs text-dimmed">Beranda / Peminjaman</p>
      <h1 class="mt-1 text-2xl font-bold tracking-tight">Peminjaman</h1>
      <p class="mt-1 text-sm text-muted">Perangkat yang sedang dipinjam, terlambat, atau sudah dikembalikan.</p>
    </div>

    <UCard :ui="{ body: 'p-0 sm:p-0' }">
      <div class="flex flex-col gap-3 border-b border-default p-4 sm:flex-row sm:items-center sm:p-5">
        <p class="text-sm text-dimmed">{{ data?.data.length ?? 0 }} peminjaman</p>
        <div class="flex flex-1 flex-wrap gap-2 sm:justify-end">
          <UInput v-model="search" icon="i-lucide-search" placeholder="Cari peminjam atau aset..." class="w-full sm:w-64" />
          <USelect v-model="status" :items="['all', 'Dipinjam', 'Terlambat', 'Dikembalikan'].map(value => ({ label: value === 'all' ? 'Semua status' : value, value }))" class="w-full sm:w-44" />
        </div>
      </div>

      <div v-if="loadStatus === 'pending' && !data" class="divide-y divide-default">
        <div v-for="n in 6" :key="n" class="flex items-center gap-4 px-4 py-3.5">
          <USkeleton class="size-8 rounded-lg" />
          <div class="flex-1 space-y-1.5">
            <USkeleton class="h-3.5 w-48" />
            <USkeleton class="h-3 w-32" />
          </div>
          <USkeleton class="h-5 w-20 rounded-full" />
        </div>
      </div>

      <div v-else class="overflow-x-auto">
        <table class="w-full text-left text-sm">
          <thead class="border-b border-default text-highlighted">
            <tr>
              <th class="px-4 py-3.5 font-semibold">Aset</th>
              <th class="px-4 py-3.5 font-semibold">Peminjam</th>
              <th class="px-4 py-3.5 font-semibold">Keperluan</th>
              <th class="px-4 py-3.5 font-semibold">Dipinjam</th>
              <th class="px-4 py-3.5 font-semibold">Jatuh tempo</th>
              <th class="px-4 py-3.5 font-semibold">Status</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="!data?.data.length">
              <td colspan="6" class="px-4 py-12 text-center text-dimmed">Tidak ada peminjaman.</td>
            </tr>
            <tr v-for="loan in data?.data" :key="loan.id" class="cursor-pointer border-b border-default transition-colors last:border-0 hover:bg-elevated" @click="navigateTo(assetPath(loan.asset))">
              <td class="px-4 py-3">
                <div class="font-medium">{{ loan.asset.name }}</div>
                <div class="font-mono text-xs text-dimmed">{{ loan.asset.code }}</div>
              </td>
              <td class="px-4 py-3">
                <div>{{ loan.borrower }}</div>
                <div class="text-xs text-dimmed">{{ loan.department }}</div>
              </td>
              <td class="max-w-56 px-4 py-3 text-muted">{{ loan.purpose }}</td>
              <td class="whitespace-nowrap px-4 py-3">{{ formatDate(loan.borrowed_on) }}</td>
              <td class="whitespace-nowrap px-4 py-3">
                {{ formatDate(loan.due_on) }}
                <div v-if="loan.days_left !== null" class="text-xs" :class="loan.days_left < 0 ? 'text-error' : 'text-dimmed'">
                  {{ loan.days_left < 0 ? `${Math.abs(loan.days_left)} hari terlambat` : `${loan.days_left} hari lagi` }}
                </div>
              </td>
              <td class="px-4 py-3"><UBadge :color="tone[loan.status]" variant="subtle">{{ loan.status }}</UBadge></td>
            </tr>
          </tbody>
        </table>
      </div>
    </UCard>
  </div>
</template>
