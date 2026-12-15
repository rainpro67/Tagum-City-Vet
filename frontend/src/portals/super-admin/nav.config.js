/**
 * Super Admin Portal Navigation Configuration.
 * Items are filtered dynamically by user permissions in MainLayout.vue.
 */

export const SUPER_ADMIN_NAV = [
  {
    id: 'dashboard',
    labelKey: 'nav.dashboard',
    icon: 'dashboard',
    to: '/dashboard',
    permission: 'dashboard.view'
  },
  {
    id: 'heatmap',
    labelKey: 'nav.heatMap',
    icon: 'local_fire_department',
    to: '/heatmap',
    permission: 'heatmap.view'
  },
  {
    id: 'incidents',
    labelKey: 'nav.incidents',
    icon: 'warning_amber',
    to: '/incidents',
    permission: 'incidents.view'
  },
  {
    id: 'bookings',
    labelKey: 'nav.bookings',
    icon: 'book_online',
    to: '/bookings',
    permission: 'bookings.view'
  },
  {
    id: 'events',
    labelKey: 'nav.events',
    icon: 'event',
    to: '/events',
    permission: 'events.view'
  },
  {
    id: 'stocks',
    labelKey: 'nav.stocks',
    icon: 'inventory_2',
    to: '/stocks',
    permission: 'stocks.view'
  },
  {
    id: 'client-records',
    labelKey: 'nav.clientRecords',
    icon: 'folder_shared',
    to: '/client-records',
    permission: 'clients.view'
  },
  {
    id: 'reports',
    labelKey: 'nav.reports',
    icon: 'description',
    anyPermissions: [
      'reports.vaccination',
      'reports.castration',
      'reports.livestock'
    ],
    children: [
      {
        id: 'reports-vaccination',
        labelKey: 'nav.vaccinationReport',
        icon: 'vaccines',
        to: '/reports/vaccination',
        permission: 'reports.vaccination'
      },
      {
        id: 'reports-castration',
        labelKey: 'nav.castrationReport',
        icon: 'medical_services',
        to: '/reports/castration',
        permission: 'reports.castration'
      },
      {
        id: 'reports-livestock',
        labelKey: 'nav.livestockReport',
        icon: 'pets',
        to: '/reports/livestock',
        permission: 'reports.livestock'
      }
    ]
  },
  {
    id: 'settings',
    labelKey: 'nav.settings',
    icon: 'settings',
    anyPermissions: ['audit.view', 'users.manage'],
    children: [
      {
        id: 'audit-log',
        labelKey: 'nav.auditLog',
        icon: 'receipt_long',
        to: '/settings/audit-log',
        permission: 'audit.view'
      },
      {
        id: 'user-management',
        labelKey: 'nav.userManagement',
        icon: 'manage_accounts',
        to: '/settings/user-management',
        permission: 'users.manage'
      }
    ]
  }
]
