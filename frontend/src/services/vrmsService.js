import { api } from './api'

export const authApi = {
  login: (payload) => api.post('/auth/login', payload).then(r => r.data),
  verifyOtp: (payload) => api.post('/auth/verify-otp', payload).then(r => r.data),
  resendOtp: (payload) => api.post('/auth/resend-otp', payload).then(r => r.data),
  me: () => api.get('/auth/me').then(r => r.data),
  logout: () => api.post('/auth/logout').then(r => r.data),
}

export const dashboardApi = {
  summary: (params) => api.get('/dashboard', { params }).then(r => r.data),
}

export const heatmapApi = {
  get: (params) => api.get('/heatmap', { params }).then(r => r.data),
}

export const incidentsApi = {
  list: (params) => api.get('/incidents', { params }).then(r => r.data),
  exportFile: (params) => api.get('/incidents/export', { params, responseType: 'blob' }).then(r => r.data),
  create: (payload) => api.post('/incidents', payload).then(r => r.data),
  update: (id, payload) => api.patch(`/incidents/${id}`, payload).then(r => r.data),
  toggleBan: (id, payload) => api.post(`/incidents/${id}/ban`, payload).then(r => r.data),
  remove: (id) => api.delete(`/incidents/${id}`).then(r => r.data),
}

export const bookingsApi = {
  list: (params) => api.get('/bookings', { params }).then(r => r.data),
  create: (payload) => api.post('/bookings', payload).then(r => r.data),
  updateStatus: (id, payload) => api.patch(`/bookings/${id}/status`, payload).then(r => r.data),
  verifyClient: (clientCode) => api.get('/bookings/verify-client', { params: { client_code: clientCode } }).then(r => r.data),
  schedule: (date) => api.get('/bookings/schedule', { params: { date } }).then(r => r.data),
  toggleSchedule: (payload) => api.post('/bookings/schedule', payload).then(r => r.data),
  saveScheduleBatch: (payload) => api.post('/bookings/schedule/batch', payload).then(r => r.data),
    medicines: (id) => api.get(`/bookings/${id}/medicines`).then(r => r.data),
  animalRecords: (id, animalId) => api.get(`/bookings/${id}/animals/${animalId}/records`).then(r => r.data),
  updateAnimalStatus: (id, animalId, payload) => api.patch(`/bookings/${id}/animals/${animalId}/status`, payload).then(r => r.data),
}

export const eventsApi = {
  updateRegistrationAnimal: (eventId, regId, animalId, payload) => api.patch(`/events/${eventId}/registrations/${regId}/animals/${animalId}/status`, payload).then(r => r.data),
  list: (params) => api.get('/events', { params }).then(r => r.data),
  verifyClient: (clientCode) => api.get('/events/verify-client', { params: { client_code: clientCode } }).then(r => r.data),
  create: (payload) => api.post('/events', payload).then(r => r.data),
  startEvent: (id) => api.post(`/events/${id}/start`).then(r => r.data),
  update: (id, payload) => api.patch(`/events/${id}`, payload).then(r => r.data),
  endEvent: (id) => api.post(`/events/${id}/end`).then(r => r.data),
  remove: (id) => api.delete(`/events/${id}`).then(r => r.data),
  registrations: (eventId, params) => api.get(`/events/${eventId}/registrations`, { params }).then(r => r.data),
  addRegistration: (eventId, payload) => api.post(`/events/${eventId}/registrations`, payload).then(r => r.data),
  updateRegistration: (eventId, regId, payload) => api.patch(`/events/${eventId}/registrations/${regId}`, payload).then(r => r.data),
}

export const stocksApi = {
  list: (params) => api.get('/stocks', { params }).then(r => r.data),
  deleteItem: (itemId) => api.delete(`/stocks/${itemId}`).then(r => r.data),
  history: (itemId, params) => api.get(`/stocks/${itemId}/history`, { params }).then(r => r.data),
  exportHistory: (itemId, params) => api.get(`/stocks/${itemId}/history/export`, { params, responseType: 'blob' }).then(r => r.data),
  addBatch: (payload) => api.post('/stocks/batches', payload).then(r => r.data),
  useBatch: (batchId, payload) => api.post(`/stocks/batches/${batchId}/use`, payload).then(r => r.data),
  adjustBatch: (batchId, payload) => api.post(`/stocks/batches/${batchId}/adjust`, payload).then(r => r.data),
  disposeBatch: (batchId, payload) => api.post(`/stocks/batches/${batchId}/dispose`, payload).then(r => r.data),
  searchAnimals: (params) => api.get('/animals/search', { params }).then(r => r.data),
}

export const clientsApi = {
  list: (params) => api.get('/clients', { params }).then(r => r.data),
  get: (id) => api.get(`/clients/${id}`).then(r => r.data),
  create: (payload) => api.post('/clients', payload).then(r => r.data),
  update: (id, payload) => api.patch(`/clients/${id}`, payload).then(r => r.data),
  remove: (id) => api.delete(`/clients/${id}`).then(r => r.data),
  addAnimal: (clientId, payload) => {
    if (payload instanceof FormData) {
      return api.post(`/clients/${clientId}/animals`, payload, {
        headers: { 'Content-Type': 'multipart/form-data' },
      }).then(r => r.data)
    }
    return api.post(`/clients/${clientId}/animals`, payload).then(r => r.data)
  },
  approveAnimal: (animalId) => api.post(`/animals/${animalId}/approve`).then(r => r.data),
  rejectAnimal: (animalId, reason) => api.post(`/animals/${animalId}/reject`, { reason }).then(r => r.data),
  addClinicalRecord: (clientId, payload) => api.post(`/clients/${clientId}/clinical-records`, payload).then(r => r.data),
}

export const reportsApi = {
  list: (params) => api.get('/reports', { params }).then(r => r.data),
  create: (payload) => api.post('/reports', payload).then(r => r.data),
  update: (id, payload) => api.patch(`/reports/${id}`, payload).then(r => r.data),
  remove: (id) => api.delete(`/reports/${id}`).then(r => r.data),
}

export const usersApi = {
  list: (params) => api.get('/users', { params }).then(r => r.data),
  create: (payload) => api.post('/users', payload).then(r => r.data),
  update: (id, payload) => api.patch(`/users/${id}`, payload).then(r => r.data),
  updatePermissions: (id, payload) => api.patch(`/users/${id}/permissions`, payload).then(r => r.data),
  updateStatus: (id, status) => api.patch(`/users/${id}/status`, { status }).then(r => r.data),
  resetPassword: (id, payload) => api.patch(`/users/${id}/password`, payload).then(r => r.data),
  remove: (id) => api.delete(`/users/${id}`).then(r => r.data),
}

export const auditApi = {
  list: (params) => api.get('/audit-logs', { params }).then(r => r.data),
}
