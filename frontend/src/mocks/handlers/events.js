import { http } from 'msw'
import { getMockDb } from '@/mocks/seed'
import { apiUrl, jsonError, jsonOk } from './helpers'

const EVENT_TYPES = ['Vaccination', 'Deworming', 'Castration']
const MEDICINES = {
  Vaccination: ['Anti-rabies vaccine', 'Distemper vaccine'],
  Deworming: ['Dewormer', 'Ivermectin'],
  Castration: ['Anesthesia', 'Ketamine', 'Tiletamine-zolazepam', 'Lidocaine']
}
const LOT_TYPES = {
  Vaccination: 'Vaccine',
  Deworming: 'Deworming',
  Castration: 'Anesthesia'
}

function todayString() {
  const date = new Date()
  date.setMinutes(date.getMinutes() - date.getTimezoneOffset())
  return date.toISOString().slice(0, 10)
}

function registrationCount(event) {
  return (event.registrations || []).filter(
    registration => !['Rejected', 'Cancelled'].includes(registration.status)
  ).length
}

function refreshEvent(event) {
  const registrations = event.registrations || []
  for (const registration of registrations) {
    for (const animal of registration.animals || []) {
      animal.healthStatus ||= 'Alive'
      animal.vaccines ||= []
      animal.dewormings ||= []
      animal.castrations ||= []
    }
  }
  event.registrationCount = registrationCount(event)
  event.pendingCount = registrations.filter(
    registration => registration.status === 'Pending'
  ).length
  event.isFull = event.registrationCount >= Number(event.maxRegistrants || 0)
  event.servedCount = registrations.reduce(
    (total, registration) =>
      total +
      (registration.animals || []).filter(
        animal => animal.status === 'Completed'
      ).length,
    0
  )
  return event
}

function validateEvent(body, current = null) {
  const event = { ...(current || {}), ...(body || {}) }
  const required = [
    ['name', 'event name'],
    ['date', 'date'],
    ['location', 'location'],
    ['startTime', 'start time'],
    ['endTime', 'end time'],
    ['maxRegistrants', 'max registrants'],
    ['veterinarian', 'veterinarian'],
    ['medicine', 'medicine'],
    ['lotNo', 'medicine lot number']
  ]
  const missing = required
    .filter(([key]) => !String(event[key] ?? '').trim())
    .map(([, label]) => label)

  if (!event.type) missing.push('event type')
  if (missing.length) {
    return {
      error: `Please fill in: ${missing.join(', ')}.`,
      status: 422
    }
  }
  if (!EVENT_TYPES.includes(event.type)) {
    return { error: 'Choose a valid event type.', status: 422 }
  }
  if (!MEDICINES[event.type].includes(event.medicine)) {
    return {
      error: 'Choose a medicine that matches the event type.',
      status: 422
    }
  }
  if (event.date < todayString()) {
    return {
      error: 'The date is already past. Pick today or later.',
      status: 422
    }
  }
  if (event.endTime <= event.startTime) {
    return {
      error: 'End time must be later than start time.',
      status: 422
    }
  }

  const capacity = Number(event.maxRegistrants)
  if (!Number.isInteger(capacity) || capacity < 1) {
    return {
      error: 'Max registrants must be a whole number, 1 or more.',
      status: 422
    }
  }

  return {
    event: {
      ...event,
      name: String(event.name).trim(),
      location: String(event.location).trim(),
      veterinarian: String(event.veterinarian).trim(),
      lotNo: String(event.lotNo).trim(),
      maxRegistrants: capacity,
      program:
        event.type === 'Deworming'
          ? 'livestock'
          : event.type === 'Castration'
            ? 'castration'
            : 'vaccination',
      lotType: LOT_TYPES[event.type]
    }
  }
}

function completeAnimal(event, registration, animal) {
  animal.status = 'Completed'
  animal.reason = ''
  const historyKey = {
    Vaccination: 'vaccines',
    Deworming: 'dewormings',
    Castration: 'castrations'
  }[event.type]
  animal[historyKey] ||= []

  if (!animal[historyKey].some(record => record.eventId === event.id)) {
    animal[historyKey].unshift({
      id: `${event.id}-${animal.id}`,
      eventId: event.id,
      name: event.medicine,
      dateGiven: event.date,
      nextDue: null,
      batchNo: event.lotNo,
      givenBy: event.veterinarian
    })
  }
  const reportType = {
    Vaccination: 'vaccination',
    Deworming: 'livestock',
    Castration: 'castration'
  }[event.type]
  const database = getMockDb()
  const reports = database.reports[reportType]
  const reportId = `RPT-EV-${event.id}-${animal.id}`
  const client = database.clients.find(
    item => item.id === registration.clientId
  )
  const addressParts = String(registration.address || '')
    .split(',')
    .map(part => part.trim())
  const reportExists = reports?.some(
    report =>
      report.id === reportId ||
      (report.clientId === registration.clientId &&
        report.date === event.date &&
        report.event === event.name &&
        report.pet?.name === animal.name)
  )
  if (reports && !reportExists) {
    const report = {
      id: reportId,
      sourceEventId: event.id,
      sourceAnimalId: animal.id,
      date: event.date,
      clientId: registration.clientId,
      client: registration.clientName,
      contact: registration.contact || '',
      purok: registration.purok || addressParts[0] || '',
      barangay:
        registration.barangay || client?.barangay || addressParts[1] || '',
      pet: {
        name: animal.name,
        species: animal.species,
        breed: animal.breed,
        sex: animal.sex,
        age: animal.dob || ''
      },
      event: event.name,
      source: 'Field event',
      lotNo: event.lotNo,
      expiryDate: '',
      vaccinator: event.veterinarian,
      technician: '',
      reason: '',
      staff: event.veterinarian,
      remarks: event.medicine,
      drugs: event.medicine,
      counts:
        reportType === 'livestock'
          ? { [animal.species || 'Other']: Number(animal.headCount || 1) }
          : []
    }
    reports.unshift(report)
  }
  registration.completedAt ||= new Date().toISOString()
}

function findAnimal(registration, id) {
  return (registration.animals || []).find(animal => animal.id === id)
}

export const eventsHandlers = [
  http.get(apiUrl('/events/registrations/lookup/:identifier'), ({ params }) => {
    const identifier = decodeURIComponent(String(params.identifier || ''))
      .trim()
      .toUpperCase()
    const db = getMockDb()
    const data = db.events.flatMap(event =>
      (event.registrations || [])
        .filter(
          registration =>
            registration.clientId?.toUpperCase() === identifier ||
            (registration.animals || []).some(
              animal => animal.id?.toUpperCase() === identifier
            )
        )
        .map(registration => ({
          ...registration,
          event: {
            id: event.id,
            name: event.name,
            type: event.type,
            date: event.date,
            startTime: event.startTime,
            endTime: event.endTime,
            location: event.location,
            status: event.status
          }
        }))
    )
    return jsonOk({ data })
  }),

  http.get(apiUrl('/events'), ({ request }) => {
    const url = new URL(request.url)
    const status = url.searchParams.get('status') || ''
    const type = url.searchParams.get('type') || ''
    const q = (url.searchParams.get('q') || '').trim().toLowerCase()

    const db = getMockDb()
    const rows = db.events.filter(event => {
      if (status && event.status !== status) return false
      if (type && event.type !== type) return false
      if (q) {
        const hay = [
          event.id,
          event.name,
          event.type,
          event.location,
          event.barangay,
          event.veterinarian,
          event.medicine,
          event.lotNo,
          event.status
        ]
          .join(' ')
          .toLowerCase()
        if (!hay.includes(q)) return false
      }
      return true
    })

    return jsonOk({ data: rows.map(refreshEvent) })
  }),

  http.post(apiUrl('/events'), async ({ request }) => {
    const body = await request.json()
    const validation = validateEvent(body)
    if (validation.error) return jsonError(validation.error, validation.status)

    const db = getMockDb()
    const year = new Date().getFullYear()
    const lastNumber = db.events.reduce((max, event) => {
      const match = /^EV-\d{4}-(\d+)$/.exec(event.id)
      return match ? Math.max(max, Number(match[1])) : max
    }, 0)
    const created = refreshEvent({
      ...validation.event,
      id: `EV-${year}-${String(lastNumber + 1).padStart(3, '0')}`,
      status: 'Pending',
      servedCount: 0,
      registrations: []
    })
    db.events.unshift(created)
    return jsonOk({ data: created }, 201)
  }),

  http.patch(apiUrl('/events/:id'), async ({ params, request }) => {
    const db = getMockDb()
    const event = db.events.find(item => item.id === params.id)
    if (!event) return jsonError('Event not found.', 404)
    if (event.status !== 'Pending') {
      return jsonError('Only Pending events can be edited.', 409)
    }

    const body = await request.json()
    const validation = validateEvent(body, event)
    if (validation.error) return jsonError(validation.error, validation.status)
    if (validation.event.maxRegistrants < registrationCount(event)) {
      return jsonError(
        'Maximum registrants cannot be lower than the current registrations.',
        409
      )
    }
    Object.assign(event, validation.event)
    return jsonOk({ data: refreshEvent(event) })
  }),

  http.patch(apiUrl('/events/:id/status'), async ({ params, request }) => {
    const db = getMockDb()
    const event = db.events.find(item => item.id === params.id)
    if (!event) return jsonError('Event not found.', 404)

    const body = await request.json()
    const nextStatus = body?.status
    if (event.status === 'Pending' && nextStatus === 'Published') {
      event.status = 'Published'
    } else if (event.status === 'Published' && nextStatus === 'Completed') {
      for (const registration of event.registrations || []) {
        if (!['Pending', 'Approved'].includes(registration.status)) continue
        if (
          (registration.animals || []).some(
            animal => animal.status === 'Completed'
          )
        ) {
          registration.status = 'Completed'
        } else if (registration.status === 'Approved') {
          registration.status = 'Cancelled'
          registration.reason = 'Did not show up.'
        } else {
          registration.status = 'Rejected'
          registration.reason = 'The event ended before approval.'
        }
      }
      event.status = 'Completed'
    } else {
      return jsonError(
        'Events can only transition from Pending to Published, then Published to Completed.',
        409
      )
    }

    return jsonOk({ data: refreshEvent(event) })
  }),

  http.patch(
    apiUrl('/events/:id/registrations/:regId'),
    async ({ params, request }) => {
      const db = getMockDb()
      const event = db.events.find(item => item.id === params.id)
      if (!event) return jsonError('Event not found.', 404)
      if (event.status !== 'Published') {
        return jsonError(
          'Registrations can only be managed while the event is Published.',
          409
        )
      }
      const registration = (event.registrations || []).find(
        item => item.id === params.regId
      )
      if (!registration) return jsonError('Registration not found.', 404)

      const body = await request.json()
      const hasStatus = body?.status !== undefined
      const hasAnimalStatus = body?.animalStatus !== undefined
      const completeAll = body?.completeAll === true
      if (
        Number(hasStatus) + Number(hasAnimalStatus) + Number(completeAll) !==
        1
      ) {
        return jsonError(
          'Choose exactly one registration or animal action.',
          422
        )
      }

      if (hasStatus) {
        if (body.status === 'Approved') {
          if (registration.status !== 'Pending') {
            return jsonError('Only Pending registrations can be approved.', 409)
          }
          if (
            registration.animals?.length &&
            registration.animals.every(animal => animal.status === 'Rejected')
          ) {
            return jsonError(
              'All animals are rejected. Reject this registration instead.',
              409
            )
          }
          registration.status = 'Approved'
          registration.reason = ''
        } else if (body.status === 'Rejected') {
          if (!['Pending', 'Approved'].includes(registration.status)) {
            return jsonError(
              'This registration can no longer be rejected.',
              409
            )
          }
          if (
            registration.animals?.some(animal => animal.status === 'Completed')
          ) {
            return jsonError(
              'A registration with a completed animal cannot be rejected.',
              409
            )
          }
          if (!String(body.reason || '').trim()) {
            return jsonError('Choose a rejection reason.', 422)
          }
          if (String(body.reason).length > 200) {
            return jsonError(
              'Rejection reason cannot exceed 200 characters.',
              422
            )
          }
          registration.status = 'Rejected'
          registration.reason = String(body.reason).trim()
        } else {
          return jsonError('Invalid registration status.', 422)
        }
      } else if (hasAnimalStatus) {
        const animal = findAnimal(registration, body.animalId)
        if (!animal)
          return jsonError('Animal is not part of this registration.', 404)
        if (!['Pending', 'Approved'].includes(registration.status)) {
          return jsonError('This registration is no longer active.', 409)
        }

        if (body.animalStatus === 'Completed') {
          if (animal.status !== 'Approved') {
            return jsonError('Approve the animal before completing it.', 409)
          }
          completeAnimal(event, registration, animal)
        } else if (['Approved', 'Rejected'].includes(body.animalStatus)) {
          if (animal.status !== 'Pending') {
            return jsonError('Only Pending animals can be reviewed.', 409)
          }
          if (
            body.animalStatus === 'Rejected' &&
            !String(body.animalReason || '').trim()
          ) {
            return jsonError('Choose a rejection reason.', 422)
          }
          if (String(body.animalReason || '').length > 200) {
            return jsonError(
              'Rejection reason cannot exceed 200 characters.',
              422
            )
          }
          animal.status = body.animalStatus
          animal.reason =
            body.animalStatus === 'Rejected'
              ? String(body.animalReason).trim()
              : ''
        } else {
          return jsonError('Invalid animal status.', 422)
        }

        if (
          registration.status === 'Pending' &&
          registration.animals.every(item => item.status !== 'Pending') &&
          registration.animals.some(item => item.status === 'Approved')
        ) {
          registration.status = 'Approved'
        }
        if (
          registration.animals.length &&
          registration.animals.every(item =>
            ['Completed', 'Rejected'].includes(item.status)
          ) &&
          registration.animals.some(item => item.status === 'Completed')
        ) {
          registration.status = 'Completed'
        }
      } else if (completeAll) {
        if (registration.status !== 'Approved') {
          return jsonError(
            'Approve the registration before marking it completed.',
            409
          )
        }
        for (const animal of registration.animals || []) {
          if (!['Rejected', 'Completed'].includes(animal.status)) {
            completeAnimal(event, registration, animal)
          }
        }
        registration.status = 'Completed'
      }

      return jsonOk({ data: refreshEvent(event) })
    }
  ),

  http.delete(apiUrl('/events/:id'), ({ params }) => {
    const db = getMockDb()
    const index = db.events.findIndex(event => event.id === params.id)
    if (index === -1) return jsonError('Event not found.', 404)
    if (db.events[index].status !== 'Pending') {
      return jsonError('Only Pending events can be deleted.', 409)
    }
    db.events.splice(index, 1)
    return jsonOk({ ok: true })
  })
]
