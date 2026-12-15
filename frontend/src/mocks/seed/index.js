import { createClientsSeed, createDocumentsSeed } from './clientsSeed'
import { createStocksSeed, createStockLogsSeed } from './stocksSeed'
import { createBookingsSeed, createScheduleSeed } from './bookingsSeed'
import { createEventsSeed } from './eventsSeed'
import { createIncidentsSeed, createBannedReportersSeed } from './incidentsSeed'
import { createUsersSeed } from './usersSeed'
import { createAuditSeed } from './auditSeed'
import { createReportsSeed } from './reportsSeed'

let db = null

export function createMockDb() {
  return {
    clients: createClientsSeed(),
    documents: createDocumentsSeed(),
    stocks: createStocksSeed(),
    stockLogs: createStockLogsSeed(),
    bookings: createBookingsSeed(),
    schedule: createScheduleSeed(),
    events: createEventsSeed(),
    incidents: createIncidentsSeed(),
    bannedReporters: createBannedReportersSeed(),
    users: createUsersSeed(),
    auditLogs: createAuditSeed(),
    reports: createReportsSeed(),
    pendingOtps: new Map()
  }
}

export function getMockDb() {
  if (!db) {
    db = createMockDb()
  }
  return db
}

export function resetMockDb() {
  db = createMockDb()
  return db
}

/**
 * Append an immutable audit entry to the mock database.
 */
export function appendAudit(area, action, target, detail, actor) {
  const database = getMockDb()
  const nextNum = 1013 + database.auditLogs.length
  const entry = {
    id: `AUD-${nextNum}`,
    at: new Date().toISOString(),
    user: actor?.name || 'System User',
    role: actor?.roleLabel || 'Head admin',
    area,
    action,
    target,
    detail: detail || ''
  }
  database.auditLogs.unshift(entry)
  return entry
}
