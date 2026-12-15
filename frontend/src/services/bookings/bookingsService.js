import api from '@/services/api'

export async function fetchBookings(params = {}) {
  const { data } = await api.get('/bookings', { params })
  return data?.data || []
}

export async function createBooking(payload) {
  const { data } = await api.post('/bookings', payload)
  return data?.data
}

export async function updateBooking(id, payload) {
  const { data } = await api.patch(`/bookings/${id}`, payload)
  return data?.data
}

export async function fetchSchedule() {
  const { data } = await api.get('/bookings/schedule')
  return data?.data || {}
}

export async function saveSchedule(date, hours) {
  const { data } = await api.put('/bookings/schedule', { date, hours })
  return data?.data || {}
}
