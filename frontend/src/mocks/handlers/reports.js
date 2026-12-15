import { http } from 'msw'
import { getMockDb } from '@/mocks/seed'
import { apiUrl, jsonError, jsonOk } from './helpers'

export const reportsHandlers = [
  http.get(apiUrl('/reports/:type'), ({ params, request }) => {
    const type = params.type
    const db = getMockDb()
    const list = db.reports[type]
    if (!list) return jsonError('Unknown report type.', 404)

    const url = new URL(request.url)
    const q = (url.searchParams.get('q') || '').trim().toLowerCase()
    const barangay = url.searchParams.get('barangay') || ''
    const event = url.searchParams.get('event') || ''
    const staff = url.searchParams.get('staff') || ''
    const from = url.searchParams.get('from') || ''
    const to = url.searchParams.get('to') || ''

    const rows = list.filter(r => {
      if (barangay && r.barangay !== barangay) return false
      if (event && r.event !== event) return false
      if (
        staff &&
        ![r.staff, r.vaccinator, r.technician]
          .filter(Boolean)
          .some(s => s.toLowerCase().includes(staff.toLowerCase()))
      ) {
        return false
      }
      if (from && r.date < from) return false
      if (to && r.date > to) return false
      if (q) {
        const hay = [
          r.client,
          r.barangay,
          r.purok,
          r.event,
          r.lotNo,
          r.drugs,
          r.pet?.name,
          r.pet?.breed,
          r.pet?.species,
          r.remarks
        ]
          .filter(Boolean)
          .join(' ')
          .toLowerCase()
        if (!hay.includes(q)) return false
      }
      return true
    })

    return jsonOk({ data: rows })
  }),

  http.post(apiUrl('/reports/:type'), async ({ params, request }) => {
    const type = params.type
    const db = getMockDb()
    const list = db.reports[type]
    if (!list) return jsonError('Unknown report type.', 404)

    const body = await request.json()
    const created = {
      id: `RPT-${type.slice(0, 3).toUpperCase()}-${Date.now()}`,
      ...body
    }
    list.unshift(created)
    return jsonOk({ data: created }, 201)
  }),

  http.delete(apiUrl('/reports/:type/:id'), ({ params }) => {
    const { type, id } = params
    const db = getMockDb()
    const list = db.reports[type]
    if (!list) return jsonError('Unknown report type.', 404)
    const idx = list.findIndex(r => r.id === id)
    if (idx === -1) return jsonError('Report entry not found.', 404)
    list.splice(idx, 1)
    return jsonOk({ ok: true })
  })
]
