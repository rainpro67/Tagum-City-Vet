import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import api from '@/services/api'
import {
  clearSession,
  getSession,
  SESSION_KEY,
  setSession
} from '@/auth/session'
import {
  canAccessPortal,
  getEffectivePermissions,
  hasAnyPermission,
  hasPermission,
  ROLE_DEFINITIONS
} from '@/auth/permissions'
import { logAction } from '@/services/audit-log/logger'

export const useAuthStore = defineStore('auth', () => {
  const session = ref(getSession())
  const pendingOtp = ref(null) // { email, remember, demoCode, expiresAt }

  const user = computed(() => session.value?.user ?? null)
  const isAuthenticated = computed(() => {
    if (!session.value) return false
    return session.value.exp > Date.now()
  })
  const roleLabel = computed(() => {
    if (!user.value) return ''
    return ROLE_DEFINITIONS[user.value.role]?.label ?? user.value.role
  })
  const permissions = computed(() => getEffectivePermissions(user.value))

  function syncFromStorage() {
    session.value = getSession()
  }

  function can(permission) {
    return hasPermission(user.value, permission)
  }

  function canAny(permissionList) {
    return hasAnyPermission(user.value, permissionList)
  }

  function canPortal(portal) {
    return canAccessPortal(user.value, portal)
  }

  async function loginStepOne({ email, password, remember }) {
    const { data } = await api.post('/auth/login', {
      email,
      password,
      remember
    })
    pendingOtp.value = {
      email: data.email || email,
      remember: Boolean(remember),
      demoCode: data.demoCode || null,
      expiresAt: Date.now() + (data.expiresInSeconds || 300) * 1000
    }
    return data
  }

  async function verifyOtp(code) {
    if (!pendingOtp.value) {
      throw new Error('No pending verification.')
    }
    const { data } = await api.post('/auth/verify-otp', {
      email: pendingOtp.value.email,
      code,
      remember: pendingOtp.value.remember
    })
    const created = setSession(
      data.user,
      pendingOtp.value.remember,
      data.token || null
    )
    session.value = created
    pendingOtp.value = null
    await logAction(
      'Dashboard',
      'Signed in',
      'Office Portal',
      'Signed in via 2FA OTP'
    )
    return created
  }

  async function resendOtp() {
    if (!pendingOtp.value) return null
    const { data } = await api.post('/auth/resend-otp', {
      email: pendingOtp.value.email
    })
    pendingOtp.value = {
      ...pendingOtp.value,
      demoCode: data.demoCode || null,
      expiresAt: Date.now() + (data.expiresInSeconds || 300) * 1000
    }
    return data
  }

  function cancelOtp() {
    pendingOtp.value = null
  }

  async function logout(reason = 'manual') {
    if (session.value) {
      try {
        await logAction(
          'Dashboard',
          'Signed out',
          'Office Portal',
          reason === 'expired' ? 'Session expired' : 'Signed out'
        )
        await api.post('/auth/logout')
      } catch {
        // Always clear local session even if request fails
      }
    }
    clearSession()
    session.value = null
    pendingOtp.value = null
  }

  function updateLocalProfile(patch) {
    if (!session.value) return
    const updatedUser = { ...session.value.user, ...patch }
    session.value = setSession(
      updatedUser,
      session.value.remember,
      session.value.token
    )
  }

  if (typeof window !== 'undefined') {
    window.addEventListener('storage', e => {
      if (e.key === SESSION_KEY) {
        syncFromStorage()
      }
    })
  }

  return {
    session,
    user,
    pendingOtp,
    isAuthenticated,
    roleLabel,
    permissions,
    syncFromStorage,
    can,
    canAny,
    canPortal,
    loginStepOne,
    verifyOtp,
    resendOtp,
    cancelOtp,
    logout,
    updateLocalProfile
  }
})
