<script setup lang="ts">
import type { NavigationMenuItem } from '@nuxt/ui'
import { appMenuGroups, appMenus } from '~/utils/menus'

const route = useRoute()
const { user, logout } = useAuth()
const { load: loadSettings } = useAppSettings()
const { load: loadLarkUsers } = useLarkUsers()
const initials = computed(() => (user.value?.name ?? 'SA').split(' ').map(part => part[0]).join('').slice(0, 2).toUpperCase())

onMounted(() => {
  loadSettings()
  loadLarkUsers()
})

function menuByKey(key: typeof appMenus[number]['key']) {
  return appMenus.find(item => item.key === key)!
}

function isMenuActive(to: string) {
  return to === '/' ? route.path === '/' : route.path === to || route.path.startsWith(`${to}/`)
}

const items = computed<NavigationMenuItem[]>(() => appMenuGroups.flatMap((group): NavigationMenuItem[] => {
  const children = group.items
    .map(menuByKey)
    .filter(item => !!user.value?.menu_permissions.includes(item.key))

  if (!children.length) return []

  if (!group.label || children.length === 1) {
    const item = children[0]!
    return [{
      label: item.label,
      icon: item.icon,
      to: item.to,
      active: isMenuActive(item.to)
    }]
  }

  return [{
    label: group.label,
    icon: group.icon,
    defaultOpen: children.some(item => isMenuActive(item.to)),
    children: children.map(item => ({
      label: item.label,
      icon: item.icon,
      to: item.to,
      active: isMenuActive(item.to)
    }))
  }]
}))

const profileItems = computed(() => [[
  { label: 'Settings', icon: 'i-lucide-settings', to: '/pengaturan' },
  { label: 'Keluar', icon: 'i-lucide-log-out', onSelect: () => { logout().then(() => navigateTo('/login')) } }
]])
</script>

<template>
  <UDashboardGroup unit="px" storage-key="asetit" class="shell-canvas h-svh overflow-hidden">
    <UDashboardSidebar collapsible resizable :default-size="260" :min-size="220" :max-size="320" :ui="{ root: 'border-0 bg-transparent', footer: 'pb-2 sm:pb-3' }">
      <template #header="{ collapsed }">
        <NuxtLink to="/" class="flex items-center gap-2 font-semibold">
          <span class="flex size-8 items-center justify-center rounded-lg bg-[#1c1917] text-white">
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
        <UNavigationMenu :collapsed="collapsed" :items="items" orientation="vertical" popover tooltip :ui="{ list: 'isolate flex min-w-0 flex-col gap-1.5', linkTrailingIcon: 'size-3.5' }" />
      </template>

      <template #footer="{ collapsed }">
        <p v-if="!collapsed" class="w-full text-center text-xs text-dimmed">© 2026 Space Asset</p>
      </template>
    </UDashboardSidebar>

    <UDashboardPanel :ui="{ root: 'm-2 min-h-0 flex-1 overflow-hidden rounded-2xl bg-default shadow-sm sm:m-3 sm:rounded-3xl', body: 'overflow-hidden p-0' }">
      <template #header>
        <UDashboardNavbar title="Space Asset">
          <template #leading>
            <UDashboardSidebarCollapse />
          </template>
          <template #right>
            <NotificationBell />
            <UColorModeButton />
            <UDropdownMenu :items="profileItems">
              <button type="button" class="flex cursor-pointer items-center gap-2 rounded-lg px-1.5 py-1 hover:bg-elevated">
                <UAvatar :text="initials" size="sm" />
                <span class="hidden text-left text-xs leading-tight lg:block">
                  <span class="block font-medium">{{ user?.name || 'Pengguna' }}</span>
                  <span class="block text-dimmed">{{ user?.role === 'admin' ? 'Admin' : 'User' }}</span>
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
            <slot />
          </div>
        </AppScroll>
      </template>
    </UDashboardPanel>

    <AssetFormModal />
    <ConfirmDeleteModal />
  </UDashboardGroup>
</template>
