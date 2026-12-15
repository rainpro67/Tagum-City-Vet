import { http } from 'msw'
import { getMockDb } from '@/mocks/seed'
import { apiUrl, jsonOk } from './helpers'

const REF_TODAY = new Date('2026-12-10T00:00:00')

export const notificationsHandlers = [
  http.get(apiUrl('/notifications'), () => {
    const db = getMockDb()
    const alerts = []

    // Low stock & expiring lots
    db.stocks.forEach(s => {
      if (s.quantity <= s.restockLevel) {
        alerts.push({
          id: `notif-low-${s.id}`,
          kind: 'low_stock',
          severity: 'warning',
          title: `Low stock: ${s.name}`,
          detail: `${s.quantity} ${s.unit} left (restock threshold ${s.restockLevel}). Batch ${s.batchNo}.`,
          to: '/stocks',
          at: '2026-12-10T08:00:00+08:00'
        })
      }
      if (s.expiryDate) {
        const diffDays = Math.ceil(
          (new Date(s.expiryDate) - REF_TODAY) / 86400000
        )
        if (diffDays <= 30 && diffDays >= 0) {
          alerts.push({
            id: `notif-exp-${s.id}`,
            kind: 'expiring_lot',
            severity: diffDays <= 14 ? 'negative' : 'warning',
            title: `Expiring soon: ${s.name}`,
            detail: `Lot ${s.lotNo} expires in ${diffDays} days (${s.expiryDate}).`,
            to: '/stocks',
            at: '2026-12-10T07:45:00+08:00'
          })
        }
      }
    })

    // New incidents
    db.incidents
      .filter(i => i.st === 0 && !i.off)
      .forEach(inc => {
        alerts.push({
          id: `notif-inc-${inc.id}`,
          kind: 'new_incident',
          severity: 'info',
          title: `New incident in Brgy. ${inc.barangay}`,
          detail: `${inc.animal} · ${inc.landmark || inc.details}`,
          to: `/incidents?id=${inc.id}`,
          at: `${inc.date}T08:00:00+08:00`
        })
      })

    // Pending client verification documents
    db.documents
      .filter(d => d.status === 'Pending')
      .forEach(doc => {
        alerts.push({
          id: `notif-doc-${doc.id}`,
          kind: 'pending_doc',
          severity: 'info',
          title: `Pending document: ${doc.clientName}`,
          detail: `${doc.docType} submitted on ${doc.submittedAt}`,
          to: '/client-records?tab=pending-docs',
          at: `${doc.submittedAt}T09:00:00+08:00`
        })
      })

    return jsonOk({
      data: alerts,
      unreadCount: alerts.length
    })
  }),

  http.get(apiUrl('/search'), ({ request }) => {
    const url = new URL(request.url)
    const q = (url.searchParams.get('q') || '').trim().toLowerCase()
    if (!q) return jsonOk({ data: [] })

    const db = getMockDb()
    const results = []

    db.clients
      .filter(
        c =>
          c.name.toLowerCase().includes(q) ||
          c.id.toLowerCase().includes(q) ||
          c.barangay.toLowerCase().includes(q)
      )
      .slice(0, 4)
      .forEach(c => {
        results.push({
          id: `client-${c.id}`,
          group: 'Clients',
          title: c.name,
          subtitle: `${c.id} · Brgy. ${c.barangay}`,
          to: `/client-records?client=${c.id}`
        })
      })

    db.events
      .filter(
        e =>
          e.name.toLowerCase().includes(q) ||
          e.barangay.toLowerCase().includes(q) ||
          e.location.toLowerCase().includes(q)
      )
      .slice(0, 4)
      .forEach(e => {
        results.push({
          id: `event-${e.id}`,
          group: 'Events',
          title: e.name,
          subtitle: `${e.status} · ${e.date} · Brgy. ${e.barangay}`,
          to: `/events?id=${e.id}`
        })
      })

    db.stocks
      .filter(
        s =>
          s.name.toLowerCase().includes(q) ||
          s.batchNo.toLowerCase().includes(q) ||
          s.lotNo.toLowerCase().includes(q)
      )
      .slice(0, 4)
      .forEach(s => {
        results.push({
          id: `stock-${s.id}`,
          group: 'Stocks',
          title: s.name,
          subtitle: `${s.quantity} ${s.unit} · Batch ${s.batchNo}`,
          to: `/stocks?q=${encodeURIComponent(s.batchNo)}`
        })
      })

    db.incidents
      .filter(
        i =>
          i.no.toLowerCase().includes(q) ||
          i.barangay.toLowerCase().includes(q) ||
          i.animal.toLowerCase().includes(q) ||
          i.name.toLowerCase().includes(q)
      )
      .slice(0, 4)
      .forEach(i => {
        results.push({
          id: `inc-${i.id}`,
          group: 'Incidents',
          title: `${i.no} · ${i.animal}`,
          subtitle: `Brgy. ${i.barangay} · ${i.name}`,
          to: `/incidents?id=${i.id}`
        })
      })

    return jsonOk({ data: results })
  })
]
