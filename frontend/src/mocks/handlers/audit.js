import { http } from 'msw'
import { appendAudit, getMockDb } from '@/mocks/seed'
import { ROLE_DEFINITIONS } from '@/auth/permissions'
import { apiUrl, getActorFromRequest, jsonOk } from './helpers'

export const auditHandlers = [
  http.get(apiUrl('/audit-logs'), ({ request }) => {
    const url = new URL(request.url)
    const q = (url.searchParams.get('q') || '').trim().toLowerCase()
    const area = url.searchParams.get('area') || ''
    const user = url.searchParams.get('user') || ''
    const from = url.searchParams.get('from') || ''
    const to = url.searchParams.get('to') || ''

    const db = getMockDb()
    const rows = db.auditLogs.filter(entry => {
      if (area && entry.area !== area) return false
      if (user && entry.user !== user) return false
      const dateStr = entry.at.slice(0, 10)
      if (from && dateStr < from) return false
      if (to && dateStr > to) return false
      if (q) {
        const hay = [
          entry.user,
          entry.role,
          entry.area,
          entry.action,
          entry.target,
          entry.detail
        ]
          .join(' ')
          .toLowerCase()
        if (!hay.includes(q)) return false
      }
      return true
    })

    return jsonOk({
      data: rows,
      total: db.auditLogs.length
    })
  }),

  http.post(apiUrl('/audit-logs'), async ({ request }) => {
    const body = await request.json()
    const actor = getActorFromRequest(request)
    const actorWithLabel = actor
      ? {
          ...actor,
          roleLabel: ROLE_DEFINITIONS[actor.role]?.label || actor.role
        }
      : null
    const entry = appendAudit(
      body?.area || 'System',
      body?.action || 'Action',
      body?.target || 'Record',
      body?.detail || '',
      actorWithLabel
    )
    return jsonOk({ data: entry }, 201)
  })
]
