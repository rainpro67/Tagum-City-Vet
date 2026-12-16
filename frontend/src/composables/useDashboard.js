import { computed, ref } from 'vue'
import { useRouter } from 'vue-router'
import { BARANGAY_NAMES } from '../assets/tagumBarangays'
import { dashboardApi } from '../services/vrmsService'
import { useAuthStore } from '../stores/auth'

const CATEGORY_LABELS = {
  a: 'Overview',
  v: 'Vaccination',
  l: 'Livestock',
  c: 'Castration',
}

const PERIODS = ['today', 'yesterday', '7', '30', 'month', 'custom']

function localDate(date) {
  const year = date.getFullYear()
  const month = String(date.getMonth() + 1).padStart(2, '0')
  const day = String(date.getDate()).padStart(2, '0')
  return `${year}-${month}-${day}`
}

function rangeFor(period, from, to) {
  const today = new Date()
  const end = new Date(today.getFullYear(), today.getMonth(), today.getDate())
  let start = new Date(end)

  if (period === 'yesterday') {
    start.setDate(start.getDate() - 1)
    end.setDate(end.getDate() - 1)
  } else if (period === '7') {
    start.setDate(start.getDate() - 6)
  } else if (period === '30') {
    start.setDate(start.getDate() - 29)
  } else if (period === 'month') {
    start.setDate(1)
  } else if (period === 'custom') {
    const first = from || localDate(end)
    const last = to || localDate(end)
    return first <= last ? { from: first, to: last } : { from: last, to: first }
  }

  return { from: localDate(start), to: localDate(end) }
}

function dateKey(value) {
  if (!value) return ''
  const text = String(value)
  if (/^\d{4}-\d{2}-\d{2}/.test(text)) return text.slice(0, 10)
  const parsed = new Date(value)
  return Number.isNaN(parsed.getTime()) ? '' : localDate(parsed)
}

function recordCategory(record) {
  const value = record.c ?? record.category ?? record.program ?? record.service_program
  const category = String(value || '').toLowerCase()
  if (category.startsWith('v') || category.includes('vaccin')) return 'v'
  if (category.startsWith('l') || category.includes('livestock') || category === 'm' || category.startsWith('med') || category.includes('medication')) return 'l'
  if (category.startsWith('c') || category.includes('castrat')) return 'c'
  return 'a'
}

function normalizeRecord(record, index) {
  const date = dateKey(record.d ?? record.date ?? record.service_date ?? record.incident_date ?? record.report_date ?? record.reported_at ?? record.recorded_at ?? record.created_at)
  if (!date) throw new Error('A dashboard record is missing its date.')

  const rawBarangay = record.b ?? record.barangay ?? record.client?.barangay
  const barangay = typeof rawBarangay === 'number'
    ? BARANGAY_NAMES[rawBarangay] || `Barangay ${rawBarangay + 1}`
    : rawBarangay?.name || rawBarangay || 'Unspecified'

  const headCountTotal = record.head_counts && typeof record.head_counts === 'object'
    ? Object.values(record.head_counts).reduce((total, count) => total + (Number(count) || 0), 0)
    : undefined
  const quantityValue = Number(record.q ?? record.quantity ?? record.head_count ?? record.animals_count ?? headCountTotal ?? record.animal?.head_count ?? 1)
  return {
    ...record,
    id: record.id ?? index,
    category: recordCategory(record),
    date,
    hour: Number(record.h ?? record.hour ?? 0),
    quantity: Number.isFinite(quantityValue) && quantityValue >= 0 ? quantityValue : 1,
    barangay: String(barangay),
    clientName: record.f ?? record.client?.name ?? record.owner_name ?? record.owner ?? record.reporter_name ?? '—',
    species: record.sp ?? record.animal?.species ?? record.species ?? record.animal?.name ?? record.animal_name ?? 'Unknown',
    treatment: record.ty ?? record.treatment_type ?? record.service ?? record.type_label ?? record.report_type ?? record.details ?? 'Service recorded',
    time: record.time ?? record.t ?? record.created_at ?? '',
  }
}

function optionalList(payload, keys) {
  for (const key of keys) {
    if (Array.isArray(payload?.[key])) return payload[key]
    if (Array.isArray(payload?.data?.[key])) return payload.data[key]
  }
  return []
}

function listFrom(payload, keys, label) {
  if (Array.isArray(payload)) return payload
  for (const key of keys) {
    if (Array.isArray(payload?.[key])) return payload[key]
    if (Array.isArray(payload?.data?.[key])) return payload.data[key]
  }
  if (Array.isArray(payload?.data)) return payload.data
  throw new Error(`The dashboard ${label} response has an unexpected format.`)
}

function numberFrom(source, keys, fallback) {
  for (const key of keys) {
    const rawValue = source?.[key]
    if (rawValue === null || rawValue === undefined || rawValue === '') continue
    const value = Array.isArray(rawValue) ? rawValue.length : Number(rawValue)
    if (Number.isFinite(value)) return value
  }
  return fallback
}

function sparkFor(rows, predicate = () => true, useQuantity = false) {
  const end = new Date()
  return Array.from({ length: 7 }, (_, index) => {
    const date = new Date(end.getFullYear(), end.getMonth(), end.getDate() - (6 - index))
    const key = localDate(date)
    const value = rows
      .filter((record) => record.date === key && predicate(record))
      .reduce((sum, record) => sum + (useQuantity ? record.quantity : 1), 0)
    return {
      label: index === 6 ? 'Today' : new Intl.DateTimeFormat('en', { weekday: 'narrow' }).format(date),
      value,
      active: index === 6,
    }
  })
}

function comparisonFor(spark) {
  const today = Number(spark[spark.length - 1]?.value) || 0
  const yesterday = Number(spark[spark.length - 2]?.value) || 0
  if (!yesterday) {
    return {
      text: today ? 'New activity today' : 'No activity yesterday',
      tone: 'up',
    }
  }
  if (today === yesterday) return { text: 'Same as yesterday', tone: 'up' }

  const change = Math.round((Math.abs(today - yesterday) / yesterday) * 100)
  return {
    text: `${change}% ${today < yesterday ? 'fewer' : 'more'} than yesterday`,
    tone: today < yesterday ? 'dn' : 'up',
  }
}

export function useDashboard() {
  const router = useRouter()
  const auth = useAuthStore()
  const period = ref('today')
  const category = ref('a')
  const metric = ref('r')
  const customFrom = ref(localDate(new Date()))
  const customTo = ref(localDate(new Date()))
  const summary = ref({})
  const records = ref([])
  const recordCount = ref(0)
  const reports = ref([])
  const trendRecords = ref([])
  const trendReports = ref([])
  const upcomingBookings = ref([])
  const events = ref([])
  const loading = ref(false)
  const error = ref('')
  let requestNumber = 0

  const dateRange = computed(() => rangeFor(period.value, customFrom.value, customTo.value))
  const filteredRecords = computed(() => records.value.filter((record) => (
    record.date >= dateRange.value.from
    && record.date <= dateRange.value.to
    && (category.value === 'a' || record.category === category.value)
  )))
  const filteredReports = computed(() => reports.value.filter((record) => (
    record.date >= dateRange.value.from
    && record.date <= dateRange.value.to
    && (category.value === 'a' || record.category === category.value)
  )))
  const displayedRecords = computed(() => metric.value === 'p' ? filteredReports.value : filteredRecords.value)
  const categoryLabel = computed(() => CATEGORY_LABELS[category.value])
  const metricLabel = computed(() => metric.value === 'q' ? 'animals' : metric.value === 'p' ? 'reports' : 'records')

  const walkInRecords = computed(() => filteredRecords.value.filter((record) => (
    record.walk_in === true
    || record.source === 'walk-in'
    || record.source === 'Walk-in'
    || !record.booking_id
  )))

  const walkIns = computed(() => numberFrom(
    summary.value,
    ['walk_ins', 'walkIns', 'walkin_count'],
    walkInRecords.value.reduce((sum, record) => sum + (metric.value === 'q' ? record.quantity : 1), 0),
  ))

  const walkInsByDay = computed(() => {
    const end = new Date()
    const days = Array.from({ length: 7 }, (_, index) => {
      const date = new Date(end.getFullYear(), end.getMonth(), end.getDate() - (6 - index))
      return localDate(date)
    })
    return days.map((date) => ({
      label: date === localDate(end) ? 'Today' : new Intl.DateTimeFormat('en', { weekday: 'short' }).format(new Date(`${date}T00:00:00`)),
      value: trendRecords.value
        .filter((record) => record.date === date && (
          record.walk_in === true
          || record.source === 'walk-in'
          || record.source === 'Walk-in'
          || !record.booking_id
        ))
        .reduce((sum, record) => sum + (metric.value === 'q' ? record.quantity : 1), 0),
      active: date === localDate(end),
    }))
  })

  const animalStats = computed(() => {
    const aggregate = summary.value.animal_stats
    if (aggregate) {
      const rows = (items) => (Array.isArray(items) ? items : []).map((item) => [
        item.species || 'Unknown',
        Number(item.total) || 0,
      ])
      return {
        pets: rows(aggregate.pets),
        livestock: rows(aggregate.livestock).slice(0, 6),
        petTotal: numberFrom(aggregate, ['pet_total'], 0),
        livestockTotal: numberFrom(aggregate, ['livestock_total'], 0),
      }
    }

    const species = new Map()
    displayedRecords.value.forEach((record) => {
      const current = species.get(record.species) || 0
      species.set(record.species, current + (metric.value === 'q' ? record.quantity : 1))
    })
    const rows = [...species.entries()].sort((a, b) => b[1] - a[1])
    const pets = rows.filter(([name]) => ['dog', 'cat'].includes(name.toLowerCase()))
    const livestock = rows.filter(([name]) => !['dog', 'cat'].includes(name.toLowerCase()))
    return {
      pets,
      livestock: livestock.slice(0, 6),
      petTotal: pets.reduce((sum, row) => sum + row[1], 0),
      livestockTotal: livestock.reduce((sum, row) => sum + row[1], 0),
    }
  })

  const barangayRanking = computed(() => {
    const counts = new Map(BARANGAY_NAMES.map((name) => [name, 0]))
    const barangays = summary.value.barangays ?? summary.value.heatmap?.barangays
    const supplied = Array.isArray(barangays) ? barangays : []
    supplied.forEach((barangay) => {
      const name = barangay.name ?? barangay.barangay
      if (name) counts.set(name, Number(barangay.total ?? barangay.count ?? barangay.services_total ?? 0))
    })
    if (!supplied.length) {
      displayedRecords.value.forEach((record) => {
        counts.set(record.barangay, (counts.get(record.barangay) || 0) + (metric.value === 'q' ? record.quantity : 1))
      })
    }
    return [...counts.entries()].map(([name, value]) => ({ name, value }))
  })

  const serviceCounts = computed(() => ['v', 'c', 'l'].map((key) => ({
    key,
    label: ({ v: 'Vaccination', c: 'Castration', l: 'Medication & livestock' })[key],
    value: displayedRecords.value
      .filter((record) => record.category === key)
      .reduce((sum, record) => sum + (metric.value === 'q' ? record.quantity : 1), 0),
  })))

  const stockItems = computed(() => {
    const raw = summary.value.stocks ?? summary.value.medicines ?? summary.value.available_medicines
    const rows = Array.isArray(raw)
      ? raw
      : Array.isArray(raw?.items)
        ? raw.items
        : Array.isArray(raw?.categories)
          ? raw.categories
          : []
    return rows.map((item) => ({
      name: item.name ?? item.medicine_name ?? item.category ?? 'Other',
      count: Number(item.available_units ?? item.remaining_units ?? item.quantity ?? item.count ?? 0),
      needsAttention: Boolean(item.needs_attention ?? item.low_stock),
    }))
  })
  const stockAttention = computed(() => numberFrom(
    summary.value,
    ['stock_attention', 'low_stock_count', 'needs_attention', 'low_stock_alerts'],
    stockItems.value.filter((item) => item.needsAttention).length,
  ))

  const kpis = computed(() => {
    const source = summary.value.kpis || summary.value.metrics || summary.value
    const petTotal = numberFrom(source, ['pets', 'pet_count'], animalStats.value.petTotal)
    const livestockTotal = numberFrom(source, ['livestock', 'livestock_heads', 'livestock_count'], animalStats.value.livestockTotal)
    const animalSpark = sparkFor(trendRecords.value, () => true, true)
    const petSpark = sparkFor(trendRecords.value, (record) => ['dog', 'cat'].includes(String(record.species).toLowerCase()), true)
    const livestockSpark = sparkFor(trendRecords.value, (record) => !['dog', 'cat'].includes(String(record.species).toLowerCase()), true)
    const incidentSpark = sparkFor(trendReports.value)
    const animalTrend = comparisonFor(animalSpark)
    const petTrend = comparisonFor(petSpark)
    const livestockTrend = comparisonFor(livestockSpark)
    const confirmedBookings = upcomingBookings.value.filter((booking) => (
      !booking.status || ['approved', 'confirmed'].includes(String(booking.status).toLowerCase())
    )).length
    const pendingBookings = numberFrom(
      source,
      ['pending_approval', 'pending_bookings', 'awaiting_approval'],
      upcomingBookings.value.filter((booking) => String(booking.status || '').toLowerCase() === 'pending').length,
    )
    const openIncidents = numberFrom(
      source,
      ['open_incidents'],
      reports.value.filter((report) => Number(report.status) < 2).length,
    )
    return [
      {
        key: 'animals',
        label: 'All animals',
        value: numberFrom(source, ['all_animals', 'animals', 'total_animals'], petTotal + livestockTotal),
        subtitle: animalTrend.text,
        subtitleTone: animalTrend.tone,
        spark: animalSpark,
        icon: 'paw',
      },
      {
        key: 'bookings',
        label: 'Bookings',
        value: numberFrom(source, ['bookings', 'total_bookings'], upcomingBookings.value.length),
        subtitle: `${confirmedBookings} confirmed`,
        pending: pendingBookings,
        icon: 'book',
      },
      {
        key: 'pets',
        label: 'Pets',
        value: petTotal,
        subtitle: petTrend.text,
        subtitleTone: petTrend.tone,
        spark: petSpark,
        icon: 'cat',
      },
      {
        key: 'livestock',
        label: 'Livestock',
        value: livestockTotal,
        subtitle: livestockTrend.text,
        subtitleTone: livestockTrend.tone,
        spark: livestockSpark,
        icon: 'home',
      },
      {
        key: 'incidents',
        label: 'Incidents',
        value: numberFrom(source, ['incidents', 'reports', 'total_reports', 'open_incidents'], reports.value.length),
        subtitle: `${openIncidents.toLocaleString()} still open`,
        spark: incidentSpark,
        icon: 'warn',
        danger: true,
      },
    ]
  })

  const charts = computed(() => {
    const byCategory = new Map()
    const bySpecies = new Map()
    const byDate = new Map()
    displayedRecords.value.forEach((record) => {
      const amount = metric.value === 'q' ? record.quantity : 1
      byCategory.set(CATEGORY_LABELS[record.category], (byCategory.get(CATEGORY_LABELS[record.category]) || 0) + amount)
      bySpecies.set(record.species, (bySpecies.get(record.species) || 0) + amount)
      byDate.set(record.date, (byDate.get(record.date) || 0) + amount)
    })
    const categoryRows = [...byCategory.entries()]
    const speciesRows = [...bySpecies.entries()].sort((a, b) => b[1] - a[1]).slice(0, 7)
    const dates = [...byDate.entries()].sort((a, b) => a[0].localeCompare(b[0]))
    return {
      trend: { labels: dates.map(([date]) => date), values: dates.map(([, value]) => value) },
      category: { labels: categoryRows.map(([name]) => name), values: categoryRows.map(([, value]) => value) },
      species: { labels: speciesRows.map(([name]) => name), values: speciesRows.map(([, value]) => value) },
    }
  })

  const recentActivity = computed(() => displayedRecords.value
    .slice()
    .sort((a, b) => `${b.date} ${b.time}`.localeCompare(`${a.date} ${a.time}`))
    .slice(0, 10))

  async function loadDashboard() {
    const currentRequest = ++requestNumber
    loading.value = true
    error.value = ''
    try {
      const params = {
        ...dateRange.value,
        program: category.value === 'a' ? 'all' : category.value,
      }
      const summaryPayload = await dashboardApi.summary(params)
      if (currentRequest !== requestNumber) return

      const recordRows = listFrom(summaryPayload, ['records', 'latest_records'], 'records')
      records.value = recordRows.map(normalizeRecord)
      recordCount.value = numberFrom(summaryPayload, ['records_count'], recordRows.length)
      summary.value = {
        ...summaryPayload,
        barangays: summaryPayload.heatmap?.barangays || [],
      }
      reports.value = optionalList(summaryPayload.heatmap, ['incidents']).map(normalizeRecord)
      trendRecords.value = optionalList(summaryPayload, ['trend_records']).map(normalizeRecord)
      trendReports.value = optionalList(summaryPayload, ['trend_incidents']).map(normalizeRecord)
      upcomingBookings.value = listFrom(summaryPayload, ['upcoming_bookings'], 'appointments')
      events.value = listFrom(summaryPayload, ['ongoing_events'], 'events')
    } catch (requestError) {
      if (currentRequest !== requestNumber) return
      if (requestError.response?.status === 401) {
        auth.clearSession()
        await router.replace('/login')
        return
      }
      error.value = requestError.message || 'Unable to load dashboard data.'
    } finally {
      if (currentRequest === requestNumber) loading.value = false
    }
  }

  return {
    period,
    category,
    metric,
    customFrom,
    customTo,
    dateRange,
    categoryLabel,
    metricLabel,
    records: displayedRecords,
    recordCount,
    upcomingBookings,
    events,
    walkIns,
    walkInsByDay,
    animalStats,
    barangayRanking,
    serviceCounts,
    stockItems,
    stockAttention,
    kpis,
    charts,
    recentActivity,
    loading,
    error,
    loadDashboard,
  }
}
