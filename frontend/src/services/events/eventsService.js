import api from '@/services/api'

export async function fetchEvents(params = {}) {
  const { data } = await api.get('/events', { params })
  return data?.data || []
}

export async function createEvent(payload) {
  const { data } = await api.post('/events', payload)
  return data?.data
}

export async function updateEvent(id, payload) {
  const { data } = await api.patch(`/events/${id}`, payload)
  return data?.data
}

export async function updateEventStatus(id, status) {
  const { data } = await api.patch(`/events/${id}/status`, { status })
  return data?.data
}

export async function updateEventRegistration(eventId, regId, payload) {
  const { data } = await api.patch(
    `/events/${eventId}/registrations/${regId}`,
    payload
  )
  return data?.data
}

export async function lookupEventRegistrations(identifier) {
  const { data } = await api.get(
    `/events/registrations/lookup/${encodeURIComponent(identifier)}`
  )
  return data?.data || []
}

export async function deleteEvent(id) {
  const { data } = await api.delete(`/events/${id}`)
  return data
}
