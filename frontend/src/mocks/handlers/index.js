import { authHandlers } from './auth'
import { auditHandlers } from './audit'
import { usersHandlers } from './users'
import { notificationsHandlers } from './notifications'
import { dashboardHandlers } from './dashboard'
import { stocksHandlers } from './stocks'
import { bookingsHandlers } from './bookings'
import { eventsHandlers } from './events'
import { clientsHandlers } from './clients'
import { incidentsHandlers } from './incidents'
import { reportsHandlers } from './reports'

export const handlers = [
  ...authHandlers,
  ...auditHandlers,
  ...usersHandlers,
  ...notificationsHandlers,
  ...dashboardHandlers,
  ...stocksHandlers,
  ...bookingsHandlers,
  ...eventsHandlers,
  ...clientsHandlers,
  ...incidentsHandlers,
  ...reportsHandlers
]
