<template>
  <main class="audit-page">
    <header class="page-heading">
      <div>
        <div class="heading-mark"></div>
        <h1>Audit Log</h1>
        <p>A record of who did what in the system.</p>
      </div>
      <div v-if="canExport" class="heading-actions">
        <button type="button" class="outline-button" @click="printPage">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 8V3h10v5M7 17H4a2 2 0 0 1-2-2v-4a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v4a2 2 0 0 1-2 2h-3M7 14h10v7H7z" /><path d="M18 12h.01" /></svg>
          Print
        </button>
        <button type="button" class="primary-button" :disabled="!rows.length" @click="exportCsv">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v12M7 10l5 5 5-5M4 17v3h16v-3" /></svg>
          Export CSV
        </button>
      </div>
    </header>

    <section class="audit-content">
      <div class="toolbar">
        <label class="search-box">
          <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><path d="m20 20-4-4"></path></svg>
          <input v-model="filters.q" type="search" placeholder="Search user, action, or record..." aria-label="Search audit log">
        </label>

        <div class="filter-wrap">
          <button type="button" class="outline-button filter-button" :aria-expanded="String(filterOpen)" @click="filterOpen = !filterOpen">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16l-6.2 7.2v5.1l-3.6 1.8v-6.9L4 5Z" /></svg>
            Filter
            <span v-if="activeFilterCount" class="filter-count">{{ activeFilterCount }}</span>
            <svg class="chevron" viewBox="0 0 24 24" aria-hidden="true"><path d="m7 10 5 5 5-5" /></svg>
          </button>

          <div v-if="filterOpen" class="filter-popover">
            <div class="filter-popover-heading">
              <strong>Filter audit log</strong>
              <button type="button" aria-label="Close filters" @click="filterOpen = false">×</button>
            </div>
            <label class="filter-field">
              <span>Area</span>
              <select v-model="filters.area" @change="applyFilters">
                <option value="">All areas</option>
                <option v-for="area in areas" :key="area" :value="area">{{ area }}</option>
              </select>
            </label>
            <label class="filter-field">
              <span>User</span>
              <select v-model="filters.actor" @change="applyFilters">
                <option value="">All users</option>
                <option v-for="actor in actors" :key="actor" :value="actor">{{ actor }}</option>
              </select>
            </label>
            <div class="date-shortcuts" aria-label="Date shortcuts">
              <button type="button" @click="setDateRange(0)">Today</button>
              <button type="button" @click="setDateRange(7)">Last 7 days</button>
              <button type="button" @click="setDateRange(30)">Last 30 days</button>
            </div>
            <div class="date-fields">
              <label class="filter-field">
                <span>From</span>
                <input v-model="filters.from" type="date" @change="applyFilters">
              </label>
              <label class="filter-field">
                <span>To</span>
                <input v-model="filters.to" type="date" @change="applyFilters">
              </label>
            </div>
            <div class="filter-actions">
              <button type="button" class="clear-action" @click="clearFilters">Clear filters</button>
              <button type="button" class="done-button" @click="filterOpen = false">Done</button>
            </div>
          </div>
        </div>
      </div>

      <div v-if="error" class="page-error" role="alert">{{ error }}</div>
      <div class="result-summary">
        <span><strong>{{ rows.length }}</strong> {{ rows.length === 1 ? 'entry' : 'entries' }}</span>
        <span class="summary-divider">·</span>
        <span><strong>{{ peopleCount }}</strong> {{ peopleCount === 1 ? 'person' : 'people' }}</span>
        <span class="summary-divider">·</span>
        <span>{{ dateSummary }}</span>
      </div>

      <div class="table-wrap">
        <div class="table-scroll">
          <table>
            <thead>
              <tr><th>When</th><th>User</th><th>Action</th><th>Record</th><th>Area</th></tr>
            </thead>
            <tbody v-if="loading && !rows.length">
              <tr><td colspan="5" class="empty-state">Loading activity…</td></tr>
            </tbody>
            <tbody v-else-if="visibleRows.length">
              <tr v-for="entry in visibleRows" :key="entry.id">
                <td class="when-cell">{{ displayWhen(entry.logged_at) }}</td>
                <td class="user-cell">{{ entry.actor_name || 'System' }}</td>
                <td class="action-cell">{{ entry.action }}</td>
                <td class="record-cell">{{ entry.target || '—' }}</td>
                <td class="area-cell">{{ entry.area || '—' }}</td>
              </tr>
            </tbody>
            <tbody v-else>
              <tr><td colspan="5" class="empty-state">No activity matches these filters.</td></tr>
            </tbody>
          </table>
        </div>
        <footer class="table-footer">
          <span>Showing <strong>{{ visibleRows.length }}</strong> of <strong>{{ rows.length }}</strong></span>
          <div class="paging-actions">
            <button type="button" :disabled="visibleCount <= pageSize" @click="showLess">Show less</button>
            <button v-if="visibleCount < rows.length" type="button" @click="showMore">Show more</button>
          </div>
        </footer>
      </div>
    </section>
  </main>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue'
import { downloadCsv } from '@/assets/tagumBarangays'
import { auditApi } from '@/services/vrmsService'
import { useAuthStore } from '@/stores/auth'
import { useUiStore } from '@/stores/ui'

const auth = useAuthStore()
const ui = useUiStore()
const loading = ref(false)
const rows = ref([])
const actors = ref([])
const areas = ref([])
const error = ref('')
const filterOpen = ref(false)
const pageSize = 10
const visibleCount = ref(pageSize)
const today = toDateInput(new Date())
const filters = reactive({ q: '', actor: '', area: '', from: today, to: today })
let searchTimer

const canExport = computed(() => auth.can('au', 'exp'))
const activeFilterCount = computed(() => [
  filters.actor,
  filters.area,
  filters.from || filters.to,
].filter(Boolean).length)
const visibleRows = computed(() => rows.value.slice(0, visibleCount.value))
const peopleCount = computed(() => new Set(rows.value.map(entry => entry.actor_name).filter(Boolean)).size)
const dateSummary = computed(() => {
  if (filters.from && filters.from === filters.to) {
    return `Daily · ${displayDate(filters.from)}`
  }
  if (filters.from && filters.to) {
    return `${displayDate(filters.from)} – ${displayDate(filters.to)}`
  }
  if (filters.from) return `Since ${displayDate(filters.from)}`
  if (filters.to) return `Through ${displayDate(filters.to)}`
  return 'All dates'
})

async function load() {
  loading.value = true
  error.value = ''
  visibleCount.value = pageSize
  try {
    const response = await auditApi.list({
      q: filters.q,
      actor: filters.actor || 'all',
      area: filters.area || 'all',
      from: filters.from,
      to: filters.to,
    })
    rows.value = response.data
    actors.value = response.filters.actors
    areas.value = response.filters.areas
  } catch (err) {
    error.value = err.response?.data?.message || 'Could not load the audit log. Please try again.'
    ui.toast(error.value, 'negative')
  } finally {
    loading.value = false
  }
}

function applyFilters() {
  load()
}

function clearFilters() {
  filters.q = ''
  filters.actor = ''
  filters.area = ''
  filters.from = ''
  filters.to = ''
  filterOpen.value = false
  load()
}

function setDateRange(days) {
  const end = new Date()
  const start = new Date(end)
  start.setDate(start.getDate() - Math.max(0, days - 1))
  filters.from = toDateInput(start)
  filters.to = toDateInput(end)
  load()
}

function toDateInput(date) {
  const year = date.getFullYear()
  const month = String(date.getMonth() + 1).padStart(2, '0')
  const day = String(date.getDate()).padStart(2, '0')
  return `${year}-${month}-${day}`
}

function displayDate(value) {
  const date = new Date(`${value}T00:00:00`)
  return Number.isNaN(date.getTime())
    ? value
    : date.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })
}

function displayWhen(value) {
  if (!value) return '—'
  const date = new Date(value)
  if (Number.isNaN(date.getTime())) return String(value)
  return `${date.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })} · ${date.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' })}`
}

function safeCsv(value) {
  const text = String(value ?? '')
  return /^[=+\-@]/.test(text) ? `'${text}` : text
}

function exportCsv() {
  downloadCsv(
    'tagum-vet-audit-log.csv',
    ['When', 'User', 'Role', 'Action', 'Record', 'Area', 'Details'],
    rows.value.map(entry => [
      safeCsv(displayWhen(entry.logged_at)),
      safeCsv(entry.actor_name),
      safeCsv(entry.actor_role),
      safeCsv(entry.action),
      safeCsv(entry.target),
      safeCsv(entry.area),
      safeCsv(entry.details),
    ]),
  )
}

function printPage() {
  window.print()
}

function showLess() {
  visibleCount.value = pageSize
}

function showMore() {
  visibleCount.value = Math.min(visibleCount.value + pageSize, rows.value.length)
}

watch(() => filters.q, () => {
  clearTimeout(searchTimer)
  searchTimer = setTimeout(load, 250)
})

onMounted(load)
onBeforeUnmount(() => clearTimeout(searchTimer))
</script>

<style scoped>
.audit-page {
  max-width: 1480px;
  margin: 0 auto;
  padding: 0;
  color: #26352b;
}

.page-heading {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 20px;
  margin-bottom: 20px;
}

.heading-mark {
  width: 31px;
  height: 4px;
  margin: 0 0 12px;
  border-radius: 99px;
  background: #8b3cf6;
}

.page-heading h1 {
  margin: 0;
  color: #126b38;
  font: 700 31px/1.1 'Poppins', 'Inter', system-ui, sans-serif;
  letter-spacing: -0.025em;
}

.page-heading p {
  margin: 7px 0 0;
  color: #536158;
  font-size: 13px;
}

.heading-actions,
.toolbar,
.paging-actions {
  display: flex;
  align-items: center;
  gap: 9px;
}

.outline-button,
.primary-button,
.done-button {
  display: inline-flex;
  min-height: 36px;
  align-items: center;
  justify-content: center;
  gap: 7px;
  border: 1px solid #d6e1d9;
  border-radius: 7px;
  padding: 0 12px;
  background: #fff;
  color: #304337;
  font: inherit;
  font-size: 11px;
  font-weight: 600;
  white-space: nowrap;
  cursor: pointer;
}

.outline-button:hover {
  background: #f7faf8;
}

.primary-button,
.done-button {
  border-color: #187044;
  background: #187044;
  color: #fff;
}

.outline-button svg,
.primary-button svg {
  width: 15px;
  height: 15px;
  fill: none;
  stroke: currentColor;
  stroke-linecap: round;
  stroke-linejoin: round;
  stroke-width: 1.8;
}

.primary-button:disabled {
  opacity: 0.55;
  cursor: not-allowed;
}

.audit-content {
  width: 100%;
}

.toolbar {
  gap: 10px;
  margin-bottom: 13px;
}

.search-box {
  display: flex;
  min-width: 0;
  height: 38px;
  flex: 1;
  align-items: center;
  gap: 9px;
  border: 1px solid #d9e3dc;
  border-radius: 7px;
  padding: 0 11px;
  background: #fff;
  color: #7a877f;
}

.search-box svg {
  width: 17px;
  height: 17px;
  flex: none;
  fill: none;
  stroke: currentColor;
  stroke-linecap: round;
  stroke-width: 1.8;
}

.search-box input {
  width: 100%;
  min-width: 0;
  height: 100%;
  border: 0;
  outline: 0;
  background: transparent;
  color: #26352b;
  font: inherit;
  font-size: 11px;
}

.search-box input::placeholder {
  color: #8a958e;
}

.filter-wrap {
  position: relative;
}

.filter-button {
  width: 108px;
  flex: none;
}

.filter-button .chevron {
  width: 12px;
  height: 12px;
  margin-left: auto;
}

.filter-count {
  display: inline-grid;
  width: 17px;
  height: 17px;
  place-items: center;
  border-radius: 50%;
  background: #e5f1e9;
  color: #176b3e;
  font-size: 10px;
}

.filter-popover {
  position: absolute;
  z-index: 5;
  top: calc(100% + 7px);
  right: 0;
  display: grid;
  width: min(320px, calc(100vw - 36px));
  gap: 12px;
  border: 1px solid #dce5df;
  border-radius: 10px;
  padding: 14px;
  background: #fff;
  box-shadow: 0 12px 30px rgba(28, 52, 37, 0.15);
}

.filter-popover-heading,
.filter-actions {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
}

.filter-popover-heading {
  color: #26352b;
  font-size: 12px;
}

.filter-popover-heading button {
  border: 0;
  background: transparent;
  color: #6c7971;
  font-size: 19px;
  line-height: 1;
  cursor: pointer;
}

.filter-field {
  display: grid;
  min-width: 0;
  gap: 5px;
  color: #67756c;
  font-size: 10px;
  font-weight: 600;
}

.filter-field select,
.filter-field input {
  width: 100%;
  height: 34px;
  border: 1px solid #d9e3dc;
  border-radius: 6px;
  padding: 0 8px;
  background: #fff;
  color: #26352b;
  font: inherit;
  font-size: 11px;
}

.date-shortcuts {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}

.date-shortcuts button,
.paging-actions button {
  min-height: 28px;
  border: 1px solid #d9e3dc;
  border-radius: 6px;
  padding: 0 8px;
  background: #fff;
  color: #3a5142;
  font: inherit;
  font-size: 10px;
  cursor: pointer;
}

.date-shortcuts button:hover,
.paging-actions button:hover:not(:disabled) {
  background: #f0f7f2;
}

.date-fields {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 8px;
}

.clear-action {
  border: 0;
  padding: 0;
  background: transparent;
  color: #59695f;
  font: inherit;
  font-size: 10px;
  cursor: pointer;
}

.done-button {
  min-height: 30px;
  padding: 0 11px;
  font-size: 10px;
}

.result-summary {
  display: flex;
  align-items: center;
  gap: 7px;
  margin: 0 0 9px;
  color: #68766d;
  font-size: 10px;
}

.result-summary strong {
  color: #34493b;
  font-weight: 700;
}

.summary-divider {
  color: #9aa59e;
}

.table-wrap {
  overflow: hidden;
  border: 1px solid #dce6df;
  border-radius: 9px;
  background: #fff;
}

.table-scroll {
  width: 100%;
  overflow-x: auto;
}

table {
  width: 100%;
  border-collapse: collapse;
  text-align: left;
}

th {
  height: 36px;
  padding: 0 12px;
  background: #e4f1e8;
  color: #4a5b50;
  font-size: 9px;
  font-weight: 700;
  letter-spacing: 0.045em;
  text-transform: uppercase;
  white-space: nowrap;
}

td {
  height: 36px;
  padding: 7px 12px;
  border-top: 1px solid #edf1ee;
  color: #526057;
  font-size: 10px;
}

tbody tr:hover {
  background: #fbfdfb;
}

.when-cell {
  min-width: 174px;
  color: #58675e;
  white-space: nowrap;
}

.user-cell {
  min-width: 120px;
  color: #304237;
  font-weight: 600;
}

.action-cell {
  min-width: 155px;
  color: #3c4d42;
  font-weight: 600;
}

.record-cell {
  min-width: 140px;
  max-width: 280px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.area-cell {
  min-width: 105px;
  color: #68766d;
}

.empty-state {
  height: 92px;
  color: #758179;
  text-align: center;
}

.table-footer {
  display: flex;
  min-height: 43px;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  border-top: 1px solid #e8eee9;
  padding: 7px 12px;
  color: #77837b;
  font-size: 10px;
}

.table-footer strong {
  color: #405246;
}

.paging-actions button:disabled {
  opacity: 0.45;
  cursor: not-allowed;
}

.page-error {
  margin: 10px 0;
  border-radius: 7px;
  padding: 9px 11px;
  background: #fff0ef;
  color: #9c2a22;
  font-size: 11px;
}

@media (max-width: 700px) {
  .page-heading {
    align-items: flex-start;
    flex-direction: column;
  }

  .heading-actions {
    align-self: flex-end;
  }

  .when-cell {
    min-width: 155px;
  }
}

@media print {
  .audit-page {
    max-width: none;
  }

  .heading-actions,
  .toolbar,
  .table-footer {
    display: none !important;
  }

  .table-wrap {
    border-color: #999;
  }
}
</style>
