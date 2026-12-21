<script setup lang="ts">
import type { NavigationMenuItem } from '@nuxt/ui'

const route = useRoute()
const { data: dashboard } = await useDashboardData()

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

const items = computed<NavigationMenuItem[]>(() => [
  { label: 'Overview Dashboard', icon: 'i-lucide-layout-dashboard', to: '/' },
  { label: 'Stock Laptop', icon: 'i-lucide-laptop', to: '/stock-laptop' },
  { label: 'Part Stock', icon: 'i-lucide-cpu', to: '/part-stock' },
  { label: 'Part History', icon: 'i-lucide-history', to: '/part-history' },
  { label: 'Hardware Asset', icon: 'i-lucide-monitor-smartphone', to: '/hardware-asset' },
  { label: 'Subscription & Licenses', icon: 'i-lucide-badge-check', to: '/subscriptions' },
  { label: 'Repaired Assets', icon: 'i-lucide-wrench', to: '/repaired-assets' },
  { label: 'Complete Repaired', icon: 'i-lucide-circle-check', to: '/complete-repaired' },
  { label: 'Laptop Rental', icon: 'i-lucide-arrow-left-right', to: '/laptop-rental' },
  { label: 'Handover Assets', icon: 'i-lucide-handshake', to: '/handover-assets' },
  { label: 'Trash Bin', icon: 'i-lucide-trash-2', to: '/trash-bin' }
].map(item => ({
  ...item,
  active: item.to === '/' ? route.path === '/' : route.path === item.to || route.path.startsWith(`${item.to}/`)
})))

const profileItems = [[{
  label: 'Settings',
  icon: 'i-lucide-settings',
  to: '/pengaturan'
}]]
</script>

<template>
  <UDashboardGroup unit="px" storage-key="asetit" class="shell-canvas h-svh overflow-hidden">
    <UDashboardSidebar collapsible resizable :default-size="260" :min-size="220" :max-size="320" :ui="{ root: 'border-0 bg-transparent' }">
      <template #header="{ collapsed }">
        <NuxtLink to="/" class="flex items-center gap-2 font-semibold">
          <span class="flex size-8 items-center justify-center rounded-lg bg-primary text-inverted">
            <UIcon name="i-lucide-hard-drive" class="size-4" />
          </span>
          <span
            class="overflow-hidden leading-tight whitespace-nowrap transition-[max-width,opacity] duration-300 ease-out"
            :class="collapsed ? 'max-w-0 opacity-0' : 'max-w-40 opacity-100'"
          >
            <span class="block text-sm">Space Asset</span>
            <span class="block text-xs font-normal text-dimmed">Inventaris Hardware</span>
          </span>
        </NuxtLink>
      </template>

      <template #default="{ collapsed }">
        <UNavigationMenu :collapsed="collapsed" :items="items" orientation="vertical" :ui="{ list: 'isolate flex min-w-0 flex-col gap-1.5' }" />
      </template>

    </UDashboardSidebar>

    <UDashboardPanel :ui="{ root: 'm-2 min-h-0 flex-1 overflow-hidden rounded-2xl bg-default shadow-sm sm:m-3 sm:rounded-3xl', body: 'overflow-hidden p-0' }">
      <template #header>
        <UDashboardNavbar title="Space Asset">
          <template #leading>
            <UDashboardSidebarCollapse />
          </template>
          <template #right>
            <UButton to="/#peringatan" color="neutral" variant="ghost" icon="i-lucide-bell" class="relative">
              <UBadge v-if="attention" color="error" size="sm" class="absolute -top-1 -right-1">{{ attention }}</UBadge>
            </UButton>
            <UColorModeButton />
            <UDropdownMenu :items="profileItems">
              <button type="button" class="flex cursor-pointer items-center gap-2 rounded-lg px-1.5 py-1 hover:bg-elevated">
                <UAvatar text="AP" size="sm" />
                <span class="hidden text-left text-xs leading-tight lg:block">
                  <span class="block font-medium">Andi Pratama</span>
                  <span class="block text-dimmed">IT Asset Admin</span>
                </span>
                <UIcon name="i-lucide-chevron-down" class="hidden size-4 text-dimmed lg:block" />
              </button>
            </UDropdownMenu>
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
