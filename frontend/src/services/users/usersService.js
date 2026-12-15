import api from '@/services/api'

export async function fetchUsers(params = {}) {
  const { data } = await api.get('/users', { params })
  return data
}

export async function inviteUser(payload) {
  const { data } = await api.post('/users', payload)
  return data?.data
}

export async function updateUser(id, payload) {
  const { data } = await api.patch(`/users/${id}`, payload)
  return data?.data
}

export async function removeUser(id) {
  const { data } = await api.delete(`/users/${id}`)
  return data
}
