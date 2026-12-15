import { ROLES } from '@/auth/permissions'

/**
 * DEMO CREDENTIALS ONLY — used exclusively by MSW mock auth handlers when
 * VITE_USE_MOCKS=true. Never imported by production API code or backend/.
 */
export const DEMO_ACCOUNTS = [
  {
    id: 'USR-001',
    name: 'Dr. Assel Rhaine Doydora',
    email: 'admin@tagumvet.gov.ph',
    aliasEmail: 'admin@yourcity.gov',
    password: 'Admin@12345',
    role: ROLES.HEAD_ADMIN,
    status: 'Active',
    lastActiveAt: '2026-12-10T08:15:00+08:00',
    isDemo: true
  },
  {
    id: 'USR-002',
    name: 'Jennifer Bacalso',
    email: 'vaccination@tagumvet.gov.ph',
    password: 'VaxAdmin@123',
    role: ROLES.VACCINATION_ADMIN,
    status: 'Active',
    lastActiveAt: '2026-12-10T07:50:00+08:00',
    isDemo: true
  },
  {
    id: 'USR-003',
    name: 'Maria Santos',
    email: 'livestock@tagumvet.gov.ph',
    password: 'LiveAdmin@123',
    role: ROLES.LIVESTOCK_ADMIN,
    status: 'Active',
    lastActiveAt: '2026-12-09T16:40:00+08:00',
    isDemo: true
  },
  {
    id: 'USR-004',
    name: 'Rogelio Dela Cruz',
    email: 'castration@tagumvet.gov.ph',
    password: 'CastAdmin@123',
    role: ROLES.CASTRATION_ADMIN,
    status: 'Active',
    lastActiveAt: '2026-12-09T15:20:00+08:00',
    isDemo: true
  },
  {
    id: 'USR-005',
    name: 'Aldrin Ocampo',
    email: 'encoder@tagumvet.gov.ph',
    password: 'Encoder@123',
    role: ROLES.ENCODER,
    status: 'Active',
    lastActiveAt: '2026-12-10T08:05:00+08:00',
    isDemo: true
  }
]
