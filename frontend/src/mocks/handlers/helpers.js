import { HttpResponse } from 'msw'
import { getMockDb } from '@/mocks/seed'
import { OFFICE_INFO } from '@/config/constants'

export function apiUrl(path) {
  return `*/api${path}`
}

export function getActorFromRequest(request) {
  const auth = request.headers.get('Authorization') || ''
  const token = auth.replace(/^Bearer\s+/i, '').trim()
  if (!token) return null
  const db = getMockDb()
  const match = /^mock-token-(USR-\d+)/.exec(token)
  if (!match) return db.users[0]
  return db.users.find(u => u.id === match[1]) || db.users[0]
}

export function sanitizeUser(user) {
  if (!user) return null
  return {
    id: user.id,
    name: user.name,
    email: user.email,
    role: user.role,
    programs: user.programs || [],
    customPermissions: user.customPermissions || null,
    status: user.status,
    lastActiveAt: user.lastActiveAt,
    isDemo: Boolean(user.isDemo)
  }
}

export function jsonOk(data, status = 200) {
  return HttpResponse.json(data, { status })
}

export function jsonError(message, status = 400, extra = {}) {
  return HttpResponse.json({ message, ...extra }, { status })
}

export function generateDemoOtpCode(email) {
  const db = getMockDb()
  // Deterministic 6-digit demo OTP derived from email + fixed Tagum Vet seed
  const code = '482916'
  db.pendingOtps.set(email.toLowerCase(), {
    code,
    expiresAt: Date.now() + OFFICE_INFO.otpExpirySeconds * 1000
  })
  return code
}
