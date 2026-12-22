<script setup lang="ts">
import type { Overview } from '~/types/operations'
import { assetPath, formatDate } from '~/utils/format'

const { user } = useAuth()
const config = useRuntimeConfig()
const open = ref(false)
const { data: dashboard } = useDashboardData()

const canOverview = computed(() => !!user.value?.menu_permissions.includes('overview'))
const { data: overview } = useAsyncData(
  'notification-overview',
  () => canOverview.value
    ? apiFetch<Overview>(`${config.public.apiBase}/overview`)
    : Promise.resolve(null),
  { lazy: true, server: false, watch: [canOverview] }
)

const items = computed(() => {
  const notifications: {
    id: string
    title: string
    detail: string
    badge: string
    color: 'error' | 'warning' | 'primary'
    icon: string
    to: string
  }[] = []

  for (const item of dashboard.value?.warranties ?? []) {
    notifications.push({
      id: `warranty-${item.id}`,
      title: item.name,
      detail: `${item.code} · garansi s/d ${formatDate(item.warranty_end)}`,
      badge: item.days === 0 ? 'Hari ini' : `${item.days} hari`,
      color: item.days <= 30 ? 'error' : 'warning',
      icon: 'i-lucide-shield-alert',
      to: assetPath(item)
    })
  }

  for (const item of dashboard.value?.maintenance ?? []) {
    notifications.push({
      id: `maintenance-${item.id}`,
      title: item.name,
      detail: `${item.code} · maintenance terlambat`,
      badge: `+${item.days_late} hari`,
      color: 'error',
      icon: 'i-lucide-calendar-clock',
      to: assetPath(item)
    })
  }

  for (const item of overview.value?.reminders ?? []) {
    notifications.push({
      id: `reminder-${item.id}`,
      title: item.subscription || 'Langganan',
      detail: `${item.days_before} hari sebelum jatuh tempo`,
      badge: formatDate(item.due_on),
      color: 'primary',
      icon: 'i-lucide-badge-check',
      to: '/subscriptions'
    })
  }

  return notifications
})

const count = computed(() => items.value.length)

async function openItem(to: string) {
  open.value = false
  await navigateTo(to)
}
</script>

<template>
  <UPopover v-model:open="open" :content="{ align: 'end', side: 'bottom', sideOffset: 8 }">
    <UButton color="neutral" variant="ghost" icon="i-lucide-bell" class="relative" aria-label="Notifikasi">
      <UBadge v-if="count" color="error" size="sm" class="absolute -top-1 -right-1">{{ count }}</UBadge>
    </UButton>

    <template #content>
      <div class="w-80 max-w-[calc(100vw-2rem)]">
        <div class="flex items-center justify-between border-b border-default px-3 py-2.5">
          <p class="text-sm font-semibold">Notifikasi</p>
          <UBadge v-if="count" color="error" variant="subtle">{{ count }}</UBadge>
        </div>

        <div v-if="!count" class="px-3 py-8 text-center text-sm text-dimmed">
          Tidak ada notifikasi.
        </div>

        <ul v-else class="max-h-80 overflow-y-auto p-1.5">
          <li v-for="item in items" :key="item.id">
            <button
              type="button"
              class="flex w-full cursor-pointer items-start gap-2.5 rounded-lg px-2 py-2 text-left transition-colors hover:bg-elevated"
              @click="openItem(item.to)"
            >
              <span class="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-lg bg-elevated text-muted">
                <UIcon :name="item.icon" class="size-4" />
              </span>
              <span class="min-w-0 flex-1">
                <span class="block truncate text-sm font-medium">{{ item.title }}</span>
                <span class="mt-0.5 block truncate text-xs text-dimmed">{{ item.detail }}</span>
              </span>
              <UBadge :color="item.color" variant="subtle" class="shrink-0">{{ item.badge }}</UBadge>
            </button>
          </li>
        </ul>
      </div>
    </template>
  </UPopover>
</template>
