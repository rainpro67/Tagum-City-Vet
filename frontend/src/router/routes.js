const routes = [
  {
    path: '/login',
    name: 'login',
    component: () => import('@/pages/auth/LoginPage.vue'),
    meta: { public: true }
  },
  {
    path: '/unauthorized',
    name: 'unauthorized',
    component: () => import('@/pages/auth/UnauthorizedPage.vue'),
    meta: { requiresAuth: true }
  },
  {
    path: '/',
    component: () => import('@/layouts/MainLayout.vue'),
    meta: { requiresAuth: true, portal: 'super-admin' },
    children: [
      { path: '', redirect: '/dashboard' },
      {
        path: 'dashboard',
        name: 'dashboard',
        component: () => import('@/pages/dashboard/DashboardPage.vue'),
        meta: { permission: 'dashboard.view' }
      },
      {
        path: 'heatmap',
        name: 'heatmap',
        component: () => import('@/pages/heatmap/HeatMapPage.vue'),
        meta: { permission: 'heatmap.view' }
      },
      {
        path: 'incidents',
        name: 'incidents',
        component: () => import('@/pages/incidents/IncidentsPage.vue'),
        meta: { permission: 'incidents.view' }
      },
      {
        path: 'bookings',
        name: 'bookings',
        component: () => import('@/pages/bookings/BookingsPage.vue'),
        meta: { permission: 'bookings.view' }
      },
      {
        path: 'events',
        name: 'events',
        component: () => import('@/pages/events/EventsPage.vue'),
        meta: { permission: 'events.view' }
      },
      {
        path: 'events/verify',
        name: 'events-verify',
        component: () => import('@/pages/events/EventVerifyPage.vue'),
        meta: { permission: 'events.verify' }
      },
      {
        path: 'stocks',
        name: 'stocks',
        component: () => import('@/pages/stocks/StocksPage.vue'),
        meta: { permission: 'stocks.view' }
      },
      {
        path: 'client-records',
        name: 'client-records',
        component: () => import('@/pages/client-records/ClientRecordsPage.vue'),
        meta: { permission: 'clients.view' }
      },
      {
        path: 'reports/vaccination',
        name: 'reports-vaccination',
        component: () => import('@/pages/reports/VaccinationReport.vue'),
        meta: { permission: 'reports.vaccination' }
      },
      {
        path: 'reports/castration',
        name: 'reports-castration',
        component: () => import('@/pages/reports/CastrationReport.vue'),
        meta: { permission: 'reports.castration' }
      },
      {
        path: 'reports/livestock',
        name: 'reports-livestock',
        component: () => import('@/pages/reports/LivestockReport.vue'),
        meta: { permission: 'reports.livestock' }
      },
      {
        path: 'settings/audit-log',
        name: 'settings-audit-log',
        component: () => import('@/pages/settings/AuditLogPage.vue'),
        meta: { permission: 'audit.view' }
      },
      {
        path: 'settings/user-management',
        name: 'settings-user-management',
        component: () => import('@/pages/settings/UserManagementPage.vue'),
        meta: { permission: 'users.manage' }
      }
    ]
  },
  { path: '/:catchAll(.*)*', component: () => import('@/pages/[...path].vue') }
]

export default routes
