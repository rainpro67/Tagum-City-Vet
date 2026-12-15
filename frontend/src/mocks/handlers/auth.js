import { http } from 'msw'
import { OFFICE_INFO } from '@/config/constants'
import { getMockDb, appendAudit } from '@/mocks/seed'
import { DEMO_ACCOUNTS } from '@/mocks/seed/demoAccounts'
import {
  apiUrl,
  generateDemoOtpCode,
  getActorFromRequest,
  jsonError,
  jsonOk,
  sanitizeUser
} from './helpers'

export const authHandlers = [
  http.post(apiUrl('/auth/login'), async ({ request }) => {
    const body = await request.json()
    const email = String(body?.email || '')
      .trim()
      .toLowerCase()
    const password = String(body?.password || '')

    const demoMatch = DEMO_ACCOUNTS.find(
      a =>
        (a.email.toLowerCase() === email ||
          (a.aliasEmail && a.aliasEmail.toLowerCase() === email)) &&
        a.password === password
    )

    if (!demoMatch) {
      return jsonError('Invalid email address or password.', 401)
    }

    const db = getMockDb()
    const userRecord = db.users.find(u => u.id === demoMatch.id) || demoMatch
    if (userRecord.status === 'Disabled') {
      return jsonError(
        'This account is disabled. Please contact your Head admin.',
        403
      )
    }

    const demoCode = generateDemoOtpCode(demoMatch.email)
    return jsonOk({
      email: demoMatch.email,
      expiresInSeconds: OFFICE_INFO.otpExpirySeconds,
      demoCode
    })
  }),

  http.post(apiUrl('/auth/verify-otp'), async ({ request }) => {
    const body = await request.json()
    const email = String(body?.email || '')
      .trim()
      .toLowerCase()
    const code = String(body?.code || '').trim()

    const db = getMockDb()
    const pending = db.pendingOtps.get(email)
    if (!pending) {
      return jsonError('Verification session expired. Request a new code.', 400)
    }
    if (Date.now() > pending.expiresAt) {
      db.pendingOtps.delete(email)
      return jsonError('The verification code has expired.', 400)
    }
    if (code !== pending.code) {
      return jsonError('Incorrect 6-digit verification code.', 422)
    }

    db.pendingOtps.delete(email)
    const user =
      db.users.find(u => u.email.toLowerCase() === email) || db.users[0]
    user.lastActiveAt = new Date().toISOString()

    return jsonOk({
      token: `mock-token-${user.id}-${Date.now()}`,
      user: sanitizeUser(user)
    })
  }),

  http.post(apiUrl('/auth/resend-otp'), async ({ request }) => {
    const body = await request.json()
    const email = String(body?.email || '')
      .trim()
      .toLowerCase()
    if (!email) {
      return jsonError('Email is required.', 422)
    }
    const demoCode = generateDemoOtpCode(email)
    return jsonOk({
      email,
      expiresInSeconds: OFFICE_INFO.otpExpirySeconds,
      demoCode
    })
  }),

  http.post(apiUrl('/auth/logout'), () => {
    return jsonOk({ ok: true })
  }),

  http.get(apiUrl('/auth/me'), ({ request }) => {
    const actor = getActorFromRequest(request)
    if (!actor) return jsonError('Unauthenticated.', 401)
    return jsonOk({ user: sanitizeUser(actor) })
  }),

  http.patch(apiUrl('/auth/me'), async ({ request }) => {
    const actor = getActorFromRequest(request)
    if (!actor) return jsonError('Unauthenticated.', 401)
    const body = await request.json()
    if (body?.name) actor.name = String(body.name).trim()
    appendAudit(
      'Settings',
      'Updated profile',
      actor.name,
      'Updated own profile details',
      actor
    )
    return jsonOk({ user: sanitizeUser(actor) })
  }),

  http.post(apiUrl('/auth/password'), async ({ request }) => {
    const actor = getActorFromRequest(request)
    if (!actor) return jsonError('Unauthenticated.', 401)
    const body = await request.json()
    if (
      !body?.currentPassword ||
      !body?.newPassword ||
      body.newPassword.length < 8
    ) {
      return jsonError('New password must be at least 8 characters.', 422)
    }
    appendAudit(
      'Settings',
      'Changed password',
      actor.email,
      'Updated account password',
      actor
    )
    return jsonOk({ ok: true })
  })
]
