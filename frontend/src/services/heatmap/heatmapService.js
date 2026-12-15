import api from '@/services/api'

export async function fetchHeatmapData(program = 'all') {
  const { data } = await api.get('/heatmap/barangays', { params: { program } })
  return data
}

export async function submitMapIncident(payload) {
  const { data } = await api.post('/incidents', payload)
  return data?.data
}
