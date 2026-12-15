import { afterAll, beforeAll, beforeEach, describe, expect, it } from 'vitest'
import axios from 'axios'
import { setupServer } from 'msw/node'
import { eventsHandlers } from '@/mocks/handlers/events'
import { getMockDb, resetMockDb } from '@/mocks/seed'

const server = setupServer(...eventsHandlers)
const api = axios.create({ baseURL: 'http://localhost:8000/api' })

function futureDate() {
  const date = new Date()
  date.setDate(date.getDate() + 1)
  date.setMinutes(date.getMinutes() - date.getTimezoneOffset())
  return date.toISOString().slice(0, 10)
}

function eventPayload(overrides = {}) {
  return {
    name: 'Community Vaccination Day',
    type: 'Vaccination',
    date: futureDate(),
    startTime: '08:00',
    endTime: '16:00',
    location: 'Tagum City Hall',
    maxRegistrants: 50,
    veterinarian: 'Dr. Maria Santos',
    medicine: 'Anti-rabies vaccine',
    lotNo: 'VX-2026-014',
    ...overrides
  }
}

beforeAll(() => server.listen({ onUnhandledRequest: 'error' }))
afterAll(() => server.close())
beforeEach(() => {
  resetMockDb()
})

describe('event mock API', () => {
  it('creates only valid Pending events with matching medicines', async () => {
    const response = await api.post('/events', eventPayload())
    expect(response.data.data.status).toBe('Pending')
    expect(response.data.data.medicine).toBe('Anti-rabies vaccine')

    await expect(
      api.post(
        '/events',
        eventPayload({
          type: 'Castration',
          medicine: 'Anti-rabies vaccine'
        })
      )
    ).rejects.toMatchObject({ response: { status: 422 } })

    await expect(
      api.post('/events', eventPayload({ endTime: '07:30' }))
    ).rejects.toMatchObject({ response: { status: 422 } })
  })

  it('keeps client approval separate from animal review and records completion', async () => {
    const eventId = 'EV-2026-001'
    const registrationId = 'REG-001'
    const animalId = 'TCV-2026-0001'

    await api.patch(`/events/${eventId}/registrations/${registrationId}`, {
      status: 'Approved'
    })
    let registration = getMockDb().events[0].registrations[0]
    expect(registration.status).toBe('Approved')
    expect(registration.animals[0].status).toBe('Pending')

    await api.patch(`/events/${eventId}/registrations/${registrationId}`, {
      animalId,
      animalStatus: 'Approved'
    })
    await api.patch(`/events/${eventId}/registrations/${registrationId}`, {
      animalId,
      animalStatus: 'Completed'
    })

    const animal = registration.animals.find(item => item.id === animalId)
    expect(animal.status).toBe('Completed')
    expect(animal.vaccines[0]).toMatchObject({
      name: 'Anti-rabies vaccine',
      batchNo: 'RB-2026-0801'
    })
    expect(getMockDb().events[0].servedCount).toBe(1)
    const reportRows = getMockDb().reports.vaccination.filter(
      report =>
        report.clientId === registration.clientId &&
        report.date === getMockDb().events[0].date &&
        report.pet?.name === animal.name
    )
    expect(reportRows).toHaveLength(1)
    expect(reportRows[0]).toMatchObject({
      purok: 'Purok 2',
      barangay: 'Apokon'
    })
  })

  it('allows an approved animal to be completed while another animal is pending', async () => {
    const eventId = 'EV-2026-001'
    const registration = getMockDb().events[0].registrations[0]
    const animal = registration.animals[0]

    await api.patch(`/events/${eventId}/registrations/${registration.id}`, {
      animalId: animal.id,
      animalStatus: 'Approved'
    })
    expect(registration.status).toBe('Pending')

    await api.patch(`/events/${eventId}/registrations/${registration.id}`, {
      animalId: animal.id,
      animalStatus: 'Completed'
    })

    expect(animal.status).toBe('Completed')
    expect(registration.status).toBe('Pending')
    expect(getMockDb().events[0].servedCount).toBe(1)
  })

  it('closes unfinished registrations when a Published event ends', async () => {
    const eventId = 'EV-2026-001'
    await api.patch(`/events/${eventId}/status`, { status: 'Completed' })

    const event = getMockDb().events[0]
    expect(event.status).toBe('Completed')
    expect(
      event.registrations.find(item => item.id === 'REG-001')
    ).toMatchObject({
      status: 'Rejected',
      reason: 'The event ended before approval.'
    })
    expect(
      event.registrations.find(item => item.id === 'REG-002')
    ).toMatchObject({
      status: 'Cancelled',
      reason: 'Did not show up.'
    })
  })
})
