/**
 * Client-side session persistence (`vrms_session_v1`).
 * Supports 8-hour sessionStorage or 30-day localStorage ("Remember me").
 */

import { OFFICE_INFO } from '@/config/constants'

export const SESSION_KEY = 'vrms_session_v1'

/**
 * @typedef {Object} SessionUser
 * @property {string} id
 * @property {string} name
 * @property {string} email
 * @property {string} role
 * @property {string[]} [customPermissions]
 * @property {string[]} [programs]
 */

/**
 * @typedef {Object} VrmsSession
 * @property {SessionUser} user
 * @property {string | null} token
 * @property {number} exp
 * @property {boolean} remember
 */

export function clearSession() {
  try {
    localStorage.removeItem(SESSION_KEY)
    sessionStorage.removeItem(SESSION_KEY)
  } catch {
    // ignore storage restriction
  }
}

/**
 * Read current valid session or null if missing/expired.
 * @returns {VrmsSession | null}
 */
export function getSession() {
  try {
    const raw =
      localStorage.getItem(SESSION_KEY) || sessionStorage.getItem(SESSION_KEY)
    if (!raw) return null
    const parsed = JSON.parse(raw)
    if (!parsed || !parsed.exp || parsed.exp <= Date.now()) {
      clearSession()
      return null
    }
    return parsed
  } catch {
    clearSession()
    return null
  }
}

/**
 * Persist session into localStorage (30d) or sessionStorage (8h).
 * @param {SessionUser} user
 * @param {boolean} remember
 * @param {string | null} [token]
 * @returns {VrmsSession}
 */
export function setSession(user, remember = false, token = null) {
  clearSession()
  const ttl = remember
    ? OFFICE_INFO.sessionRememberMs
    : OFFICE_INFO.sessionStandardMs
  const session = {
    user,
    token,
    remember: Boolean(remember),
    exp: Date.now() + ttl
  }
  try {
    const storage = remember ? localStorage : sessionStorage
    storage.setItem(SESSION_KEY, JSON.stringify(session))
  } catch {
    // ignore storage restriction
  }
  return session
}
