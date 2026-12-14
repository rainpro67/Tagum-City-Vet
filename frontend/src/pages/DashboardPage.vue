<template>
  <q-page class="vrms-page">
    <div class="vrms-page-header">
      <div>
        <div class="vrms-title-bar"></div>
        <h1 class="vrms-h1">{{ mapOpen ? 'Heat Map' : 'Dashboard' }}</h1>
        <p class="vrms-sub">
          {{ clockDate }} · {{ clockTime }}
        </p>
      </div>

      <div class="row items-center q-gutter-sm no-print">
        <q-btn-toggle
          v-model="program"
          dense
          unelevated
          no-caps
          toggle-color="primary"
          color="white"
          text-color="grey-8"
          :options="[
            { label: 'All Programs', value: 'all' },
            { label: 'Vaccination', value: 'v' },
            { label: 'Livestock', value: 'l' },
            { label: 'Castration', value: 'c' },
          ]"
        />
        <q-btn
          :unelevated="mapOpen"
          :outline="!mapOpen"
          color="primary"
          no-caps
          rounded
          :icon="mapOpen ? 'dashboard' : 'local_fire_department'"
          :label="mapOpen ? 'Back to Dashboard' : 'Open Heat Map'"
          @click="mapOpen = !mapOpen"
        />
      </div>
    </div>

    <div v-if="loading" class="row justify-center q-py-xl">
      <q-spinner color="primary" size="42px" />
    </div>

    <template v-else-if="data">
      <!-- Interactive Heat Map View -->
      <div v-if="mapOpen" class="q-mb-lg">
        <BarangayHeatMap
          :barangays="data.heatmap.barangays"
          :incidents="data.heatmap.incidents"
          :events="data.heatmap.events"
          :focus-incident-id="ui.focusIncidentId"
        />
      </div>

      <!-- KPI Cards -->
      <div class="row q-col-gutter-md q-mb-lg">
        <div v-for="kpi in kpiCards" :key="kpi.label" class="col-12 col-sm-6 col-md-3">
          <div class="vrms-card q-pa-md full-height cursor-pointer" @click="router.push(kpi.to)">
            <div class="row items-center justify-between q-mb-xs">
              <span class="text-caption text-weight-bold text-grey-7 text-uppercase">{{ kpi.label }}</span>
              <q-icon :name="kpi.icon" :color="kpi.color" size="22px" />
            </div>
            <div class="text-h4 text-weight-bold" style="color: var(--green-900)">{{ kpi.value }}</div>
            <div class="text-caption text-grey-7 q-mt-xs">{{ kpi.sub }}</div>
          </div>
        </div>
      </div>

      <!-- Charts & Upcoming -->
      <div class="row q-col-gutter-md q-mb-lg">
        <div class="col-12 col-md-6">
          <div class="vrms-card q-pa-md full-height">
            <div class="row items-center justify-between q-mb-md">
              <div>
                <div class="text-subtitle1 text-weight-bold text-primary">Services by Program</div>
                <div class="text-caption text-grey-7">Recorded veterinary treatments</div>
              </div>
              <q-btn flat dense no-caps color="primary" label="Open Reports" to="/reports" />
            </div>

            <div class="q-gutter-y-md">
              <div v-for="bar in programBars" :key="bar.label">
                <div class="row justify-between text-caption text-weight-bold q-mb-xs">
                  <span>{{ bar.label }}</span>
                  <span>{{ bar.count }}</span>
                </div>
                <q-linear-progress :value="bar.ratio" :color="bar.color" rounded size="10px" />
              </div>
            </div>

            <q-separator class="q-my-md" />
            <div class="text-caption text-weight-bold text-grey-7 text-uppercase q-mb-sm">By Species</div>
            <div class="row q-gutter-xs">
              <q-chip v-for="(cnt, sp) in data.charts.by_species" :key="sp" dense color="green-1" text-color="primary">
                <b>{{ sp }}</b>: {{ cnt }}
              </q-chip>
            </div>
          </div>
        </div>

        <div class="col-12 col-md-6">
          <div class="vrms-card q-pa-md full-height">
            <div class="row items-center justify-between q-mb-sm">
              <div>
                <div class="text-subtitle1 text-weight-bold text-primary">Next Appointments</div>
                <div class="text-caption text-grey-7">Upcoming clinic &amp; barangay bookings</div>
              </div>
              <q-btn flat dense no-caps color="primary" label="View Bookings" to="/bookings" />
            </div>

            <q-list separator dense>
              <q-item v-for="bk in data.upcoming_bookings" :key="bk.id" class="q-px-none">
                <q-item-section>
                  <q-item-label class="text-weight-bold">{{ bk.client?.name }} · {{ bk.service }}</q-item-label>
                  <q-item-label caption>{{ formatDate(bk.booking_date) }} · {{ bk.time_slot }} · {{ bk.visit_place }}</q-item-label>
                </q-item-section>
                <q-item-section side>
                  <span class="vrms-pill" :class="bk.status === 'Approved' ? 'vrms-pill--success' : 'vrms-pill--warning'">
                    {{ bk.status }}
                  </span>
                </q-item-section>
              </q-item>
              <q-item v-if="!data.upcoming_bookings.length">
                <q-item-section class="text-grey-6 text-center q-py-md">No upcoming appointments</q-item-section>
              </q-item>
            </q-list>
          </div>
        </div>
      </div>

      <!-- Ongoing Events & Latest Records -->
      <div class="row q-col-gutter-md">
        <div class="col-12 col-md-5">
          <div class="vrms-card q-pa-md full-height">
            <div class="row items-center justify-between q-mb-sm">
              <div class="text-subtitle1 text-weight-bold text-primary">Active Events</div>
              <q-btn flat dense no-caps color="primary" label="Manage Events" to="/events" />
            </div>
            <q-list separator dense>
              <q-item v-for="ev in data.ongoing_events" :key="ev.id" class="q-px-none">
                <q-item-section>
                  <q-item-label class="text-weight-bold">{{ ev.title }}</q-item-label>
                  <q-item-label caption>{{ ev.location }} · {{ formatDate(ev.event_date) }}</q-item-label>
                </q-item-section>
                <q-item-section side>
                  <span class="vrms-pill vrms-pill--success">{{ ev.status }}</span>
                </q-item-section>
              </q-item>
            </q-list>
          </div>
        </div>

        <div class="col-12 col-md-7">
          <div class="vrms-card q-pa-md full-height">
            <div class="row items-center justify-between q-mb-sm">
              <div class="text-subtitle1 text-weight-bold text-primary">Latest Service Records</div>
              <q-btn flat dense no-caps color="primary" label="All Reports" to="/reports" />
            </div>
            <q-markup-table flat dense separator="horizontal">
              <thead>
                <tr>
                  <th class="text-left">Date</th>
                  <th class="text-left">Client</th>
                  <th class="text-left">Animal</th>
                  <th class="text-left">Treatment</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="rec in data.latest_records" :key="rec.id">
                  <td>{{ formatDate(rec.service_date) }}</td>
                  <td>{{ rec.client?.name }}</td>
                  <td>{{ rec.animal?.name || 'Livestock' }} ({{ rec.animal?.species || 'Herd' }})</td>
                  <td>{{ rec.treatment_type }}</td>
                </tr>
              </tbody>
            </q-markup-table>
          </div>
        </div>
      </div>
    </template>
  </q-page>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import BarangayHeatMap from '@/components/BarangayHeatMap.vue'
import { formatDate } from '@/assets/tagumBarangays'
import { dashboardApi } from '@/services/vrmsService'
import { useUiStore } from '@/stores/ui'

const props = defineProps({
  initialMapOpen: { type: Boolean, default: false },
})

const router = useRouter()
const ui = useUiStore()

const mapOpen = ref(props.initialMapOpen)
const program = ref('all')
const loading = ref(true)
const data = ref(null)
const now = ref(new Date())

let clockTimer = null

const clockTime = computed(() => now.value.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit', second: '2-digit' }))
const clockDate = computed(() => now.value.toLocaleDateString('en-US', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' }))

const kpiCards = computed(() => {
  if (!data.value) return []
  const k = data.value.kpis
  return [
    { label: 'Clients & Animals', value: k.clients, sub: `${k.pets} pets · ${k.livestock_heads} livestock heads`, icon: 'pets', color: 'primary', to: '/clients' },
    { label: 'Vaccinations', value: k.vaccinations, sub: `${k.castrations} spay/neuter · ${k.livestock_treatments} livestock`, icon: 'vaccines', color: 'deep-purple', to: '/reports?prog=v' },
    { label: 'Open Incidents', value: k.open_incidents, sub: `${k.pending_bookings} pending bookings · ${k.ongoing_events} active events`, icon: 'warning_amber', color: 'negative', to: '/incidents' },
    { label: 'Stock Alerts', value: k.low_stock_alerts + k.expiring_stock_alerts, sub: `${k.low_stock_alerts} low stock · ${k.expiring_stock_alerts} expiring soon`, icon: 'inventory_2', color: 'warning', to: '/stocks' },
  ]
})

const programBars = computed(() => {
  if (!data.value) return []
  const p = data.value.charts.by_program
  const max = Math.max(1, p.v, p.l, p.c)
  return [
    { label: 'Anti-rabies Vaccination', count: p.v, ratio: p.v / max, color: 'deep-purple' },
    { label: 'Livestock Deworming & Vitamins', count: p.l, ratio: p.l / max, color: 'info' },
    { label: 'Spay / Neuter (Castration)', count: p.c, ratio: p.c / max, color: 'pink' },
  ]
})

async function loadSummary() {
  loading.value = true
  try {
    data.value = await dashboardApi.summary({ program: program.value })
  } finally {
    loading.value = false
  }
}

watch(() => props.initialMapOpen, (val) => {
  mapOpen.value = val
})
watch(program, loadSummary)

onMounted(() => {
  loadSummary()
  clockTimer = setInterval(() => { now.value = new Date() }, 1000)
})

onBeforeUnmount(() => {
  if (clockTimer) clearInterval(clockTimer)
})
</script>
