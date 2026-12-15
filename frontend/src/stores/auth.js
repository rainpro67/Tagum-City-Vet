import { defineStore } from 'pinia'
import { setAuthToken } from '@/services/api'
import { authApi } from '@/services/vrmsService'

const SESSION_KEY = 'vrms_session_v1'

function loadStoredSession() {
  try {
    const raw = localStorage.getItem(SESSION_KEY) || sessionStorage.getItem(SESSION_KEY)
    if (!raw) return null
    const parsed = JSON.parse(raw)
    if (parsed?.exp && parsed.exp > Date.now() && parsed.token) {
      setAuthToken(parsed.token)
      return parsed
    }
  } catch {
    return null
  }
  return null
}

function saveStoredSession(session, remember) {
  localStorage.removeItem(SESSION_KEY)
  sessionStorage.removeItem(SESSION_KEY)
  const storage = remember ? localStorage : sessionStorage
  storage.setItem(SESSION_KEY, JSON.stringify(session))
}

export const useAuthStore = defineStore('auth', {
  state: () => {
    const saved = loadStoredSession()
    return {
      token: saved?.token || null,
      user: saved?.user || null,
      remember: Boolean(saved?.remember),
    }
  },

  getters: {
    isAuthenticated: (state) => Boolean(state.token && state.user),
    isHeadAdmin: (state) => state.user?.role === 'head',
  },

  actions: {
    can(pageKey, actionKey = null) {
      if (!this.user) return false
      if (this.user.role === 'head') return true
      const entry = this.user.permissions?.[pageKey]
      if (!entry) return false
      if (!actionKey) {
        return (entry.pr?.length || 0) > 0 || (entry.ac?.length || 0) > 0
      }
      return Boolean(entry.ac?.includes(actionKey))
    },

    setSession(token, user, remember = false) {
      this.token = token
      this.user = user
      this.remember = remember
      setAuthToken(token)
      const ttl = remember ? 30 * 86400_000 : 8 * 3600_000
      saveStoredSession({ token, user, remember, exp: Date.now() + ttl }, remember)
    },

    clearSession() {
      this.token = null
      this.user = null
      setAuthToken(null)
      localStorage.removeItem(SESSION_KEY)
      sessionStorage.removeItem(SESSION_KEY)
    },

    async refreshProfile() {
      if (!this.token) return
      const res = await authApi.me()
      this.user = res.user
      saveStoredSession(
        { token: this.token, user: res.user, remember: this.remember, exp: Date.now() + 8 * 3600_000 },
        this.remember,
      )
    },

    async logout() {
      try {
        if (this.token) {
          await authApi.logout()
        }
      } finally {
        this.clearSession()
      }
    },
  },
})
