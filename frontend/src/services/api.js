import axios from 'axios'
import { clearSession, getSession } from '@/auth/session'
import { API_URL } from '@/config/env'

const api = axios.create({
  baseURL: API_URL,
  headers: {
    Accept: 'application/json',
    'Content-Type': 'application/json'
  }
})

api.interceptors.request.use(config => {
  const session = getSession()
  if (session?.token) {
    config.headers.Authorization = `Bearer ${session.token}`
  }
  return config
})

api.interceptors.response.use(
  response => response,
  error => {
    if (error?.response?.status === 401) {
      clearSession()
      if (
        typeof window !== 'undefined' &&
        !window.location.hash.includes('/login')
      ) {
        window.location.hash = '#/login?expired=1'
      }
    }
    return Promise.reject(error)
  }
)

export default api
