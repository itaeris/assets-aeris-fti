<script setup lang="ts">
type NotificationItem = {
  id: string
  type: 'subscription' | 'rental' | 'repair'
  title: string
  detail: string
  badge: string
  tone: 'error' | 'warning' | 'primary'
  to: string
}

const config = useRuntimeConfig()
const { version } = useOperations()
const open = ref(false)

const { data } = useApiFetch<{ data: NotificationItem[] }>(`${config.public.apiBase}/notifications`, {
  lazy: true,
  server: false,
  watch: [version]
})

const items = computed(() => (data.value?.data ?? []).map(item => ({
  ...item,
  color: item.tone,
  icon: item.type === 'subscription'
    ? 'i-lucide-badge-check'
    : item.type === 'rental'
      ? 'i-lucide-arrow-left-right'
      : 'i-lucide-wrench'
})))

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
