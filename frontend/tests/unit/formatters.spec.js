import { describe, expect, it } from 'vitest'
import { formatDate, formatHourRange, maskEmail } from '@/utils/formatters'

describe('formatters', () => {
  it('formats appointment hours cleanly with break-friendly AM/PM', () => {
    expect(formatHourRange(8)).toBe('8:00–9:00 AM')
    expect(formatHourRange(13)).toBe('1:00–2:00 PM')
  })

  it('masks email addresses for OTP prompt', () => {
    const masked = maskEmail('admin@tagumvet.gov.ph')
    expect(masked).toContain('@tagumvet.gov.ph')
    expect(masked.startsWith('ad')).toBe(true)
    expect(masked).toContain('•')
  })

  it('formats ISO date strings cleanly', () => {
    expect(formatDate('2026-12-10')).toContain('2026')
  })
})
