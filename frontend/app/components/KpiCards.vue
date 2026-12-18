<script setup lang="ts">
import type { Dashboard } from '~/types/inventory'
import { rupiahShort } from '~/utils/format'

defineProps<{ kpis: Dashboard['kpis'] }>()
</script>

<template>
  <div class="grid grid-cols-2 gap-3 xl:grid-cols-4 sm:gap-4">
    <UCard>
      <div class="flex items-start justify-between gap-2">
        <p class="text-xs text-muted sm:text-sm">Total Aset Aktif</p>
        <div class="flex size-8 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary sm:size-10">
          <UIcon name="i-lucide-boxes" class="size-4 sm:size-5" />
        </div>
      </div>
      <p class="mt-1 text-2xl font-bold tracking-tight sm:mt-2 sm:text-3xl">{{ kpis.total }}</p>
      <p class="mt-2 text-[11px] text-dimmed sm:text-xs">
        <span class="font-medium text-success">+{{ kpis.recent }}</span>
        dalam 90 hari terakhir · {{ kpis.disposed }} dihapus
      </p>
    </UCard>

    <UCard>
      <div class="flex items-start justify-between gap-2">
        <p class="text-xs text-muted sm:text-sm">Total Nilai Aset</p>
        <div class="flex size-8 shrink-0 items-center justify-center rounded-xl bg-info/10 text-info sm:size-10">
          <UIcon name="i-lucide-wallet" class="size-4 sm:size-5" />
        </div>
      </div>
      <p class="mt-1 whitespace-nowrap text-2xl font-bold tracking-tight sm:mt-2 sm:text-3xl">{{ rupiahShort(kpis.value) }}</p>
      <p class="mt-2 text-[11px] text-dimmed sm:text-xs">Rata-rata {{ rupiahShort(kpis.average) }} per unit</p>
    </UCard>

    <UCard>
      <div class="flex items-start justify-between gap-2">
        <p class="text-xs text-muted sm:text-sm">Dipakai / Tersedia</p>
        <div class="flex size-8 shrink-0 items-center justify-center rounded-xl bg-success/10 text-success sm:size-10">
          <UIcon name="i-lucide-user-check" class="size-4 sm:size-5" />
        </div>
      </div>
      <p class="mt-1 text-2xl font-bold tracking-tight sm:mt-2 sm:text-3xl">
        {{ kpis.in_use }} <span class="text-lg font-semibold text-dimmed">/ {{ kpis.available }}</span>
      </p>
      <div class="mt-2 flex items-center gap-2 text-[11px] text-dimmed sm:text-xs">
        <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-accented">
          <div class="h-full rounded-full bg-success" :style="{ width: `${kpis.utilization}%` }" />
        </div>
        <span class="whitespace-nowrap">{{ kpis.utilization }}%<span class="hidden sm:inline"> utilisasi</span></span>
      </div>
    </UCard>

    <UCard>
      <div class="flex items-start justify-between gap-2">
        <p class="text-xs text-muted sm:text-sm">Perlu Perhatian</p>
        <div class="flex size-8 shrink-0 items-center justify-center rounded-xl bg-warning/10 text-warning sm:size-10">
          <UIcon name="i-lucide-triangle-alert" class="size-4 sm:size-5" />
        </div>
      </div>
      <p class="mt-1 text-2xl font-bold tracking-tight sm:mt-2 sm:text-3xl">{{ kpis.attention }}</p>
      <p class="mt-2 text-[11px] text-dimmed sm:text-xs">{{ kpis.repair }} dalam perbaikan · {{ kpis.broken }} rusak</p>
    </UCard>
  </div>
</template>
