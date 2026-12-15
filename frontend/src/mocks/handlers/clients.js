import { http } from 'msw'
import { getMockDb } from '@/mocks/seed'
import { apiUrl, jsonError, jsonOk } from './helpers'

export const clientsHandlers = [
  http.get(apiUrl('/clients'), ({ request }) => {
    const url = new URL(request.url)
    const q = (url.searchParams.get('q') || '').trim().toLowerCase()
    const barangay = url.searchParams.get('barangay') || ''
    const status = url.searchParams.get('status') || ''

    const db = getMockDb()
    const rows = db.clients.filter(c => {
      if (barangay && c.barangay !== barangay) return false
      if (status === 'active' && !c.active) return false
      if (status === 'inactive' && c.active) return false
      if (q) {
        const hay = [
          c.id,
          c.name,
          c.contact,
          c.barangay,
          c.address,
          ...c.pets.map(p => `${p.id} ${p.name} ${p.breed}`),
          ...c.livestock.map(l => `${l.id} ${l.species}`)
        ]
          .join(' ')
          .toLowerCase()
        if (!hay.includes(q)) return false
      }
      return true
    })

    return jsonOk({
      data: rows,
      pendingDocsCount: db.documents.filter(d => d.status === 'Pending').length
    })
  }),

  http.get(apiUrl('/clients/documents'), ({ request }) => {
    const url = new URL(request.url)
    const status = url.searchParams.get('status') || ''
    const db = getMockDb()
    const rows = db.documents.filter(d => !status || d.status === status)
    return jsonOk({ data: rows })
  }),

  http.patch(
    apiUrl('/clients/documents/:docId'),
    async ({ params, request }) => {
      const db = getMockDb()
      const doc = db.documents.find(d => d.id === params.docId)
      if (!doc) return jsonError('Document not found.', 404)
      const body = await request.json()
      if (body?.status) doc.status = body.status
      if (body?.reason !== undefined) doc.reason = body.reason
      return jsonOk({ data: doc })
    }
  ),

  http.get(apiUrl('/clients/lookup/:id'), ({ params }) => {
    const db = getMockDb()
    const needle = String(params.id || '')
      .trim()
      .toLowerCase()
    const client = db.clients.find(
      c =>
        c.id.toLowerCase() === needle ||
        c.pets.some(p => p.id.toLowerCase() === needle) ||
        c.livestock.some(l => l.id.toLowerCase() === needle)
    )
    if (!client) return jsonError('No matching Tagum Vet client ID found.', 404)
    return jsonOk({ data: client })
  }),

  http.post(apiUrl('/clients'), async ({ request }) => {
    const body = await request.json()
    if (!body?.name || !body?.barangay) {
      return jsonError('Client name and barangay are required.', 422)
    }
    const db = getMockDb()
    const created = {
      id: `CL-2026-${String(db.clients.length + 1).padStart(4, '0')}`,
      name: String(body.name).trim(),
      gender: body.gender || 'M',
      contact: body.contact || '',
      barangay: body.barangay,
      address: body.address || `${body.barangay}, Tagum City, Davao del Norte`,
      dob: body.dob || '1990-01-01',
      active: body.active !== false,
      registeredAt: '2026-12-10',
      pets: [],
      livestock: []
    }
    db.clients.unshift(created)
    return jsonOk({ data: created }, 201)
  }),

  http.patch(apiUrl('/clients/:id'), async ({ params, request }) => {
    const db = getMockDb()
    const client = db.clients.find(c => c.id === params.id)
    if (!client) return jsonError('Client not found.', 404)
    const body = await request.json()
    ;[
      'name',
      'gender',
      'contact',
      'barangay',
      'address',
      'dob',
      'active'
    ].forEach(k => {
      if (body?.[k] !== undefined) client[k] = body[k]
    })
    return jsonOk({ data: client })
  }),

  http.post(apiUrl('/clients/:id/animals'), async ({ params, request }) => {
    const db = getMockDb()
    const client = db.clients.find(c => c.id === params.id)
    if (!client) return jsonError('Client not found.', 404)
    const body = await request.json()
    const category = body?.category === 'livestock' ? 'livestock' : 'pet'
    const num = Math.floor(1000 + Math.random() * 8999)
    if (category === 'livestock') {
      const item = {
        id: `LV-2026-${num}`,
        tag: body.tag || `LV-${num}`,
        category: 'livestock',
        species: body.species || 'Swine',
        breed: body.breed || 'Native',
        sex: body.sex || 'Male',
        color: body.color || 'Mixed',
        dob: body.dob || '2025-01-01',
        headCount: Number(body.headCount || 1),
        status: 'Up to date',
        vaccines: [],
        dewormings: []
      }
      client.livestock.push(item)
      return jsonOk({ data: client }, 201)
    }

    const pet = {
      id: `TCV-2026-${String(Date.now()).slice(-4)}`,
      name: body.name || 'Unnamed Pet',
      category: 'pet',
      species: body.species || 'Dog',
      breed: body.breed || 'Aspin',
      sex: body.sex || 'Male',
      color: body.color || 'Brown',
      dob: body.dob || '2024-06-01',
      status: 'Due soon',
      castrated: Boolean(body.castrated),
      vaccines: [],
      dewormings: [],
      castrations: []
    }
    client.pets.push(pet)
    return jsonOk({ data: client }, 201)
  }),

  http.post(apiUrl('/clients/:id/services'), async ({ params, request }) => {
    const db = getMockDb()
    const client = db.clients.find(c => c.id === params.id)
    if (!client) return jsonError('Client not found.', 404)
    const body = await request.json()
    const animal =
      client.pets.find(p => p.id === body?.animalId) ||
      client.livestock.find(l => l.id === body?.animalId)
    if (!animal) return jsonError('Animal record not found.', 404)

    const record = {
      id: `SVC-${Date.now()}`,
      name: body.serviceName || 'Anti-rabies vaccine',
      dateGiven: body.dateGiven || '2026-12-10',
      nextDue: body.nextDue || '2027-12-10',
      batchNo: body.batchNo || 'RB-2026-0801',
      givenBy: body.givenBy || 'Dr. Assel Rhaine Doydora',
      status: 'Up to date'
    }

    if (body.kind === 'deworming') {
      animal.dewormings = animal.dewormings || []
      animal.dewormings.unshift(record)
    } else if (body.kind === 'castration') {
      animal.castrations = animal.castrations || []
      animal.castrations.unshift(record)
      animal.castrated = true
    } else {
      animal.vaccines = animal.vaccines || []
      animal.vaccines.unshift(record)
      animal.status = 'Up to date'
    }

    return jsonOk({ data: client }, 201)
  })
]
