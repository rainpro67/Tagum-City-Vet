/**
 * Single Role & Permission Registry for VRMS.
 * UI checks permissions (e.g. `users.manage`), NEVER role names directly.
 * Adding a new role only requires editing ROLE_DEFINITIONS here.
 */

export const ROLES = {
  HEAD_ADMIN: 'head_admin',
  VACCINATION_ADMIN: 'vaccination_admin',
  LIVESTOCK_ADMIN: 'livestock_admin',
  CASTRATION_ADMIN: 'castration_admin',
  ENCODER: 'encoder',
  CLIENT: 'client'
}

export const ALL_PERMISSIONS = [
  'dashboard.view',
  'heatmap.view',
  'heatmap.report',
  'heatmap.print',
  'incidents.view',
  'incidents.create',
  'incidents.resolve',
  'incidents.ban',
  'incidents.delete',
  'incidents.export',
  'bookings.view',
  'bookings.create',
  'bookings.respond',
  'bookings.complete',
  'bookings.verify',
  'bookings.schedule',
  'events.view',
  'events.create',
  'events.manage',
  'events.verify',
  'stocks.view',
  'stocks.add',
  'stocks.restock',
  'stocks.dispose',
  'stocks.export',
  'clients.view',
  'clients.create',
  'clients.edit',
  'clients.verifyDocs',
  'clients.recordService',
  'reports.vaccination',
  'reports.castration',
  'reports.livestock',
  'reports.export',
  'audit.view',
  'audit.export',
  'users.manage',
  'settings.profile'
]

export const ROLE_DEFINITIONS = {
  [ROLES.HEAD_ADMIN]: {
    id: ROLES.HEAD_ADMIN,
    label: 'Head admin',
    portal: 'super-admin',
    color: '#0f5132',
    description:
      'Full access to every program, stocks, reports, audit logs, and user management.',
    programs: ['vaccination', 'livestock', 'castration'],
    permissions: [...ALL_PERMISSIONS]
  },
  [ROLES.VACCINATION_ADMIN]: {
    id: ROLES.VACCINATION_ADMIN,
    label: 'Vaccination admin',
    portal: 'super-admin',
    color: '#1f8a43',
    description:
      'Runs the Vaccination dashboard, records, events, stocks, and vaccination reports.',
    programs: ['vaccination'],
    permissions: [
      'dashboard.view',
      'heatmap.view',
      'heatmap.report',
      'heatmap.print',
      'incidents.view',
      'incidents.create',
      'incidents.resolve',
      'incidents.export',
      'bookings.view',
      'bookings.create',
      'bookings.respond',
      'bookings.complete',
      'bookings.verify',
      'events.view',
      'events.create',
      'events.manage',
      'events.verify',
      'stocks.view',
      'stocks.add',
      'stocks.restock',
      'stocks.export',
      'clients.view',
      'clients.create',
      'clients.edit',
      'clients.verifyDocs',
      'clients.recordService',
      'reports.vaccination',
      'reports.export',
      'settings.profile'
    ]
  },
  [ROLES.LIVESTOCK_ADMIN]: {
    id: ROLES.LIVESTOCK_ADMIN,
    label: 'Livestock admin',
    portal: 'super-admin',
    color: '#e8892b',
    description:
      'Runs the Livestock dashboard, records, events, stocks, and livestock reports.',
    programs: ['livestock'],
    permissions: [
      'dashboard.view',
      'heatmap.view',
      'heatmap.report',
      'heatmap.print',
      'incidents.view',
      'incidents.create',
      'incidents.resolve',
      'incidents.export',
      'bookings.view',
      'bookings.create',
      'bookings.respond',
      'bookings.complete',
      'bookings.verify',
      'events.view',
      'events.create',
      'events.manage',
      'events.verify',
      'stocks.view',
      'stocks.add',
      'stocks.restock',
      'stocks.export',
      'clients.view',
      'clients.create',
      'clients.edit',
      'clients.verifyDocs',
      'clients.recordService',
      'reports.livestock',
      'reports.export',
      'settings.profile'
    ]
  },
  [ROLES.CASTRATION_ADMIN]: {
    id: ROLES.CASTRATION_ADMIN,
    label: 'Castration admin',
    portal: 'super-admin',
    color: '#8b4fd1',
    description:
      'Runs the Castration dashboard, records, events, stocks, and castration reports.',
    programs: ['castration'],
    permissions: [
      'dashboard.view',
      'heatmap.view',
      'heatmap.report',
      'heatmap.print',
      'incidents.view',
      'incidents.create',
      'incidents.resolve',
      'incidents.export',
      'bookings.view',
      'bookings.create',
      'bookings.respond',
      'bookings.complete',
      'bookings.verify',
      'events.view',
      'events.create',
      'events.manage',
      'events.verify',
      'stocks.view',
      'stocks.add',
      'stocks.restock',
      'stocks.export',
      'clients.view',
      'clients.create',
      'clients.edit',
      'clients.verifyDocs',
      'clients.recordService',
      'reports.castration',
      'reports.export',
      'settings.profile'
    ]
  },
  [ROLES.ENCODER]: {
    id: ROLES.ENCODER,
    label: 'Encoder',
    portal: 'super-admin',
    color: '#4a5d52',
    description:
      'Encodes walk-in clients, animal records, bookings, event check-ins, and incidents.',
    programs: ['vaccination', 'livestock', 'castration'],
    permissions: [
      'dashboard.view',
      'heatmap.view',
      'heatmap.report',
      'incidents.view',
      'incidents.create',
      'bookings.view',
      'bookings.create',
      'bookings.verify',
      'events.view',
      'events.verify',
      'stocks.view',
      'clients.view',
      'clients.create',
      'clients.edit',
      'clients.recordService',
      'settings.profile'
    ]
  },
  [ROLES.CLIENT]: {
    id: ROLES.CLIENT,
    label: 'Client',
    portal: 'client',
    color: '#136c3a',
    description: 'Reserved role for the upcoming public Client Portal.',
    programs: [],
    permissions: []
  }
}

export const STAFF_ROLE_LIST = Object.values(ROLE_DEFINITIONS).filter(
  r => r.id !== ROLES.CLIENT
)

/**
 * Compute effective permissions for a user, applying optional custom overrides.
 * @param {object | null | undefined} user
 * @returns {Set<string>}
 */
export function getEffectivePermissions(user) {
  if (!user) return new Set()
  if (Array.isArray(user.customPermissions) && user.customPermissions.length) {
    return new Set(user.customPermissions)
  }
  const def = ROLE_DEFINITIONS[user.role]
  if (!def) return new Set()
  return new Set(def.permissions)
}

/**
 * @param {object | null | undefined} user
 * @param {string} permission
 * @returns {boolean}
 */
export function hasPermission(user, permission) {
  if (!permission) return true
  return getEffectivePermissions(user).has(permission)
}

/**
 * @param {object | null | undefined} user
 * @param {string[]} permissions
 * @returns {boolean}
 */
export function hasAnyPermission(user, permissions) {
  if (!permissions || !permissions.length) return true
  const set = getEffectivePermissions(user)
  return permissions.some(p => set.has(p))
}

/**
 * @param {object | null | undefined} user
 * @param {'super-admin' | 'client'} portal
 * @returns {boolean}
 */
export function canAccessPortal(user, portal) {
  if (!user) return false
  const def = ROLE_DEFINITIONS[user.role]
  if (!def) return false
  return def.portal === portal
}
