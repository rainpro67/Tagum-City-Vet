import api from '@/services/api'

export async function fetchDashboardSummary(program = 'all') {
  const { data } = await api.get('/dashboard/summary', { params: { program } })
  return data
}
