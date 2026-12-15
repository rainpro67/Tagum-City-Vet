import { useAuthStore } from '@/stores/authStore'
import {
  canAccessPortal,
  hasAnyPermission,
  hasPermission
} from '@/auth/permissions'

/**
 * Install navigation guards on Vue Router.
 * Supports `meta.guestOnly`, `meta.requiresAuth`, `meta.portal`, `meta.permission`, `meta.anyPermissions`.
 * @param {import('vue-router').Router} router
 */
export function registerAuthGuards(router) {
  router.beforeEach(to => {
    const auth = useAuthStore()
    auth.syncFromStorage()

    const requiresAuth = to.matched.some(r => r.meta?.requiresAuth)
    const guestOnly = to.matched.some(r => r.meta?.guestOnly)

    if (requiresAuth && !auth.isAuthenticated) {
      return {
        path: '/login',
        query:
          to.fullPath && to.fullPath !== '/dashboard'
            ? { redirect: to.fullPath }
            : undefined
      }
    }

    if (guestOnly && auth.isAuthenticated) {
      return '/dashboard'
    }

    if (requiresAuth && auth.isAuthenticated) {
      const portalMeta = [...to.matched].reverse().find(r => r.meta?.portal)
        ?.meta?.portal
      if (portalMeta && !canAccessPortal(auth.user, portalMeta)) {
        return '/login'
      }

      const perm = [...to.matched].reverse().find(r => r.meta?.permission)
        ?.meta?.permission
      if (perm && !hasPermission(auth.user, perm)) {
        return '/unauthorized'
      }

      const anyPerms = [...to.matched]
        .reverse()
        .find(r => r.meta?.anyPermissions)?.meta?.anyPermissions
      if (anyPerms && !hasAnyPermission(auth.user, anyPerms)) {
        return '/unauthorized'
      }
    }

    return true
  })
}
