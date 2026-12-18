<script setup lang="ts">
import type { NavigationMenuItem } from '@nuxt/ui'

const route = useRoute()
const { data: dashboard } = await useDashboardData()
const { createAsset } = useInventory()

const attention = computed(() => (dashboard.value?.warranties.length ?? 0) + (dashboard.value?.maintenance.length ?? 0))
const switching = ref(false)
let switchTimer: ReturnType<typeof setTimeout> | undefined

watch(() => route.path, () => {
  switching.value = true
  clearTimeout(switchTimer)
  switchTimer = setTimeout(() => {
    switching.value = false
  }, 450)
})

const items = computed<NavigationMenuItem[][]>(() => [[
  { label: 'Dashboard', icon: 'i-lucide-layout-dashboard', to: '/' },
  { label: 'Data Aset', icon: 'i-lucide-package', to: '/data-aset' },
  { label: 'Peminjaman', icon: 'i-lucide-arrow-left-right', to: '/peminjaman' },
  { label: 'Maintenance', icon: 'i-lucide-wrench', to: '/maintenance' },
  { label: 'Laporan', icon: 'i-lucide-chart-column', to: '/laporan' }
], [
  { label: 'Pengaturan', icon: 'i-lucide-settings', to: '/pengaturan' }
]].map(group => group.map(item => ({
  ...item,
  active: item.to === '/' ? route.path === '/' : route.path === item.to || route.path.startsWith(`${item.to}/`)
}))))
</script>

<template>
  <UDashboardGroup unit="px" storage-key="asetit">
    <UDashboardSidebar collapsible resizable :default-size="260" :min-size="220" :max-size="320">
      <template #header="{ collapsed }">
        <NuxtLink to="/" class="flex items-center gap-2 font-semibold">
          <span class="flex size-8 items-center justify-center rounded-lg bg-primary text-inverted">
            <UIcon name="i-lucide-hard-drive" class="size-4" />
          </span>
          <span v-if="!collapsed" class="leading-tight">
            <span class="block text-sm">AsetIT</span>
            <span class="block text-xs font-normal text-dimmed">Inventaris Hardware</span>
          </span>
        </NuxtLink>
      </template>

      <template #default="{ collapsed }">
        <UNavigationMenu :collapsed="collapsed" :items="items[0]" orientation="vertical" :ui="{ list: 'isolate flex min-w-0 flex-col gap-1.5' }" />
        <UNavigationMenu :collapsed="collapsed" :items="items[1]" orientation="vertical" class="mt-auto" :ui="{ list: 'isolate flex min-w-0 flex-col gap-1.5' }" />
      </template>

      <template #footer="{ collapsed }">
        <div v-if="!collapsed" class="w-full rounded-lg bg-elevated p-3 text-xs text-dimmed">
          Data tersimpan di MySQL. Ringkasan dashboard di-cache di Redis.
        </div>
        <UIcon v-else name="i-lucide-database" class="mx-auto size-4 text-dimmed" />
      </template>
    </UDashboardSidebar>

    <UDashboardPanel :ui="{ body: 'overflow-hidden p-0' }">
      <template #header>
        <UDashboardNavbar title="Aset IT Hardware">
          <template #right>
            <UButton to="/#peringatan" color="neutral" variant="ghost" icon="i-lucide-bell" class="relative">
              <UBadge v-if="attention" color="error" size="sm" class="absolute -top-1 -right-1">{{ attention }}</UBadge>
            </UButton>
            <UColorModeButton />
            <UButton icon="i-lucide-plus" label="Tambah Aset" class="hidden sm:inline-flex" @click="createAsset" />
            <div class="hidden items-center gap-2 lg:flex">
              <UAvatar text="AP" size="sm" />
              <div class="text-xs leading-tight">
                <div class="font-medium">Andi Pratama</div>
                <div class="text-dimmed">IT Asset Admin</div>
              </div>
            </div>
          </template>
        </UDashboardNavbar>
      </template>

      <template #body>
        <AppScroll class="h-full">
          <div class="p-4 sm:p-6">
            <RouteSkeleton v-if="switching" :path="route.path" />
            <div v-show="!switching">
              <slot />
            </div>
          </div>
        </AppScroll>
      </template>
    </UDashboardPanel>

    <AssetFormModal />
  </UDashboardGroup>
</template>
