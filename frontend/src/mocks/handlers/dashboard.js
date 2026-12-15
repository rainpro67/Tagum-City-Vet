import { http } from 'msw'
import { TAGUM_BARANGAYS } from '@/config/constants'
import { getMockDb } from '@/mocks/seed'
import { apiUrl, jsonOk } from './helpers'

function buildMonthlySeries(seedOffset = 0) {
  const months = [
    'Jan',
    'Feb',
    'Mar',
    'Apr',
    'May',
    'Jun',
    'Jul',
    'Aug',
    'Sep',
    'Oct',
    'Nov',
    'Dec'
  ]
  return months.map((label, i) => ({
    label,
    vaccination: 190 + ((i * 23 + seedOffset * 11) % 130),
    livestock: 95 + ((i * 17 + seedOffset * 7) % 85),
    castration: 42 + ((i * 13 + seedOffset * 5) % 45)
  }))
}

export const dashboardHandlers = [
  http.get(apiUrl('/dashboard/summary'), ({ request }) => {
    const url = new URL(request.url)
    const program = url.searchParams.get('program') || 'all'
    const db = getMockDb()

    const totalPets = db.clients.reduce((sum, c) => sum + c.pets.length, 0)
    const totalLivestock = db.clients.reduce(
      (sum, c) =>
        sum + c.livestock.reduce((s, l) => s + Number(l.headCount || 1), 0),
      0
    )
    const totalCastrated = db.clients.reduce(
      (sum, c) => sum + c.pets.filter(p => p.castrated).length,
      0
    )
    const openIncidents = db.incidents.filter(i => i.st !== 2 && !i.off).length
    const activeEvents = db.events.filter(e => e.status === 'Published')
    const lowStockCount = db.stocks.filter(
      s => s.quantity <= s.restockLevel
    ).length
    const pendingDocsCount = db.documents.filter(
      d => d.status === 'Pending'
    ).length

    const monthly = buildMonthlySeries(
      program === 'vaccination'
        ? 1
        : program === 'livestock'
          ? 2
          : program === 'castration'
            ? 3
            : 0
    )

    return jsonOk({
      program,
      kpis: {
        clients: db.clients.length,
        animalsServed: totalPets + totalLivestock,
        vaccinated: db.reports.vaccination.length + 2410,
        livestockTreated: totalLivestock + 640,
        castrated: totalCastrated + 312,
        openIncidents,
        lowStockCount,
        pendingDocsCount
      },
      sparklines: {
        clients: [28, 31, 33, 35, 37, 38, db.clients.length],
        vaccinated: [180, 205, 198, 224, 240, 265, 290],
        livestock: [72, 85, 91, 88, 102, 114, 128],
        castrated: [24, 28, 35, 32, 41, 46, 52]
      },
      charts: {
        monthly,
        speciesShare: [
          { label: 'Canine (Dog)', value: 64 },
          { label: 'Feline (Cat)', value: 21 },
          { label: 'Swine', value: 7 },
          { label: 'Goat & Cattle', value: 5 },
          { label: 'Carabao & Poultry', value: 3 }
        ],
        incidentBreakdown: [
          {
            label: 'Stray animals',
            value: db.incidents.filter(i => i.type === 'stray').length
          },
          {
            label: 'Sick / dead',
            value: db.incidents.filter(i => i.type === 'sick_dead').length
          },
          {
            label: 'Animal bite',
            value: db.incidents.filter(i => i.type === 'bite').length
          },
          {
            label: 'Outbreak',
            value: db.incidents.filter(i => i.type === 'outbreak').length
          }
        ]
      },
      activeEvents
    })
  }),

  http.get(apiUrl('/heatmap/barangays'), ({ request }) => {
    const url = new URL(request.url)
    const program = url.searchParams.get('program') || 'all'
    const db = getMockDb()

    const barangays = TAGUM_BARANGAYS.map(b => {
      const brgyClients = db.clients.filter(c => c.barangay === b.name)
      const brgyIncidents = db.incidents.filter(
        i => i.barangay === b.name && !i.off
      )
      const petsCount = brgyClients.reduce((s, c) => s + c.pets.length, 0)
      const livestockHeads = brgyClients.reduce(
        (s, c) =>
          s + c.livestock.reduce((k, l) => k + Number(l.headCount || 1), 0),
        0
      )
      const castratedCount = brgyClients.reduce(
        (s, c) => s + c.pets.filter(p => p.castrated).length,
        0
      )

      // Compute deterministic weighted activity intensity per program
      const popFactor = Math.round(b.population / 350)
      const vaccinationScore = Math.max(12, popFactor + petsCount * 6)
      const livestockScore = Math.max(
        8,
        Math.round(popFactor * 0.65) + livestockHeads * 4
      )
      const castrationScore = Math.max(
        5,
        Math.round(popFactor * 0.45) + castratedCount * 8
      )

      let intensity = vaccinationScore + livestockScore + castrationScore
      if (program === 'vaccination') intensity = vaccinationScore
      if (program === 'livestock') intensity = livestockScore
      if (program === 'castration') intensity = castrationScore

      return {
        ...b,
        registeredClients: brgyClients.length,
        petsCount,
        livestockHeads,
        castratedCount,
        openIncidents: brgyIncidents.filter(i => i.st !== 2).length,
        totalIncidents: brgyIncidents.length,
        intensity
      }
    })

    return jsonOk({
      data: barangays,
      incidents: db.incidents.filter(i => !i.off)
    })
  })
]
