<template>
  <q-page class="vrms-page">
    <div class="vrms-page-header">
      <div>
        <div class="vrms-title-bar"></div>
        <h1 class="vrms-h1">Reports</h1>
        <p class="vrms-sub">Official service logs for Vaccination, Livestock, and Castration programs.</p>
      </div>

      <div class="row items-center q-gutter-sm no-print">
        <q-btn outline color="grey-8" no-caps rounded icon="download" label="Export CSV" @click="exportCsv" />
        <q-btn outline color="grey-8" no-caps rounded icon="print" label="Print" @click="printPage" />
        <q-btn unelevated color="primary" no-caps rounded icon="add" label="Add entry" @click="openNewEntry" />
      </div>
    </div>

    <!-- Program Tabs -->
    <q-tabs
      v-model="filters.program"
      dense
      align="left"
      active-color="primary"
      indicator-color="primary"
      class="q-mb-md no-print"
      @update:model-value="load"
    >
      <q-tab name="v" no-caps label="Vaccination" />
      <q-tab name="l" no-caps label="Livestock" />
      <q-tab name="c" no-caps label="Castration" />
    </q-tabs>

    <!-- Filters -->
    <div class="vrms-card q-pa-md q-mb-md no-print">
      <div class="row q-col-gutter-sm">
        <div class="col-12 col-md-4">
          <q-input v-model="filters.q" dense outlined clearable placeholder="Search name, pet, lot no. or barangay..." @update:model-value="load">
            <template #prepend><q-icon name="search" /></template>
          </q-input>
        </div>
        <div class="col-6 col-md-2">
          <q-select v-model="filters.barangay" dense outlined :options="['all', ...BARANGAY_NAMES]" @update:model-value="load" />
        </div>
        <div class="col-6 col-md-2">
          <q-input v-model="filters.staff" dense outlined clearable placeholder="Staff / vet..." @update:model-value="load" />
        </div>
        <div class="col-6 col-md-2">
          <q-input v-model="filters.from" type="date" dense outlined label="From" @update:model-value="load" />
        </div>
        <div class="col-6 col-md-2">
          <q-input v-model="filters.to" type="date" dense outlined label="To" @update:model-value="load" />
        </div>
      </div>
    </div>

    <!-- Print Official Header -->
    <div class="q-pa-md bg-white q-mb-sm rounded-borders" style="border: 1px solid var(--vrms-line)">
      <div class="text-subtitle2 text-weight-bold text-primary">
        CITY VETERINARY OFFICE · TAGUM CITY — {{ programTitle }} REPORT
      </div>
      <div class="text-caption text-grey-7">
        Province: Davao del Norte · City: Tagum City · Total records: {{ rows.length }}
      </div>
    </div>

    <!-- Table -->
    <div class="vrms-table-wrap">
      <q-table flat :rows="rows" :columns="columns" row-key="id" :loading="loading" :pagination="{ rowsPerPage: 12 }">
        <template #body-cell-actions="{ row }">
          <q-td class="text-right no-print">
            <q-btn flat dense round size="sm" icon="delete_outline" color="negative" @click="removeEntry(row)" />
          </q-td>
        </template>
      </q-table>
    </div>

    <!-- Add Report Entry Dialog -->
    <q-dialog v-model="entryOpen">
      <q-card class="vrms-dialog-card">
        <div class="vrms-dialog-head">
          <div class="text-subtitle1 text-weight-bold">Add Report Entry</div>
          <q-btn flat round dense icon="close" color="white" v-close-popup />
        </div>
        <q-form @submit.prevent="saveEntry">
          <q-card-section class="q-gutter-y-sm">
            <q-select
              v-model="form.client_id"
              outlined
              dense
              emit-value
              map-options
              label="Client *"
              :options="clients.map(c => ({ label: `${c.name} (${c.barangay})`, value: c.id }))"
              @update:model-value="onClientChange"
            />
            <q-select
              v-if="clientAnimals.length"
              v-model="form.animal_id"
              outlined
              dense
              emit-value
              map-options
              label="Animal"
              :options="clientAnimals.map(a => ({ label: `${a.name} (${a.species})`, value: a.id }))"
            />
            <div class="row q-col-gutter-sm">
              <div class="col-6">
                <q-input v-model="form.service_date" type="date" outlined dense label="Date *" />
              </div>
              <div class="col-6">
                <q-input v-model="form.treatment_type" outlined dense label="Treatment *" />
              </div>
              <div class="col-6">
                <q-input v-model="form.vaccine_or_drug" outlined dense label="Vaccine / Drug" />
              </div>
              <div class="col-6">
                <q-input v-model="form.batch_lot_no" outlined dense label="Batch / Lot no." />
              </div>
              <div class="col-6">
                <q-input v-model="form.handled_by" outlined dense label="Handled by" />
              </div>
              <div class="col-6">
                <q-input v-model="form.remarks" outlined dense label="Remarks" />
              </div>
            </div>
          </q-card-section>
          <q-card-actions align="right" class="q-pa-md">
            <q-btn flat no-caps label="Cancel" v-close-popup />
            <q-btn unelevated color="primary" no-caps type="submit" label="Save report" :loading="saving" />
          </q-card-actions>
        </q-form>
      </q-card>
    </q-dialog>
  </q-page>
</template>

<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import { BARANGAY_NAMES, downloadCsv, formatDate } from '@/assets/tagumBarangays'
import { clientsApi, reportsApi } from '@/services/vrmsService'
import { useUiStore } from '@/stores/ui'

const route = useRoute()
const ui = useUiStore()

const loading = ref(false)
const saving = ref(false)
const rows = ref([])
const clients = ref([])
const entryOpen = ref(false)

const filters = reactive({
  program: ['v', 'l', 'c'].includes(route.query.prog) ? route.query.prog : 'v',
  q: '',
  barangay: 'all',
  staff: '',
  from: '',
  to: '',
})

const form = reactive({
  program: 'v',
  client_id: null,
  animal_id: null,
  service_date: new Date().toISOString().slice(0, 10),
  treatment_type: 'Anti-rabies vaccination',
  vaccine_or_drug: 'Anti-rabies vaccine',
  batch_lot_no: '',
  handled_by: 'Dr. R. Santos',
  remarks: 'Done',
})

const programTitle = computed(() =>
  filters.program === 'v' ? 'ANTI-RABIES VACCINATION' : filters.program === 'l' ? 'LIVESTOCK DEWORMING & VITAMINS' : 'SPAY / NEUTER (CASTRATION)',
)

const clientAnimals = computed(() => clients.value.find(c => c.id === form.client_id)?.animals || [])

const columns = [
  { name: 'service_date', label: 'Date', field: r => formatDate(r.service_date), align: 'left', sortable: true },
  { name: 'client', label: 'Owner', field: r => r.client?.name, align: 'left', sortable: true },
  { name: 'barangay', label: 'Barangay', field: r => r.client?.barangay, align: 'left' },
  { name: 'animal', label: 'Animal / Herd', field: r => r.animal ? `${r.animal.name} (${r.animal.species})` : 'Livestock', align: 'left' },
  { name: 'treatment', label: 'Treatment', field: 'treatment_type', align: 'left' },
  { name: 'lot', label: 'Batch / Lot No.', field: r => r.batch_lot_no || '—', align: 'left' },
  { name: 'staff', label: 'Personnel', field: r => r.handled_by || r.technician || '—', align: 'left' },
  { name: 'remarks', label: 'Remarks', field: 'remarks', align: 'left' },
  { name: 'actions', label: '', field: 'id', align: 'right' },
]

async function load() {
  loading.value = true
  try {
    const res = await reportsApi.list(filters)
    rows.value = res.data
  } finally {
    loading.value = false
  }
}

async function openNewEntry() {
  if (!clients.value.length) {
    const res = await clientsApi.list()
    clients.value = res.data
  }
  form.program = filters.program
  form.treatment_type = filters.program === 'v' ? 'Anti-rabies vaccination' : filters.program === 'c' ? 'Spay / Neuter' : 'Deworming & Vitamins'
  entryOpen.value = true
}

function onClientChange() {
  form.animal_id = clientAnimals.value[0]?.id || null
}

async function saveEntry() {
  if (!form.client_id) {
    ui.toast('Select a client.', 'warning')
    return
  }
  saving.value = true
  try {
    await reportsApi.create(form)
    entryOpen.value = false
    ui.toast('Report entry saved.')
    await load()
  } finally {
    saving.value = false
  }
}

async function removeEntry(row) {
  await reportsApi.remove(row.id)
  ui.toast('Entry deleted.')
  await load()
}

function printPage() {
  window.print()
}

function exportCsv() {
  downloadCsv(
    `tagum-vet-${filters.program}-report.csv`,
    ['Date', 'Owner', 'Barangay', 'Animal', 'Treatment', 'Batch/Lot', 'Personnel', 'Remarks'],
    rows.value.map(r => [r.service_date, r.client?.name, r.client?.barangay, r.animal?.name || 'Livestock', r.treatment_type, r.batch_lot_no, r.handled_by, r.remarks]),
  )
}

watch(() => route.query.prog, (prog) => {
  if (['v', 'l', 'c'].includes(prog) && filters.program !== prog) {
    filters.program = prog
    load()
  }
})

onMounted(load)
</script>
