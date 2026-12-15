import api from '@/services/api'

export async function fetchStocks() {
  const { data } = await api.get('/stocks')
  return data
}

export async function createStockBatch(payload) {
  const { data } = await api.post('/stocks', payload)
  return data?.data
}

export async function restockBatch(id, payload) {
  const { data } = await api.post(`/stocks/${id}/restock`, payload)
  return data?.data
}

export async function disposeStockBatch(id, payload) {
  const { data } = await api.post(`/stocks/${id}/dispose`, payload)
  return data?.data
}
