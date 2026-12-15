import { describe, expect, it } from 'vitest'
import {
  canAccessPortal,
  getEffectivePermissions,
  hasPermission,
  ROLES
} from '@/auth/permissions'

describe('permissions registry', () => {
  it('grants full access to head_admin and denies client portal access to staff', () => {
    const head = { role: ROLES.HEAD_ADMIN }
    expect(hasPermission(head, 'users.manage')).toBe(true)
    expect(hasPermission(head, 'stocks.dispose')).toBe(true)
    expect(canAccessPortal(head, 'super-admin')).toBe(true)
    expect(canAccessPortal(head, 'client')).toBe(false)
  })

  it('scopes program admins and honors custom permission overrides', () => {
    const vac = { role: ROLES.VACCINATION_ADMIN }
    expect(hasPermission(vac, 'reports.vaccination')).toBe(true)
    expect(hasPermission(vac, 'users.manage')).toBe(false)
    expect(hasPermission(vac, 'stocks.dispose')).toBe(false)

    const overridden = {
      role: ROLES.ENCODER,
      customPermissions: ['dashboard.view', 'bookings.view', 'stocks.view']
    }
    const perms = getEffectivePermissions(overridden)
    expect(perms.has('stocks.view')).toBe(true)
    expect(perms.has('clients.create')).toBe(false)
  })

  it('isolates reserved client role from super-admin portal', () => {
    const clientUser = { role: ROLES.CLIENT }
    expect(canAccessPortal(clientUser, 'super-admin')).toBe(false)
    expect(canAccessPortal(clientUser, 'client')).toBe(true)
  })
})
