import api from '@/services/api'

/**
 * Single audit logging seam (`logAction`).
 * Currently records actions into the Audit Log API (answered by MSW in mock mode).
 *
 * TODO(backend): Replace client-triggered audit calls with server-side middleware /
 * domain event listeners in Laravel so audit entries are tamper-proof.
 *
 * @param {string} area - Menu area (Dashboard, Heat Map, Incidents, Bookings, Events, Stocks, Client Records, Reports, Settings)
 * @param {string} action - Short action verb phrase (e.g. 'Restocked item', 'Approved booking')
 * @param {string} target - Record identifier or label (e.g. 'BK-2026-0001')
 * @param {string} [detail=''] - Human-readable details
 * @returns {Promise<void>}
 */
export async function logAction(area, action, target, detail = '') {
  try {
    await api.post('/audit-logs', {
      area,
      action,
      target,
      detail
    })
  } catch {
    // Audit logging must not block primary UI flow if offline or mocked
  }
}
