import { beforeEach, describe, expect, it } from 'vitest'
import {
  clearSession,
  getSession,
  SESSION_KEY,
  setSession
} from '@/auth/session'

describe('session management', () => {
  beforeEach(() => {
    localStorage.clear()
  })

  it('persists and retrieves active session', () => {
    const user = { id: 'USR-001', name: 'Dr. Assel', role: 'head_admin' }
    const created = setSession(user, false, 'mock-token-1')
    expect(created.user.id).toBe('USR-001')

    const read = getSession()
    expect(read?.token).toBe('mock-token-1')
  })

  it('clears expired sessions automatically', () => {
    localStorage.setItem(
      SESSION_KEY,
      JSON.stringify({
        user: { id: 'USR-001', role: 'head_admin' },
        exp: Date.now() - 5000
      })
    )
    expect(getSession()).toBeNull()
    expect(localStorage.getItem(SESSION_KEY)).toBeNull()
  })

  it('removes session on clearSession', () => {
    setSession({ id: 'USR-002', role: 'encoder' }, true, 'tok')
    clearSession()
    expect(getSession()).toBeNull()
  })
})
