<template>
  <div class="st-page">
    <!-- Top row: export + week range -->
    <div class="st-top no-print">
      <q-btn-dropdown
        v-if="authStore.can('stocks.export')"
        unelevated
        no-caps
        class="st-chip"
        label="Export"
      >
        <q-list>
          <q-item clickable v-close-popup @click="exportExcel">
            <q-item-section avatar><q-icon name="table_view" /></q-item-section>
            <q-item-section>Export Excel (.xlsx)</q-item-section>
          </q-item>
          <q-item clickable v-close-popup @click="exportCsv">
            <q-item-section avatar><q-icon name="description" /></q-item-section>
            <q-item-section>Export CSV</q-item-section>
          </q-item>
          <q-item clickable v-close-popup @click="printSheet">
            <q-item-section avatar><q-icon name="print" /></q-item-section>
            <q-item-section>Print inventory sheet</q-item-section>
          </q-item>
        </q-list>
      </q-btn-dropdown>
      <div class="st-chip st-range">{{ weekRange }}</div>
    </div>

    <!-- Title + search + add -->
    <div class="st-head">
      <div class="st-title-block">
        <div class="st-accent" />
        <h1 class="st-title">Stocks</h1>
        <p class="st-sub">All Stocks of the City Veterinary</p>
      </div>

      <q-input
        v-model="search"
        borderless
        class="st-search no-print"
        placeholder="Search for vaccines, vitamins etc."
      />

      <q-btn
        v-if="authStore.can('stocks.add')"
        unelevated
        no-caps
        class="st-add no-print"
        label="+ Add"
        @click="addOpen = true"
      />
    </div>

    <SkeletonCards v-if="loading" :count="4" height="100px" />
    <ErrorState v-else-if="error" :message="error" @retry="loadStocks" />

    <!-- Stock table -->
    <div v-else class="st-card">
      <table class="st-table">
        <thead>
          <tr>
            <th class="st-col-item">Item</th>
            <th class="st-col-cat">
              Category
            </th>
            <th class="st-col-qty">In stock</th>
            <th class="st-col-status">
              Status
              <q-btn
                round
                flat
                dense
                icon="expand_more"
                size="9px"
                class="st-th-btn no-print"
              >
                <q-menu>
                  <q-list dense style="min-width: 160px">
                    <q-item
                      v-for="opt in STATUS_OPTIONS"
                      :key="opt.value"
                      v-close-popup
                      clickable
                      :active="statusFilter === opt.value"
                      @click="statusFilter = opt.value"
                    >
                      <q-item-section>{{ opt.label }}</q-item-section>
                    </q-item>
                  </q-list>
                </q-menu>
              </q-btn>
            </th>
          </tr>
        </thead>
        <tbody>
          <tr
            v-for="row in tableRows"
            :key="row.stock.id"
            class="st-row"
            :class="{ 'is-alert': row.rank <= 2 }"
            @click="selectedStock = row.stock"
          >
            <td class="st-item">{{ row.stock.name }}</td>
            <td class="st-cat">
              <span class="st-dot" :style="{ background: catColor(row.stock) }" />
              {{ catLabel(row.stock) }}
            </td>
            <td class="st-qty-cell">
              <span class="st-qty" :class="row.rank <= 2 ? 'is-warn' : 'is-ok'">
                {{ row.stock.quantity }}
              </span>
              <span v-if="capacityOf(row.stock)" class="st-cap">
                /{{ capacityOf(row.stock) }}
              </span>
              <span class="st-unit">{{ row.stock.unit }}</span>
            </td>
            <td>
              <span class="st-status" :class="`is-${row.state}`">
                {{ STATE_LABELS[row.state] }}
              </span>
            </td>
          </tr>
          <tr v-if="!tableRows.length">
            <td colspan="4" class="st-empty">
              No stock items match your search.
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Item detail dialog -->
    <q-dialog
      :model-value="Boolean(selectedStock)"
      @update:model-value="
        v => {
          if (!v) selectedStock = null
        }
      "
    >
      <q-card
        v-if="selectedStock"
        class="sd-card"
        style="width: 1100px; max-width: 94vw"
      >
        <div class="sd-head">
          <div class="sd-icon"><q-icon name="vaccines" size="22px" /></div>
          <div class="sd-titles">
            <div class="sd-title">{{ selectedStock.name }}</div>
            <div class="sd-subtitle">
              {{ catLabel(selectedStock) }} · Injection log
            </div>
          </div>
          <q-btn
            v-close-popup
            round
            flat
            dense
            icon="close"
            class="sd-close"
          />
        </div>

        <div class="sd-body">
          <!-- Alert banner -->
          <div class="sd-banner" :class="`is-${selectedState}`">
            <div class="sd-banner-icon">{{ selectedState === 'good' ? '✓' : '!' }}</div>
            <div class="sd-banner-text">
              <div class="sd-banner-title">
                {{ BANNER_TITLES[selectedState] }}: Batch
                {{ selectedStock.batchNo }}
              </div>
              <div class="sd-banner-sub">{{ bannerSub }}</div>
            </div>
            <div class="sd-banner-stat">
              <span class="sd-stat-label">{{ selectedStock.unit }} left</span>
              <span class="sd-stat-value">{{ selectedStock.quantity }}</span>
            </div>
            <div class="sd-banner-stat">
              <span class="sd-stat-label">Expires</span>
              <span class="sd-stat-value sd-stat-value--lg">
                {{
                  selectedStock.expiryDate
                    ? formatDate(selectedStock.expiryDate)
                    : 'N/A'
                }}
              </span>
            </div>
          </div>

          <!-- Log header -->
          <div class="sd-log-head">
            <div class="sd-log-title">
              Injection log
              <span class="sd-range">{{ weekRange }}</span>
            </div>
            <q-input
              v-model="logSearch"
              borderless
              dense
              class="sd-search"
              placeholder="Search log entries"
            >
              <template #prepend><q-icon name="search" size="18px" /></template>
            </q-input>
          </div>

          <!-- Log table -->
          <div class="sd-table-wrap">
            <table class="sd-table">
              <thead>
                <tr>
                  <th>Date</th>
                  <th>Action</th>
                  <th>Batch</th>
                  <th>Change</th>
                  <th>Recorded by</th>
                  <th>Details</th>
                </tr>
              </thead>
              <tbody>
                <tr
                  v-for="lg in pagedLogs"
                  :key="lg.id"
                  :class="{ 'is-flagged': isFlagged(lg) }"
                >
                  <td>{{ formatDate(lg.date) }}</td>
                  <td class="sd-strong">{{ lg.action }}</td>
                  <td>
                    <span class="sd-batch">{{ lg.batchNo }}</span>
                  </td>
                  <td>{{ lg.delta }}</td>
                  <td>{{ lg.by }}</td>
                  <td>{{ lg.note }}</td>
                </tr>
                <tr v-if="!pagedLogs.length">
                  <td colspan="6" class="sd-empty">
                    No logged movements for this item yet.
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <div class="sd-pager">
            <span class="sd-showing">
              Showing {{ pagedLogs.length }} of {{ itemLogs.length }} entries
            </span>
            <div class="sd-pages">
              <button
                class="sd-page-btn"
                :disabled="logPage <= 1"
                @click="logPage -= 1"
              >
                ‹
              </button>
              <button
                v-for="p in logPages"
                :key="p"
                class="sd-page-btn"
                :class="{ 'is-active': p === logPage }"
                @click="logPage = p"
              >
                {{ p }}
              </button>
              <button
                class="sd-page-btn"
                :disabled="logPage >= logPages"
                @click="logPage += 1"
              >
                ›
              </button>
            </div>
          </div>
        </div>

        <div class="sd-foot">
          <span class="sd-updated">Last updated {{ lastUpdated }}</span>
          <div class="sd-actions">
            <q-btn
              v-if="authStore.can('stocks.restock')"
              unelevated
              no-caps
              class="sd-btn"
              icon="add_circle_outline"
              label="Restock"
              @click="openAction(selectedStock, 'restock')"
            />
            <q-btn
              v-if="authStore.can('stocks.dispose') && selectedStock.quantity > 0"
              unelevated
              no-caps
              class="sd-btn sd-btn--danger"
              icon="delete_outline"
              label="Dispose"
              @click="openAction(selectedStock, 'dispose')"
            />
            <q-btn
              unelevated
              no-caps
              class="sd-btn"
              icon="print"
              label="Print"
              @click="printSheet"
            />
            <q-btn
              v-if="authStore.can('stocks.export')"
              unelevated
              no-caps
              class="sd-btn sd-btn--solid"
              icon="file_download"
              label="Export Excel"
              @click="exportItemLog"
            />
          </div>
        </div>
      </q-card>
    </q-dialog>

    <StockFormModal
      v-model="addOpen"
      :saving="saving"
      @submit="handleAddStock"
    />

    <StockActionModal
      :stock="actionTarget"
      :mode="actionMode"
      :saving="saving"
      @close="actionTarget = null"
      @submit="handleStockAction"
    />
  </div>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import ErrorState from '@/components/shared/ErrorState.vue'
import SkeletonCards from '@/components/shared/SkeletonCards.vue'
import StockActionModal from '@/components/stocks/StockActionModal.vue'
import StockFormModal from '@/components/stocks/StockFormModal.vue'
import { STOCK_CATEGORIES } from '@/config/constants'
import { logAction } from '@/services/audit-log/logger'
import {
  createStockBatch,
  disposeStockBatch,
  fetchStocks,
  restockBatch
} from '@/services/stocks/stocksService'
import { useAuthStore } from '@/stores/authStore'
import { downloadCsv, downloadXlsx, formatDate } from '@/utils/formatters'
import { useToast } from '@/utils/toast'

const REF_TODAY = new Date('2026-12-10T00:00:00')
const LOG_PAGE_SIZE = 10

const STATUS_OPTIONS = [
  { value: 'all', label: 'All statuses' },
  { value: 'good', label: 'Good' },
  { value: 'low', label: 'Low stock' },
  { value: 'expiring', label: 'Expiring soon' },
  { value: 'expired', label: 'Expired' },
  { value: 'disposed', label: 'Disposed' }
]

const STATE_LABELS = {
  good: 'Good',
  low: 'Low stock',
  expiring: 'Expiring soon',
  expired: 'Expired',
  disposed: 'Disposed'
}

const BANNER_TITLES = {
  good: 'In good condition',
  low: 'Low stock',
  expiring: 'Expiring soon',
  expired: 'Expired',
  disposed: 'Disposed'
}

// Attention rows come first: expired, expiring, low, then good, then disposed.
const STATE_RANK = { expired: 0, expiring: 1, low: 2, good: 3, disposed: 4 }

const CATEGORY_COLORS = {
  vaccination: '#8b5cf6',
  castration: '#ec4899',
  livestock: '#3b9be8',
  others: '#4f46e5'
}

const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()
const toast = useToast()

const loading = ref(true)
const error = ref('')
const stocks = ref([])
const logs = ref([])

const category = ref(String(route.query.category || 'all'))
const search = ref(String(route.query.q || ''))
const statusFilter = ref(String(route.query.status || 'all'))

const selectedStock = ref(null)
const addOpen = ref(false)
const actionTarget = ref(null)
const actionMode = ref('restock')
const saving = ref(false)

const logSearch = ref('')
const logPage = ref(1)

// Monday–Sunday of the reference week, e.g. "Dec 7 – Dec 13, 2026"
const weekRange = (() => {
  const start = new Date(REF_TODAY)
  start.setDate(REF_TODAY.getDate() - ((REF_TODAY.getDay() + 6) % 7))
  const end = new Date(start)
  end.setDate(start.getDate() + 6)
  const md = d =>
    d.toLocaleDateString('en-US', { month: 'short', day: 'numeric' })
  return `${md(start)} – ${md(end)}, ${end.getFullYear()}`
})()

function daysUntilExpiry(iso) {
  if (!iso) return 9999
  return Math.ceil((new Date(iso) - REF_TODAY) / 86400000)
}

function stateOf(s) {
  if (s.quantity <= 0) return 'disposed'
  const d = daysUntilExpiry(s.expiryDate)
  if (d < 0) return 'expired'
  if (d <= 30) return 'expiring'
  if (s.quantity <= s.restockLevel) return 'low'
  return 'good'
}

function catLabel(s) {
  return STOCK_CATEGORIES[s.category]?.label || s.category
}

function catColor(s) {
  return CATEGORY_COLORS[String(catLabel(s)).toLowerCase()] || '#4f46e5'
}

// The "/80" part of "24/80". Shown only when the batch records a total.
function capacityOf(s) {
  return s.capacity ?? s.initialQuantity ?? s.initialQty ?? s.totalQuantity ?? null
}

const tableRows = computed(() => {
  const q = search.value.trim().toLowerCase()
  return stocks.value
    .filter(s => {
      if (category.value !== 'all' && s.category !== category.value)
        return false
      if (statusFilter.value !== 'all' && stateOf(s) !== statusFilter.value)
        return false
      if (q) {
        const hay =
          `${s.name} ${catLabel(s)} ${s.batchNo} ${s.lotNo} ${s.source}`.toLowerCase()
        if (!hay.includes(q)) return false
      }
      return true
    })
    .map(s => {
      const state = stateOf(s)
      return { stock: s, state, rank: STATE_RANK[state] }
    })
    .sort((a, b) => a.rank - b.rank)
})

/* ---------- item dialog ---------- */
const selectedState = computed(() =>
  selectedStock.value ? stateOf(selectedStock.value) : 'good'
)

const bannerSub = computed(() => {
  const s = selectedStock.value
  if (!s) return ''
  switch (selectedState.value) {
    case 'expired':
      return 'This batch is past its expiry date. Do not use it.'
    case 'expiring':
      return 'Use these first. They are highlighted in the log below.'
    case 'low':
      return `Only ${s.quantity} ${s.unit} left (minimum ${s.restockLevel}). Restock soon.`
    case 'disposed':
      return 'This batch has no units left.'
    default:
      return `${s.quantity} ${s.unit} on hand from ${s.source || 'unknown source'}.`
  }
})

const allItemLogs = computed(() => {
  const s = selectedStock.value
  if (!s) return []
  let list = logs.value.filter(l => l.itemName === s.name)
  if (!list.length) list = logs.value.filter(l => l.stockId === s.id)
  return [...list].sort((a, b) => String(b.date).localeCompare(String(a.date)))
})

const itemLogs = computed(() => {
  const q = logSearch.value.trim().toLowerCase()
  if (!q) return allItemLogs.value
  return allItemLogs.value.filter(l =>
    `${l.action} ${l.by} ${l.note} ${l.batchNo}`.toLowerCase().includes(q)
  )
})

const logPages = computed(() =>
  Math.max(1, Math.ceil(itemLogs.value.length / LOG_PAGE_SIZE))
)

const pagedLogs = computed(() =>
  itemLogs.value.slice(
    (logPage.value - 1) * LOG_PAGE_SIZE,
    logPage.value * LOG_PAGE_SIZE
  )
)

const lastUpdated = computed(() => {
  const first = allItemLogs.value[0]
  return first ? formatDate(first.date) : '—'
})

// Highlight this batch's rows when the batch needs attention.
function isFlagged(lg) {
  return (
    lg.stockId === selectedStock.value?.id &&
    ['expired', 'expiring'].includes(selectedState.value)
  )
}

watch(selectedStock, (val, old) => {
  if (val?.id !== old?.id) {
    logPage.value = 1
    logSearch.value = ''
  }
})

watch(logSearch, () => {
  logPage.value = 1
})

/* ---------- data ---------- */
async function loadStocks() {
  loading.value = true
  error.value = ''
  try {
    const res = await fetchStocks()
    stocks.value = res?.data || []
    logs.value = res?.logs || []
    if (selectedStock.value) {
      selectedStock.value =
        stocks.value.find(s => s.id === selectedStock.value.id) || null
    }
  } catch (err) {
    error.value = err?.response?.data?.message || 'Unable to load inventory.'
  } finally {
    loading.value = false
  }
}

function openAction(stock, mode) {
  actionTarget.value = stock
  actionMode.value = mode
}

async function handleAddStock(payload) {
  saving.value = true
  try {
    const created = await createStockBatch({
      ...payload,
      by: authStore.user?.name
    })
    await logAction(
      'Stocks',
      'Added stock batch',
      `${created.name} · ${created.batchNo}`,
      `${created.quantity} ${created.unit} from ${created.source}`
    )
    addOpen.value = false
    toast.success(`Added batch ${created.batchNo}.`)
    await loadStocks()
  } catch (err) {
    toast.error(err?.response?.data?.message || 'Could not add batch.')
  } finally {
    saving.value = false
  }
}

async function handleStockAction(payload) {
  if (!actionTarget.value) return
  saving.value = true
  try {
    if (actionMode.value === 'restock') {
      await restockBatch(actionTarget.value.id, {
        ...payload,
        by: authStore.user?.name
      })
      await logAction(
        'Stocks',
        'Restocked batch',
        `${actionTarget.value.name} · ${actionTarget.value.batchNo}`,
        `+${payload.quantity} ${actionTarget.value.unit}`
      )
      toast.success(`Restocked ${actionTarget.value.batchNo}.`)
    } else {
      await disposeStockBatch(actionTarget.value.id, {
        ...payload,
        by: authStore.user?.name
      })
      await logAction(
        'Stocks',
        'Disposed batch',
        `${actionTarget.value.name} · ${actionTarget.value.batchNo}`,
        `-${payload.quantity} ${actionTarget.value.unit} · Reason: ${payload.reason}`
      )
      toast.success(`Disposed ${payload.quantity} ${actionTarget.value.unit}.`)
    }
    actionTarget.value = null
    await loadStocks()
  } catch (err) {
    toast.error(err?.response?.data?.message || 'Could not update batch.')
  } finally {
    saving.value = false
  }
}

/* ---------- export / print ---------- */
function buildExportRows() {
  const headers = [
    'Batch No.',
    'Lot No.',
    'Item Name',
    'Category',
    'Quantity',
    'Unit',
    'Restock Level',
    'Source',
    'Expiry Date'
  ]
  const rows = tableRows.value.map(({ stock: s }) => [
    s.batchNo,
    s.lotNo,
    s.name,
    s.category,
    s.quantity,
    s.unit,
    s.restockLevel,
    s.source,
    s.expiryDate || ''
  ])
  return { headers, rows }
}

function exportCsv() {
  const { headers, rows } = buildExportRows()
  downloadCsv('vrms-stocks-2026-12-10.csv', headers, rows)
  logAction(
    'Stocks',
    'Exported CSV',
    'Stocks inventory',
    `${rows.length} batches`
  )
}

function exportExcel() {
  const { headers, rows } = buildExportRows()
  downloadXlsx(
    'vrms-stocks-2026-12-10.xls',
    'Tagum City Veterinary Office — Stock Inventory',
    headers,
    rows
  )
  logAction(
    'Stocks',
    'Exported Excel',
    'Stocks inventory',
    `${rows.length} batches`
  )
}

function exportItemLog() {
  const s = selectedStock.value
  if (!s) return
  const headers = ['Date', 'Action', 'Batch', 'Change', 'Recorded By', 'Details']
  const rows = itemLogs.value.map(l => [
    l.date,
    l.action,
    l.batchNo,
    l.delta,
    l.by,
    l.note
  ])
  downloadXlsx(
    `vrms-${s.batchNo}-log.xls`,
    `${s.name} — Movement log`,
    headers,
    rows
  )
  logAction('Stocks', 'Exported item log', `${s.name} · ${s.batchNo}`, `${rows.length} entries`)
}

function printSheet() {
  logAction('Stocks', 'Printed inventory sheet', 'Stocks inventory', '')
  window.print()
}

watch([category, search, statusFilter], ([cat, q, st]) => {
  router.replace({
    query: {
      ...route.query,
      category: cat !== 'all' ? cat : undefined,
      q: q || undefined,
      status: st !== 'all' ? st : undefined
    }
  })
})

onMounted(loadStocks)
</script>

<style scoped lang="scss">
$green: #0f5a32;
$green-solid: #2e8b57;
$ink: #0f2d1c;
$muted: #5a6b60;
$line: #e6ebe7;

.st-page {
  box-sizing: border-box;
  padding: 22px 50px 40px;
  color: $ink;
  font-family: Inter, system-ui, sans-serif;
}

/* top chips */
.st-top {
  display: flex;
  justify-content: flex-end;
  gap: 10px;
}
.st-chip {
  height: 36px;
  min-height: 36px;
  padding: 0 18px;
  border-radius: 14px;
  background: #fff;
  color: $ink;
  font-family: inherit;
  font-size: 13px;
  font-weight: 700;
}
.st-range {
  display: flex;
  align-items: center;
}

/* header row */
.st-head {
  display: flex;
  align-items: center;
  gap: 20px;
  margin: 6px 0 24px;
}
.st-title-block {
  flex: 0 0 36%;
}
.st-accent {
  width: 50px;
  height: 3px;
  border-radius: 99px;
  background: #7c3aed;
  margin-bottom: 12px;
}
.st-title {
  margin: 0;
  font-family: inherit;
  font-size: 44px;
  line-height: 1.1;
  font-weight: 800;
  color: $green;
}
.st-sub {
  margin: 8px 0 0;
  font-size: 13px;
  font-weight: 600;
  color: $muted;
}
.st-search {
  flex: 1 1 auto;
}
.st-search :deep(.q-field__control) {
  height: 62px;
  padding: 0 26px;
  border-radius: 999px;
  background: #fff;
}
.st-search :deep(input) {
  font-size: 18px;
  color: $ink;
}
.st-search :deep(input::placeholder) {
  color: $muted;
  opacity: 1;
}
.st-add {
  height: 62px;
  padding: 0 28px;
  border-radius: 999px;
  background: $green-solid;
  color: #fff;
  font-family: inherit;
  font-size: 18px;
  font-weight: 700;
}

/* table card */
.st-card {
  background: #fff;
  border-radius: 24px;
  overflow: hidden;
}
.st-table {
  width: 100%;
  border-collapse: collapse;
  table-layout: fixed;
  th {
    height: 52px;
    padding: 0 0 0 0;
    text-align: left;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 1.5px;
    text-transform: uppercase;
    color: $muted;
  }
  td {
    height: 59px;
    padding: 0;
    border-top: 1px solid $line;
    font-size: 14px;
    font-weight: 600;
  }
  th:first-child,
  td:first-child {
    padding-left: 28px;
  }
}
.st-col-item {
  width: 32%;
}
.st-col-cat {
  width: 21%;
}
.st-col-qty {
  width: 30%;
}
.st-th-btn {
  margin-left: 6px;
  width: 18px;
  height: 18px;
  min-height: 0;
  border: 1.5px solid #8a9a90;
  color: $muted;
}
.st-row {
  cursor: pointer;
  &:hover td {
    background: #f4f8f5;
  }
  &.is-alert td {
    background: #fde4e4;
  }
  &.is-alert:hover td {
    background: #fbd6d6;
  }
}
.st-item {
  font-weight: 700;
}
.st-dot {
  display: inline-block;
  width: 9px;
  height: 9px;
  margin-right: 10px;
  border-radius: 50%;
}
.st-qty {
  font-size: 17px;
  font-weight: 800;
  &.is-warn {
    color: #d9730d;
  }
  &.is-ok {
    color: $green;
  }
}
.st-cap {
  margin-left: 1px;
  font-size: 15px;
  font-weight: 500;
  color: $muted;
}
.st-unit {
  margin-left: 8px;
}
.st-status {
  display: inline-block;
  padding: 5px 14px;
  border-radius: 99px;
  font-size: 11px;
  font-weight: 700;
  &.is-good {
    background: #cfe6d6;
    color: #1b6b3a;
  }
  &.is-low {
    background: #fdeec3;
    color: #8a5a00;
  }
  &.is-expiring {
    background: #f9d99b;
    color: #8a4b00;
  }
  &.is-expired {
    background: #f6c9c9;
    color: #a02020;
  }
  &.is-disposed {
    background: #e4e7e5;
    color: #55655c;
  }
}
.st-empty {
  padding: 32px 0;
  text-align: center;
  color: $muted;
}

/* item dialog */
.sd-card {
  border-radius: 22px;
  overflow: hidden;
  font-family: Inter, system-ui, sans-serif;
  color: $ink;
}
.sd-head {
  display: flex;
  align-items: center;
  gap: 16px;
  height: 86px;
  padding: 0 28px;
  background: #11612f;
  color: #fff;
}
.sd-icon {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 46px;
  height: 46px;
  border: 1px solid rgba(255, 255, 255, 0.35);
  border-radius: 12px;
  background: rgba(255, 255, 255, 0.12);
}
.sd-titles {
  flex: 1;
}
.sd-title {
  font-size: 22px;
  font-weight: 800;
}
.sd-subtitle {
  margin-top: 2px;
  font-size: 13px;
  font-weight: 600;
  opacity: 0.9;
}
.sd-close {
  border: 1px solid rgba(255, 255, 255, 0.5);
  color: #fff;
}
.sd-body {
  padding: 20px 28px 8px;
}
.sd-banner {
  display: flex;
  align-items: center;
  gap: 14px;
  padding: 14px 20px;
  border: 1px solid #f3c9c9;
  border-left: 4px solid #c62828;
  border-radius: 12px;
  background: #fdecec;
  &.is-low {
    border-color: #f1dfa6;
    border-left-color: #e0a100;
    background: #fff8e1;
  }
  &.is-good {
    border-color: #c9e3d0;
    border-left-color: #11703f;
    background: #eef7f0;
  }
  &.is-disposed {
    border-color: #dde2df;
    border-left-color: #8a9a90;
    background: #f3f5f4;
  }
}
.sd-banner-icon {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 28px;
  height: 28px;
  border: 2px solid currentColor;
  border-radius: 50%;
  font-weight: 800;
  color: #c62828;
}
.sd-banner.is-low .sd-banner-icon {
  color: #a16c00;
}
.sd-banner.is-good .sd-banner-icon {
  color: #11703f;
}
.sd-banner.is-disposed .sd-banner-icon {
  color: #55655c;
}
.sd-banner-text {
  flex: 1;
}
.sd-banner-title {
  font-size: 15px;
  font-weight: 800;
  color: #a02020;
}
.sd-banner.is-low .sd-banner-title {
  color: #8a5a00;
}
.sd-banner.is-good .sd-banner-title {
  color: #11703f;
}
.sd-banner.is-disposed .sd-banner-title {
  color: #55655c;
}
.sd-banner-sub {
  margin-top: 2px;
  font-size: 12px;
  color: $muted;
}
.sd-banner-stat {
  display: flex;
  flex-direction: column;
  padding-left: 20px;
  border-left: 1px solid rgba(0, 0, 0, 0.1);
}
.sd-stat-label {
  font-size: 10px;
  font-weight: 700;
  letter-spacing: 1px;
  text-transform: uppercase;
  color: $muted;
}
.sd-stat-value {
  margin-top: 2px;
  font-size: 20px;
  font-weight: 800;
  &--lg {
    font-size: 22px;
  }
}
.sd-banner.is-expiring .sd-stat-value--lg,
.sd-banner.is-expired .sd-stat-value--lg {
  color: #a02020;
}

.sd-log-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin: 22px 0 12px;
}
.sd-log-title {
  font-size: 18px;
  font-weight: 800;
}
.sd-range {
  margin-left: 12px;
  padding: 4px 12px;
  border-radius: 99px;
  background: #eef1ef;
  font-size: 12px;
  font-weight: 600;
  color: $muted;
}
.sd-search {
  width: 260px;
}
.sd-search :deep(.q-field__control) {
  height: 34px;
  padding: 0 14px;
  border: 1px solid $line;
  border-radius: 99px;
  background: #fff;
  font-size: 12px;
}
.sd-table-wrap {
  max-height: 420px;
  overflow: auto;
  border: 1px solid $line;
  border-radius: 12px;
}
.sd-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 13px;
  th {
    position: sticky;
    top: 0;
    padding: 12px 18px;
    background: #f3f6f4;
    text-align: left;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 1px;
    text-transform: uppercase;
    color: $muted;
  }
  td {
    padding: 11px 18px;
    border-top: 1px solid $line;
  }
  tr.is-flagged td {
    background: #fdecec;
  }
  tr.is-flagged td:first-child {
    box-shadow: inset 4px 0 0 #c62828;
  }
}
.sd-strong {
  font-weight: 700;
}
.sd-batch {
  padding: 3px 10px;
  border: 1px solid $line;
  border-radius: 8px;
  background: #f6f8f7;
  font-size: 11px;
  font-weight: 700;
}
.sd-empty {
  padding: 24px;
  text-align: center;
  color: $muted;
}
.sd-pager {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin: 14px 0 12px;
}
.sd-showing {
  font-size: 12px;
  color: $muted;
}
.sd-pages {
  display: flex;
  gap: 6px;
}
.sd-page-btn {
  min-width: 30px;
  height: 30px;
  border: 1px solid $line;
  border-radius: 8px;
  background: #fff;
  font: inherit;
  font-size: 12px;
  font-weight: 700;
  color: $ink;
  cursor: pointer;
  &.is-active {
    background: $green;
    border-color: $green;
    color: #fff;
  }
  &:disabled {
    opacity: 0.4;
    cursor: default;
  }
}
.sd-foot {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 16px 28px;
  border-top: 1px solid $line;
  background: #f8faf8;
}
.sd-updated {
  font-size: 12px;
  color: $muted;
}
.sd-actions {
  display: flex;
  gap: 10px;
}
.sd-btn {
  height: 38px;
  padding: 0 18px;
  border: 1px solid #b9d1c1;
  border-radius: 8px;
  background: #fff;
  color: $green;
  font-family: inherit;
  font-size: 12px;
  font-weight: 700;
  &--danger {
    border-color: #f0b8b8;
    color: #c62828;
  }
  &--solid {
    background: #11703f;
    border-color: #11703f;
    color: #fff;
  }
}

@media (max-width: 1100px) {
  .st-page {
    padding: 18px 20px 32px;
  }
  .st-head {
    flex-wrap: wrap;
  }
  .st-title-block {
    flex: 1 1 100%;
  }
}
</style>