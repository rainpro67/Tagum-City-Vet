import api from '@/services/api'

export async function fetchClients(params = {}) {
  const { data } = await api.get('/clients', { params })
  return data
}

export async function createClient(payload) {
  const { data } = await api.post('/clients', payload)
  return data?.data
}

export async function updateClient(id, payload) {
  const { data } = await api.patch(`/clients/${id}`, payload)
  return data?.data
}

export async function addClientAnimal(clientId, payload) {
  const { data } = await api.post(`/clients/${clientId}/animals`, payload)
  return data?.data
}

export async function recordAnimalService(clientId, payload) {
  const { data } = await api.post(`/clients/${clientId}/services`, payload)
  return data?.data
}

export async function fetchPendingDocuments(status = '') {
  const { data } = await api.get('/clients/documents', {
    params: status ? { status } : {}
  })
  return data?.data || []
}

export async function reviewDocument(docId, payload) {
  const { data } = await api.patch(`/clients/documents/${docId}`, payload)
  return data?.data
}

export async function lookupClientById(id) {
  const { data } = await api.get(`/clients/lookup/${encodeURIComponent(id)}`)
  return data?.data
}
