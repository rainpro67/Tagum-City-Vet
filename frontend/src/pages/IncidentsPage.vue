<template>
  <q-page class="vrms-page">
    <div class="vrms-page-header">
      <div>
        <div class="vrms-title-bar"></div>
        <h1 class="vrms-h1">Reported Incidents</h1>
        <p class="vrms-sub">Monitor animal bites, stray sightings, outbreaks, and field responses.</p>
      </div>

      <div class="row items-center q-gutter-sm no-print">
        <q-btn outline color="primary" no-caps rounded icon="local_fire_department" label="Heat map" to="/heat-map" />
        <q-btn outline color="grey-8" no-caps rounded icon="download" label="Export CSV" @click="exportCsv" />
        <q-btn outline color="grey-8" no-caps rounded icon="print" label="Print" @click="printPage" />
        <q-btn unelevated color="primary" no-caps rounded icon="add" label="Add incident" @click="addDialog = true" />
      </div>
    </div>

    <!-- Filters -->
    <div class="vrms-card q-pa-md q-mb-md no-print">
      <div class="row q-col-gutter-sm items-center">
        <div class="col-12 col-md-4">
          <q-input v-model="filters.q" dense outlined clearable placeholder="Search incident no., name or barangay..." @update:model-value="load">
            <template #prepend><q-icon name="search" /></template>
          </q-input>
        </div>
        <div class="col-6 col-md-3">
          <q-select
            v-model="filters.type"
            dense
            outlined
            emit-value
            map-options
            :options="[{ label: 'All types', value: 'all' }, ...INCIDENT_TYPES.map(t => ({ label: t.label, value: t.value }))]"
            @update:model-value="load"
          />
        </div>
        <div class="col-6 col-md-2">
          <q-select
            v-model="filters.status"
            dense
            outlined
            emit-value
            map-options
            :options="[
              { label: 'All status', value: 'all' },
              { label: 'New', value: 0 },
              { label: 'Acknowledged', value: 1 },
              { label: 'Resolved', value: 2 },
            ]"
            @update:model-value="load"
          />
        </div>
        <div class="col-12 col-md-3">
          <q-select
            v-model="filters.barangay"
            dense
            outlined
            :options="['all', ...BARANGAY_NAMES]"
            @update:model-value="load"
          />
        </div>
      </div>
    </div>

    <!-- Table -->
    <div class="vrms-table-wrap">
      <q-table
        flat
        :rows="rows"
        :columns="columns"
        row-key="id"
        :loading="loading"
        :pagination="{ rowsPerPage: 10 }"
      >
        <template #body-cell-type_label="{ row }">
          <q-td>
            <span class="vrms-pill" :style="{ background: '#f1f5f9', color: typeColor(row.type_index) }">
              {{ row.type_label }}
            </span>
          </q-td>
        </template>

        <template #body-cell-status="{ row }">
          <q-td>
            <span
              class="vrms-pill"
              :class="row.status === 2 ? 'vrms-pill--success' : row.status === 1 ? 'vrms-pill--info' : 'vrms-pill--danger'"
            >
              {{ statusLabel(row.status) }}
            </span>
          </q-td>
        </template>

        <template #body-cell-actions="{ row }">
          <q-td class="text-right no-print">
            <q-btn flat dense no-caps size="sm" color="primary" label="Inspect" @click="openDetail(row)" />
            <q-btn flat dense round size="sm" icon="place" color="secondary" title="View on Heat Map" @click="viewOnMap(row)" />
          </q-td>
        </template>
      </q-table>
    </div>

    <!-- Add Incident Dialog -->
    <q-dialog v-model="addDialog">
      <q-card class="vrms-dialog-card">
        <div class="vrms-dialog-head">
          <div class="text-subtitle1 text-weight-bold">Add Incident</div>
          <q-btn flat round dense icon="close" color="white" v-close-popup />
        </div>
        <q-form @submit.prevent="submitIncident">
          <q-card-section class="q-gutter-y-sm">
            <div class="row q-col-gutter-sm">
              <div class="col-12 col-sm-6">
                <q-select v-model="form.type_index" outlined dense emit-value map-options label="Type *" :options="INCIDENT_TYPES.map(t => ({ label: t.label, value: t.value }))" />
              </div>
              <div class="col-12 col-sm-6">
                <q-input v-model="form.animal" outlined dense label="Animal *" placeholder="e.g. Dog, Cat, Pig" />
              </div>
              <div class="col-12 col-sm-6">
                <q-select v-model="form.barangay" outlined dense label="Barangay *" :options="BARANGAY_NAMES" />
              </div>
              <div class="col-12 col-sm-6">
                <q-input v-model="form.purok" outlined dense label="Purok" placeholder="e.g. 3" />
              </div>
              <div class="col-12 col-sm-6">
                <q-input v-model="form.reporter_name" outlined dense label="Reporter name" placeholder="Optional" />
              </div>
              <div class="col-12 col-sm-6">
                <q-input v-model="form.contact" outlined dense label="Contact no." placeholder="09xx xxx xxxx" />
              </div>
              <div class="col-12">
                <q-input v-model="form.landmark" outlined dense label="Landmark" placeholder="Near the public market" />
              </div>
              <div class="col-12">
                <q-input v-model="form.details" outlined type="textarea" rows="3" label="What happened? *" />
              </div>
            </div>
          </q-card-section>
          <q-card-actions align="right" class="q-pa-md">
            <q-btn flat no-caps label="Cancel" v-close-popup />
            <q-btn unelevated color="primary" no-caps type="submit" label="Save incident" :loading="saving" />
          </q-card-actions>
        </q-form>
      </q-card>
    </q-dialog>

    <!-- Inspect / Respond Dialog -->
    <q-dialog v-model="detailDialog">
      <q-card v-if="active" class="vrms-dialog-card">
        <div class="vrms-dialog-head">
          <div>
            <div class="text-subtitle1 text-weight-bold">{{ active.incident_no }} · {{ active.type_label }}</div>
            <div class="text-caption" style="opacity: 0.85">{{ formatDate(active.incident_date) }} · Brgy. {{ active.barangay }}</div>
          </div>
          <q-btn flat round dense icon="close" color="white" v-close-popup />
        </div>
        <q-card-section class="q-gutter-y-sm">
          <div><b>Reporter:</b> {{ active.reporter_name }} ({{ active.contact || 'No contact' }})</div>
          <div><b>Animal:</b> {{ active.animal }} <span v-if="active.specific_details">· {{ active.specific_details }}</span></div>
          <div><b>Location:</b> {{ active.purok ? `Purok ${active.purok}, ` : '' }}{{ active.barangay }} {{ active.landmark ? `(${active.landmark})` : '' }}</div>
          <div class="q-pa-sm bg-grey-1 rounded-borders">{{ active.details }}</div>

          <q-select
            v-model="editStatus"
            outlined
            dense
            emit-value
            map-options
            label="Status"
            :options="[
              { label: 'New', value: 0 },
              { label: 'Acknowledged', value: 1 },
              { label: 'Resolved', value: 2 },
            ]"
          />
          <q-input v-model="editAction" outlined type="textarea" rows="3" label="Action taken / field notes" />
        </q-card-section>
        <q-card-actions align="between" class="q-pa-md">
          <div class="row q-gutter-xs">
            <q-btn flat dense no-caps color="negative" label="Ban / Lift Ban" @click="banReporter(active)" />
            <q-btn flat dense no-caps color="negative" label="Delete" @click="deleteIncident(active)" />
          </div>
          <div class="row q-gutter-xs">
            <q-btn flat no-caps label="Close" v-close-popup />
            <q-btn unelevated color="primary" no-caps label="Save response" :loading="saving" @click="saveResponse" />
          </div>
        </q-card-actions>
      </q-card>
    </q-dialog>
  </q-page>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import { BARANGAY_NAMES, downloadCsv, formatDate, INCIDENT_TYPES } from '@/assets/tagumBarangays'
import { incidentsApi } from '@/services/vrmsService'
import { useUiStore } from '@/stores/ui'

const router = useRouter()
const ui = useUiStore()

const loading = ref(false)
const saving = ref(false)
const rows = ref([])
const addDialog = ref(false)
const detailDialog = ref(false)
const active = ref(null)
const editStatus = ref(0)
const editAction = ref('')

const filters = reactive({
  q: '',
  type: 'all',
  status: 'all',
  barangay: 'all',
})

const form = reactive({
  type_index: 0,
  animal: 'Dog',
  barangay: 'Apokon',
  purok: '',
  reporter_name: '',
  contact: '',
  landmark: '',
  details: '',
})

const columns = [
  { name: 'incident_no', label: 'Incident No.', field: 'incident_no', align: 'left', sortable: true },
  { name: 'incident_date', label: 'Date', field: r => formatDate(r.incident_date), align: 'left', sortable: true },
  { name: 'type_label', label: 'Type', field: 'type_label', align: 'left' },
  { name: 'animal', label: 'Animal', field: 'animal', align: 'left' },
  { name: 'barangay', label: 'Barangay', field: 'barangay', align: 'left', sortable: true },
  { name: 'reporter_name', label: 'Reporter', field: 'reporter_name', align: 'left' },
  { name: 'status', label: 'Status', field: 'status', align: 'left' },
  { name: 'actions', label: '', field: 'id', align: 'right' },
]

function statusLabel(s) {
  return s === 2 ? 'Resolved' : s === 1 ? 'Acknowledged' : 'New'
}

function typeColor(idx) {
  return INCIDENT_TYPES[idx]?.color || '#3b82f6'
}

async function load() {
  loading.value = true
  try {
    const res = await incidentsApi.list(filters)
    rows.value = res.data
  } finally {
    loading.value = false
  }
}

async function submitIncident() {
  if (!form.details.trim()) {
    ui.toast('Please describe what happened.', 'warning')
    return
  }
  saving.value = true
  try {
    await incidentsApi.create(form)
    addDialog.value = false
    Object.assign(form, { type_index: 0, animal: 'Dog', barangay: 'Apokon', purok: '', reporter_name: '', contact: '', landmark: '', details: '' })
    ui.toast('Incident saved and pinned to map.')
    await load()
  } finally {
    saving.value = false
  }
}

function openDetail(row) {
  active.value = row
  editStatus.value = row.status
  editAction.value = row.action_taken || ''
  detailDialog.value = true
}

async function saveResponse() {
  if (!active.value) return
  saving.value = true
  try {
    await incidentsApi.update(active.value.id, { status: editStatus.value, action_taken: editAction.value })
    detailDialog.value = false
    ui.toast('Incident updated.')
    await load()
  } finally {
    saving.value = false
  }
}

async function banReporter(row) {
  const res = await incidentsApi.toggleBan(row.id, { reason: 'Flagged from Reported Incidents' })
  ui.toast(res.banned ? `${row.reporter_name} banned.` : `Ban lifted for ${row.reporter_name}.`)
}

async function deleteIncident(row) {
  await incidentsApi.remove(row.id)
  detailDialog.value = false
  ui.toast('Incident deleted.')
  await load()
}

function viewOnMap(row) {
  ui.focusIncidentId = row.id
  router.push('/heat-map')
}

function printPage() {
  window.print()
}

function exportCsv() {
  downloadCsv(
    'tagum-vet-incidents.csv',
    ['Incident No', 'Date', 'Type', 'Animal', 'Barangay', 'Reporter', 'Status', 'Details', 'Action Taken'],
    rows.value.map(r => [r.incident_no, r.incident_date, r.type_label, r.animal, r.barangay, r.reporter_name, statusLabel(r.status), r.details, r.action_taken]),
  )
}

onMounted(load)
</script>
