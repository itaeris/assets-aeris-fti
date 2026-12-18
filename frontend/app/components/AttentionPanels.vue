<script setup lang="ts">
import type { Dashboard } from '~/types/inventory'
import { activityIcon, categoryIcon, formatDate, relativeDay } from '~/utils/format'

defineProps<{ dashboard: Dashboard }>()
const { showAsset } = useInventory()
</script>

<template>
  <div id="peringatan" class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
    <UCard :ui="{ body: 'p-4 sm:p-5' }">
      <div class="mb-3 flex items-center gap-2">
        <div class="flex size-8 items-center justify-center rounded-lg bg-warning/10 text-warning">
          <UIcon name="i-lucide-shield-alert" class="size-4" />
        </div>
        <div>
          <h2 class="font-semibold leading-tight">Garansi Segera Habis</h2>
          <p class="text-xs text-dimmed">Dalam 90 hari ke depan</p>
        </div>
        <UBadge class="ms-auto" color="warning" variant="subtle">{{ dashboard.warranties.length }}</UBadge>
      </div>
      <AppScroll class="h-80">
      <ul class="space-y-1 pe-2">
        <li v-if="!dashboard.warranties.length" class="py-8 text-center text-sm text-dimmed">Tidak ada garansi yang akan habis</li>
        <li v-for="item in dashboard.warranties" :key="item.id">
          <button class="flex w-full cursor-pointer items-center gap-3 rounded-lg px-2 py-2 text-left transition-colors hover:bg-elevated" @click="showAsset(item)">
            <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
              <UIcon :name="categoryIcon[item.category] || 'i-lucide-box'" class="size-4" />
            </span>
            <span class="min-w-0 flex-1">
              <span class="block truncate text-sm font-medium">{{ item.name }}</span>
              <span class="block truncate text-xs text-dimmed">{{ item.code }} · s/d {{ formatDate(item.warranty_end) }}</span>
            </span>
            <UBadge :color="item.days <= 30 ? 'error' : 'warning'" variant="subtle">{{ item.days === 0 ? 'Hari ini' : `${item.days} hari` }}</UBadge>
          </button>
        </li>
      </ul>
      </AppScroll>
    </UCard>

    <UCard :ui="{ body: 'p-4 sm:p-5' }">
      <div class="mb-3 flex items-center gap-2">
        <div class="flex size-8 items-center justify-center rounded-lg bg-error/10 text-error">
          <UIcon name="i-lucide-calendar-clock" class="size-4" />
        </div>
        <div class="min-w-0">
          <h2 class="font-semibold leading-tight">Maintenance Terlambat</h2>
          <p class="truncate text-xs text-dimmed">Server/Network 90 hari, lainnya 180 hari</p>
        </div>
        <UBadge class="ms-auto" color="error" variant="subtle">{{ dashboard.maintenance.length }}</UBadge>
      </div>
      <AppScroll class="h-80">
      <ul class="space-y-1 pe-2">
        <li v-if="!dashboard.maintenance.length" class="py-8 text-center text-sm text-dimmed">Semua jadwal maintenance aman</li>
        <li v-for="item in dashboard.maintenance" :key="item.id">
          <button class="flex w-full cursor-pointer items-center gap-3 rounded-lg px-2 py-2 text-left transition-colors hover:bg-elevated" @click="showAsset(item)">
            <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
              <UIcon :name="categoryIcon[item.category] || 'i-lucide-box'" class="size-4" />
            </span>
            <span class="min-w-0 flex-1">
              <span class="block truncate text-sm font-medium">{{ item.name }}</span>
              <span class="block truncate text-xs text-dimmed">{{ item.code }} · {{ item.location }}</span>
            </span>
            <UBadge color="error" variant="subtle">+{{ item.days_late }} hari</UBadge>
          </button>
        </li>
      </ul>
      </AppScroll>
    </UCard>

    <UCard class="md:col-span-2 lg:col-span-1" :ui="{ body: 'p-4 sm:p-5' }">
      <div class="mb-3 flex items-center gap-2">
        <div class="flex size-8 items-center justify-center rounded-lg bg-primary/10 text-primary">
          <UIcon name="i-lucide-activity" class="size-4" />
        </div>
        <div>
          <h2 class="font-semibold leading-tight">Aktivitas Terbaru</h2>
          <p class="text-xs text-dimmed">Riwayat perubahan aset</p>
        </div>
      </div>
      <AppScroll class="h-80">
      <ol class="space-y-3 pe-2">
        <li v-for="(item, index) in dashboard.activities" :key="`${item.asset.id}-${item.occurred_on}-${index}`" class="flex gap-3">
          <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-elevated text-muted">
            <UIcon :name="activityIcon[item.type] || 'i-lucide-circle'" class="size-4" />
          </span>
          <button class="min-w-0 flex-1 cursor-pointer rounded-lg px-2 py-1 text-left transition-colors hover:bg-elevated" @click="showAsset(item.asset)">
            <span class="block text-sm font-medium">{{ item.asset.name }}</span>
            <span class="block text-xs text-muted">{{ item.text }}</span>
            <span class="mt-0.5 block text-[11px] text-dimmed">{{ item.asset.code }} · {{ relativeDay(item.occurred_on) }}</span>
          </button>
        </li>
      </ol>
      </AppScroll>
    </UCard>
  </div>
</template>
