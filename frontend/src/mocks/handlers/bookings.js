import { http } from 'msw'
import { getMockDb } from '@/mocks/seed'
import { apiUrl, jsonError, jsonOk } from './helpers'

function reportTypeFor(service) {
  const normalized = String(service || '')
    .trim()
    .toLowerCase()
  if (normalized === 'vaccination') return 'vaccination'
  if (normalized === 'castration') return 'castration'
  if (normalized === 'deworming' || normalized === 'livestock health')
    return 'livestock'
  return ''
}

function medicineLotRequirement(service) {
  const normalized = String(service || '')
    .trim()
    .toLowerCase()
  if (['vaccination', 'deworming', 'castration'].includes(normalized))
    return 'required'
  if (['check-up', 'livestock health'].includes(normalized))
    return 'conditional'
  return 'none'
}

function recordAnimalCompletion(db, booking, animal) {
  const service = String(booking.service || '').toLowerCase()
  const recordList =
    service === 'vaccination'
      ? 'vaccines'
      : service === 'deworming'
        ? 'dewormings'
        : service === 'castration'
          ? 'castrations'
          : ''
  animal.completedAt ||= new Date().toISOString()
  animal.completedBy ||= 'Veterinary Office'
  if (recordList) {
    animal[recordList] = [
      ...(animal[recordList] || []),
      {
        id: `${booking.id}:${animal.id}`,
        name:
          service === 'vaccination' ? 'Anti-rabies vaccine' : booking.service,
        dateGiven: booking.date,
        nextDue: null,
        batchNo: booking.lotNo || '',
        givenBy: animal.completedBy
      }
    ]
  }

  const type = reportTypeFor(booking.service)
  if (!type) return
  const list = db.reports[type]
  if (
    list.some(
      row =>
        row.sourceBookingId === booking.id && row.sourceAnimalId === animal.id
    )
  ) {
    return
  }

  const client = db.clients.find(item => item.id === booking.clientId)
  const pet = {
    name: animal.name || animal.species || 'Animal',
    species: animal.species || '',
    breed: animal.breed || '',
    sex: animal.sex || '',
    age: animal.age || ''
  }
  list.unshift({
    id: `RPT-${type.slice(0, 3).toUpperCase()}-${booking.id}-${animal.id}`,
    sourceBookingId: booking.id,
    sourceAnimalId: animal.id,
    date: booking.date,
    clientId: booking.clientId,
    client: booking.clientName,
    sex: client?.gender || '',
    contact: booking.contact || '',
    purok: '',
    barangay: client?.barangay || '',
    pet,
    event: booking.service,
    source: 'Client booking',
    lotNo: booking.lotNo || '',
    expiryDate: '',
    vaccinator: animal.completedBy,
    technician: '',
    reason: '',
    staff: animal.completedBy,
    remarks: booking.service,
    drugs: booking.service,
    counts:
      type === 'livestock'
        ? { [pet.species || 'Other']: Number(animal.headCount || 1) }
        : {}
  })
}

export const bookingsHandlers = [
  http.get(apiUrl('/bookings'), ({ request }) => {
    const url = new URL(request.url)
    const status = url.searchParams.get('status') || ''
    const where = url.searchParams.get('where') || ''
    const service = url.searchParams.get('service') || ''
    const from = url.searchParams.get('from') || ''
    const to = url.searchParams.get('to') || ''
    const q = (url.searchParams.get('q') || '').trim().toLowerCase()

    const db = getMockDb()
    const rows = db.bookings.filter(b => {
      if (status && b.status !== status) return false
      if (where && b.where !== where) return false
      if (service && b.service !== service) return false
      if (from && b.date < from) return false
      if (to && b.date > to) return false
      if (q) {
        const hay = [
          b.id,
          b.clientName,
          b.clientId,
          b.location,
          b.service,
          b.address,
          ...(b.animals || []).map(a => `${a.name} ${a.species} ${a.breed}`)
        ]
          .join(' ')
          .toLowerCase()
        if (!hay.includes(q)) return false
      }
      return true
    })

    return jsonOk({ data: rows })
  }),

  http.post(apiUrl('/bookings'), async ({ request }) => {
    const body = await request.json()
    if (!body?.clientName || !body?.date || !body?.service) {
      return jsonError('Client, date, and service are required.', 422)
    }
    const db = getMockDb()
    const booking = {
      id: `BK-2026-${String(db.bookings.length + 1).padStart(4, '0')}`,
      clientId: body.clientId || 'CL-2026-0001',
      clientName: String(body.clientName).trim(),
      where: body.where || 'Clinic',
      location: body.location || 'City Vet Office · Main Clinic',
      service: body.service,
      date: body.date,
      hour: Number(body.hour || 9),
      status: body.status || 'Pending',
      contact: body.contact || '',
      address: body.address || 'Tagum City',
      reason: '',
      cancelledBy: '',
      notes: body.notes || '',
      animals: Array.isArray(body.animals) ? body.animals : []
    }
    db.bookings.unshift(booking)
    return jsonOk({ data: booking }, 201)
  }),

  http.patch(apiUrl('/bookings/:id'), async ({ params, request }) => {
    const db = getMockDb()
    const booking = db.bookings.find(b => b.id === params.id)
    if (!booking) return jsonError('Booking not found.', 404)

    const body = await request.json()
    if (body?.status === 'Pending' && booking.status !== 'Pending') {
      return jsonError(
        'A booking cannot be returned to pending after review.',
        422
      )
    }
    if (
      body?.status === 'Approved' &&
      booking.status === 'Pending' &&
      medicineLotRequirement(booking.service) === 'conditional' &&
      typeof body.medicineUsed !== 'boolean'
    ) {
      return jsonError(
        'Choose whether medicine will be used to approve this booking.',
        422
      )
    }
    if (
      body?.status === 'Approved' &&
      booking.status === 'Pending' &&
      medicineLotRequirement(booking.service) === 'conditional' &&
      body.medicineUsed === false &&
      body.lotNo
    ) {
      return jsonError(
        'A lot number cannot be saved when no medicine is used.',
        422
      )
    }
    if (
      body?.status === 'Approved' &&
      booking.status === 'Pending' &&
      (medicineLotRequirement(booking.service) === 'required' ||
        (medicineLotRequirement(booking.service) === 'conditional' &&
          body.medicineUsed === true)) &&
      !(body.lotNo || booking.lotNo)
    ) {
      return jsonError(
        'A medicine lot number is required to approve this booking.',
        422
      )
    }
    if (body?.status === 'Completed' && booking.status !== 'Approved') {
      return jsonError('Only approved bookings can be completed.', 422)
    }
    if (body?.status === 'Completed' && body.animals !== undefined) {
      return jsonError(
        'Complete the booking without submitting animal changes.',
        422
      )
    }
    const previousAnimals = new Map(
      (booking.animals || []).map(animal => [animal.id, animal])
    )
    if (body?.animals !== undefined) {
      if (['Rejected', 'Cancelled', 'Completed'].includes(booking.status)) {
        return jsonError(
          'Animals cannot be changed after a booking is closed.',
          422
        )
      }
      if (booking.status !== 'Approved') {
        return jsonError(
          'Animals can only be reviewed after the booking is approved.',
          422
        )
      }
      const currentAnimals = new Map(
        (booking.animals || []).map(animal => [animal.id, animal])
      )
      const nextAnimals = []
      for (const incoming of body.animals) {
        const current = currentAnimals.get(incoming.id)
        if (!current)
          return jsonError('Animal is not included in this booking.', 422)
        const currentStatus = String(current.status || 'pending').toLowerCase()
        const nextStatus = String(
          incoming.status || currentStatus
        ).toLowerCase()
        const valid =
          currentStatus === nextStatus ||
          (currentStatus === 'pending' &&
            ['approved', 'rejected'].includes(nextStatus)) ||
          (currentStatus === 'approved' && nextStatus === 'completed')
        if (!valid) return jsonError('Invalid animal status transition.', 422)
        if (
          nextStatus === 'completed' &&
          booking.status !== 'Approved' &&
          currentStatus !== 'completed'
        ) {
          return jsonError(
            'Animals can only be completed after the booking is approved.',
            422
          )
        }
        if (
          nextStatus === 'approved' &&
          currentStatus === 'pending' &&
          medicineLotRequirement(booking.service) === 'required' &&
          !(body.lotNo || booking.lotNo)
        ) {
          return jsonError(
            'A medicine lot number is required to approve this animal.',
            422
          )
        }
        nextAnimals.push({ ...current, ...incoming })
      }
      for (const current of booking.animals || []) {
        if (!nextAnimals.some(animal => animal.id === current.id)) {
          nextAnimals.push(current)
        }
      }
      booking.animals = nextAnimals
    }

    if (body?.status === 'Completed') {
      if (
        (booking.animals || []).some(
          animal =>
            String(animal.status || 'pending').toLowerCase() === 'pending'
        )
      ) {
        return jsonError(
          'Review every animal before completing the booking.',
          422
        )
      }
      const eligible = (booking.animals || []).filter(
        animal =>
          String(animal.status || 'pending').toLowerCase() === 'approved'
      )
      if (!eligible.length) {
        return jsonError('There are no approved animals to complete.', 422)
      }
      for (const animal of eligible) {
        if (String(animal.status || 'pending').toLowerCase() === 'approved') {
          animal.status = 'Completed'
          recordAnimalCompletion(db, booking, animal)
        }
      }
    } else if (body?.animals !== undefined) {
      for (const animal of booking.animals || []) {
        const wasCompleted =
          String(previousAnimals.get(animal.id)?.status || '').toLowerCase() ===
          'completed'
        if (
          String(animal.status || '').toLowerCase() === 'completed' &&
          !wasCompleted
        ) {
          recordAnimalCompletion(db, booking, animal)
        }
      }
    }

    if (body?.reason !== undefined) booking.reason = body.reason
    if (body?.cancelledBy !== undefined) booking.cancelledBy = body.cancelledBy
    if (body?.notes !== undefined) booking.notes = body.notes
    if (body?.lotNo !== undefined) booking.lotNo = body.lotNo
    if (
      body?.status === 'Approved' &&
      medicineLotRequirement(booking.service) === 'conditional' &&
      body.medicineUsed === false
    ) {
      booking.lotNo = ''
    }

    if (
      booking.status === 'Approved' &&
      booking.animals.length > 0 &&
      booking.animals
        .filter(
          animal =>
            String(animal.status || 'pending').toLowerCase() !== 'rejected'
        )
        .every(
          animal => String(animal.status || '').toLowerCase() === 'completed'
        )
    ) {
      booking.status = 'Completed'
    }
    if (body?.status && body.status !== 'Completed') {
      booking.status = body.status
    }

    return jsonOk({ data: booking })
  }),

  http.get(apiUrl('/bookings/schedule'), () => {
    const db = getMockDb()
    return jsonOk({ data: db.schedule })
  }),

  http.put(apiUrl('/bookings/schedule'), async ({ request }) => {
    const body = await request.json()
    const db = getMockDb()
    if (body?.date && Array.isArray(body?.hours)) {
      db.schedule[body.date] = [...body.hours]
    } else if (body?.schedule && typeof body.schedule === 'object') {
      db.schedule = { ...body.schedule }
    }
    return jsonOk({ data: db.schedule })
  })
]
