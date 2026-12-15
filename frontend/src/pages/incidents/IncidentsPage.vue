<template>
  <div class="in-page">
    <!-- Page header -->
    <div class="in-head">
      <div>
        <div class="in-accent" />
        <h1 class="in-title">Reported Incidents</h1>
        <p class="in-sub">Incidents reported by the public.</p>
      </div>

      <div class="in-head-actions no-print">
        <q-btn
          v-if="authStore.can('heatmap.view')"
          unelevated
          no-caps
          class="in-btn"
          label="Heat map"
          to="/heatmap"
        />
        <q-btn
          unelevated
          no-caps
          class="in-btn"
          label="Filters"
          @click="filtersOpen = !filtersOpen"
        />
        <q-btn
          v-if="authStore.can('incidents.export')"
          unelevated
          no-caps
          class="in-btn"
          label="Print"
          @click="printList"
        />
        <q-btn-dropdown
          v-if="authStore.can('incidents.export')"
          unelevated
          no-caps
          class="in-btn"
          label="Export"
        >
          <q-list>
            <q-item clickable v-close-popup @click="exportExcel">
              <q-item-section avatar
                ><q-icon name="table_view"
              /></q-item-section>
              <q-item-section>Export Excel (.xlsx)</q-item-section>
            </q-item>
            <q-item clickable v-close-popup @click="exportCsv">
              <q-item-section avatar
                ><q-icon name="description"
              /></q-item-section>
              <q-item-section>Export CSV</q-item-section>
            </q-item>
          </q-list>
        </q-btn-dropdown>
        <q-btn
          v-if="authStore.can('incidents.create')"
          unelevated
          no-caps
          class="in-btn in-btn--solid"
          label="+ Add incident"
          @click="addModalOpen = true"
        />
      </div>
    </div>

    <SkeletonCards v-if="loading" :count="4" height="90px" />
    <ErrorState v-else-if="error" :message="error" @retry="loadData" />

    <template v-else>
      <!-- Summary cards -->
      <div class="in-kpis">
        <div class="in-kpi in-kpi--total" style="--c: #11703f">
          <div class="in-kpi-label">Total incidents</div>
          <div class="in-kpi-value">{{ incidents.length }}</div>
        </div>
        <div class="in-kpi" style="--c: #3d5a80">
          <div class="in-kpi-label">Received</div>
          <div class="in-kpi-value">{{ countBySt(0) }}</div>
        </div>
        <div class="in-kpi" style="--c: #e0a100">
          <div class="in-kpi-label">In progress</div>
          <div class="in-kpi-value">{{ countBySt(1) }}</div>
        </div>
        <div class="in-kpi" style="--c: #11703f">
          <div class="in-kpi-label">Resolved</div>
          <div class="in-kpi-value">{{ countBySt(2) }}</div>
        </div>
      </div>

      <!-- Search + date range -->
      <div class="in-toolbar no-print">
        <q-input
          v-model="search"
          outlined
          dense
          clearable
          class="in-search"
          placeholder="Search incident no., name or barangay..."
        >
          <template #prepend><q-icon name="search" size="18px" /></template>
        </q-input>

        <div class="in-range">
          <span>From</span>
          <input v-model="dateFrom" type="date" />
          <span>– To</span>
          <input v-model="dateTo" type="date" />
        </div>
      </div>

      <!-- Extra filters (opened with the Filters button) -->
      <div v-if="filtersOpen" class="in-filters no-print">
        <q-select

          use-input
          v-model="statusFilter"
          outlined
          dense
          emit-value
          map-options
          label="Status"
          class="in-filter"
          :options="[
            { label: 'All statuses', value: '' },
            { label: 'New / Received', value: 'new' },
            { label: 'In progress', value: 'acknowledged' },
            { label: 'Resolved', value: 'resolved' }
          ]"
        />
        <q-select

          use-input
          v-model="typeFilter"
          outlined
          dense
          emit-value
          map-options
          label="Type"
          class="in-filter"
          :options="[
            { label: 'All types', value: '' },
            ...INCIDENT_TYPES.map(t => ({ label: t.label, value: t.key }))
          ]"
        />
        <q-select

          use-input
          v-model="barangayFilter"
          outlined
          dense
          emit-value
          map-options
          label="Barangay"
          class="in-filter in-filter--wide"
          :options="[
            { label: 'All 23 barangays', value: '' },
            ...BARANGAY_NAMES.map(b => ({ label: b, value: b }))
          ]"
        />
        <q-btn
          flat
          dense
          no-caps
          color="primary"
          label="Reset"
          @click="resetFilters"
        />
      </div>

      <div class="in-count">
        <strong>{{ filteredIncidents.length }}</strong> of
        {{ incidents.length }} records
      </div>

      <!-- Table -->
      <div class="in-table-wrap">
        <table class="in-table">
          <thead>
            <tr>
              <th>No.</th>
              <th>Date</th>
              <th>Incident No.</th>
              <th>Reported by</th>
              <th>Address</th>
              <th>Type</th>
              <th>Animal</th>
              <th>Days open</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <tr
              v-for="(inc, idx) in visibleIncidents"
              :key="inc.id"
              class="in-row"
              @click="selectedIncident = inc"
            >
              <td>{{ idx + 1 }}</td>
              <td>{{ shortDate(inc.date) }}</td>
              <td>{{ inc.no }}</td>
              <td>
                <div class="in-strong">
                  {{ inc.name }}
                  <q-badge
                    v-if="isBanned(inc.contact)"
                    color="negative"
                    class="q-ml-xs"
                    label="Banned"
                  />
                </div>
                <div class="in-note">{{ inc.contact || '' }}</div>
              </td>
              <td>{{ addressOf(inc) }}</td>
              <td>
                <div class="in-strong">{{ typeLabel(inc.type) }}</div>
                <div v-if="typeNote(inc)" class="in-note">
                  {{ typeNote(inc) }}
                </div>
              </td>
              <td>{{ inc.animal }}</td>
              <td :class="{ 'is-late': isLate(inc) }">
                {{ daysOpen(inc) }} d
              </td>
              <td>
                <StatusPill :status="statusLabel(inc.status)" />
                <q-badge
                  v-if="inc.flag === 'dup'"
                  color="grey-7"
                  outline
                  class="q-ml-xs"
                  label="Duplicate"
                />
              </td>
            </tr>
            <tr v-if="!visibleIncidents.length">
              <td colspan="9" class="in-empty">
                No incidents match your search.
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div class="in-foot no-print">
        <span>
          Showing <strong>{{ visibleIncidents.length }}</strong> of
          <strong>{{ filteredIncidents.length }}</strong>
        </span>
        <q-btn
          v-if="visibleIncidents.length < filteredIncidents.length"
          unelevated
          no-caps
          class="in-btn in-btn--solid"
          :label="`Show ${PAGE_SIZE} more`"
          @click="visibleCount += PAGE_SIZE"
        />
      </div>
    </template>

    <!-- Incident Detail Drawer -->
    <AppDrawer
      :model-value="Boolean(selectedIncident)"
      :title="selectedIncident ? typeLabel(selectedIncident.type) : ''"
      :subtitle="
        selectedIncident
          ? `${selectedIncident.no} · ${statusLabel(selectedIncident.status)}`
          : ''
      "
      @update:model-value="
        v => {
          if (!v) selectedIncident = null
        }
      "
    >
      <div v-if="selectedIncident" class="q-gutter-md">
        <div class="row items-center justify-between">
          <StatusPill :status="statusLabel(selectedIncident.status)" />
          <q-btn
            outline
            dense
            no-caps
            color="primary"
            icon="map"
            label="View on Heat Map"
            to="/heatmap"
          />
        </div>

        <q-banner
          v-if="selectedIncident.flag === 'dup'"
          dense
          rounded
          class="bg-grey-2 text-grey-9"
        >
          Marked as duplicate (already reported) and closed.
        </q-banner>

        <q-banner
          v-if="banRecordOf(selectedIncident.contact)"
          dense
          rounded
          class="bg-red-1 text-red-10"
        >
          Reporter is banned ({{ banRecordOf(selectedIncident.contact).why }}).
        </q-banner>

        <q-list bordered separator class="rounded-borders">
          <q-item>
            <q-item-section>Animal</q-item-section>
            <q-item-section side class="text-weight-bold">
              {{ selectedIncident.animal }}
            </q-item-section>
          </q-item>
          <q-item>
            <q-item-section>Location</q-item-section>
            <q-item-section side>
              {{ selectedIncident.landmark }}, Brgy.
              {{ selectedIncident.barangay }}
            </q-item-section>
          </q-item>
          <q-item>
            <q-item-section>Reported By</q-item-section>
            <q-item-section side>
              {{ selectedIncident.name }} ({{
                selectedIncident.contact || '—'
              }})
            </q-item-section>
          </q-item>
          <q-item>
            <q-item-section>Details</q-item-section>
            <q-item-section side>{{ selectedIncident.details }}</q-item-section>
          </q-item>
        </q-list>

        <!-- Timeline -->
        <div>
          <div class="text-caption text-weight-bold text-primary q-mb-xs">
            HANDLING TIMELINE
          </div>
          <q-list bordered separator class="rounded-borders">
            <q-item>
              <q-item-section>Received</q-item-section>
              <q-item-section side>{{
                formatDate(selectedIncident.date)
              }}</q-item-section>
            </q-item>
            <q-item>
              <q-item-section>In Progress</q-item-section>
              <q-item-section side>
                {{
                  selectedIncident.ack
                    ? formatDate(selectedIncident.ack)
                    : 'Not yet'
                }}
              </q-item-section>
            </q-item>
            <q-item>
              <q-item-section>Resolved</q-item-section>
              <q-item-section side>
                {{
                  selectedIncident.closed
                    ? formatDate(selectedIncident.closed)
                    : 'Not yet'
                }}
              </q-item-section>
            </q-item>
          </q-list>
        </div>

        <!-- Photo Evidence Preview Carousel -->
        <div>
          <div class="row items-center justify-between q-mb-xs">
            <span class="text-caption text-weight-bold text-primary"
              >EVIDENCE PHOTOS</span
            >
            <q-btn
              flat
              dense
              no-caps
              size="sm"
              color="primary"
              icon="zoom_in"
              label="Expand lightbox"
              @click="lightboxOpen = true"
            />
          </div>
          <img
            :src="placeholderPhoto(selectedIncident, photoSlide)"
            alt="Incident evidence"
            class="vrms-evidence-photo"
          />
          <div class="row justify-center q-gutter-xs q-mt-xs">
            <q-btn
              v-for="n in [0, 1, 2]"
              :key="n"
              round
              dense
              size="xs"
              :color="photoSlide === n ? 'primary' : 'grey-4'"
              :label="String(n + 1)"
              @click="photoSlide = n"
            />
          </div>
        </div>

        <!-- Triage Actions -->
        <div class="row q-gutter-sm">
          <q-btn
            v-if="
              authStore.can('incidents.resolve') && selectedIncident.st === 0
            "
            color="primary"
            unelevated
            no-caps
            label="Mark as in progress"
            @click="changeStatus(selectedIncident, 'acknowledged')"
          />
          <q-btn
            v-if="
              authStore.can('incidents.resolve') && selectedIncident.st === 1
            "
            color="positive"
            unelevated
            no-caps
            label="Mark as resolved"
            @click="changeStatus(selectedIncident, 'resolved')"
          />
          <q-btn
            v-if="
              authStore.can('incidents.resolve') && selectedIncident.st === 2
            "
            outline
            no-caps
            color="primary"
            label="Reopen incident"
            @click="changeStatus(selectedIncident, 'new')"
          />
          <q-btn
            v-if="
              authStore.can('incidents.resolve') &&
              selectedIncident.flag !== 'dup'
            "
            outline
            no-caps
            color="grey-8"
            label="Flag duplicate"
            @click="flagDuplicate(selectedIncident)"
          />
          <q-btn
            v-if="
              authStore.can('incidents.ban') &&
              !banRecordOf(selectedIncident.contact)
            "
            outline
            no-caps
            color="negative"
            label="Ban reporter"
            @click="banTarget = selectedIncident"
          />
          <q-btn
            v-if="
              authStore.can('incidents.ban') &&
              banRecordOf(selectedIncident.contact)
            "
            outline
            no-caps
            color="positive"
            label="Lift ban"
            @click="liftBan(selectedIncident.contact)"
          />
          <q-btn
            v-if="authStore.can('incidents.delete')"
            flat
            no-caps
            color="negative"
            icon="delete"
            label="Delete"
            @click="deleteOpen = true"
          />
        </div>
      </div>
    </AppDrawer>

    <SubmitIncidentModal
      v-model="addModalOpen"
      :saving="saving"
      @submit="handleCreateIncident"
    />

    <BanReporterModal
      :incident="banTarget"
      :saving="saving"
      @close="banTarget = null"
      @submit="handleBanSubmit"
    />

    <AppModal
      v-model="lightboxOpen"
      :title="`Photo ${photoSlide + 1} of 3 · ${selectedIncident?.no || ''}`"
      max-width="720px"
    >
      <img
        v-if="selectedIncident"
        :src="placeholderPhoto(selectedIncident, photoSlide)"
        alt="Incident lightbox"
        class="full-width rounded-borders"
      />
    </AppModal>

    <ConfirmDialog
      v-model="deleteOpen"
      title="Delete Incident"
      message="Permanently delete this incident report?"
      confirm-label="Delete"
      danger
      @confirm="handleDeleteIncident"
    />
  </div>
</template>

<script setup>
import { computed, nextTick, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import SubmitIncidentModal from '@/components/heatmap/SubmitIncidentModal.vue'
import BanReporterModal from '@/components/incidents/BanReporterModal.vue'
import AppDrawer from '@/components/shared/AppDrawer.vue'
import AppModal from '@/components/shared/AppModal.vue'
import ConfirmDialog from '@/components/shared/ConfirmDialog.vue'
import ErrorState from '@/components/shared/ErrorState.vue'
import SkeletonCards from '@/components/shared/SkeletonCards.vue'
import StatusPill from '@/components/shared/StatusPill.vue'
import {
  BARANGAY_NAMES,
  INCIDENT_STATUSES,
  INCIDENT_TYPES
} from '@/config/constants'
import { logAction } from '@/services/audit-log/logger'
import {
  banReporter,
  createIncident,
  deleteIncident,
  fetchIncidents,
  unbanReporter,
  updateIncident
} from '@/services/incidents/incidentsService'
import { useAuthStore } from '@/stores/authStore'
import { downloadCsv, downloadXlsx, formatDate } from '@/utils/formatters'
import { useToast } from '@/utils/toast'

const PAGE_SIZE = 10

const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()
const toast = useToast()

const loading = ref(true)
const error = ref('')
const incidents = ref([])
const bans = ref([])

const search = ref(String(route.query.q || ''))
const statusFilter = ref(String(route.query.status || ''))
const typeFilter = ref(String(route.query.type || ''))
const barangayFilter = ref(String(route.query.barangay || ''))
const dateFrom = ref(String(route.query.from || ''))
const dateTo = ref(String(route.query.to || ''))

const filtersOpen = ref(
  Boolean(statusFilter.value || typeFilter.value || barangayFilter.value)
)
const visibleCount = ref(PAGE_SIZE)

const selectedIncident = ref(null)
const addModalOpen = ref(false)
const banTarget = ref(null)
const lightboxOpen = ref(false)
const deleteOpen = ref(false)
const photoSlide = ref(0)
const saving = ref(false)

function typeLabel(key) {
  return INCIDENT_TYPES.find(t => t.key === key)?.label || key
}

function statusLabel(key) {
  return INCIDENT_STATUSES.find(s => s.key === key)?.label || key
}

function countBySt(st) {
  return incidents.value.filter(i => i.st === st && !i.off).length
}

function banRecordOf(contact) {
  if (!contact) return null
  return bans.value.find(b => b.contact === contact) || null
}

function isBanned(contact) {
  return Boolean(banRecordOf(contact))
}

// "2026-11-29" -> "11/29/26"
function shortDate(date) {
  if (!date) return ''
  const [y, m, d] = String(date).slice(0, 10).split('-')
  return `${m}/${d}/${y.slice(2)}`
}

// "Near the rice field · Brgy. Busaon, Purok 6"
function addressOf(inc) {
  let purok = inc.purok ? String(inc.purok) : ''
  if (/^\d+$/.test(purok)) purok = `Purok ${purok}`
  const place = `Brgy. ${inc.barangay}${purok ? `, ${purok}` : ''}`
  return inc.landmark ? `${inc.landmark} · ${place}` : place
}

// Sub-label under the type, e.g. "Other / Animal cruelty"
function typeNote(inc) {
  return inc.typeOther || inc.otherType || ''
}

function daysOpen(inc) {
  const start = new Date(`${String(inc.date).slice(0, 10)}T00:00:00`)
  const end =
    inc.st === 2 && inc.closed
      ? new Date(`${String(inc.closed).slice(0, 10)}T00:00:00`)
      : new Date()
  return Math.max(0, Math.floor((end - start) / 86400000))
}

function isLate(inc) {
  return inc.st !== 2 && daysOpen(inc) >= 7
}

function placeholderPhoto(inc, idx) {
  const svg = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 420 220"><rect width="420" height="220" fill="#eef5f0"/><circle cx="210" cy="92" r="32" fill="#bcd9c5"/><rect x="140" y="138" width="140" height="14" rx="7" fill="#bcd9c5"/><text x="210" y="184" font-family="Arial" font-size="13" fill="#4f6d5a" text-anchor="middle">${inc.no} · Photo ${idx + 1} of 3 (${inc.animal})</text></svg>`
  return `data:image/svg+xml;utf8,${encodeURIComponent(svg)}`
}

const filteredIncidents = computed(() => {
  const q = search.value.trim().toLowerCase()
  return incidents.value.filter(item => {
    if (statusFilter.value && item.status !== statusFilter.value) return false
    if (typeFilter.value && item.type !== typeFilter.value) return false
    if (barangayFilter.value && item.barangay !== barangayFilter.value)
      return false
    const day = String(item.date).slice(0, 10)
    if (dateFrom.value && day < dateFrom.value) return false
    if (dateTo.value && day > dateTo.value) return false
    if (q) {
      const hay = [
        item.no,
        item.name,
        item.contact,
        item.barangay,
        item.landmark,
        item.animal,
        item.details
      ]
        .join(' ')
        .toLowerCase()
      if (!hay.includes(q)) return false
    }
    return true
  })
})

const visibleIncidents = computed(() =>
  filteredIncidents.value.slice(0, visibleCount.value)
)

function resetFilters() {
  search.value = ''
  statusFilter.value = ''
  typeFilter.value = ''
  barangayFilter.value = ''
  dateFrom.value = ''
  dateTo.value = ''
}

async function loadData() {
  loading.value = true
  error.value = ''
  try {
    const res = await fetchIncidents()
    incidents.value = res?.data || []
    bans.value = res?.bans || []

    const queryId = route.query.id
    if (queryId && !selectedIncident.value) {
      selectedIncident.value =
        incidents.value.find(i => i.id === queryId) || null
    } else if (selectedIncident.value) {
      selectedIncident.value =
        incidents.value.find(i => i.id === selectedIncident.value.id) || null
    }
  } catch (err) {
    error.value = err?.response?.data?.message || 'Unable to load incidents.'
  } finally {
    loading.value = false
  }
}

async function handleCreateIncident(payload) {
  saving.value = true
  try {
    const created = await createIncident(payload)
    await logAction(
      'Incidents',
      'Added incident',
      created.no,
      `Brgy. ${created.barangay}`
    )
    addModalOpen.value = false
    toast.success(`Logged incident ${created.no}.`)
    await loadData()
  } catch (err) {
    toast.error(err?.response?.data?.message || 'Could not log incident.')
  } finally {
    saving.value = false
  }
}

async function changeStatus(inc, status) {
  try {
    const updated = await updateIncident(inc.id, { status })
    await logAction(
      'Incidents',
      `Marked ${status}`,
      inc.no,
      `Brgy. ${inc.barangay}`
    )
    selectedIncident.value = updated
    toast.success(`${inc.no} updated.`)
    await loadData()
  } catch (err) {
    toast.error(err?.response?.data?.message || 'Could not update incident.')
  }
}

async function flagDuplicate(inc) {
  try {
    const updated = await updateIncident(inc.id, { flag: 'dup' })
    await logAction(
      'Incidents',
      'Flagged duplicate',
      inc.no,
      'Marked already reported'
    )
    selectedIncident.value = updated
    toast.success(`${inc.no} marked as duplicate.`)
    await loadData()
  } catch (err) {
    toast.error(err?.response?.data?.message || 'Could not flag duplicate.')
  }
}

async function handleBanSubmit(payload) {
  saving.value = true
  try {
    await banReporter(payload)
    await logAction('Incidents', 'Banned reporter', payload.name, payload.why)
    banTarget.value = null
    toast.success(`Banned reporter ${payload.name}.`)
    await loadData()
  } catch (err) {
    toast.error(err?.response?.data?.message || 'Could not ban reporter.')
  } finally {
    saving.value = false
  }
}

async function liftBan(contact) {
  try {
    await unbanReporter(contact)
    await logAction('Incidents', 'Lifted reporter ban', contact, '')
    toast.success('Reporter ban lifted.')
    await loadData()
  } catch (err) {
    toast.error(err?.response?.data?.message || 'Could not lift ban.')
  }
}

async function handleDeleteIncident() {
  if (!selectedIncident.value) return
  try {
    await deleteIncident(selectedIncident.value.id)
    await logAction(
      'Incidents',
      'Deleted incident',
      selectedIncident.value.no,
      ''
    )
    selectedIncident.value = null
    toast.success('Incident deleted.')
    await loadData()
  } catch (err) {
    toast.error(err?.response?.data?.message || 'Could not delete incident.')
  }
}

function buildExport() {
  const headers = [
    'Report No.',
    'Date',
    'Reporter',
    'Contact',
    'Barangay',
    'Landmark',
    'Type',
    'Animal',
    'Status'
  ]
  const rows = filteredIncidents.value.map(i => [
    i.no,
    i.date,
    i.name,
    i.contact,
    i.barangay,
    i.landmark,
    typeLabel(i.type),
    i.animal,
    statusLabel(i.status)
  ])
  return { headers, rows }
}

function exportCsv() {
  const { headers, rows } = buildExport()
  downloadCsv('vrms-incidents.csv', headers, rows)
  logAction(
    'Incidents',
    'Exported CSV',
    'Incident reports',
    `${rows.length} rows`
  )
}

function exportExcel() {
  const { headers, rows } = buildExport()
  downloadXlsx(
    'vrms-incidents.xls',
    'Tagum City Veterinary Office — Incident Reports',
    headers,
    rows
  )
  logAction(
    'Incidents',
    'Exported Excel',
    'Incident reports',
    `${rows.length} rows`
  )
}

// Show every row before printing so the printout is not cut at 10 rows.
async function printList() {
  visibleCount.value = Math.max(visibleCount.value, filteredIncidents.value.length)
  await nextTick()
  window.print()
}

watch(
  [search, statusFilter, typeFilter, barangayFilter, dateFrom, dateTo],
  ([q, st, tp, brgy, from, to]) => {
    visibleCount.value = PAGE_SIZE
    router.replace({
      query: {
        ...route.query,
        q: q || undefined,
        status: st || undefined,
        type: tp || undefined,
        barangay: brgy || undefined,
        from: from || undefined,
        to: to || undefined
      }
    })
  }
)

onMounted(loadData)
</script>

<style scoped lang="scss">
$green: #11703f;
$ink: #0f4d2e;
$muted: #5b7466;
$line: #dfe7e1;

.in-page {
  box-sizing: border-box;
  display: flex;
  flex-direction: column;
  height: 100vh;
  padding: 22px 28px 12px;
  overflow: hidden;
  color: $ink;
  font-family: Inter, system-ui, sans-serif;
}

/* header */
.in-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16px;
}
.in-accent {
  width: 20px;
  height: 3px;
  border-radius: 99px;
  background: #7c3aed;
  margin-bottom: 8px;
}
.in-title {
  margin: 0;
  font-family: inherit;
  font-size: 24px;
  line-height: 1.2;
  font-weight: 800;
  color: $green;
}
.in-sub {
  margin: 4px 0 0;
  font-size: 13px;
  color: $muted;
}
.in-head-actions {
  display: flex;
  align-items: center;
  gap: 10px;
}

/* buttons */
.in-btn {
  height: 35px;
  min-height: 35px;
  padding: 0 16px;
  border: 1px solid $line;
  border-radius: 8px;
  background: #fff;
  color: $ink;
  font-family: inherit;
  font-size: 12px;
  font-weight: 600;
}
.in-btn--solid {
  background: $green;
  border-color: $green;
  color: #fff;
}

/* summary cards */
.in-kpis {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 11px;
  margin: 14px 0 12px;
}
.in-kpi {
  height: 81px;
  box-sizing: border-box;
  padding: 14px 18px;
  background: #fff;
  border: 1px solid $line;
  border-left: 3px solid var(--c);
  border-radius: 12px;
}
.in-kpi--total {
  background: #eef7f0;
  border: 2px solid var(--c);
}
.in-kpi-label {
  font-size: 12px;
  color: $muted;
}
.in-kpi-value {
  margin-top: 4px;
  font-size: 26px;
  line-height: 1.2;
  font-weight: 800;
  color: $ink;
}

/* toolbar */
.in-toolbar {
  display: flex;
  align-items: center;
  gap: 12px;
}
.in-search {
  flex: 1 1 auto;
}
.in-search :deep(.q-field__control) {
  height: 40px;
  border-radius: 10px;
  background: #fff;
  font-size: 13px;
}
.in-range {
  display: flex;
  align-items: center;
  gap: 6px;
  height: 40px;
  box-sizing: border-box;
  padding: 0 12px;
  border: 1px solid $line;
  border-radius: 10px;
  background: #fff;
  font-size: 12px;
  color: $muted;
}
.in-range input {
  border: 0;
  background: transparent;
  font: inherit;
  color: $ink;
  outline: none;
}
.in-filters {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-top: 10px;
}
.in-filter {
  width: 190px;
}
.in-filter--wide {
  width: 230px;
}
.in-count {
  margin: 10px 0 8px;
  font-size: 12px;
}

/* table */
.in-table-wrap {
  flex: 1 1 auto;
  min-height: 0;
  overflow: auto;
  background: #fff;
  border: 1px solid $line;
  border-radius: 12px;
  scrollbar-width: thin;
}
.in-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 12px;
  line-height: 1.3;
  th {
    position: sticky;
    top: 0;
    z-index: 1;
    padding: 12px 14px;
    background: #dff0e4;
    color: $ink;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 0.6px;
    text-align: left;
    text-transform: uppercase;
  }
  td {
    padding: 10px 14px;
    border-top: 1px solid #e8eee9;
  }
  th:first-child,
  td:first-child {
    padding-left: 16px;
  }
}
.in-row {
  cursor: pointer;
  &:hover td {
    background: #f2f7f3;
  }
}
.in-strong {
  font-weight: 700;
}
.in-note {
  margin-top: 2px;
  font-size: 10px;
  color: $muted;
}
.is-late {
  color: #c62828;
  font-weight: 600;
}
.in-empty {
  padding: 28px;
  text-align: center;
  color: $muted;
}

/* footer */
.in-foot {
  display: flex;
  align-items: center;
  justify-content: space-between;
  min-height: 35px;
  margin-top: 12px;
  font-size: 12px;
}

.vrms-evidence-photo {
  width: 100%;
  border-radius: 10px;
  border: 1px solid var(--vrms-line);
}

@media (max-width: 1100px) {
  .in-page {
    display: block;
    height: auto;
    overflow-y: auto;
  }
  .in-head {
    flex-direction: column;
  }
  .in-kpis {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
  .in-table-wrap {
    max-height: 70vh;
  }
}

@media print {
  .in-page {
    height: auto;
    overflow: visible;
  }
  .in-table-wrap {
    overflow: visible;
  }
}
</style>