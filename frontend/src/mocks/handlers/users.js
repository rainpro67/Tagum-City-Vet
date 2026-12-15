import { http } from 'msw'
import { getMockDb } from '@/mocks/seed'
import { ROLES, ROLE_DEFINITIONS } from '@/auth/permissions'
import { apiUrl, jsonError, jsonOk, sanitizeUser } from './helpers'

export const usersHandlers = [
  http.get(apiUrl('/users'), ({ request }) => {
    const url = new URL(request.url)
    const q = (url.searchParams.get('q') || '').trim().toLowerCase()
    const role = url.searchParams.get('role') || ''
    const program = url.searchParams.get('program') || ''
    const status = url.searchParams.get('status') || ''

    const db = getMockDb()
    const rows = db.users
      .filter(u => {
        if (role && u.role !== role) return false
        if (program && !(u.programs || []).includes(program)) return false
        if (status && u.status !== status) return false
        if (q && !`${u.name} ${u.email}`.toLowerCase().includes(q)) return false
        return true
      })
      .map(sanitizeUser)

    return jsonOk({
      data: rows,
      summary: {
        total: db.users.length,
        active: db.users.filter(u => u.status === 'Active').length,
        pending: db.users.filter(u => u.status === 'Pending').length,
        disabled: db.users.filter(u => u.status === 'Disabled').length
      }
    })
  }),

  http.post(apiUrl('/users'), async ({ request }) => {
    const body = await request.json()
    const email = String(body?.email || '')
      .trim()
      .toLowerCase()
    const name = String(body?.name || '').trim()
    if (!name || !email) {
      return jsonError('Name and email are required.', 422)
    }

    const db = getMockDb()
    if (db.users.some(u => u.email.toLowerCase() === email)) {
      return jsonError('A user with this email already exists.', 409)
    }

    const role = body?.role || ROLES.ENCODER
    const newUser = {
      id: `USR-${String(db.users.length + 1).padStart(3, '0')}`,
      name,
      email,
      role,
      programs:
        Array.isArray(body?.programs) && body.programs.length
          ? body.programs
          : [...(ROLE_DEFINITIONS[role]?.programs || [])],
      customPermissions: Array.isArray(body?.customPermissions)
        ? body.customPermissions
        : null,
      status: 'Pending',
      lastActiveAt: null,
      isDemo: false
    }
    db.users.push(newUser)
    return jsonOk({ data: sanitizeUser(newUser) }, 201)
  }),

  http.patch(apiUrl('/users/:id'), async ({ params, request }) => {
    const db = getMockDb()
    const user = db.users.find(u => u.id === params.id)
    if (!user) return jsonError('User not found.', 404)

    const body = await request.json()
    if (body?.name !== undefined) user.name = String(body.name).trim()
    if (body?.email !== undefined) user.email = String(body.email).trim()
    if (body?.status !== undefined) {
      user.status = body.status
      if (body.status === 'Active' && !user.lastActiveAt) {
        user.lastActiveAt = new Date().toISOString()
      }
    }
    if (body?.role !== undefined) user.role = body.role
    if (body?.programs !== undefined) user.programs = [...body.programs]
    if (body?.customPermissions !== undefined) {
      user.customPermissions = body.customPermissions
        ? [...body.customPermissions]
        : null
    }

    return jsonOk({ data: sanitizeUser(user) })
  }),

  http.delete(apiUrl('/users/:id'), ({ params }) => {
    const db = getMockDb()
    const idx = db.users.findIndex(u => u.id === params.id)
    if (idx === -1) return jsonError('User not found.', 404)
    if (db.users[idx].id === 'USR-001') {
      return jsonError('Cannot remove the primary Head admin account.', 403)
    }
    db.users.splice(idx, 1)
    return jsonOk({ ok: true })
  })
]
