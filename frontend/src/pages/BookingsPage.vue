<template>
  <q-page class="vrms-page">
    <div class="vrms-page-header">
      <div>
        <div class="vrms-title-bar"></div>
        <h1 class="vrms-h1">Bookings</h1>
        <p class="vrms-sub">Manage clinic appointments, home visits, and 1-hour schedule slots.</p>
      </div>

      <div class="row items-center q-gutter-sm no-print">
        <q-btn outline color="primary" no-caps rounded icon="badge" label="Check Client ID" @click="verifyOpen = true" />
        <q-btn outline color="grey-8" no-caps rounded icon="schedule" label="Manage Schedule" @click="openSchedule" />
        <q-btn unelevated color="primary" no-caps rounded icon="add" label="New Booking" @click="openNewBooking" />
      </div>
    </div>

    <!-- Filters -->
    <div class="vrms-card q-pa-md q-mb-md no-print">
      <div class="row q-col-gutter-sm">
        <div class="col-12 col-md-5">
          <q-input v-model="filters.q" dense outlined clearable placeholder="Search name, service, place, status, date..." @update:model-value="load">
            <template #prepend><q-icon name="search" /></template>
          </q-input>
        </div>
        <div class="col-4 col-md-2">
          <q-select
            v-model="filters.status"
            dense
            outlined
            :options="['all', 'Pending', 'Approved', 'Completed', 'Rejected', 'Cancelled']"
            @update:model-value="load"
          />
        </div>
        <div class="col-4 col-md-3">
          <q-select
            v-model="filters.visit_place"
            dense
            outlined
            :options="['all', 'City Veterinary Office', 'Home Visit', 'Barangay']"
            @update:model-value="load"
          />
        </div>
        <div class="col-4 col-md-2">
          <q-select
            v-model="filters.program"
            dense
            outlined
            emit-value
            map-options
            :options="[
              { label: 'All programs', value: 'all' },
              { label: 'Vaccination', value: 'v' },
              { label: 'Livestock', value: 'l' },
              { label: 'Castration', value: 'c' },
            ]"
            @update:model-value="load"
          />
        </div>
      </div>
    </div>

    <!-- Table -->
    <div class="vrms-table-wrap">
      <q-table flat :rows="rows" :columns="columns" row-key="id" :loading="loading" :pagination="{ rowsPerPage: 10 }">
        <template #body-cell-status="{ row }">
          <q-td>
            <span class="vrms-pill" :class="statusClass(row.status)">{{ row.status }}</span>
          </q-td>
        </template>
        <template #body-cell-actions="{ row }">
          <q-td class="text-right">
            <q-btn flat dense no-caps size="sm" color="primary" label="View" @click="openBooking(row)" />
          </q-td>
        </template>
      </q-table>
    </div>

    <ClientVerifyDialog v-model="verifyOpen" />

    <!-- Booking Detail Dialog -->
    <q-dialog v-model="detailOpen">
      <q-card v-if="active" class="vrms-dialog-card">
        <div class="vrms-dialog-head">
          <div>
            <div class="text-subtitle1 text-weight-bold">{{ active.booking_code }} · {{ active.client?.name }}</div>
            <div class="text-caption" style="opacity: 0.85">{{ active.service }} · {{ formatDate(active.booking_date) }} ({{ active.time_slot }})</div>
          </div>
          <q-btn flat round dense icon="close" color="white" v-close-popup />
        </div>
        <q-card-section class="q-gutter-y-sm">
          <div><b>Where:</b> {{ active.visit_place }} · Brgy. {{ active.barangay }}</div>
          <div><b>Status:</b> <span class="vrms-pill" :class="statusClass(active.status)">{{ active.status }}</span></div>
          <div v-if="active.notes"><b>Notes:</b> {{ active.notes }}</div>
          <div v-if="active.rejection_reason" class="text-negative"><b>Reason:</b> {{ active.rejection_reason }}</div>

          <div class="text-subtitle2 text-weight-bold q-pt-sm">Animals in this booking</div>
          <q-list bordered separator class="rounded-borders">
            <q-item v-for="animal in active.animals || []" :key="animal.id">
              <q-item-section>
                <q-item-label class="text-weight-bold">{{ animal.name }} · {{ animal.species }}</q-item-label>
                <q-item-label caption>{{ animal.breed || 'Native' }} · {{ animal.sex }} · {{ animal.age_label || '—' }}</q-item-label>
              </q-item-section>
              <q-item-section side>
                <span class="vrms-pill vrms-pill--neutral">{{ animal.category }}</span>
              </q-item-section>
            </q-item>
          </q-list>
        </q-card-section>
        <q-card-actions align="between" class="q-pa-md">
          <div class="row q-gutter-xs">
            <q-btn v-if="active.status === 'Pending'" outline dense no-caps color="negative" label="Reject" @click="setStatus(active, 'Rejected')" />
            <q-btn v-if="active.status === 'Approved'" outline dense no-caps color="negative" label="Cancel booking" @click="setStatus(active, 'Cancelled')" />
          </div>
          <div class="row q-gutter-xs">
            <q-btn v-if="active.status === 'Pending'" unelevated no-caps color="primary" label="Approve" @click="setStatus(active, 'Approved')" />
            <q-btn v-if="active.status === 'Approved'" unelevated no-caps color="positive" label="Mark completed" @click="setStatus(active, 'Completed')" />
            <q-btn flat no-caps label="Close" v-close-popup />
          </div>
        </q-card-actions>
      </q-card>
    </q-dialog>

    <!-- New Booking Dialog -->
    <q-dialog v-model="newOpen">
      <q-card class="vrms-dialog-card">
        <div class="vrms-dialog-head">
          <div class="text-subtitle1 text-weight-bold">New Booking</div>
          <q-btn flat round dense icon="close" color="white" v-close-popup />
        </div>
        <q-form @submit.prevent="createBooking">
          <q-card-section class="q-gutter-y-sm">
            <q-select
              v-model="newForm.client_id"
              outlined
              dense
              emit-value
              map-options
              label="Client *"
              :options="clients.map(c => ({ label: `${c.name} (${c.client_code})`, value: c.id }))"
              @update:model-value="onClientPicked"
            />
            <q-select
              v-if="selectedClientAnimals.length"
              v-model="newForm.animal_ids"
              outlined
              dense
              multiple
              use-chips
              emit-value
              map-options
              label="Registered animals *"
              :options="selectedClientAnimals.map(a => ({ label: `${a.name} (${a.species})`, value: a.id }))"
            />
            <div class="row q-col-gutter-sm">
              <div class="col-6">
                <q-select
                  v-model="newForm.program"
                  outlined
                  dense
                  emit-value
                  map-options
                  label="Program *"
                  :options="[
                    { label: 'Anti-rabies vaccination', value: 'v' },
                    { label: 'Spay / neuter', value: 'c' },
                    { label: 'Deworming & vitamins', value: 'l' },
                  ]"
                  @update:model-value="syncServiceName"
                />
              </div>
              <div class="col-6">
                <q-select v-model="newForm.visit_place" outlined dense label="Where *" :options="['City Veterinary Office', 'Home Visit', 'Barangay']" />
              </div>
              <div class="col-6">
                <q-input v-model="newForm.booking_date" type="date" outlined dense label="Date *" />
              </div>
              <div class="col-6">
                <q-select v-model="newForm.time_slot" outlined dense label="Time slot *" :options="timeSlots" />
              </div>
            </div>
            <q-input v-model="newForm.notes" outlined dense label="Notes" placeholder="Anything the vet should know (optional)" />
          </q-card-section>
          <q-card-actions align="right" class="q-pa-md">
            <q-btn flat no-caps label="Cancel" v-close-popup />
            <q-btn unelevated color="primary" no-caps type="submit" label="Create booking" :loading="saving" />
          </q-card-actions>
        </q-form>
      </q-card>
    </q-dialog>

    <!-- Manage Schedule Dialog -->
    <q-dialog v-model="scheduleOpen">
      <q-card class="vrms-dialog-card">
        <div class="vrms-dialog-head">
          <div class="text-subtitle1 text-weight-bold">Manage Schedule</div>
          <q-btn flat round dense icon="close" color="white" v-close-popup />
        </div>
        <q-card-section class="q-gutter-y-md">
          <q-input v-model="scheduleDate" type="date" outlined dense label="Select date" @update:model-value="loadSchedule" />
          <q-list bordered separator class="rounded-borders">
            <q-item v-for="slot in scheduleSlots" :key="slot.time_slot">
              <q-item-section>
                <q-item-label class="text-weight-medium">{{ slot.time_slot }}</q-item-label>
                <q-item-label caption>{{ slot.is_blocked ? 'Turned off (blocked)' : 'Available for booking' }}</q-item-label>
              </q-item-section>
              <q-item-section side>
                <q-toggle :model-value="!slot.is_blocked" color="primary" @update:model-value="val => toggleSlot(slot, !val)" />
              </q-item-section>
            </q-item>
          </q-list>
        </q-card-section>
      </q-card>
    </q-dialog>
  </q-page>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { useQuasar } from 'quasar'
import ClientVerifyDialog from '@/components/ClientVerifyDialog.vue'
import { formatDate } from '@/assets/tagumBarangays'
import { bookingsApi, clientsApi } from '@/services/vrmsService'
import { useUiStore } from '@/stores/ui'

const $q = useQuasar()
const ui = useUiStore()

const loading = ref(false)
const saving = ref(false)
const rows = ref([])
const timeSlots = ref([])
const clients = ref([])

const verifyOpen = ref(false)
const detailOpen = ref(false)
const newOpen = ref(false)
const scheduleOpen = ref(false)
const active = ref(null)

const scheduleDate = ref(new Date().toISOString().slice(0, 10))
const scheduleSlots = ref([])

const filters = reactive({ q: '', status: 'all', visit_place: 'all', program: 'all' })
const newForm = reactive({
  client_id: null,
  animal_ids: [],
  program: 'v',
  service: 'Anti-rabies vaccination',
  visit_place: 'City Veterinary Office',
  booking_date: new Date().toISOString().slice(0, 10),
  time_slot: '09:00 AM - 10:00 AM',
  notes: '',
})

const columns = [
  { name: 'booking_code', label: 'Booking ID', field: 'booking_code', align: 'left' },
  { name: 'client', label: 'Client name', field: r => r.client?.name, align: 'left', sortable: true },
  { name: 'visit_place', label: 'Where (visit)', field: 'visit_place', align: 'left' },
  { name: 'animals', label: 'Animals', field: r => (r.animals || []).length, align: 'left' },
  { name: 'service', label: 'Service', field: 'service', align: 'left' },
  { name: 'when', label: 'Date & time', field: r => `${formatDate(r.booking_date)} · ${r.time_slot}`, align: 'left' },
  { name: 'status', label: 'Status', field: 'status', align: 'left' },
  { name: 'actions', label: '', field: 'id', align: 'right' },
]

const selectedClientAnimals = computed(() => {
  const c = clients.value.find(x => x.id === newForm.client_id)
  return c?.animals || []
})

function statusClass(s) {
  if (s === 'Approved' || s === 'Completed') return 'vrms-pill--success'
  if (s === 'Pending') return 'vrms-pill--warning'
  return 'vrms-pill--danger'
}

async function load() {
  loading.value = true
  try {
    const res = await bookingsApi.list(filters)
    rows.value = res.data
    timeSlots.value = res.time_slots || []
  } finally {
    loading.value = false
  }
}

function openBooking(row) {
  active.value = row
  detailOpen.value = true
}

async function setStatus(row, status) {
  let reason = null
  if (status === 'Rejected' || status === 'Cancelled') {
    const promptRes = await new Promise((resolve) => {
      $q.dialog({
        title: `${status === 'Rejected' ? 'Reject' : 'Cancel'} ${row.booking_code}?`,
        message: 'Provide a short reason (optional):',
        prompt: { model: '', type: 'text' },
        cancel: true,
      }).onOk(val => resolve(val)).onCancel(() => resolve(null))
    })
    if (promptRes === null) return
    reason = promptRes
  }
  await bookingsApi.updateStatus(row.id, { status, rejection_reason: reason })
  detailOpen.value = false
  ui.toast(`Booking ${row.booking_code} marked as ${status}.`)
  await load()
}

async function openNewBooking() {
  if (!clients.value.length) {
    const res = await clientsApi.list()
    clients.value = res.data
  }
  newOpen.value = true
}

function onClientPicked() {
  newForm.animal_ids = selectedClientAnimals.value.slice(0, 1).map(a => a.id)
}

function syncServiceName() {
  newForm.service = newForm.program === 'v' ? 'Anti-rabies vaccination' : newForm.program === 'c' ? 'Spay / neuter' : 'Deworming and vitamins'
}

async function createBooking() {
  if (!newForm.client_id || !newForm.animal_ids.length) {
    ui.toast('Select a client and at least one animal.', 'warning')
    return
  }
  saving.value = true
  try {
    await bookingsApi.create(newForm)
    newOpen.value = false
    ui.toast('Booking created.')
    await load()
  } catch (err) {
    ui.toast(err.response?.data?.message || 'Could not create booking.', 'negative')
  } finally {
    saving.value = false
  }
}

async function openSchedule() {
  scheduleOpen.value = true
  await loadSchedule()
}

async function loadSchedule() {
  const res = await bookingsApi.schedule(scheduleDate.value)
  scheduleSlots.value = res.slots
}

async function toggleSlot(slot, blocked) {
  await bookingsApi.toggleSchedule({
    schedule_date: scheduleDate.value,
    time_slot: slot.time_slot,
    is_blocked: blocked,
  })
  await loadSchedule()
  ui.toast(`${slot.time_slot} ${blocked ? 'turned off' : 'turned on'}.`)
}

onMounted(load)
</script>
