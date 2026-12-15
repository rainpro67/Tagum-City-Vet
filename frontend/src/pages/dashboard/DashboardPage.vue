<template>
  <div class="vrms-dashboard">
    <header class="dashboard-header">
      <h1>Dashboard</h1>

      <div class="dashboard-header-right">
        <div class="dashboard-clock">
          <div class="dashboard-clock-time">{{ clockTime }}</div>
          <div class="dashboard-clock-date">{{ clockDate }}</div>
          <div class="dashboard-clock-live">
            <i aria-hidden="true" />
            <strong>Live</strong>
            <span>· updated</span>
            <em>just now</em>
          </div>
        </div>
        <div class="dashboard-header-divider" />
        <q-select

          use-input
          v-model="period"
          class="dashboard-period"
          outlined
          dense
          options-dense
          emit-value
          map-options
          :options="periodOptions"
          aria-label="Dashboard date range"
        />
      </div>
    </header>

    <SkeletonCards v-if="loading" :count="5" height="180px" />
    <ErrorState v-else-if="error" :message="error" @retry="loadData" />

    <template v-else-if="summary">
      <section class="dashboard-kpis" aria-label="Daily summary">
        <article
          v-for="card in kpis"
          :key="card.label"
          class="dashboard-kpi"
          :class="{ 'dashboard-kpi-alert': card.alert }"
        >
          <div class="dashboard-kpi-top">
            <i class="dashboard-kpi-icon">
              <q-icon :name="card.icon" size="26px" />
            </i>
            <div class="dashboard-kpi-copy">
              <span>{{ card.label }}</span>
              <strong>{{ card.value }}</strong>
              <em :class="{ 'trend-down': card.trendDirection === 'down' }">
                {{ card.trend }}
              </em>
            </div>
          </div>

          <button
            v-if="card.label === 'Bookings' && pendingBookings"
            type="button"
            class="booking-waiting"
            :aria-label="`Review ${pendingBookings} bookings waiting for approval`"
            @click="navigate('/bookings?status=Pending')"
          >
            <b>{{ pendingBookings }}</b>
            <span>
              <strong>Waiting for approval</strong>
              <small
                >{{ pendingBookings === 1 ? 'Needs' : 'Need' }} a yes or
                no</small
              >
            </span>
          </button>

          <div
            v-else
            class="dashboard-week-bars"
            role="img"
            :aria-label="weekChartLabel(card.series)"
          >
            <div
              v-for="(day, index) in weekDays"
              :key="day.key"
              :class="{ today: index === weekDays.length - 1 }"
              :title="`${day.label}: ${card.series[index] || 0}`"
            >
              <p>
                <i :style="{ height: barHeight(card.series, index) }" />
              </p>
              <small>{{ day.label }}</small>
            </div>
          </div>
        </article>
      </section>

      <section class="dashboard-content-grid">
        <article class="dashboard-panel dashboard-walkins">
          <div class="walkins-copy">
            <i class="dashboard-panel-icon">
              <q-icon name="directions_walk" size="28px" />
            </i>
            <div>
              <span>Walk-ins</span>
              <strong>{{ walkInCount.toLocaleString() }}</strong>
              <small
                :class="{ 'trend-down': walkInTrend.direction === 'down' }"
              >
                {{ walkInTrend.text }}
              </small>
            </div>
          </div>
          <div
            class="walkins-chart"
            role="img"
            :aria-label="weekChartLabel(walkInSeries)"
          >
            <div
              v-for="(day, index) in weekDays"
              :key="day.key"
              :class="{ today: index === weekDays.length - 1 }"
              :title="`${day.label}: ${walkInSeries[index] || 0}`"
            >
              <p>
                <i :style="{ height: barHeight(walkInSeries, index) }" />
              </p>
              <small>{{ day.label }}</small>
            </div>
          </div>
        </article>

        <article class="dashboard-panel dashboard-appointments">
          <div class="appointments-heading">
            <h2>Next appointments</h2>
            <span v-if="appointments.length" class="upcoming-count">
              {{ appointments.length }} upcoming
            </span>
            <q-btn
              v-if="authStore.can('bookings.view')"
              flat
              dense
              no-caps
              label="See all →"
              class="appointments-see-all"
              @click="navigate('/bookings')"
            />
          </div>

          <div v-if="appointments.length" class="appointments-list">
            <div
              v-for="booking in appointments"
              :key="booking.id"
              class="appointment-row"
            >
              <span class="appointment-time">
                <b>{{ formatHourRange(booking.hour).split('–')[0] }}</b>
                <em>{{ appointmentDate(booking.date) }}</em>
              </span>
              <strong class="appointment-client">{{
                booking.clientName
              }}</strong>
              <span class="appointment-service">
                {{ appointmentDetails(booking) }}
              </span>
              <span class="appointment-location">
                {{ booking.location || booking.address }}
              </span>
            </div>
          </div>
          <p v-else class="appointments-empty">
            No upcoming confirmed appointments.
          </p>
        </article>

        <aside class="dashboard-side-panels">
          <section
            class="dashboard-panel dashboard-stocks"
            aria-label="Stocks"
            @click="navigate('/stocks')"
          >
            <div class="panel-heading">
              <h2>Stocks</h2>
              <span class="attention-badge">
                {{ lowStockCount }} {{ lowStockCount === 1 ? 'needs' : 'need' }}
                attention
              </span>
            </div>
            <p>Available medicines</p>
            <div class="stock-groups">
              <div v-for="stock in stockGroups" :key="stock.label">
                <span>{{ stock.label }}</span>
                <b>{{ stock.quantity.toLocaleString() }}</b>
              </div>
            </div>
          </section>

          <section class="dashboard-panel dashboard-events" aria-label="Events">
            <h2>Events</h2>
            <div v-if="displayEvents.length" class="event-list">
              <article
                v-for="event in displayEvents"
                :key="event.id"
                class="event-row"
              >
                <span
                  class="event-status"
                  :class="
                    eventDateStatus(event) === 'Ongoing'
                      ? 'ongoing'
                      : 'upcoming'
                  "
                >
                  <i />
                  {{ eventDateStatus(event) }}
                </span>
                <div class="event-copy">
                  <strong>{{ event.name }}</strong>
                  <span>
                    {{ event.location || event.barangay }}
                    · {{ eventDateLabel(event) }} · {{ eventTimeRange(event) }}
                  </span>
                </div>
                <q-btn
                  v-if="authStore.can('heatmap.view')"
                  outline
                  dense
                  no-caps
                  label="Locate on map"
                  class="event-locate"
                  @click="navigate('/heatmap')"
                />
              </article>
            </div>
            <p v-else class="events-empty">No upcoming events.</p>
          </section>
        </aside>

        <section class="dashboard-panel dashboard-animal-stats">
          <div class="panel-heading">
            <h2>Animals Statistics</h2>
            <span class="animal-total"
              >{{ totalAnimals.toLocaleString() }} total</span
            >
          </div>
          <div class="animals-stacked-bar" aria-hidden="true">
            <i :style="{ width: `${petPercentage}%` }" />
          </div>
          <div class="animals-legend">
            <span>
              <i class="pet-dot" />
              Pets: {{ petTotal.toLocaleString() }} ({{
                petPercentage.toFixed(1)
              }}%)
            </span>
            <span>
              <i class="livestock-dot" />
              Livestock: {{ livestockTotal.toLocaleString() }} ({{
                livestockPercentage.toFixed(1)
              }}%)
            </span>
          </div>

          <div class="animal-breakdowns">
            <div>
              <div class="animal-subheading">
                <h3>Pets</h3>
                <em>{{ petTotal.toLocaleString() }} total</em>
              </div>
              <div class="species-list">
                <div v-for="species in petSpecies" :key="species.name">
                  <span>{{ species.name }}</span>
                  <i
                    ><b
                      :style="{
                        width: `${speciesPercentage(species, petSpecies)}%`
                      }"
                  /></i>
                  <strong>{{ species.count.toLocaleString() }}</strong>
                </div>
              </div>
            </div>

            <div>
              <div class="animal-subheading">
                <h3>Livestock</h3>
                <em>{{ livestockTotal.toLocaleString() }} total</em>
              </div>
              <div class="species-list livestock-species">
                <div v-for="species in livestockSpecies" :key="species.name">
                  <span>{{ species.name }}</span>
                  <i
                    ><b
                      :style="{
                        width: `${speciesPercentage(species, livestockSpecies)}%`
                      }"
                  /></i>
                  <strong>{{ species.count.toLocaleString() }}</strong>
                </div>
              </div>
            </div>
          </div>
        </section>

        <section class="dashboard-panel dashboard-ranking">
          <div class="ranking-heading">
            <h2>{{
              rankDirection === 'least'
                ? 'Barangays with least attention'
                : 'Barangays with most attention'
            }}</h2>
            <button
              type="button"
              class="ranking-reverse"
              :aria-label="
                rankDirection === 'least'
                  ? 'Reverse order'
                  : 'Show least attention first'
              "
              @click="
                rankDirection = rankDirection === 'least' ? 'most' : 'least'
              "
            >
              ⇅
            </button>
            <div class="ranking-tabs">
              <button
                type="button"
                :class="{ active: rankMode === 'barangays' }"
                @click="rankMode = 'barangays'"
              >
                Barangays
              </button>
              <button
                type="button"
                :class="{ active: rankMode === 'recent' }"
                @click="rankMode = 'recent'"
              >
                Recent
              </button>
            </div>
          </div>
          <div class="ranking-list">
            <button
              v-for="(barangay, index) in rankedBarangays"
              :key="barangay.name"
              type="button"
              class="ranking-row"
              :title="rankValueLabel(barangay)"
              @click="navigate('/heatmap')"
            >
              <span class="ranking-number">{{ index + 1 }}</span>
              <span class="ranking-bar-cell">
                <span>{{ barangay.name }}</span>
                <i>
                  <b :style="{ width: `${rankBarWidth(barangay)}%` }" />
                </i>
              </span>
              <strong>{{ rankValue(barangay) }}</strong>
            </button>
          </div>
        </section>
      </section>
    </template>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import ErrorState from '@/components/shared/ErrorState.vue'
import SkeletonCards from '@/components/shared/SkeletonCards.vue'
import { fetchBookings } from '@/services/bookings/bookingsService'
import { fetchClients } from '@/services/client-records/clientsService'
import { fetchDashboardSummary } from '@/services/dashboard/dashboardService'
import { fetchEvents } from '@/services/events/eventsService'
import { fetchHeatmapData } from '@/services/heatmap/heatmapService'
import { fetchIncidents } from '@/services/incidents/incidentsService'
import { fetchReportRows } from '@/services/reports/reportsService'
import { fetchStocks } from '@/services/stocks/stocksService'
import { useAuthStore } from '@/stores/authStore'
import { formatDate, formatHourRange, toIsoDate } from '@/utils/formatters'

const router = useRouter()
const authStore = useAuthStore()
const period = ref('daily')
const periodOptions = [
  { label: 'Daily', value: 'daily' },
  { label: 'Weekly', value: 'weekly' },
  { label: 'Monthly', value: 'monthly' }
]

const loading = ref(true)
const error = ref('')
const summary = ref(null)
const bookings = ref([])
const stocks = ref([])
const events = ref([])
const clients = ref([])
const incidents = ref([])
const reports = ref([])
const barangays = ref([])
const clockNow = ref(new Date())
let clockTimer = null

const clockTime = computed(() =>
  clockNow.value.toLocaleTimeString('en-US', {
    hour: 'numeric',
    minute: '2-digit',
    second: '2-digit'
  })
)
const clockDate = computed(() =>
  clockNow.value.toLocaleDateString('en-US', {
    weekday: 'long',
    month: 'long',
    day: 'numeric',
    year: 'numeric'
  })
)
const today = computed(() => toIsoDate(clockNow.value))
const weekDays = computed(() =>
  Array.from({ length: 7 }, (_, index) => {
    const date = new Date(clockNow.value)
    date.setDate(date.getDate() - 6 + index)
    return {
      key: toIsoDate(date),
      label:
        index === 6
          ? 'Today'
          : date.toLocaleDateString('en-US', { weekday: 'short' }).slice(0, 1)
    }
  })
)

const petSpecies = computed(() => {
  const counts = new Map()
  for (const client of clients.value) {
    for (const pet of client.pets || []) {
      counts.set(pet.species, (counts.get(pet.species) || 0) + 1)
    }
  }
  return [...counts].map(([name, count]) => ({
    name: name === 'Dog' ? 'Dogs' : 'Cats',
    count
  }))
})

const livestockSpecies = computed(() => {
  const counts = new Map()
  for (const client of clients.value) {
    for (const animal of client.livestock || []) {
      counts.set(
        animal.species,
        (counts.get(animal.species) || 0) + Number(animal.headCount || 1)
      )
    }
  }
  return [...counts]
    .map(([name, count]) => ({ name, count }))
    .sort((a, b) => b.count - a.count)
    .slice(0, 6)
})

const petTotal = computed(() =>
  petSpecies.value.reduce((sum, species) => sum + species.count, 0)
)
const livestockTotal = computed(() =>
  livestockSpecies.value.reduce((sum, species) => sum + species.count, 0)
)
const totalAnimals = computed(() => petTotal.value + livestockTotal.value)
const petPercentage = computed(() =>
  totalAnimals.value ? (petTotal.value / totalAnimals.value) * 100 : 0
)
const livestockPercentage = computed(() => 100 - petPercentage.value)

function sumForDay(rows, day) {
  return rows.filter(row => row.date === day).length
}

const reportSeries = computed(() =>
  weekDays.value.map(day => sumForDay(reports.value, day.key))
)
const petReportSeries = computed(() =>
  weekDays.value.map(day =>
    sumForDay(
      reports.value.filter(
        row => row.pet || row.species === 'Dog' || row.species === 'Cat'
      ),
      day.key
    )
  )
)
const livestockReportSeries = computed(() =>
  weekDays.value.map(day =>
    sumForDay(
      reports.value.filter(
        row => row.species && !['Dog', 'Cat'].includes(row.species)
      ),
      day.key
    )
  )
)
const incidentSeries = computed(() =>
  weekDays.value.map(day => sumForDay(incidents.value, day.key))
)
const walkInSeries = reportSeries
const walkInCount = computed(() => sumForDay(reports.value, today.value))

function trendFor(series) {
  const previous = series[series.length - 2] || 0
  const current = series[series.length - 1] || 0
  if (!previous && !current)
    return { text: 'No activity yesterday or today', direction: 'up' }
  if (!previous) return { text: 'New activity today', direction: 'up' }
  const percent = Math.round((Math.abs(current - previous) / previous) * 100)
  return {
    text: `${current >= previous ? '▲' : '▼'} ${percent}% ${current >= previous ? 'more' : 'fewer'} than yesterday`,
    direction: current >= previous ? 'up' : 'down'
  }
}

const walkInTrend = computed(() => trendFor(walkInSeries.value))
const pendingBookings = computed(
  () => bookings.value.filter(booking => booking.status === 'Pending').length
)
const confirmedBookings = computed(
  () => bookings.value.filter(booking => booking.status === 'Approved').length
)
const openIncidents = computed(
  () =>
    incidents.value.filter(incident => incident.st !== 2 && !incident.off)
      .length
)
const kpis = computed(() => {
  const allBookings = bookings.value.length
  return [
    {
      label: 'All animals',
      value: totalAnimals.value.toLocaleString(),
      trend: `${petTotal.value.toLocaleString()} pets · ${livestockTotal.value.toLocaleString()} livestock`,
      icon: 'pets',
      series: reportSeries.value,
      trendDirection: 'up'
    },
    {
      label: 'Bookings',
      value: confirmedBookings.value.toLocaleString(),
      trend: `${confirmedBookings.value} of ${allBookings} bookings confirmed`,
      icon: 'event_available',
      series: weekDays.value.map(
        day => bookings.value.filter(booking => booking.date === day.key).length
      ),
      trendDirection: 'up'
    },
    {
      label: 'Pets',
      value: petTotal.value.toLocaleString(),
      trend: trendFor(petReportSeries.value).text,
      trendDirection: trendFor(petReportSeries.value).direction,
      icon: 'pets',
      series: petReportSeries.value
    },
    {
      label: 'Livestock',
      value: livestockTotal.value.toLocaleString(),
      trend: trendFor(livestockReportSeries.value).text,
      trendDirection: trendFor(livestockReportSeries.value).direction,
      icon: 'home',
      series: livestockReportSeries.value
    },
    {
      label: 'Incidents',
      value: incidents.value.length.toLocaleString(),
      trend: openIncidents.value
        ? `⚠ ${openIncidents.value} still open`
        : '✓ None still open',
      trendDirection: openIncidents.value ? 'down' : 'up',
      icon: 'warning_amber',
      series: incidentSeries.value,
      alert: true
    }
  ]
})

const lowStockCount = computed(() => summary.value?.kpis?.lowStockCount || 0)
const stockGroups = computed(() => {
  const categories = [
    {
      label: 'Vaccination',
      matches: stock => stock.category === 'vaccination'
    },
    { label: 'Anesthesia', matches: stock => stock.category === 'castration' },
    { label: 'Vitamins', matches: stock => /vitamin/i.test(stock.name || '') },
    {
      label: 'Others',
      matches: stock =>
        stock.category === 'others' ||
        (stock.category === 'livestock' && !/vitamin/i.test(stock.name || ''))
    }
  ]
  return categories.map(category => ({
    label: category.label,
    quantity: stocks.value
      .filter(category.matches)
      .reduce((sum, stock) => sum + Number(stock.quantity || 0), 0)
  }))
})

const appointments = computed(() => {
  const time = clockNow.value.getHours() + clockNow.value.getMinutes() / 60
  return bookings.value
    .filter(
      booking =>
        booking.status === 'Approved' &&
        (booking.date > today.value ||
          (booking.date === today.value && Number(booking.hour) >= time))
    )
    .slice()
    .sort(
      (a, b) =>
        a.date.localeCompare(b.date) ||
        Number(a.hour || 0) - Number(b.hour || 0)
    )
    .slice(0, 3)
})

const displayEvents = computed(() =>
  events.value
    .filter(event => event.status !== 'Completed' && event.date >= today.value)
    .slice()
    .sort((a, b) => a.date.localeCompare(b.date))
    .slice(0, 3)
)

function eventDateStatus(event) {
  return event.date <= today.value ? 'Ongoing' : 'Upcoming'
}

function eventDateLabel(event) {
  return event.date === today.value ? 'Today' : formatDate(event.date)
}

function eventTimeRange(event) {
  return `${formatHourRange(Number(event.startTime?.slice(0, 2) || 8)).split('–')[0]} – ${formatHourRange(Number(event.endTime?.slice(0, 2) || 16)).split('–')[1]}`
}

function appointmentDate(date) {
  if (date === today.value) return 'Today'
  const tomorrow = new Date(clockNow.value)
  tomorrow.setDate(tomorrow.getDate() + 1)
  if (date === toIsoDate(tomorrow)) return 'Tomorrow'
  return formatDate(date).replace(/, \d{4}$/, '')
}

function appointmentDetails(booking) {
  const animals = booking.animals || []
  if (!animals.length) return booking.service
  const species = [
    ...new Set(animals.map(animal => animal.species.toLowerCase()))
  ]
  return `${animals.length} ${species.join(', ')} · ${booking.service}`
}

function speciesPercentage(species, values) {
  const max = Math.max(1, ...values.map(value => value.count))
  return (species.count / max) * 100
}

const rankMode = ref('barangays')
const rankDirection = ref('least')
const rankedBarangays = computed(() => {
  const recentCounts = new Map()
  for (const incident of incidents.value) {
    if (incident.date < weekDays.value[0]?.key) continue
    recentCounts.set(
      incident.barangay,
      (recentCounts.get(incident.barangay) || 0) + 1
    )
  }

  return barangays.value
    .map(barangay => ({
      name: barangay.name,
      attention: Number(barangay.intensity || 0),
      recent: recentCounts.get(barangay.name) || 0
    }))
    .sort((a, b) => {
      const field = rankMode.value === 'recent' ? 'recent' : 'attention'
      const order =
        rankDirection.value === 'least'
          ? a[field] - b[field]
          : b[field] - a[field]
      return order || a.name.localeCompare(b.name)
    })
})

function rankValue(barangay) {
  return rankMode.value === 'recent' ? barangay.recent : barangay.attention
}

function rankValueLabel(barangay) {
  return rankMode.value === 'recent'
    ? `${barangay.recent} recent incidents`
    : `${barangay.attention} activity index`
}

function rankBarWidth(barangay) {
  const max = Math.max(1, ...rankedBarangays.value.map(item => rankValue(item)))
  return (rankValue(barangay) / max) * 100
}

function weekChartLabel(series) {
  return `Last 7 days: ${weekDays.value.map((day, index) => `${day.label} ${series[index] || 0}`).join(', ')}`
}

function barHeight(series, index) {
  const max = Math.max(1, ...series)
  return `${Math.max(9, Math.round(((series[index] || 0) / max) * 100))}%`
}

function navigate(path) {
  router.push(path)
}

async function loadData() {
  loading.value = true
  error.value = ''
  try {
    const [
      summaryResponse,
      mapResponse,
      bookingRows,
      stockResponse,
      eventRows,
      clientResponse,
      incidentResponse,
      vaccinationReports,
      castrationReports,
      livestockReports
    ] = await Promise.all([
      fetchDashboardSummary(),
      fetchHeatmapData(),
      fetchBookings(),
      fetchStocks(),
      fetchEvents(),
      fetchClients(),
      fetchIncidents(),
      fetchReportRows('vaccination'),
      fetchReportRows('castration'),
      fetchReportRows('livestock')
    ])
    summary.value = summaryResponse
    barangays.value = mapResponse?.data || []
    bookings.value = bookingRows
    stocks.value = stockResponse?.data || []
    events.value = eventRows
    clients.value = clientResponse?.data || []
    incidents.value = incidentResponse?.data || []
    reports.value = [
      ...vaccinationReports,
      ...castrationReports,
      ...livestockReports
    ]
  } catch (err) {
    error.value = err?.response?.data?.message || 'Unable to load dashboard.'
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  clockTimer = setInterval(() => {
    clockNow.value = new Date()
  }, 1000)
  loadData()
})

onBeforeUnmount(() => {
  if (clockTimer) clearInterval(clockTimer)
})
</script>

<style scoped lang="scss">
.vrms-dashboard {
  box-sizing: border-box;
  display: flex;
  height: 100vh;
  flex-direction: column;
  padding: 24px 28px 12px;
  overflow: hidden;
  background:
    radial-gradient(1100px 460px at 88% -12%, #e0f1e6 0, transparent 62%),
    #eef5f0;
  color: #14231a;
  font:
    14px/1.5 'Poppins',
    system-ui,
    sans-serif;

  :deep(h2),
  :deep(h3),
  :deep(h4) {
    line-height: 1.5;
  }
}

.dashboard-header {
  display: flex;
  flex: none;
  min-height: 76px;
  align-items: center;
  justify-content: space-between;
  gap: 24px;

  h1 {
    margin: 0;
    color: #136c3a;
    font-family: 'Poppins', system-ui, sans-serif;
    font-size: 46px;
    font-weight: 800;
    line-height: 1.05;
    letter-spacing: -0.02em;
  }
}

.dashboard-header-right {
  display: flex;
  align-items: center;
  gap: 0;
  margin-left: auto;
}

.dashboard-clock {
  flex: none;
  font-family: 'Figtree', 'Poppins', system-ui, sans-serif;
  text-align: right;
  white-space: nowrap;
  line-height: 1.18;
}

.dashboard-clock-time {
  min-width: 8.6ch;
  color: #136c3a;
  font-size: 32px;
  font-weight: 800;
  letter-spacing: 0.01em;
  font-variant-numeric: tabular-nums;
}

.dashboard-clock-date {
  margin-top: 1px;
  color: #66756c;
  font-size: 14.5px;
  font-weight: 500;
}

.dashboard-clock-live {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  gap: 6px;
  margin-top: 1px;
  color: #66756c;
  font-size: 13.5px;

  i {
    width: 9px;
    height: 9px;
    border-radius: 50%;
    background: #1f9d55;
    box-shadow: 0 0 0 0 rgba(31, 157, 85, 0.5);
    animation: live-pulse 2s infinite;
  }

  strong {
    color: #136c3a;
    font-weight: 700;
  }

  em {
    color: #1b2a21;
    font-style: normal;
    font-weight: 600;
  }
}

.dashboard-header-divider {
  align-self: stretch;
  width: 1.5px;
  margin: 6px 22px;
  border-radius: 2px;
  background: #d3e1d8;
}

.dashboard-period {
  width: 150px;
  flex: none;

  :deep(.q-field__control) {
    height: 46px;
    border-radius: 14px;
    background: #fff;
    font-family: 'Figtree', 'Poppins', sans-serif;
    font-size: 16px;
    font-weight: 700;
  }

  :deep(.q-field__control::before) {
    border-color: #e1eae4;
  }
}

.dashboard-kpis {
  display: grid;
  flex: none;
  grid-template-columns: repeat(5, minmax(0, 1fr));
  gap: 14px;
  margin-top: 16px;
}

.dashboard-kpi,
.dashboard-walkins,
.dashboard-appointments,
.dashboard-stocks {
  font-family: 'Figtree', 'Poppins', system-ui, sans-serif;
}

.dashboard-kpi {
  display: flex;
  min-width: 0;
  flex-direction: column;
  align-items: stretch;
  padding: 18px 18px 12px;
  overflow: hidden;
  border-radius: 20px;
  background: #fff;
  box-shadow:
    0 0 0 1px #e1eae4,
    0 2px 8px rgba(20, 60, 35, 0.05);
}

.dashboard-kpi-top {
  display: flex;
  min-width: 0;
  align-items: flex-start;
  gap: 16px;
}

.dashboard-kpi-icon {
  display: grid;
  width: 52px;
  height: 52px;
  flex: none;
  place-items: center;
  border-radius: 14px;
  background: #e6f2ea;
  color: #136c3a;
  font-style: normal;
}

.dashboard-kpi-copy {
  min-width: 0;
  flex: 1;

  span,
  strong,
  em {
    display: block;
  }

  span {
    overflow: hidden;
    color: #1b2a21;
    font-size: 17px;
    font-weight: 600;
    line-height: 1.2;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  strong {
    margin-top: 2px;
    color: #14231a;
    font-size: 36px;
    font-weight: 800;
    line-height: 1.1;
    letter-spacing: -0.01em;
  }

  em {
    margin-top: 6px;
    font-size: 14.5px;
    font-style: normal;
    font-weight: 600;
    line-height: 1.3;
    white-space: normal;
  }
}

.trend-down {
  color: #b4231a !important;
}

.dashboard-kpi-alert .dashboard-kpi-icon {
  background: #fdecea;
  color: #b4231a;
}

.dashboard-kpi-alert .dashboard-kpi-copy strong {
  color: #b4231a;
}

.dashboard-week-bars,
.walkins-chart {
  display: flex;
  align-items: flex-end;
  gap: 6px;
  min-width: 0;
}

.dashboard-week-bars {
  margin-top: 14px;
  padding-top: 12px;
  border-top: 1.5px dashed #d8e4dc;

  > div,
  .walkins-chart > div {
    display: flex;
    min-width: 0;
    flex: 1;
    flex-direction: column;
    align-items: center;
    gap: 6px;
  }

  > div:last-child {
    flex: 1.7;
  }

  p {
    display: flex;
    width: 100%;
    height: 40px;
    justify-content: center;
    align-items: flex-end;
    margin: 0;
  }

  i {
    display: block;
    width: 100%;
    max-width: 22px;
    border-radius: 5px;
    background: #cfe4d6;
  }

  small {
    color: #8a998f;
    font-size: 12px;
    font-weight: 500;
    line-height: 1;
  }

  .today i {
    background: #136c3a;
  }

  .today small {
    color: #14231a;
    font-size: 13px;
    font-weight: 800;
  }
}

.dashboard-kpi-alert .dashboard-week-bars i {
  background: #f6cdca;
}

.dashboard-kpi-alert .dashboard-week-bars .today i {
  background: #b4231a;
}

.dashboard-kpi-alert .dashboard-week-bars .today small {
  color: #b4231a;
}

.booking-waiting {
  display: flex;
  width: 100%;
  height: 73px;
  align-items: center;
  gap: 12px;
  margin-top: 14px;
  padding: 0 14px;
  border: 1.5px solid #f0c3bf;
  border-radius: 14px;
  background: #fdecea;
  color: #b4231a;
  cursor: pointer;
  font: inherit;
  text-align: left;

  > b {
    min-width: 20px;
    color: #b4231a;
    font-size: 32px;
    font-weight: 800;
    line-height: 1;
    text-align: center;
  }

  span {
    min-width: 0;
  }

  strong,
  small {
    display: block;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  strong {
    font-size: 14px;
    font-weight: 700;
    line-height: 1.25;
  }

  small {
    color: #8f3a34;
    font-size: 12px;
    font-weight: 600;
    line-height: 1.3;
  }

  &:hover {
    background: #fbdcd8;
    box-shadow: 0 0 0 2px #b4231a;
  }
}

.dashboard-content-grid {
  display: grid;
  min-height: 0;
  flex: 1 1 auto;
  grid-template-columns: repeat(6, minmax(0, 1fr)) minmax(300px, 2fr);
  grid-template-rows: auto minmax(0, 1fr);
  gap: 12px;
  margin-top: 12px;
}

.dashboard-panel {
  min-width: 0;
  border-radius: 20px;
  background: #fff;
  box-shadow:
    0 0 0 1px #e1eae4,
    0 2px 8px rgba(20, 60, 35, 0.05);
}

.dashboard-animal-stats,
.dashboard-ranking,
.dashboard-events {
  border-radius: 14px;
  box-shadow:
    0 1px 3px rgba(20, 60, 35, 0.08),
    0 0 0 1px #e0e8e3;
}

.dashboard-walkins {
  display: flex;
  min-height: 130px;
  grid-column: 1 / 4;
  grid-row: 1;
  align-items: center;
  gap: 16px;
  padding: 18px 20px;
  border: 1px solid #e1eae4;
  border-top: 4px solid #136c3a;
  box-shadow: 0 2px 8px rgba(20, 60, 35, 0.05);
}

.walkins-copy {
  display: flex;
  min-width: 0;
  flex: 1;
  align-items: center;
  gap: 14px;

  > div {
    min-width: 0;
  }

  span,
  strong,
  small {
    display: block;
  }

  span {
    color: #4a5a50;
    font-size: 17px;
    font-weight: 500;
    line-height: 1.25;
  }

  strong {
    color: #136c3a;
    font-size: 36px;
    font-weight: 800;
    line-height: 1.1;
  }

  small {
    margin-top: 6px;
    color: #136c3a;
    font-size: 14.5px;
    font-weight: 600;
    white-space: nowrap;
  }
}

.dashboard-panel-icon {
  display: grid;
  width: 52px;
  height: 52px;
  flex: none;
  place-items: center;
  border-radius: 14px;
  background: #e6f2ea;
  color: #136c3a;
}

.walkins-chart {
  align-self: stretch;
  flex: 0 0 44%;
  align-items: flex-end;
  padding-left: 20px;
  border-left: 1.5px dashed #d8e4dc;

  > div {
    display: flex;
    min-width: 0;
    flex: 1;
    flex-direction: column;
    align-items: center;
    gap: 6px;
  }

  > div:last-child {
    flex: 1.7;
  }

  p {
    display: flex;
    width: 100%;
    height: 54px;
    justify-content: center;
    align-items: flex-end;
    margin: 0;
  }

  i {
    display: block;
    width: 100%;
    max-width: 22px;
    border-radius: 5px;
    background: #cfe4d6;
  }

  small {
    color: #8a998f;
    font-size: 12px;
    line-height: 1;
  }

  .today i {
    background: #136c3a;
  }

  .today small {
    color: #14231a;
    font-size: 13px;
    font-weight: 800;
  }
}

.dashboard-appointments {
  display: flex;
  min-height: 130px;
  grid-column: 4 / 7;
  grid-row: 1;
  flex-direction: column;
  justify-content: center;
  gap: 4px;
  padding: 8px 16px;
  border: 1px solid #e1eae4;
  border-top: 4px solid #136c3a;
  box-shadow: 0 2px 8px rgba(20, 60, 35, 0.05);
}

.appointments-heading {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 10px;

  h2 {
    margin: 0;
    color: #14231a;
    font-size: 16.5px;
    font-weight: 700;
    white-space: nowrap;
  }
}

.upcoming-count {
  padding: 3px 12px;
  border-radius: 99px;
  background: #e6f2ea;
  color: #136c3a;
  font-size: 12.5px;
  font-weight: 600;
  white-space: nowrap;
}

.appointments-see-all {
  margin-left: auto;
  border: 1.5px solid #136c3a;
  border-radius: 10px;
  color: #136c3a;
  font-size: 13px;
  font-weight: 700;

  &:hover {
    background: #136c3a;
    color: #fff;
  }
}

.appointments-list {
  display: grid;
  gap: 5px;
}

.appointment-row {
  display: grid;
  min-width: 0;
  height: 26px;
  grid-template-columns: 128px 112px minmax(0, 1.3fr) minmax(0, 1fr);
  align-items: center;
  gap: 10px;
  padding: 0 10px;
  border-radius: 10px;
  background: #f1f7f3;

  .appointment-time {
    display: flex;
    align-items: baseline;
    gap: 6px;
    white-space: nowrap;

    b {
      color: #136c3a;
      font-size: 13.5px;
      font-weight: 800;
    }

    em {
      color: #66756c;
      font-size: 11px;
      font-style: normal;
      font-weight: 600;
    }
  }

  .appointment-client {
    overflow: hidden;
    color: #14231a;
    font-size: 14px;
    font-weight: 700;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .appointment-service,
  .appointment-location {
    overflow: hidden;
    color: #55655b;
    font-size: 12.5px;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .appointment-location {
    display: block;
    text-align: right;
  }
}

.appointments-empty {
  margin: 0;
  padding: 18px 0;
  color: #66756c;
  font-size: 14px;
  text-align: center;
}

.dashboard-side-panels {
  display: flex;
  min-height: 0;
  grid-column: 7;
  grid-row: 1 / 3;
  flex-direction: column;
  gap: 12px;
}

.dashboard-stocks {
  flex: none;
  padding: 18px 20px 12px;
  cursor: pointer;

  &:hover {
    box-shadow: 0 0 0 2px #136c3a;
  }

  > p {
    margin: 6px 0 2px;
    color: #66756c;
    font-size: 10.5px;
    font-weight: 700;
    letter-spacing: 0.07em;
    text-transform: uppercase;
  }
}

.panel-heading {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;

  h2 {
    margin: 0;
    color: #14231a;
    font-size: 18px;
    font-weight: 700;
  }
}

.attention-badge {
  padding: 3px 12px;
  border: 1px solid #f6c8c4;
  border-radius: 99px;
  background: #fdeceb;
  color: #b4372f;
  font-size: 12.5px;
  font-weight: 600;
  white-space: nowrap;
}

.stock-groups {
  > div {
    display: flex;
    justify-content: space-between;
    padding: 7px 0;
    border-top: 1px solid #edf2ee;
    color: #14231a;
    font-size: 15px;
    font-weight: 700;
  }

  > div:first-child {
    border-top: 0;
  }
}

.dashboard-events {
  display: flex;
  min-height: 0;
  flex: 1;
  flex-direction: column;
  gap: 8px;
  padding: 12px 14px;

  > h2 {
    margin: 0 0 2px;
    color: #14231a;
    font-size: 14px;
    font-weight: 700;
  }
}

.dashboard-animal-stats .panel-heading h2 {
  font-size: 14px;
}

.event-list {
  display: grid;
  min-height: 0;
  flex: 1;
  align-content: start;
  gap: 8px;
  overflow-y: auto;
  scrollbar-width: thin;
}

.event-row {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 8px;
  padding: 6px 10px;
  border: 1px solid #e1eae4;
  border-left: 4px solid #136c3a;
  border-radius: 10px;
}

.event-status {
  display: inline-flex;
  flex: none;
  align-items: center;
  gap: 6px;
  padding: 3px 8px;
  border-radius: 20px;
  background: #e3f3e8;
  color: #136c3a;
  font-size: 9.5px;
  font-weight: 700;
  letter-spacing: 0.04em;
  text-transform: uppercase;

  i {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: currentColor;
  }

  &.upcoming {
    background: #eef0f7;
    color: #4a5578;
  }
}

.event-copy {
  min-width: 0;
  flex: 1;

  strong,
  span {
    display: block;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  strong {
    color: #14231a;
    font-size: 12.5px;
    font-weight: 600;
  }

  span {
    color: #66756c;
    font-size: 11px;
  }
}

.event-locate {
  flex: none;
  padding: 0 8px;
  border: 1.5px solid #136c3a;
  border-radius: 22px;
  color: #136c3a;
  font-size: 10.5px;
  font-weight: 600;

  &:hover {
    background: #136c3a;
    color: #fff;
  }
}

.events-empty {
  margin: auto;
  color: #66756c;
  font-size: 12px;
}

.dashboard-animal-stats {
  display: flex;
  min-height: 0;
  grid-column: 1 / 4;
  grid-row: 2;
  flex-direction: column;
  gap: 6px;
  padding: 14px 16px;
  overflow: hidden;
}

.animal-total {
  padding: 3px 10px;
  border-radius: 999px;
  background: #e4f1e8;
  color: #136c3a;
  font-size: 11px;
  font-weight: 600;
}

.animals-stacked-bar {
  height: 8px;
  overflow: hidden;
  border-radius: 4px;
  background: #136c3a;

  i {
    display: block;
    height: 100%;
    background: #b4231a;
  }
}

.animals-legend {
  display: flex;
  flex-wrap: wrap;
  gap: 8px 14px;
  margin-bottom: 4px;
  font-size: 11px;

  span {
    white-space: nowrap;
  }

  i {
    display: inline-block;
    width: 7px;
    height: 7px;
    margin-right: 5px;
    border-radius: 50%;
  }

  .pet-dot {
    background: #b4231a;
  }

  .livestock-dot {
    background: #136c3a;
  }
}

.animal-breakdowns {
  display: grid;
  min-height: 0;
  grid-template-columns: 1fr 1fr;
  gap: 8px 28px;
}

.animal-subheading {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  margin: 2px 0 5px;

  h3 {
    margin: 0;
    font-size: 12.5px;
    font-weight: 600;
  }

  em {
    color: #b4231a;
    font-size: 11px;
    font-style: normal;
    font-weight: 600;
  }

  div:nth-child(2) & em {
    color: #136c3a;
  }
}

.species-list {
  display: grid;
  gap: 4px;

  > div {
    display: grid;
    grid-template-columns: 64px minmax(0, 1fr) 40px;
    align-items: center;
    gap: 8px;
    font-size: 11.5px;
  }

  > div > span {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  i {
    display: block;
    height: 6px;
    overflow: hidden;
    border-radius: 3px;
    background: #e8f0ea;
  }

  b {
    display: block;
    height: 100%;
    border-radius: inherit;
    background: #b4231a;
  }

  strong {
    font-weight: 700;
    text-align: right;
  }
}

.livestock-species b {
  background: #136c3a;
}

.dashboard-ranking {
  display: flex;
  min-height: 0;
  grid-column: 4 / 7;
  grid-row: 2;
  flex-direction: column;
  padding: 12px 14px;
}

.ranking-heading {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 6px 8px;
  margin-bottom: 6px;

  h2 {
    min-width: 0;
    flex: 1 1 100%;
    margin: 0;
    overflow: hidden;
    color: #14231a;
    font-size: 14px;
    font-weight: 700;
    text-overflow: ellipsis;
    white-space: nowrap;
  }
}

.ranking-reverse {
  order: 2;
  margin-left: auto;
  padding: 0 4px;
  border: 0;
  background: transparent;
  color: #66756c;
  cursor: pointer;
  font-size: 18px;
}

.ranking-tabs {
  display: flex;
  order: 1;
  overflow: hidden;
  border: 1px solid #dfe8e2;
  border-radius: 8px;

  button {
    padding: 4px 10px;
    border: 0;
    background: #fff;
    color: #66756c;
    cursor: pointer;
    font: inherit;
    font-size: 11.5px;

    &.active {
      background: #e3f3e8;
      color: #136c3a;
      font-weight: 600;
    }
  }
}

.ranking-list {
  min-height: 0;
  flex: 1;
  overflow-y: auto;
  padding-right: 4px;
  scrollbar-width: thin;
}

.ranking-row {
  display: grid;
  width: 100%;
  grid-template-columns: 16px minmax(0, 1fr) auto;
  align-items: center;
  gap: 8px;
  padding: 7px 0;
  border: 0;
  border-top: 1px solid #edf2ee;
  background: transparent;
  color: #14231a;
  cursor: pointer;
  font: inherit;
  font-size: 12.5px;
  text-align: left;

  &:first-child {
    border-top: 0;
  }

  &:hover {
    background: #f1f7f3;
  }

  > strong {
    min-width: 16px;
    font-size: 13px;
    text-align: right;
  }
}

.ranking-number {
  color: #66756c;
  font-size: 11px;
}

.ranking-bar-cell {
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;

  > span {
    display: block;
    overflow: hidden;
    text-overflow: ellipsis;
  }

  i {
    display: block;
    height: 5px;
    margin-top: 4px;
    overflow: hidden;
    border-radius: 4px;
    background: #e9efea;
  }

  b {
    display: block;
    height: 100%;
    border-radius: inherit;
    background: #136c3a;
  }
}

@keyframes live-pulse {
  0% {
    box-shadow: 0 0 0 0 rgba(31, 157, 85, 0.45);
  }

  70% {
    box-shadow: 0 0 0 7px rgba(31, 157, 85, 0);
  }

  100% {
    box-shadow: 0 0 0 0 rgba(31, 157, 85, 0);
  }
}

@media (max-width: 1500px) {
  .dashboard-kpi {
    padding: 16px 14px 11px;
  }

  .dashboard-kpi-top {
    gap: 12px;
  }

  .dashboard-kpi-icon {
    width: 46px;
    height: 46px;
  }

  .dashboard-kpi-copy {
    strong {
      font-size: 32px;
    }

    span {
      font-size: 16px;
    }

    em {
      font-size: 13.5px;
    }
  }

  .appointment-row {
    grid-template-columns: 124px 104px minmax(0, 1fr);

    .appointment-location {
      display: none;
    }
  }
}

@media (max-width: 1100px) {
  .vrms-dashboard {
    display: block;
    height: auto;
    min-height: 100vh;
    overflow-y: auto;
  }

  .dashboard-kpis {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .dashboard-content-grid {
    flex: none;
    height: auto;
    min-height: 0;
    grid-template-columns: 1fr;
    grid-template-rows: none;
  }

  .dashboard-walkins,
  .dashboard-appointments,
  .dashboard-side-panels,
  .dashboard-animal-stats,
  .dashboard-ranking {
    grid-column: 1;
    grid-row: auto;
  }

  .dashboard-side-panels {
    display: grid;
    grid-template-columns: 1fr 1fr;
  }

  .dashboard-events {
    min-height: 240px;
  }

  .dashboard-animal-stats,
  .dashboard-ranking {
    min-height: 300px;
  }
}

@media (max-width: 820px) {
  .vrms-dashboard {
    padding: 16px;
  }

  .dashboard-header {
    flex-wrap: wrap;
    align-items: flex-start;
  }

  .dashboard-header h1 {
    font-size: 34px;
  }

  .dashboard-header-right {
    width: 100%;
    justify-content: space-between;
  }

  .dashboard-header-divider {
    margin: 6px 12px;
  }

  .dashboard-kpis {
    grid-template-columns: 1fr;
  }

  .dashboard-kpi {
    min-height: 170px;
  }

  .dashboard-content-grid {
    grid-template-columns: 1fr;
  }

  .dashboard-walkins {
    flex-wrap: wrap;
  }

  .walkins-chart {
    min-height: 72px;
    flex-basis: 100%;
    padding: 12px 0 0;
    border-top: 1.5px dashed #d8e4dc;
    border-left: 0;
  }

  .dashboard-side-panels {
    grid-template-columns: 1fr;
  }

  .dashboard-appointments {
    min-height: 190px;
  }

  .appointment-row {
    height: auto;
    min-height: 30px;
    grid-template-columns: 1fr auto;
    padding: 5px 8px;

    .appointment-time {
      grid-column: 1 / -1;
    }

    .appointment-service {
      grid-column: 1;
    }

    .appointment-location {
      display: block;
      grid-column: 2;
    }
  }

  .animal-breakdowns {
    grid-template-columns: 1fr;
  }
}

@media (prefers-reduced-motion: reduce) {
  .dashboard-clock-live i {
    animation: none;
  }
}
</style>
