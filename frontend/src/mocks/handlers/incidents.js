import { http } from 'msw'
import { TAGUM_BARANGAYS } from '@/config/constants'
import { getMockDb } from '@/mocks/seed'
import { apiUrl, jsonError, jsonOk } from './helpers'

export const incidentsHandlers = [
  http.get(apiUrl('/incidents'), ({ request }) => {
    const url = new URL(request.url)
    const status = url.searchParams.get('status') || ''
    const type = url.searchParams.get('type') || ''
    const animal = url.searchParams.get('animal') || ''
    const barangay = url.searchParams.get('barangay') || ''
    const from = url.searchParams.get('from') || ''
    const to = url.searchParams.get('to') || ''
    const q = (url.searchParams.get('q') || '').trim().toLowerCase()

    const db = getMockDb()
    const rows = db.incidents.filter(item => {
      if (status && item.status !== status) return false
      if (type && item.type !== type) return false
      if (animal && item.animal !== animal) return false
      if (barangay && item.barangay !== barangay) return false
      if (from && item.date < from) return false
      if (to && item.date > to) return false
      if (q) {
        const hay = [
          item.no,
          item.name,
          item.contact,
          item.barangay,
          item.purok,
          item.landmark,
          item.animal,
          item.details,
          item.spec
        ]
          .join(' ')
          .toLowerCase()
        if (!hay.includes(q)) return false
      }
      return true
    })

    return jsonOk({
      data: rows,
      bans: db.bannedReporters
    })
  }),

  http.post(apiUrl('/incidents'), async ({ request }) => {
    const body = await request.json()
    if (!body?.barangay || !body?.details) {
      return jsonError('Barangay and incident details are required.', 422)
    }
    const db = getMockDb()
    const brgy =
      TAGUM_BARANGAYS.find(b => b.name === body.barangay) || TAGUM_BARANGAYS[0]
    const nextNum = 161 + db.incidents.length
    const no = `INC-2026-0${nextNum}`
    const created = {
      id: no,
      no,
      date: body.date || '2026-12-10',
      ack: '',
      closed: '',
      st: 0,
      status: 'new',
      type: body.type || 'stray',
      typeIndex: Number(body.typeIndex ?? 0),
      spec: body.spec || '',
      animal: body.animal || 'Dog',
      name: body.name || 'Anonymous',
      contact: body.contact || '',
      barangay: brgy.name,
      purok: body.purok || '',
      landmark: body.landmark || '',
      details: String(body.details).trim(),
      flag: '',
      off: false,
      clientId: body.clientId || '',
      lat: Number(body.lat || brgy.lat),
      lng: Number(body.lng || brgy.lng),
      photos: []
    }
    db.incidents.unshift(created)
    return jsonOk({ data: created }, 201)
  }),

  http.patch(apiUrl('/incidents/:id'), async ({ params, request }) => {
    const db = getMockDb()
    const item = db.incidents.find(i => i.id === params.id)
    if (!item) return jsonError('Incident not found.', 404)

    const body = await request.json()
    if (body?.status !== undefined) {
      item.status = body.status
      item.st =
        body.status === 'resolved' ? 2 : body.status === 'acknowledged' ? 1 : 0
      const today = '2026-12-10'
      if (item.st === 1 && !item.ack) item.ack = today
      if (item.st === 2) {
        if (!item.ack) item.ack = today
        item.closed = today
      }
      if (item.st === 0) {
        item.ack = ''
        item.closed = ''
      }
    }
    if (body?.flag !== undefined) {
      item.flag = body.flag
      if (body.flag === 'dup') {
        item.off = true
        item.status = 'resolved'
        item.st = 2
        item.closed = item.closed || '2026-12-10'
      }
    }
    if (body?.off !== undefined) item.off = Boolean(body.off)

    return jsonOk({ data: item })
  }),

  http.delete(apiUrl('/incidents/:id'), ({ params }) => {
    const db = getMockDb()
    const idx = db.incidents.findIndex(i => i.id === params.id)
    if (idx === -1) return jsonError('Incident not found.', 404)
    db.incidents.splice(idx, 1)
    return jsonOk({ ok: true })
  }),

  http.get(apiUrl('/incidents/bans'), () => {
    const db = getMockDb()
    return jsonOk({ data: db.bannedReporters })
  }),

  http.post(apiUrl('/incidents/bans'), async ({ request }) => {
    const body = await request.json()
    if (!body?.contact || !body?.why) {
      return jsonError('Reporter contact and reason are required.', 422)
    }
    const db = getMockDb()
    const existingIdx = db.bannedReporters.findIndex(
      b => b.contact === body.contact
    )
    const entry = {
      contact: body.contact,
      name: body.name || 'Reporter',
      why: body.why,
      note: body.note || '',
      until: body.until || null,
      bannedAt: '2026-12-10'
    }
    if (existingIdx >= 0) db.bannedReporters[existingIdx] = entry
    else db.bannedReporters.unshift(entry)
    return jsonOk({ data: entry }, 201)
  }),

  http.delete(apiUrl('/incidents/bans/:contact'), ({ params }) => {
    const db = getMockDb()
    const contact = decodeURIComponent(params.contact)
    const idx = db.bannedReporters.findIndex(b => b.contact === contact)
    if (idx === -1) return jsonError('Ban record not found.', 404)
    db.bannedReporters.splice(idx, 1)
    return jsonOk({ ok: true })
  })
]
