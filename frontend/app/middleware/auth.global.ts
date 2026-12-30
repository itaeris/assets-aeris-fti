import { firstAllowedPath, menuForPath } from '~/utils/menus'

export default defineNuxtRouteMiddleware(async (to) => {
  const { user, load } = useAuth()

  if (to.path === '/login') {
    if (!user.value) await load()
    if (user.value) return navigateTo(firstAllowedPath(user.value))
    return
  }

  if (!user.value) await load()
  if (!user.value) return navigateTo('/login')

  if (to.path.startsWith('/q/')) {
    return
  }

  if (to.path.startsWith('/asets/') || to.path.startsWith('/stock-laptop/') || to.path.startsWith('/hardware-asset/')) {
    const allowed = ['overview', 'laptop-pc', 'monitor', 'printer', 'network', 'server', 'ups', 'proyektor', 'peripheral', 'stock-laptop', 'hardware-asset', 'laptop-rental', 'handover-assets', 'repaired-assets']
    if (!allowed.some(menu => user.value?.menu_permissions.includes(menu as never))) {
      return navigateTo(firstAllowedPath(user.value))
    }
    return
  }

  const menu = menuForPath(to.path)
  if (menu && !user.value.menu_permissions.includes(menu)) {
    return navigateTo(firstAllowedPath(user.value))
  }
})
