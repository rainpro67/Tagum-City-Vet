import { ROLES, ROLE_DEFINITIONS } from '@/auth/permissions'
import { DEMO_ACCOUNTS } from './demoAccounts'

/**
 * Seeded staff directory for User Management UI & RBAC checks.
 * Never returns plaintext passwords.
 */
export function createUsersSeed() {
  const demoUsers = DEMO_ACCOUNTS.map(acc => ({
    id: acc.id,
    name: acc.name,
    email: acc.email,
    role: acc.role,
    programs: [...(ROLE_DEFINITIONS[acc.role]?.programs || [])],
    customPermissions: null,
    status: acc.status,
    lastActiveAt: acc.lastActiveAt,
    isDemo: true
  }))

  const extraStaff = [
    {
      id: 'USR-006',
      name: 'Johnrey Turing Ubay',
      email: 'j.ubay@tagumvet.gov.ph',
      role: ROLES.VACCINATION_ADMIN,
      programs: ['vaccination'],
      customPermissions: null,
      status: 'Active',
      lastActiveAt: '2026-12-10T06:10:00+08:00',
      isDemo: false
    },
    {
      id: 'USR-007',
      name: 'Averil Santillan',
      email: 'a.santillan@tagumvet.gov.ph',
      role: ROLES.ENCODER,
      programs: ['vaccination', 'livestock'],
      customPermissions: null,
      status: 'Pending',
      lastActiveAt: null,
      isDemo: false
    },
    {
      id: 'USR-008',
      name: 'Christine Olavidez',
      email: 'c.olavidez@tagumvet.gov.ph',
      role: ROLES.CASTRATION_ADMIN,
      programs: ['castration'],
      customPermissions: null,
      status: 'Active',
      lastActiveAt: '2026-12-08T14:22:00+08:00',
      isDemo: false
    },
    {
      id: 'USR-009',
      name: 'Uzziel Yecyec',
      email: 'u.yecyec@tagumvet.gov.ph',
      role: ROLES.LIVESTOCK_ADMIN,
      programs: ['livestock'],
      customPermissions: null,
      status: 'Disabled',
      lastActiveAt: '2026-10-12T11:05:00+08:00',
      isDemo: false
    }
  ]

  return [...demoUsers, ...extraStaff]
}
