<template>
  <div class="reports-page">
    <section id="rp" class="report-view">
      <header class="top">
        <div>
          <h1>Reports</h1>
          <p class="sub">Official service logs for Vaccination, Livestock, and Castration programs.</p>
        </div>
        <div class="top-actions">
          <button type="button" class="btn" @click="filterOpen = true">
            Filters<span v-if="activeFilterCount" class="filter-count">{{ activeFilterCount }}</span>
          </button>
          <button type="button" class="btn" :disabled="!filteredRows.length" @click="printPage">Print</button>
          <div class="export-wrap">
            <button type="button" class="btn" :aria-expanded="String(exportOpen)" @click="exportOpen = !exportOpen">
              Export <span aria-hidden="true">⌄</span>
            </button>
            <div v-if="exportOpen" class="export-menu">
              <button type="button" :disabled="!filteredRows.length" @click="exportFile('xlsx')">
                <b>Excel (.xlsx)</b><small>Laid out like your paper form</small>
              </button>
              <button type="button" :disabled="!filteredRows.length" @click="printPage">
                <b>PDF</b><small>Landscape, ready to print</small>
              </button>
              <button type="button" :disabled="!filteredRows.length" @click="exportFile('csv')">
                <b>CSV</b><small>Plain data, no form layout</small>
              </button>
              <hr>
              <button type="button" @click="openEntry">
                <b>Add report entry</b><small>Record a service in this report</small>
              </button>
            </div>
          </div>
        </div>
      </header>

      <div class="bar">
        <label class="search-wrap">
          <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><path d="m20 20-4-4"></path></svg>
          <input v-model="filters.q" type="search" placeholder="Search name, pet or barangay…" autocomplete="off">
        </label>
        <div class="date-range">
          <label><span>From</span><input v-model="filters.from" :max="filters.to || undefined" type="date" aria-label="From date"></label>
          <i aria-hidden="true">–</i>
          <label><span>To</span><input v-model="filters.to" :min="filters.from || undefined" type="date" aria-label="To date"></label>
          <button v-if="filters.from || filters.to" type="button" class="text-link" @click="clearDates">Clear</button>
        </div>
      </div>

      <div class="info">
        <div class="meta"><b>{{ filteredRows.length.toLocaleString() }}</b> records</div>
        <div class="chips">
          <span v-for="chip in activeChips" :key="chip.key" class="chip">
            {{ chip.label }}: {{ chip.value }}
            <button type="button" :aria-label="`Remove ${chip.label} filter`" @click="clearFilter(chip.key)">×</button>
          </span>
        </div>
      </div>

      <div v-if="error" class="report-error" role="alert">{{ error }}</div>

      <section class="card report-card" aria-label="Report records">
        <div class="sc">
          <table id="tbl" :class="`table-${program}`">
            <thead v-if="program === 'v'">
              <tr>
                <th rowspan="2" class="c">No.</th>
                <th rowspan="2">Date</th>
                <th colspan="3" class="g">Client information</th>
                <th colspan="5" class="g">Animal information</th>
                <th rowspan="2" class="personnel-heading">Veterinarian / Technician</th>
              </tr>
              <tr>
                <th>Name &amp; address</th><th class="c">Gender</th><th>Birthday</th>
                <th>Pet</th><th>Species</th><th class="c">Gender</th><th>Age</th><th>Color / markings</th>
              </tr>
            </thead>
            <thead v-else-if="program === 'l'">
              <tr>
                <th rowspan="2" class="c">No.</th>
                <th rowspan="2">Date</th>
                <th rowspan="2">Name &amp; barangay</th>
                <th rowspan="2" class="c">Sex</th>
                <th colspan="9" class="g">Number of animals</th>
                <th rowspan="2">Drugs and meds. dispensed</th>
                <th rowspan="2">Handled by</th>
              </tr>
              <tr><th v-for="species in livestockSpecies" :key="species" class="c">{{ species }}</th></tr>
            </thead>
            <thead v-else>
              <tr>
                <th>No.</th><th>Date</th><th>Owner</th><th>Address</th><th>Pet</th>
                <th>Species</th><th>Age</th><th>Personnel</th><th>Remarks</th>
              </tr>
            </thead>

            <tbody v-if="!loading && filteredRows.length">
              <template v-for="(record, index) in visibleRows" :key="record.id">
                <tr class="report-row" :class="{ expanded: expandedId === record.id }" @click="toggleExpanded(record.id)">
                  <template v-if="program === 'v'">
                    <td class="c">{{ index + 1 }}</td>
                    <td>{{ shortDate(record.service_date) }}</td>
                    <td><b>{{ record.client?.name || '—' }}</b><small class="muted">{{ clientAddress(record) }}</small></td>
                    <td class="c">{{ record.client?.sex || '—' }}</td>
                    <td>{{ shortDate(record.client?.birthday) || '—' }}</td>
                    <td><b>{{ record.animal?.name || '—' }}</b><small class="muted">{{ record.animal?.breed || '' }}</small></td>
                    <td>{{ speciesLabel(record.animal?.species) }}</td>
                    <td class="c">{{ record.animal?.sex || '—' }}</td>
                    <td>{{ record.animal?.age_label || '—' }}</td>
                    <td>{{ record.animal?.color || '—' }}</td>
                    <td><b>{{ record.handled_by || '—' }}</b><small class="muted">{{ record.technician || '' }}</small></td>
                  </template>
                  <template v-else-if="program === 'l'">
                    <td class="c">{{ index + 1 }}</td>
                    <td>{{ shortDate(record.service_date) }}</td>
                    <td><b>{{ record.client?.name || '—' }}</b><small class="muted">{{ record.client?.barangay || '—' }}</small></td>
                    <td class="c">{{ record.client?.sex || '—' }}</td>
                    <td v-for="species in livestockSpecies" :key="species" class="c">{{ animalCount(record, species) || '' }}</td>
                    <td>{{ record.vaccine_or_drug || record.treatment_type || '—' }}</td>
                    <td>{{ record.handled_by || record.technician || '—' }}</td>
                  </template>
                  <template v-else>
                    <td>{{ index + 1 }}</td>
                    <td>{{ shortDate(record.service_date) }}</td>
                    <td><b>{{ record.client?.name || '—' }}</b><small class="muted">{{ record.client?.contact || 'No phone' }}</small></td>
                    <td>{{ clientAddress(record) }}</td>
                    <td><b>{{ record.animal?.name || '—' }}</b><small class="muted">{{ record.animal?.breed || '' }}</small></td>
                    <td>{{ speciesLabel(record.animal?.species) }}</td>
                    <td>{{ record.animal?.age_label || '—' }}</td>
                    <td>{{ record.handled_by || record.technician || '—' }}</td>
                    <td><span class="pill" :style="{ '--c': programInfo.color }">{{ record.remarks || record.treatment_type || '—' }}</span></td>
                  </template>
                </tr>
                <tr v-if="expandedId === record.id" class="detail-row">
                  <td :colspan="columnCount">
                    <div class="detail-grid">
                      <section>
                        <h3>Client</h3>
                        <p><b>{{ record.client?.name || '—' }}</b> · {{ genderLabel(record.client?.sex) }}</p>
                        <p>{{ record.client?.contact || 'No contact number' }}</p>
                        <p>{{ clientAddress(record) }}</p>
                        <p v-if="record.client?.birthday" class="muted">Born {{ shortDate(record.client.birthday) }}</p>
                      </section>
                      <section>
                        <h3>{{ program === 'l' ? 'Animals recorded' : 'Animal' }}</h3>
                        <template v-if="program === 'l'">
                          <p>{{ livestockSummary(record) || 'No animal counts recorded' }}</p>
                          <p class="muted">Dispensed: {{ record.vaccine_or_drug || record.treatment_type || '—' }}</p>
                        </template>
                        <template v-else>
                          <p><b>{{ record.animal?.name || '—' }}</b> · {{ speciesLabel(record.animal?.species) }}</p>
                          <p>{{ record.animal?.breed || '—' }} · {{ record.animal?.sex || '—' }} · {{ record.animal?.age_label || '—' }}</p>
                          <p class="muted">{{ record.animal?.color || '' }}</p>
                        </template>
                      </section>
                      <section>
                        <h3>Service</h3>
                        <p>{{ programInfo.label }} · {{ shortDate(record.service_date) }}</p>
                        <p>Handled by {{ record.handled_by || record.technician || '—' }}</p>
                        <p class="muted">Event: {{ record.event?.title || 'Walk-in (no event)' }}</p>
                        <p v-if="record.batch_lot_no" class="muted">Lot {{ record.batch_lot_no }}</p>
                        <p v-if="record.vaccine_or_drug" class="muted">{{ record.vaccine_or_drug }}</p>
                        <p class="muted">{{ record.remarks || record.treatment_type || 'Service recorded' }}</p>
                      </section>
                    </div>
                    <div class="detail-actions">
                      <span class="muted">{{ record.event?.title || 'No associated event' }}</span>
                      <button type="button" class="action-button delete-action" @click.stop="removeEntry(record)">Delete record</button>
                    </div>
                  </td>
                </tr>
              </template>
              <tr v-if="program === 'l'" class="total-row">
                <td colspan="4"><b>TOTAL</b></td>
                <td v-for="species in livestockSpecies" :key="species" class="c"><b>{{ filteredRows.reduce((total, record) => total + animalCount(record, species), 0) || '' }}</b></td>
                <td colspan="2"></td>
              </tr>
            </tbody>
            <tbody v-else-if="loading">
              <tr><td :colspan="columnCount" class="empty">Loading reports…</td></tr>
            </tbody>
            <tbody v-else>
              <tr><td :colspan="columnCount" class="empty">No records match these filters.</td></tr>
            </tbody>
          </table>
        </div>
        <footer v-if="filteredRows.length" class="pgr">
          <span>Showing <b>{{ visibleRows.length }}</b> of <b>{{ filteredRows.length }}</b> records</span>
          <span class="page-actions">
            <button v-if="visibleRows.length > pageSize" type="button" class="btn small" @click="showLess">Show less</button>
            <button v-if="visibleRows.length < filteredRows.length" type="button" class="btn small primary" @click="showMore">
              Show {{ Math.min(pageSize, filteredRows.length - visibleRows.length) }} more
            </button>
          </span>
        </footer>
      </section>
    </section>

    <div v-if="filterOpen" class="drawer-root" @keydown.esc="filterOpen = false">
      <button type="button" class="drawer-scrim" aria-label="Close filters" @click="filterOpen = false"></button>
      <aside class="filter-drawer" aria-label="Report filters">
        <header class="drawer-head"><h2>Filters</h2><button type="button" class="btn" @click="filterOpen = false">Close</button></header>
        <div class="drawer-body">
          <div class="field"><label for="filter-event">Event</label><input id="filter-event" v-model="filters.event" list="report-events" placeholder="Any event"></div>
          <datalist id="report-events"><option v-for="event in eventNames" :key="event" :value="event"></option></datalist>
          <div class="two-fields">
            <div class="field"><label for="filter-animal">Animal</label><input id="filter-animal" v-model="filters.species" list="report-animals" placeholder="Any animal"></div>
            <div class="field"><label for="filter-staff">Handled by</label><input id="filter-staff" v-model="filters.staff" list="report-staff" placeholder="Anyone"></div>
          </div>
          <div class="field"><label for="filter-barangay">Barangay</label><input id="filter-barangay" v-model="filters.barangay" list="report-barangays" placeholder="Any barangay"></div>
          <datalist id="report-animals"><option v-for="animal in animalNames" :key="animal" :value="animal"></option></datalist>
          <datalist id="report-staff"><option v-for="name in staffNames" :key="name" :value="name"></option></datalist>
          <datalist id="report-barangays"><option v-for="name in BARANGAY_NAMES" :key="name" :value="name"></option></datalist>

          <div class="section-label">{{ programInfo.filterTitle }}</div>
          <template v-if="program === 'v'">
            <p class="hint">Type in any field to filter the vaccination records. Matching values are included on the form.</p>
            <div class="two-fields">
              <div class="field"><label for="filter-province">Province</label><input id="filter-province" v-model="filters.province" placeholder="Davao del Norte"></div>
              <div class="field"><label for="filter-city">City</label><input id="filter-city" v-model="filters.city" placeholder="Tagum City"></div>
            </div>
            <div class="field"><label for="filter-source">Source of vaccine</label><input id="filter-source" v-model="filters.source" list="report-sources" placeholder="Any source"></div>
            <div class="two-fields">
              <div class="field"><label for="filter-lot">Vaccine lot no.</label><input id="filter-lot" v-model="filters.lot" placeholder="Any lot"></div>
              <div class="field"><label for="filter-expiry">Exp. date</label><input id="filter-expiry" v-model="filters.expiry" type="date"></div>
              <div class="field"><label for="filter-vaccinator">Vaccinator</label><input id="filter-vaccinator" v-model="filters.vaccinator" list="report-staff" placeholder="Anyone"></div>
              <div class="field"><label for="filter-technician">Technician</label><input id="filter-technician" v-model="filters.technician" list="report-staff" placeholder="Anyone"></div>
            </div>
            <div class="field"><label for="filter-reason">Vaccination reason</label><input id="filter-reason" v-model="filters.reason" placeholder="Any reason"></div>
            <datalist id="report-sources"><option v-for="source in vaccineSources" :key="source" :value="source"></option></datalist>
          </template>
          <template v-else>
            <div class="two-fields">
              <div class="field"><label for="filter-prepared">Prepared by</label><input id="filter-prepared" v-model="filters.preparedBy"></div>
              <div class="field"><label for="filter-noted">Noted by</label><input id="filter-noted" v-model="filters.notedBy"></div>
            </div>
          </template>
        </div>
        <footer class="drawer-foot">
          <span class="hint">{{ filteredRows.length }} records match</span>
          <div><button type="button" class="btn" @click="resetFilters">Reset</button><button type="button" class="btn primary" @click="filterOpen = false">Done</button></div>
        </footer>
      </aside>
    </div>

    <div v-if="entryOpen" class="modal-root" @click.self="entryOpen = false">
      <section class="entry-modal" role="dialog" aria-modal="true" aria-labelledby="entry-title">
        <header class="drawer-head"><h2 id="entry-title">Add report entry</h2><button type="button" class="btn" @click="entryOpen = false">Close</button></header>
        <form class="entry-body" @submit.prevent="saveEntry">
          <div class="field">
            <label for="entry-client">Client *</label>
            <select id="entry-client" v-model="form.client_id" required @change="onClientChange">
              <option value="">Select a client</option>
              <option v-for="client in clients" :key="client.id" :value="client.id">{{ client.name }} ({{ client.barangay }})</option>
            </select>
          </div>
          <div v-if="selectedClientAnimals.length" class="field">
            <label for="entry-animal">Animal</label>
            <select id="entry-animal" v-model="form.animal_id">
              <option value="">Select an animal</option>
              <option v-for="animal in selectedClientAnimals" :key="animal.id" :value="animal.id">{{ animal.name }} ({{ animal.species }})</option>
            </select>
          </div>
          <div class="two-fields">
            <div class="field"><label for="entry-date">Date *</label><input id="entry-date" v-model="form.service_date" type="date" required></div>
            <div class="field"><label for="entry-treatment">Treatment *</label><input id="entry-treatment" v-model="form.treatment_type" required></div>
            <div class="field"><label for="entry-drug">Vaccine / Drug</label><input id="entry-drug" v-model="form.vaccine_or_drug"></div>
            <div class="field"><label for="entry-lot">Batch / Lot no.</label><input id="entry-lot" v-model="form.batch_lot_no"></div>
            <div class="field"><label for="entry-staff">Handled by</label><input id="entry-staff" v-model="form.handled_by"></div>
            <div class="field"><label for="entry-tech">Technician</label><input id="entry-tech" v-model="form.technician"></div>
            <div class="field"><label for="entry-event">Event</label>
              <select id="entry-event" v-model="form.event_id"><option value="">Walk-in (no event)</option><option v-for="event in events" :key="event.id" :value="event.id">{{ event.title }}</option></select>
            </div>
            <div class="field"><label for="entry-due">Next due date</label><input id="entry-due" v-model="form.next_due_date" type="date"></div>
          </div>
          <template v-if="program === 'l'">
            <div class="section-label">Number of animals</div>
            <div class="count-fields">
              <label v-for="species in livestockSpecies" :key="species">{{ species }}<input v-model.number="form.head_counts[species]" type="number" min="0"></label>
            </div>
          </template>
          <div v-if="program === 'c'" class="field"><label for="entry-remarks">Remarks</label><select id="entry-remarks" v-model="form.remarks"><option>Spay</option><option>Neuter</option></select></div>
          <div v-else class="field"><label for="entry-remarks">Remarks</label><input id="entry-remarks" v-model="form.remarks"></div>
          <p v-if="error" class="report-error" role="alert">{{ error }}</p>
          <footer class="drawer-foot">
            <span class="hint"><b class="required">*</b> required</span>
            <div><button type="button" class="btn" @click="entryOpen = false">Cancel</button><button type="submit" class="btn primary" :disabled="saving">{{ saving ? 'Saving…' : 'Save report' }}</button></div>
          </footer>
        </form>
      </section>
    </div>

    <section class="print-sheet" aria-hidden="true">
      <header class="print-head">
        <h2>{{ printModel.title }}</h2>
        <small v-if="program === 'v'">F-VET-11 · Issue No. 00 · Revision No. 01</small>
      </header>
      <div class="print-meta">
        <div v-for="(line, index) in printModel.meta" :key="index"><span>{{ line[0] }}</span><span>{{ line[1] }}</span></div>
      </div>
      <table class="print-table">
        <thead>
          <tr v-if="printModel.groups">
            <th v-for="(group, index) in printModel.groups" :key="index" :colspan="group[1]">{{ group[0] }}</th>
          </tr>
          <tr><th v-for="(column, index) in printModel.columns" :key="index">{{ column }}</th></tr>
        </thead>
        <tbody>
          <tr v-for="(row, index) in printModel.rows" :key="index"><td v-for="(cell, cellIndex) in row" :key="cellIndex">{{ cell }}</td></tr>
          <tr v-if="printModel.total"><td v-for="(cell, index) in printModel.total" :key="index">{{ cell }}</td></tr>
        </tbody>
      </table>
      <footer class="print-signatures"><span v-for="item in printModel.foot" :key="item">{{ item }}</span></footer>
    </section>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import * as XLSX from 'xlsx'
import { BARANGAY_NAMES, formatDate } from '@/assets/tagumBarangays'
import { clientsApi, eventsApi, reportsApi } from '@/services/vrmsService'
import { useUiStore } from '@/stores/ui'

const route = useRoute()
const ui = useUiStore()
const livestockSpecies = ['Poultry', 'Cattle', 'Carabao', 'Goat', 'Horse', 'Swine', 'Dog', 'Cat', 'Rabbit']
const programNames = {
  v: { label: 'Vaccination', filterTitle: 'Vaccination report · F-VET-11', title: 'VACCINATION REPORT', treatment: 'Anti-rabies vaccination', color: '#1f9d63' },
  l: { label: 'Livestock', filterTitle: 'Drugs and medicines liquidation', title: 'ANIMAL HEALTH SERVICES — DRUGS AND MEDICINES LIQUIDATION', treatment: 'Deworming & Vitamins', color: '#d9822b' },
  c: { label: 'Castration', filterTitle: 'Castration log', title: 'CASTRATION LOG', treatment: 'Spay / Neuter', color: '#7c3aed' },
}

function routeProgram(value) {
  return ['v', 'l', 'c'].includes(value) ? value : 'v'
}

const program = ref(routeProgram(route.query.program || route.query.prog))
const sourceRows = ref([])
const loading = ref(false)
const saving = ref(false)
const error = ref('')
const filterOpen = ref(false)
const exportOpen = ref(false)
const entryOpen = ref(false)
const expandedId = ref(null)
const pageSize = 10
const visibleCount = ref(pageSize)
const clients = ref([])
const events = ref([])
let requestId = 0

const filters = reactive({
  q: '',
  from: '',
  to: '',
  event: '',
  species: '',
  staff: '',
  barangay: '',
  province: '',
  city: '',
  source: '',
  lot: '',
  expiry: '',
  vaccinator: '',
  technician: '',
  reason: '',
  preparedBy: '',
  notedBy: '',
})

const form = reactive({
  program: 'v',
  client_id: '',
  animal_id: '',
  event_id: '',
  service_date: localDate(),
  treatment_type: 'Anti-rabies vaccination',
  vaccine_or_drug: 'Anti-rabies vaccine',
  batch_lot_no: '',
  next_due_date: '',
  handled_by: '',
  technician: '',
  remarks: 'Done',
  head_counts: Object.fromEntries(livestockSpecies.map((species) => [species, 0])),
})

const programInfo = computed(() => programNames[program.value])
const selectedClientAnimals = computed(() => clients.value.find((client) => String(client.id) === String(form.client_id))?.animals || [])
const eventNames = computed(() => [...new Set(sourceRows.value.map((row) => row.event?.title).filter(Boolean))].sort())
const animalNames = computed(() => [...new Set(sourceRows.value.flatMap((row) => [row.animal?.name, row.animal?.species, ...Object.keys(row.head_counts || {})]).filter(Boolean))].sort())
const staffNames = computed(() => [...new Set(sourceRows.value.flatMap((row) => [row.handled_by, row.technician]).filter(Boolean))].sort())
const vaccineSources = computed(() => [...new Set(sourceRows.value.map((row) => row.event?.medicine_source).filter(Boolean))].sort())
const columnCount = computed(() => program.value === 'v' ? 11 : program.value === 'l' ? 15 : 9)

function localDate() {
  const date = new Date()
  return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`
}

function text(value) {
  return String(value ?? '').trim().toLowerCase()
}

function includes(value, query) {
  return !query || text(value).includes(text(query))
}

function speciesLabel(value) {
  return ({ Dog: 'Canine', Cat: 'Feline' })[value] || value || '—'
}

function shortDate(value) {
  if (!value) return ''
  const date = new Date(`${String(value).slice(0, 10)}T00:00:00`)
  return Number.isNaN(date.getTime())
    ? String(value)
    : date.toLocaleDateString('en-US', { month: '2-digit', day: '2-digit', year: '2-digit' })
}

function clientAddress(record) {
  const client = record.client || {}
  return [client.address, client.barangay].filter(Boolean).join(', ') || '—'
}

function genderLabel(value) {
  return isGender(value, 'F') ? 'Female' : isGender(value, 'M') ? 'Male' : 'Gender not recorded'
}

function isGender(value, gender) {
  const normalized = text(value)
  return gender === 'F'
    ? normalized === 'f' || normalized === 'female'
    : normalized === 'm' || normalized === 'male'
}

function animalCount(record, species) {
  const counts = record.head_counts || {}
  if (Object.keys(counts).length) return Number(counts[species] || 0)
  if (record.animal?.species === species) return Number(record.animal.head_count || 1)
  return 0
}

function livestockSummary(record) {
  return livestockSpecies
    .map((species) => [species, animalCount(record, species)])
    .filter(([, count]) => count > 0)
    .map(([species, count]) => `${species} ×${count}`)
    .join(', ')
}

function rowMatches(record) {
  const client = record.client || {}
  const animal = record.animal || {}
  const event = record.event || {}
  const searchText = [
    client.name, client.address, client.barangay, animal.name, animal.species, animal.breed,
    record.treatment_type, record.vaccine_or_drug, record.batch_lot_no,
    record.handled_by, record.technician, event.title,
  ].join(' ')
  const recordDate = String(record.service_date || '').slice(0, 10)
  const animals = [animal.name, animal.species, ...Object.keys(record.head_counts || {})].join(' ')
  const staff = [record.handled_by, record.technician].join(' ')
  const eventExpiry = event.medicine_expiry || record.next_due_date || ''
  const lot = record.batch_lot_no || event.medicine_lot_no || ''
  const reason = [record.treatment_type, record.remarks, event.reason].join(' ')

  if (filters.from && recordDate < filters.from) return false
  if (filters.to && recordDate > filters.to) return false
  if (!includes(searchText, filters.q)) return false
  if (!includes(event.title || 'Walk-in (no event)', filters.event)) return false
  if (!includes(client.barangay, filters.barangay)) return false
  if (!includes(animals, filters.species)) return false
  if (!includes(staff, filters.staff)) return false

  if (program.value === 'v') {
    if (!includes('Davao del Norte', filters.province) || !includes('Tagum City', filters.city)) return false
    if (!includes(event.medicine_source, filters.source)) return false
    if (!includes(lot, filters.lot)) return false
    if (filters.expiry && String(eventExpiry).slice(0, 10) !== filters.expiry) return false
    if (!includes(record.handled_by, filters.vaccinator)) return false
    if (!includes(record.technician, filters.technician)) return false
    if (!includes(reason, filters.reason)) return false
  }
  return true
}

function searchRank(record) {
  const query = text(filters.q)
  const clientName = text(record.client?.name)
  if (clientName.startsWith(query)) return 0
  if (clientName.split(/\s+/).some((part) => part.startsWith(query))) return 1
  if (clientName.includes(query)) return 2
  const animalAndBarangay = [record.animal?.name, record.client?.barangay].map(text)
  if (animalAndBarangay.some((value) => value.startsWith(query))) return 3
  if (animalAndBarangay.some((value) => value.includes(query))) return 4
  return 5
}

const filteredRows = computed(() => sourceRows.value
  .filter(rowMatches)
  .slice()
  .sort((a, b) => (filters.q ? searchRank(a) - searchRank(b) : 0)
    || String(b.service_date || '').localeCompare(String(a.service_date || ''))
    || String(b.id).localeCompare(String(a.id), undefined, { numeric: true })))
const visibleRows = computed(() => filteredRows.value.slice(0, visibleCount.value))

const activeFilterCount = computed(() => {
  const common = ['event', 'species', 'staff', 'barangay']
  const vaccination = ['province', 'city', 'source', 'lot', 'expiry', 'vaccinator', 'technician', 'reason']
  return [...common, ...(program.value === 'v' ? vaccination : [])].filter((key) => filters[key]).length
})

const chipLabels = {
  event: 'Event', species: 'Animal', staff: 'Handled by', barangay: 'Barangay',
  province: 'Province', city: 'City', source: 'Source', lot: 'Lot no.',
  expiry: 'Exp. date', vaccinator: 'Vaccinator', technician: 'Technician', reason: 'Reason',
}
const activeChips = computed(() => Object.keys(chipLabels)
  .filter((key) => filters[key] && (program.value === 'v' || !['province', 'city', 'source', 'lot', 'expiry', 'vaccinator', 'technician', 'reason'].includes(key)))
  .map((key) => ({ key, label: chipLabels[key], value: filters[key] }))
  .concat([
    ...(filters.from ? [{ key: 'from', label: 'From', value: shortDate(filters.from) }] : []),
    ...(filters.to ? [{ key: 'to', label: 'To', value: shortDate(filters.to) }] : []),
    ...(filters.q ? [{ key: 'q', label: 'Search', value: `“${filters.q}”` }] : []),
  ]))

const printColumns = computed(() => {
  if (program.value === 'v') return ['Date', 'Name', 'F', 'M', 'Address (Purok, Barangay)', 'Birthday', 'Pet’s Name', 'Species', 'Breed', 'F', 'M', 'Age', 'Color / Markings', 'Veterinarian / Technician']
  if (program.value === 'l') return ['Date', 'Name', 'Sex', 'Address (Barangay)', ...livestockSpecies, 'Drugs and Meds. Dispensed', 'Signature']
  return ['No.', 'Date', 'Name of Owner', 'Complete Address', 'Contact Number', 'Pet’s Name', 'Species', 'Age', 'Personnel', 'Breed', 'Remarks']
})

function checkbox(value) {
  return value ? '✓' : ''
}

const printRows = computed(() => filteredRows.value.map((record, index) => {
  const client = record.client || {}
  const animal = record.animal || {}
  const event = record.event || {}
  if (program.value === 'v') {
    return [
      shortDate(record.service_date), client.name || '', checkbox(isGender(client.sex, 'F')), checkbox(isGender(client.sex, 'M')),
      clientAddress(record), shortDate(client.birthday), animal.name || '', speciesLabel(animal.species),
      animal.breed || '', checkbox(isGender(animal.sex, 'F')), checkbox(isGender(animal.sex, 'M')), animal.age_label || '',
      animal.color || '', [record.handled_by, record.technician].filter(Boolean).join(' / '),
    ]
  }
  if (program.value === 'l') {
    return [
      shortDate(record.service_date), client.name || '', client.sex || '', client.barangay || '',
      ...livestockSpecies.map((species) => animalCount(record, species)),
      record.vaccine_or_drug || record.treatment_type || '', '',
    ]
  }
  return [
    index + 1, shortDate(record.service_date), client.name || '', clientAddress(record), client.contact || '',
    animal.name || '', speciesLabel(animal.species), animal.age_label || '',
    record.handled_by || record.technician || '', animal.breed || '', record.remarks || record.treatment_type || '',
  ]
}))

const printTotal = computed(() => program.value === 'l'
  ? ['TOTAL', '', '', '', ...livestockSpecies.map((species) => filteredRows.value.reduce((sum, record) => sum + animalCount(record, species), 0)), '', '']
  : null)

const printMeta = computed(() => {
  const period = `${filters.from ? formatDate(filters.from) : 'Start'} to ${filters.to ? formatDate(filters.to) : 'Latest'}`
  const eventsInReport = [...new Set(filteredRows.value.map((row) => row.event?.title).filter(Boolean))].join(', ') || '—'
  if (program.value === 'v') {
    return [
      [`Province: ${(filters.province || 'Davao del Norte').toUpperCase()}`, `City: ${(filters.city || 'Tagum City').toUpperCase()}`],
      [`Date reported: ${formatDate(localDate())}`, `Vaccinator: ${[...new Set(filteredRows.value.map((row) => row.handled_by).filter(Boolean))].join(', ') || '—'}`],
      [`Source of vaccine: ${[...new Set(filteredRows.value.map((row) => row.event?.medicine_source).filter(Boolean))].join(', ') || '—'}`, `Technician: ${[...new Set(filteredRows.value.map((row) => row.technician).filter(Boolean))].join(', ') || '—'}`],
      [`Vaccine lot no.: ${[...new Set(filteredRows.value.map((row) => row.batch_lot_no || row.event?.medicine_lot_no).filter(Boolean))].join(', ') || '—'}`, `Vaccination reason: ${[...new Set(filteredRows.value.map((row) => row.treatment_type).filter(Boolean))].join(', ') || '—'}`],
      [`Period: ${period}`, `Event: ${eventsInReport}`],
    ]
  }
  return [[`Period: ${period}`, `Date printed: ${formatDate(localDate())}`], [`Event: ${eventsInReport}`, '']]
})

const printGroups = computed(() => program.value === 'v'
  ? [['', 1], ['CLIENT INFORMATION', 5], ['ANIMAL INFORMATION', 7], ['', 1]]
  : program.value === 'l'
    ? [['', 4], ['NUMBER OF ANIMALS', livestockSpecies.length], ['', 2]]
    : null)

const printFoot = computed(() => {
  if (program.value === 'v') {
    const records = filteredRows.value
    const pets = records.map((row) => row.animal).filter(Boolean)
    const countGender = (items, gender) => items.filter((item) => item?.sex === gender).length
    const genderTotal = (items) => `Female ${countGender(items, 'F')}    Male ${countGender(items, 'M')}    Total ${items.length}`
    return [
      `CLIENTS:  ${genderTotal(records.map((row) => row.client))}`,
      `PETS:  ${genderTotal(pets)}`,
      `CANINE:  ${genderTotal(pets.filter((pet) => pet.species === 'Dog'))}`,
      `FELINE:  ${genderTotal(pets.filter((pet) => pet.species === 'Cat'))}`,
    ]
  }
  const signatures = [`Prepared by: ${filters.preparedBy || ''}`, `Noted by: ${filters.notedBy || ''}`]
  if (program.value === 'l') return signatures
  return [`Total: ${filteredRows.value.length}    Spay: ${filteredRows.value.filter((row) => row.remarks === 'Spay').length}    Neuter: ${filteredRows.value.filter((row) => row.remarks === 'Neuter').length}`, ...signatures]
})

const printModel = computed(() => ({
  title: programInfo.value.title,
  meta: printMeta.value,
  groups: printGroups.value,
  columns: printColumns.value,
  rows: printRows.value,
  total: printTotal.value,
  foot: printFoot.value,
}))

watch(() => route.query.program || route.query.prog, (value) => {
  const next = routeProgram(value)
  if (program.value !== next) program.value = next
})

watch(program, (value) => {
  form.program = value
  form.treatment_type = programNames[value].treatment
  expandedId.value = null
  visibleCount.value = pageSize
  load()
})

watch(filteredRows, () => {
  visibleCount.value = pageSize
  expandedId.value = null
})

async function load() {
  const current = ++requestId
  loading.value = true
  error.value = ''
  sourceRows.value = []
  try {
    const response = await reportsApi.list({ program: program.value })
    if (current !== requestId) return
    if (!Array.isArray(response.data)) throw new Error('The reports response has an unexpected format.')
    sourceRows.value = response.data
  } catch (requestError) {
    if (current === requestId) error.value = requestError.response?.data?.message || requestError.message || 'Unable to load reports.'
  } finally {
    if (current === requestId) loading.value = false
  }
}

function toggleExpanded(id) {
  expandedId.value = expandedId.value === id ? null : id
}

function showMore() {
  visibleCount.value = Math.min(visibleCount.value + pageSize, filteredRows.value.length)
}

function showLess() {
  visibleCount.value = pageSize
}

function clearDates() {
  filters.from = ''
  filters.to = ''
}

function clearFilter(key) {
  filters[key] = ''
}

function resetFilters() {
  Object.keys(filters).forEach((key) => {
    filters[key] = ''
  })
}

function download(name, content, type) {
  const blob = new Blob([content], { type })
  const url = URL.createObjectURL(blob)
  const link = document.createElement('a')
  link.href = url
  link.download = name
  link.click()
  URL.revokeObjectURL(url)
}

function exportFile(type) {
  exportOpen.value = false
  if (!filteredRows.value.length) return
  const filename = `tagum-vet-${program.value}-report-${localDate()}`
  if (type === 'csv') {
    const quote = (value) => `"${String(value ?? '').replaceAll('"', '""')}"`
    const content = `\ufeff${[printColumns.value, ...printRows.value, ...(printTotal.value ? [printTotal.value] : [])].map((row) => row.map(quote).join(',')).join('\r\n')}`
    download(`${filename}.csv`, content, 'text/csv;charset=utf-8')
    return
  }

  const columnTotal = printColumns.value.length
  const halfColumns = Math.ceil(columnTotal / 2)
  const merges = []
  const sheetRows = [[printModel.value.title]]
  merges.push({ s: { r: 0, c: 0 }, e: { r: 0, c: columnTotal - 1 } })
  printMeta.value.forEach(([left, right]) => {
    const row = Array(columnTotal).fill('')
    row[0] = left
    row[halfColumns] = right
    const rowIndex = sheetRows.length
    sheetRows.push(row)
    if (halfColumns > 1) merges.push({ s: { r: rowIndex, c: 0 }, e: { r: rowIndex, c: halfColumns - 1 } })
    if (columnTotal - halfColumns > 1) merges.push({ s: { r: rowIndex, c: halfColumns }, e: { r: rowIndex, c: columnTotal - 1 } })
  })
  sheetRows.push([])
  if (printGroups.value) {
    const row = Array(columnTotal).fill('')
    let startColumn = 0
    const rowIndex = sheetRows.length
    printGroups.value.forEach(([label, span]) => {
      row[startColumn] = label
      if (span > 1) merges.push({ s: { r: rowIndex, c: startColumn }, e: { r: rowIndex, c: startColumn + span - 1 } })
      startColumn += span
    })
    sheetRows.push(row)
  }
  sheetRows.push(printColumns.value, ...printRows.value)
  if (printTotal.value) sheetRows.push(printTotal.value)
  sheetRows.push(...printFoot.value.map((line) => [line]))
  const sheet = XLSX.utils.aoa_to_sheet(sheetRows)
  sheet['!merges'] = merges
  sheet['!cols'] = printColumns.value.map((column, index) => ({
    wch: Math.min(32, Math.max(String(column).length + 2, ...printRows.value.map((row) => String(row[index] ?? '').length + 2))),
  }))
  const workbook = XLSX.utils.book_new()
  XLSX.utils.book_append_sheet(workbook, sheet, programInfo.value.label.slice(0, 31))
  XLSX.writeFile(workbook, `${filename}.xlsx`)
}

function printPage() {
  exportOpen.value = false
  if (!filteredRows.value.length) return
  window.print()
}

function blankForm() {
  form.program = program.value
  form.client_id = ''
  form.animal_id = ''
  form.event_id = ''
  form.service_date = localDate()
  form.treatment_type = programNames[program.value].treatment
  form.vaccine_or_drug = program.value === 'v' ? 'Anti-rabies vaccine' : ''
  form.batch_lot_no = ''
  form.next_due_date = ''
  form.handled_by = ''
  form.technician = ''
  form.remarks = program.value === 'c' ? 'Spay' : 'Done'
  form.head_counts = Object.fromEntries(livestockSpecies.map((species) => [species, 0]))
}

async function openEntry() {
  error.value = ''
  saving.value = false
  blankForm()
  try {
    const [clientResponse, eventResponse] = await Promise.all([clientsApi.list(), eventsApi.list()])
    clients.value = clientResponse.data
    events.value = eventResponse.data
    entryOpen.value = true
    exportOpen.value = false
  } catch (requestError) {
    error.value = requestError.response?.data?.message || requestError.message || 'Unable to load clients and events.'
  }
}

function onClientChange() {
  form.animal_id = selectedClientAnimals.value[0]?.id || ''
}

async function saveEntry() {
  error.value = ''
  saving.value = true
  try {
    await reportsApi.create({
      ...form,
      program: program.value,
      client_id: Number(form.client_id),
      animal_id: form.animal_id ? Number(form.animal_id) : null,
      event_id: form.event_id ? Number(form.event_id) : null,
      head_counts: program.value === 'l' ? form.head_counts : undefined,
    })
    entryOpen.value = false
    ui.toast('Report entry saved.')
    await load()
  } catch (requestError) {
    error.value = requestError.response?.data?.message || requestError.message || 'Unable to save the report entry.'
  } finally {
    saving.value = false
  }
}

async function removeEntry(record) {
  if (!window.confirm(`Delete this ${programInfo.value.label.toLowerCase()} record?`)) return
  try {
    await reportsApi.remove(record.id)
    ui.toast('Report entry deleted.')
    expandedId.value = null
    await load()
  } catch (requestError) {
    error.value = requestError.response?.data?.message || requestError.message || 'Unable to delete the report entry.'
  }
}

onMounted(load)
</script>

<style>
.reports-page{--vac:#1f9d63;--liv:#d9822b;--cas:#7c3aed;display:flex;flex-direction:column;min-height:100%;padding:22px 26px 18px;font:14px/1.45 Poppins,system-ui,-apple-system,"Segoe UI",sans-serif;color:#17261d}
.reports-page *{box-sizing:border-box}
.report-view{display:flex;flex:1 1 auto;min-height:0;flex-direction:column}
.reports-page .top{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:18px}
.reports-page h1{position:relative;margin:0;padding-top:9px;font-size:26px;line-height:1.15;font-weight:700;letter-spacing:-.01em;color:#136c3a}
.reports-page h1:before{content:"";position:absolute;top:0;left:0;width:22px;height:3px;border-radius:2px;background:#7c5cf0}
.reports-page .sub{margin:4px 0 0;color:#66756c;font-size:13px}
.top-actions{display:flex;align-items:center;gap:8px}
.reports-page button,.reports-page input,.reports-page select{font:inherit;color:inherit}
.reports-page button{cursor:pointer}
.reports-page button:focus-visible,.reports-page input:focus-visible,.reports-page select:focus-visible{outline:2px solid #7c3aed;outline-offset:2px}
.reports-page button:disabled{opacity:.45;cursor:not-allowed}
.reports-page .btn{display:inline-flex;min-height:40px;align-items:center;justify-content:center;gap:7px;padding:0 16px;border:1px solid #e0e8e3;border-radius:10px;background:#fff;color:#17261d;font-size:13px;font-weight:600;white-space:nowrap}
.reports-page .btn:hover:not(:disabled){background:#e5f4ea}
.reports-page .btn.primary{border-color:#136c3a;background:#136c3a;color:#fff}
.reports-page .btn.primary:hover:not(:disabled){background:#0e5230}
.filter-count{display:inline-grid;min-width:18px;height:18px;place-items:center;padding:0 5px;border-radius:99px;background:#136c3a;color:#fff;font-size:11px}
.export-wrap{position:relative}
.export-menu{position:absolute;top:calc(100% + 6px);right:0;z-index:10;width:290px;overflow:hidden;padding:5px;border:1px solid #e0e8e3;border-radius:12px;background:#fff;box-shadow:0 10px 30px rgba(0,0,0,.2)}
.export-menu button{display:block;width:100%;padding:10px;border:0;border-radius:8px;background:transparent;text-align:left}
.export-menu button:hover:not(:disabled){background:#eef5f0}
.export-menu button b,.export-menu button small{display:block}
.export-menu button b{font-size:13px;font-weight:600}
.export-menu button small{margin-top:2px;color:#66756c;font-size:12px}
.export-menu hr{margin:4px 2px;border:0;border-top:1px solid #e0e8e3}
.reports-page .bar{display:flex;align-items:center;gap:12px;margin:0 0 14px}
.search-wrap{position:relative;display:flex;flex:1;min-width:220px}
.search-wrap svg{position:absolute;top:50%;left:13px;width:16px;height:16px;transform:translateY(-50%);fill:none;stroke:#66756c;stroke-width:1.9;stroke-linecap:round}
.search-wrap input{width:100%;height:42px;padding:0 14px 0 38px;border:1px solid #d5e0d9;border-radius:10px;background:#fff;font-size:13px}
.date-range{display:flex;align-items:center;gap:6px;padding:0 12px;border:1px solid #e0e8e3;border-radius:10px;background:#fff}
.date-range label{display:flex;align-items:center;gap:7px;margin:0;color:#66756c;font-size:12px;font-weight:600;white-space:nowrap}
.date-range input{width:134px;padding:9px 2px;border:0;border-radius:0;background:transparent;font-size:12px}
.date-range input:focus{outline:none}
.date-range>i{color:#66756c;font-style:normal}
.text-link{padding:4px;border:0;background:none;color:#66756c;font-size:12px;font-weight:600}
.reports-page .info{display:flex;flex-wrap:wrap;align-items:center;gap:8px 14px;margin:0 0 14px}
.reports-page .meta{margin:0;color:#66756c;font-size:12.5px}
.reports-page .meta b{color:#17261d}
.chips{display:flex;flex-wrap:wrap;gap:6px}
.chip{display:inline-flex;align-items:center;gap:7px;padding:2px 8px 2px 10px;border-radius:99px;background:#e6f2ea;color:#136c3a;font-size:12px}
.chip button{padding:0 1px;border:0;background:transparent;color:#66756c;font-size:15px;line-height:1}
.report-error{margin:0 0 12px;padding:10px 14px;border:1px solid #f3c6c1;border-radius:10px;background:#fff8f7;color:#b42318;font-size:13px}
.report-card{display:flex;flex:1 0 340px;min-height:340px;flex-direction:column;overflow:hidden;border:1px solid #e0e8e3;border-radius:14px;background:#fff;box-shadow:0 1px 2px rgba(20,60,35,.05)}
.sc{flex:1 1 0;min-height:0;overflow:auto}
.reports-page table{width:100%;min-width:820px;border-collapse:collapse;font-size:13px}
.reports-page .table-l{min-width:1180px}
.reports-page th{position:sticky;top:0;z-index:2;height:42px;padding:13px 10px;border-bottom:1px solid #b9dcc5;background:#d9efe1;color:#1d4d2e;font-size:10.5px;font-weight:700;letter-spacing:.08em;text-align:left;text-transform:uppercase;white-space:nowrap}
.reports-page thead tr+tr th{top:42px}
.reports-page th.g{text-align:center;color:#14672f}
.reports-page th.c,.reports-page td.c{text-align:center;padding-right:10px;padding-left:10px}
.reports-page th:first-child,.reports-page td:first-child{padding-left:20px;text-align:left}
.reports-page td{padding:15px 10px;border-top:1px solid #e1e9e3;line-height:1.35;vertical-align:middle}
.reports-page td b{font-weight:600}
.reports-page td small{display:block}
.reports-page .muted{color:#66756c;font-size:12px}
.reports-page .report-row{cursor:pointer}
.reports-page .report-row:hover td,.reports-page .report-row.expanded td{background:#f4f8f5}
.reports-page .report-row td{white-space:nowrap}
.reports-page .report-row td.personnel,.reports-page .personnel-heading{white-space:normal;min-width:120px}
.reports-page .pill{display:inline-flex;align-items:center;gap:6px;padding:2px 10px;border:1px solid #e0e8e3;border-radius:99px;font-size:12px;white-space:nowrap}
.reports-page .pill:before{content:"";width:7px;height:7px;flex:none;border-radius:50%;background:var(--c)}
.reports-page .detail-row td{padding:0;border-top:0;background:#f4f8f5;white-space:normal}
.detail-grid{display:grid;grid-template-columns:repeat(3,minmax(180px,1fr));gap:14px;padding:12px 18px 10px 42px}
.detail-grid h3{margin:0 0 6px;color:#136c3a;font-size:11px;font-weight:700;letter-spacing:.07em;text-transform:uppercase}
.detail-grid p{margin:0 0 3px;font-size:12px}
.detail-grid .muted{font-size:11px}
.detail-actions{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:8px 18px 12px 42px}
.action-button{padding:5px 10px;border:1px solid #e0e8e3;border-radius:7px;background:#fff;font-size:12px;font-weight:600}
.action-button:hover{background:#fff8f7}
.delete-action{color:#b42318}
.reports-page .total-row td{border-top:2px solid #e0e8e3;background:#e6f2ea}
.reports-page .empty{padding:40px;text-align:center;color:#66756c}
.reports-page .pgr{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-top:auto;padding:12px 14px;border-top:1px solid #edf2ee;color:#66756c;font-size:12.5px}
.page-actions{display:flex;gap:6px}
.reports-page .btn.small{min-height:34px;padding:0 14px;border-radius:8px;font-size:12.5px}
.drawer-root{position:fixed;inset:0;z-index:6000}
.drawer-scrim{position:absolute;inset:0;width:100%;height:100%;border:0;background:rgba(10,30,20,.4)}
.filter-drawer{position:absolute;top:0;right:0;bottom:0;display:flex;width:min(470px,100%);flex-direction:column;background:#fff;box-shadow:-10px 0 34px rgba(15,60,35,.22)}
.drawer-head{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:18px 22px 14px;border-bottom:1px solid #e0e8e3;background:linear-gradient(#e6f2ea,transparent)}
.drawer-head h2{margin:0;color:#136c3a;font-size:18px;font-weight:700}
.drawer-body{flex:1;overflow:auto;padding:16px 22px}
.drawer-foot{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:12px 22px 16px;border-top:1px solid #e0e8e3}
.drawer-foot>div{display:flex;gap:8px}
.reports-page .field{margin-bottom:12px}
.reports-page .field label{display:block;margin:0 0 4px;color:#66756c;font-size:12px;font-weight:600}
.reports-page .field input,.reports-page .field select{width:100%;min-height:40px;padding:9px 10px;border:1px solid #d5e0d9;border-radius:8px;background:#fff;font-size:13px}
.two-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:0 10px}
.section-label{margin:18px 0 10px;padding-top:14px;border-top:1px solid #e0e8e3;color:#136c3a;font-size:11px;font-weight:700;letter-spacing:.07em;text-transform:uppercase}
.hint{color:#66756c;font-size:12px}
.required{color:#b42318}
.modal-root{position:fixed;inset:0;z-index:7000;display:flex;align-items:center;justify-content:center;padding:16px;background:rgba(10,30,20,.4)}
.entry-modal{display:flex;width:min(720px,100%);max-height:90dvh;flex-direction:column;overflow:hidden;border-radius:14px;background:#fff;box-shadow:0 20px 50px rgba(0,0,0,.25)}
.entry-body{overflow:auto;padding:16px 22px}
.count-fields{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px 12px}
.count-fields label{display:flex;align-items:center;justify-content:space-between;gap:8px;font-size:12px}
.count-fields input{width:74px;padding:6px 8px;border:1px solid #d5e0d9;border-radius:7px}
.print-sheet{display:none}
@media(max-width:900px){.reports-page .bar{align-items:stretch;flex-direction:column}.date-range{justify-content:space-between;min-height:42px}.date-range input{width:auto}.detail-grid{grid-template-columns:1fr 1fr}}
@media(max-width:600px){.reports-page{padding:18px 14px}.reports-page .top{align-items:flex-start}.top-actions{width:100%;flex-wrap:wrap}.date-range{gap:4px;padding:0 8px}.date-range label{gap:3px;font-size:11px}.date-range input{width:110px}.detail-grid{grid-template-columns:1fr}.drawer-foot{align-items:flex-start;flex-direction:column}.drawer-foot>div{width:100%;justify-content:flex-end}.count-fields{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media print{
  @page{size:A4 landscape;margin:9mm}
  body{height:auto;overflow:visible;background:#fff!important}
  body *,.reports-page,.reports-page *{visibility:hidden!important}
  .print-sheet,.print-sheet *{visibility:visible!important}
  .q-drawer,.q-header,.no-print,.report-view,.drawer-root,.modal-root{display:none!important}
  .reports-page{display:block!important;min-height:0!important;padding:0!important;background:#fff!important;color:#000!important;font:10px/1.3 Arial,sans-serif!important}
  .print-sheet{position:fixed;inset:0;display:block!important;width:100%;color:#000}
  .print-head{display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:6px}
  .print-head h2{flex:1;margin:0;font-size:15px;text-align:center}
  .print-head small{font-size:8px}
  .print-meta{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:2px 30px;margin-bottom:8px}
  .print-meta>div{display:flex;justify-content:space-between;gap:12px}
  .print-table{width:100%!important;min-width:0!important;border-collapse:collapse!important;font-size:9px!important}
  .print-table th{position:static!important;height:auto!important;padding:3px!important;border:1px solid #000!important;background:none!important;color:#000!important;font-size:9px!important;letter-spacing:0!important;text-align:center!important;text-transform:none!important;box-shadow:none!important}
  .print-table td{height:19px;padding:4px 3px!important;border:1px solid #000!important;color:#000!important}
  .print-table tr{break-inside:avoid}
  .print-signatures{display:flex;flex-wrap:wrap;gap:20px;margin-top:12px}
  .print-signatures span{min-width:110px}
}
</style>
