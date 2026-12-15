const routes = [
  {
    path: '/login',
    name: 'login',
    component: () => import('@/pages/LoginPage.vue'),
    meta: { guestOnly: true },
  },
  {
    path: '/',
    component: () => import('@/layouts/MainLayout.vue'),
    meta: { requiresAuth: true },
    children: [
      { path: '', redirect: '/dashboard' },
      { path: 'dashboard', name: 'dashboard', component: () => import('../pages/DashboardPage.vue') },
      { path: 'heat-map', name: 'heat-map', component: () => import('@/pages/HeatMapPage.vue') },
      { path: 'incidents', alias: 'reported-incidents', name: 'incidents', component: () => import('@/pages/IncidentsPage.vue') },
      { path: 'bookings', name: 'bookings', component: () => import('@/pages/BookingsPage.vue') },
      { path: 'events', name: 'events', component: () => import('@/pages/EventsPage.vue') },
      { path: 'stocks', name: 'stocks', component: () => import('@/pages/StocksPage.vue') },
      { path: 'clients', alias: 'client-records', name: 'clients', component: () => import('@/pages/ClientsPage.vue') },
      { path: 'reports', name: 'reports', component: () => import('@/pages/ReportsPage.vue') },
      { path: 'users', alias: 'user-management', name: 'users', component: () => import('@/pages/UsersPage.vue') },
      { path: 'audit-log', name: 'audit-log', component: () => import('@/pages/AuditLogPage.vue') },
    ],
  },
  {
    path: '/:catchAll(.*)*',
    redirect: '/dashboard',
  },
]

export default routes
