import api from '@/services/api'

export async function fetchReportRows(type, params = {}) {
  const { data } = await api.get(`/reports/${type}`, { params })
  return data?.data || []
}

export async function createReportRow(type, payload) {
  const { data } = await api.post(`/reports/${type}`, payload)
  return data?.data
}

export async function deleteReportRow(type, id) {
  const { data } = await api.delete(`/reports/${type}/${id}`)
  return data
}
