import { http } from 'msw'
import { getMockDb } from '@/mocks/seed'
import { apiUrl, jsonError, jsonOk } from './helpers'

export const stocksHandlers = [
  http.get(apiUrl('/stocks'), () => {
    const db = getMockDb()
    return jsonOk({
      data: db.stocks,
      logs: db.stockLogs
    })
  }),

  http.get(apiUrl('/stocks/logs'), () => {
    const db = getMockDb()
    return jsonOk({ data: db.stockLogs })
  }),

  http.post(apiUrl('/stocks'), async ({ request }) => {
    const body = await request.json()
    if (!body?.name || !body?.batchNo) {
      return jsonError('Item name and batch number are required.', 422)
    }
    const db = getMockDb()
    const created = {
      id: `STK-${String(db.stocks.length + 1).padStart(3, '0')}`,
      name: String(body.name).trim(),
      category: body.category || 'vaccination',
      kind: body.kind || 'Injection log',
      batchNo: String(body.batchNo).trim(),
      lotNo: String(body.lotNo || `LOT-${body.batchNo}`).trim(),
      quantity: Number(body.quantity || 0),
      unit: body.unit || 'vials',
      restockLevel: Number(body.restockLevel || 20),
      dosesPerVial: Number(body.dosesPerVial || 10),
      source: body.source || 'LGU Purchase',
      expiryDate: body.expiryDate || '',
      weeklyUsage: 0
    }
    db.stocks.unshift(created)
    db.stockLogs.unshift({
      id: `SLG-${Date.now()}`,
      stockId: created.id,
      itemName: created.name,
      batchNo: created.batchNo,
      action: 'Added batch',
      delta: `+${created.quantity} ${created.unit}`,
      date: '2026-12-10',
      by: body.by || 'Head admin',
      note: `Source: ${created.source}`
    })
    return jsonOk({ data: created }, 201)
  }),

  http.post(apiUrl('/stocks/:id/restock'), async ({ params, request }) => {
    const db = getMockDb()
    const stock = db.stocks.find(s => s.id === params.id)
    if (!stock) return jsonError('Stock batch not found.', 404)

    const body = await request.json()
    const addQty = Number(body?.quantity || 0)
    if (addQty <= 0) return jsonError('Restock quantity must be positive.', 422)

    stock.quantity += addQty
    if (body?.source) stock.source = body.source
    if (body?.expiryDate) stock.expiryDate = body.expiryDate

    db.stockLogs.unshift({
      id: `SLG-${Date.now()}`,
      stockId: stock.id,
      itemName: stock.name,
      batchNo: stock.batchNo,
      action: 'Restocked',
      delta: `+${addQty} ${stock.unit}`,
      date: '2026-12-10',
      by: body?.by || 'Head admin',
      note: body?.note || `Source: ${stock.source}`
    })

    return jsonOk({ data: stock })
  }),

  http.post(apiUrl('/stocks/:id/dispose'), async ({ params, request }) => {
    const db = getMockDb()
    const stock = db.stocks.find(s => s.id === params.id)
    if (!stock) return jsonError('Stock batch not found.', 404)

    const body = await request.json()
    const disposeQty = Number(body?.quantity ?? stock.quantity)
    const reason = String(body?.reason || '').trim()
    if (!reason) return jsonError('Disposal reason is required.', 422)
    if (disposeQty <= 0 || disposeQty > stock.quantity) {
      return jsonError('Invalid disposal quantity.', 422)
    }

    stock.quantity -= disposeQty
    db.stockLogs.unshift({
      id: `SLG-${Date.now()}`,
      stockId: stock.id,
      itemName: stock.name,
      batchNo: stock.batchNo,
      action: 'Disposed',
      delta: `-${disposeQty} ${stock.unit}`,
      date: '2026-12-10',
      by: body?.by || 'Head admin',
      note: reason
    })

    return jsonOk({ data: stock })
  })
]
