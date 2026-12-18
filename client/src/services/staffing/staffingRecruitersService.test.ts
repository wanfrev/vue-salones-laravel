import { describe, expect, it } from 'vitest'
import { defaultSundayWeekStart, formatRateShort } from './staffingRecruitersService'

describe('staffingRecruitersService helpers', () => {
  it('anchors any date to its Sunday week start (YYYY-MM-DD)', () => {
    // Friday Dec 18, 2026 -> Sunday Dec 13, 2026
    expect(defaultSundayWeekStart(new Date(2026, 11, 18))).toBe('2026-12-13')
    // Sunday Dec 13, 2026 -> stays Sunday Dec 13, 2026
    expect(defaultSundayWeekStart(new Date(2026, 11, 13))).toBe('2026-12-13')
    // Saturday Dec 19, 2026 -> Sunday Dec 13, 2026
    expect(defaultSundayWeekStart(new Date(2026, 11, 19))).toBe('2026-12-13')
  })

  it('formats flat_per_hour and percentage rates cleanly', () => {
    expect(formatRateShort('flat_per_hour', 1.5, null)).toBe('$1.50/h')
    expect(formatRateShort('percentage', 5, 'gross', (b) => b.toUpperCase())).toBe('5% GROSS')
    expect(formatRateShort('percentage', 3.25, 'invoice', () => 'Facturado')).toBe('3.25% Facturado')
    expect(formatRateShort(null, null, null)).toBe('')
  })
})
