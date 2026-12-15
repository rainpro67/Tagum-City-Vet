import { describe, expect, it } from 'vitest'
import { BARANGAY_NAMES } from '@/config/constants'
import { createMockDb } from '@/mocks/seed'

describe('Tagum City seed integrity', () => {
  it('contains all 23 official Tagum City barangays', () => {
    expect(BARANGAY_NAMES).toHaveLength(23)
    expect(BARANGAY_NAMES).toContain('Apokon')
    expect(BARANGAY_NAMES).toContain('Visayan Village')
    expect(BARANGAY_NAMES).toContain('Magugpo Poblacion')
  })

  it('normalizes clients and events to Tagum City and strict event lifecycle', () => {
    const db = createMockDb()
    expect(db.clients.length).toBeGreaterThanOrEqual(40)
    db.clients.forEach(c => {
      expect(BARANGAY_NAMES).toContain(c.barangay)
    })

    const validStatuses = new Set(['Pending', 'Published', 'Completed'])
    db.events.forEach(ev => {
      expect(validStatuses.has(ev.status)).toBe(true)
      expect(BARANGAY_NAMES).toContain(ev.barangay)
    })
  })
})
