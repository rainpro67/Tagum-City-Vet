<template>
  <q-page class="vrms-page">
    <div class="vrms-page-header">
      <div>
        <div class="vrms-title-bar"></div>
        <h1 class="vrms-h1">Events</h1>
        <p class="vrms-sub">Organize barangay vaccination rounds, castration drives, and livestock clinics.</p>
      </div>

      <div class="row items-center q-gutter-sm no-print">
        <q-btn outline color="primary" no-caps rounded icon="badge" label="Check Client ID" @click="verifyOpen = true" />
        <q-btn unelevated color="primary" no-caps rounded icon="add" label="New Event" @click="openEventForm()" />
      </div>
    </div>

    <!-- Filters -->
    <div class="vrms-card q-pa-md q-mb-md no-print">
      <div class="row q-col-gutter-sm">
        <div class="col-12 col-md-6">
          <q-input v-model="filters.q" dense outlined clearable placeholder="Search name, type, place, vet, lot no..." @update:model-value="load">
            <template #prepend><q-icon name="search" /></template>
          </q-input>
        </div>
        <div class="col-6 col-md-3">
          <q-select
            v-model="filters.program"
            dense
            outlined
            emit-value
            map-options
            :options="[
              { label: 'All types', value: 'all' },
              { label: 'Vaccination', value: 'v' },
              { label: 'Livestock', value: 'l' },
              { label: 'Castration', value: 'c' },
            ]"
            @update:model-value="load"
          />
        </div>
        <div class="col-6 col-md-3">
          <q-select
            v-model="filters.status"
            dense
            outlined
            :options="['all', 'Upcoming', 'Ongoing', 'Closed', 'Cancelled']"
            @update:model-value="load"
          />
        </div>
      </div>
    </div>

    <!-- Events Table -->
    <div class="vrms-table-wrap">
      <q-table flat :rows="rows" :columns="columns" row-key="id" :loading="loading" :pagination="{ rowsPerPage: 10 }">
        <template #body-cell-program="{ row }">
          <q-td>
            <span class="vrms-pill" :class="programPill(row.program)">{{ PROGRAMS[row.program]?.label }}</span>
          </q-td>
        </template>
        <template #body-cell-status="{ row }">
          <q-td>
            <span class="vrms-pill" :class="row.status === 'Ongoing' ? 'vrms-pill--success' : row.status === 'Upcoming' ? 'vrms-pill--info' : 'vrms-pill--neutral'">
              {{ row.status }}
            </span>
          </q-td>
        </template>
        <template #body-cell-actions="{ row }">
          <q-td class="text-right q-gutter-xs">
            <q-btn flat dense no-caps size="sm" color="primary" label="Registrations" @click="openRegistrations(row)" />
            <q-btn flat dense round size="sm" icon="edit" color="grey-7" @click="openEventForm(row)" />
          </q-td>
        </template>
      </q-table>
    </div>

    <ClientVerifyDialog v-model="verifyOpen" />

    <!-- New / Edit Event Dialog -->
    <q-dialog v-model="formOpen">
      <q-card class="vrms-dialog-card">
        <div class="vrms-dialog-head">
          <div class="text-subtitle1 text-weight-bold">{{ editingId ? 'Edit Event' : 'New Event' }}</div>
          <q-btn flat round dense icon="close" color="white" v-close-popup />
        </div>
        <q-form @submit.prevent="saveEvent">
          <q-card-section class="q-gutter-y-sm">
            <div class="row q-col-gutter-sm">
              <div class="col-12 col-sm-7">
                <q-input v-model="eventForm.title" outlined dense label="Event name *" placeholder="e.g. Free Anti-Rabies Vaccination" />
              </div>
              <div class="col-12 col-sm-5">
                <q-select
                  v-model="eventForm.program"
                  outlined
                  dense
                  emit-value
                  map-options
                  label="Event type *"
                  :options="[
                    { label: 'Vaccination', value: 'v' },
                    { label: 'Livestock', value: 'l' },
                    { label: 'Castration', value: 'c' },
                  ]"
                />
              </div>
              <div class="col-6">
                <q-input v-model="eventForm.event_date" type="date" outlined dense label="Date *" />
              </div>
              <div class="col-6">
                <q-input v-model="eventForm.time_window" outlined dense label="Schedule hours" placeholder="08:00 AM - 04:00 PM" />
              </div>
              <div class="col-6">
                <q-input v-model="eventForm.location" outlined dense label="Location *" placeholder="e.g. Tagum City Hall" />
              </div>
              <div class="col-6">
                <q-select v-model="eventForm.barangay" outlined dense label="Barangay" :options="BARANGAY_NAMES" />
              </div>
              <div class="col-6">
                <q-input v-model="eventForm.veterinarian" outlined dense label="Veterinarian" placeholder="Dr. Maria Santos" />
              </div>
              <div class="col-6">
                <q-input v-model="eventForm.medicine_lot_no" outlined dense label="Medicine lot no." placeholder="RB-2026-0620" />
              </div>
              <div class="col-6">
                <q-input v-model.number="eventForm.slots" type="number" outlined dense label="Slots" />
              </div>
              <div v-if="editingId" class="col-6">
                <q-select v-model="eventForm.status" outlined dense label="Status" :options="['Upcoming', 'Ongoing', 'Closed', 'Cancelled']" />
              </div>
            </div>
          </q-card-section>
          <q-card-actions align="between" class="q-pa-md">
            <q-btn v-if="editingId" flat no-caps color="negative" label="Delete event" @click="deleteEvent" />
            <div class="row q-gutter-xs q-ml-auto">
              <q-btn flat no-caps label="Cancel" v-close-popup />
              <q-btn unelevated color="primary" no-caps type="submit" :label="editingId ? 'Save changes' : 'Create event'" :loading="saving" />
            </div>
          </q-card-actions>
        </q-form>
      </q-card>
    </q-dialog>

    <!-- Event Registrations Dialog -->
    <q-dialog v-model="regsOpen">
      <q-card v-if="activeEvent" class="vrms-dialog-card" style="width: min(820px, 96vw)">
        <div class="vrms-dialog-head">
          <div>
            <div class="text-subtitle1 text-weight-bold">{{ activeEvent.event_code }} · {{ activeEvent.title }}</div>
            <div class="text-caption" style="opacity: 0.85">{{ activeEvent.location }} · {{ formatDate(activeEvent.event_date) }} · {{ activeEvent.status }}</div>
          </div>
          <q-btn flat round dense icon="close" color="white" v-close-popup />
        </div>

        <q-card-section class="q-gutter-y-md">
          <div class="row items-center justify-between">
            <div class="text-subtitle2 text-weight-bold">Registered Persons ({{ registrations.length }} / {{ activeEvent.slots }})</div>
            <div class="row q-gutter-xs">
              <q-btn v-if="activeEvent.status === 'Upcoming'" dense unelevated no-caps color="positive" label="Start event" @click="setEventStatus('Ongoing')" />
              <q-btn v-if="activeEvent.status === 'Ongoing'" dense outline no-caps color="negative" label="End event" @click="setEventStatus('Closed')" />
            </div>
          </div>

          <q-markup-table flat bordered dense separator="horizontal">
            <thead>
              <tr>
                <th class="text-left">Client</th>
                <th class="text-left">Contact</th>
                <th class="text-left">Animals</th>
                <th class="text-left">Status</th>
                <th class="text-right">Action</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="reg in registrations" :key="reg.id">
                <td>
                  <div class="text-weight-bold">{{ reg.client?.name }}</div>
                  <div class="text-caption text-grey-7">{{ reg.client?.client_code }}</div>
                </td>
                <td>{{ reg.client?.contact }}</td>
                <td>
                  <q-chip v-for="a in reg.animals || []" :key="a.id" dense size="sm" color="green-1" text-color="primary">
                    {{ a.name }} ({{ a.species }})
                  </q-chip>
                </td>
                <td>
                  <span class="vrms-pill" :class="reg.status === 'Approved' || reg.status === 'Completed' ? 'vrms-pill--success' : reg.status === 'Pending' ? 'vrms-pill--warning' : 'vrms-pill--danger'">
                    {{ reg.status }}
                  </span>
                </td>
                <td class="text-right q-gutter-xs">
                  <q-btn v-if="reg.status === 'Pending'" flat dense no-caps size="sm" color="primary" label="Approve" @click="setRegStatus(reg, 'Approved')" />
                  <q-btn v-if="reg.status === 'Pending'" flat dense no-caps size="sm" color="negative" label="Reject" @click="setRegStatus(reg, 'Rejected')" />
                  <q-btn v-if="reg.status === 'Approved'" flat dense no-caps size="sm" color="positive" label="Completed" @click="setRegStatus(reg, 'Completed')" />
                </td>
              </tr>
              <tr v-if="!registrations.length">
                <td colspan="5" class="text-center text-grey-6 q-py-md">No one has registered yet</td>
              </tr>
            </tbody>
          </q-markup-table>
        </q-card-section>
      </q-card>
    </q-dialog>
  </q-page>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue'
import ClientVerifyDialog from '@/components/ClientVerifyDialog.vue'
import { BARANGAY_NAMES, formatDate, PROGRAMS } from '@/assets/tagumBarangays'
import { eventsApi } from '@/services/vrmsService'
import { useUiStore } from '@/stores/ui'

const ui = useUiStore()
const loading = ref(false)
const saving = ref(false)
const rows = ref([])
const registrations = ref([])

const verifyOpen = ref(false)
const formOpen = ref(false)
const regsOpen = ref(false)
const editingId = ref(null)
const activeEvent = ref(null)

const filters = reactive({ q: '', program: 'all', status: 'all' })
const eventForm = reactive({
  title: '',
  program: 'v',
  event_date: new Date().toISOString().slice(0, 10),
  time_window: '08:00 AM - 04:00 PM',
  location: '',
  barangay: 'Magugpo Poblacion',
  veterinarian: '',
  medicine_lot_no: '',
  slots: 50,
  status: 'Upcoming',
})

const columns = [
  { name: 'event_code', label: 'Code', field: 'event_code', align: 'left' },
  { name: 'title', label: 'Event name', field: 'title', align: 'left', sortable: true },
  { name: 'program', label: 'Event type', field: 'program', align: 'left' },
  { name: 'schedule', label: 'Schedule', field: r => `${formatDate(r.event_date)}`, align: 'left' },
  { name: 'location', label: 'Location', field: 'location', align: 'left' },
  { name: 'registered', label: 'Registered', field: r => `${r.registrations_count || 0} / ${r.slots}`, align: 'left' },
  { name: 'status', label: 'Status', field: 'status', align: 'left' },
  { name: 'actions', label: '', field: 'id', align: 'right' },
]

function programPill(p) {
  return p === 'v' ? 'vrms-pill--purple' : p === 'c' ? 'vrms-pill--pink' : 'vrms-pill--info'
}

async function load() {
  loading.value = true
  try {
    const res = await eventsApi.list(filters)
    rows.value = res.data
  } finally {
    loading.value = false
  }
}

function openEventForm(row = null) {
  if (row) {
    editingId.value = row.id
    Object.assign(eventForm, {
      title: row.title,
      program: row.program,
      event_date: row.event_date,
      time_window: row.time_window || '',
      location: row.location,
      barangay: row.barangay || 'Magugpo Poblacion',
      veterinarian: row.veterinarian || '',
      medicine_lot_no: row.medicine_lot_no || '',
      slots: row.slots,
      status: row.status,
    })
  } else {
    editingId.value = null
    Object.assign(eventForm, {
      title: '',
      program: 'v',
      event_date: new Date().toISOString().slice(0, 10),
      time_window: '08:00 AM - 04:00 PM',
      location: '',
      barangay: 'Magugpo Poblacion',
      veterinarian: '',
      medicine_lot_no: '',
      slots: 50,
      status: 'Upcoming',
    })
  }
  formOpen.value = true
}

async function saveEvent() {
  if (!eventForm.title.trim() || !eventForm.location.trim()) {
    ui.toast('Event name and location are required.', 'warning')
    return
  }
  saving.value = true
  try {
    if (editingId.value) {
      await eventsApi.update(editingId.value, eventForm)
      ui.toast('Event updated.')
    } else {
      await eventsApi.create(eventForm)
      ui.toast('Event created.')
    }
    formOpen.value = false
    await load()
  } finally {
    saving.value = false
  }
}

async function deleteEvent() {
  if (!editingId.value) return
  await eventsApi.remove(editingId.value)
  formOpen.value = false
  ui.toast('Event deleted.')
  await load()
}

async function openRegistrations(ev) {
  activeEvent.value = ev
  regsOpen.value = true
  const res = await eventsApi.registrations(ev.id)
  registrations.value = res.data
}

async function setEventStatus(status) {
  await eventsApi.update(activeEvent.value.id, { status })
  activeEvent.value.status = status
  ui.toast(`Event marked ${status}.`)
  await load()
}

async function setRegStatus(reg, status) {
  await eventsApi.updateRegistration(activeEvent.value.id, reg.id, { status })
  ui.toast(`Registration marked ${status}.`)
  await openRegistrations(activeEvent.value)
  await load()
}

onMounted(load)
</script>
