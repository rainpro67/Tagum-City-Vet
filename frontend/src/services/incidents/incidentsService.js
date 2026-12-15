import api from '@/services/api'

export async function fetchIncidents(params = {}) {
  const { data } = await api.get('/incidents', { params })
  return data
}

export async function createIncident(payload) {
  const { data } = await api.post('/incidents', payload)
  return data?.data
}

export async function updateIncident(id, payload) {
  const { data } = await api.patch(`/incidents/${id}`, payload)
  return data?.data
}

export async function deleteIncident(id) {
  const { data } = await api.delete(`/incidents/${id}`)
  return data
}

export async function banReporter(payload) {
  const { data } = await api.post('/incidents/bans', payload)
  return data?.data
}

export async function unbanReporter(contact) {
  const { data } = await api.delete(
    `/incidents/bans/${encodeURIComponent(contact)}`
  )
  return data
}
