<template>
  <q-page class="vrms-page stocks-page">
    <div class="vrms-page-header">
      <div>
        <div class="vrms-title-bar"></div>
        <h1 class="vrms-h1">Stocks</h1>
        <p class="vrms-sub">All Stocks of the City Veterinary</p>
      </div>
      <div class="row items-center q-gutter-sm">
        <q-chip icon="date_range" color="white" text-color="grey-8" class="date-chip">
          All dates
        </q-chip>
        <q-btn unelevated color="primary" no-caps rounded icon="add" label="Add" @click="openAddDialog" />
      </div>
    </div>

    <div class="vrms-card q-pa-md q-mb-md no-print">
      <div class="row q-col-gutter-sm items-center">
        <div class="col-12 col-md-8">
          <q-input
            v-model="filters.q"
            dense
            outlined
            clearable
            placeholder="Search for vaccines, vitamins etc."
          >
            <template #prepend><q-icon name="search" /></template>
          </q-input>
        </div>
      </div>
    </div>

    <div class="vrms-table-wrap">
      <q-table
        flat
        :rows="items"
        :columns="itemColumns"
        row-key="id"
        :loading="loading"
        :pagination="{ rowsPerPage: 0 }"
        hide-pagination
        @row-click="(_, row) => openItem(row)"
      >
        <template #header-cell-status_label="props">
          <q-th :props="props">
            <div class="row items-center no-wrap q-gutter-xs">
              <span>Status</span>
              <q-btn-dropdown
                flat
                dense
                round
                size="sm"
                dropdown-icon="filter_list"
                aria-label="Filter stocks by status"
              >
                <q-list dense>
                  <q-item
                    v-for="option in statusOptions"
                    :key="option.value"
                    clickable
                    v-close-popup
                    :active="filters.status === option.value"
                    @click="filters.status = option.value"
                  >
                    <q-item-section>{{ option.label }}</q-item-section>
                  </q-item>
                </q-list>
              </q-btn-dropdown>
            </div>
          </q-th>
        </template>
        <template #body="props">
          <q-tr
            :props="props"
            class="stock-row cursor-pointer"
            :class="{ 'stock-row--alert': props.row.is_expiring || props.row.is_low }"
            @click="openItem(props.row)"
          >
            <q-td key="name" :props="props">
              <span class="text-weight-bold">{{ props.row.name }}</span>
            </q-td>
            <q-td key="program" :props="props">
              <span class="row items-center no-wrap q-gutter-sm">
                <span class="program-dot" :class="programColor(props.row.program)"></span>
                <span>{{ programLabel(props.row.program) }}</span>
              </span>
            </q-td>
            <q-td key="remaining" :props="props">
              <span class="text-weight-bold text-no-wrap">
                {{ props.row.remaining_units }} {{ props.row.unit }}
              </span>
            </q-td>
            <q-td key="status_label" :props="props">
              <span class="vrms-pill" :class="statusClass(props.row)">
                {{ props.row.status_label }}
              </span>
            </q-td>
          </q-tr>
        </template>
      </q-table>
    </div>

    <q-dialog v-model="addDialog">
      <q-card class="vrms-dialog-card add-stock-dialog">
        <div class="vrms-dialog-head">
          <div class="text-subtitle1 text-weight-bold">Add Stock</div>
          <q-btn flat round dense icon="close" color="white" v-close-popup />
        </div>
        <q-form @submit.prevent="submitBatch">
          <q-card-section class="q-gutter-y-md">
            <q-select
              v-model="batchForm.program"
              outlined
              dense
              emit-value
              map-options
              label="Type *"
              :options="programOptions"
              :rules="[value => !!value || 'Select a type']"
            />
            <q-select
              v-model="batchForm.stock_item"
              outlined
              dense
              use-input
              fill-input
              hide-selected
              new-value-mode="add-unique"
              input-debounce="0"
              label="Item *"
              :options="itemOptions"
              option-label="name"
              @filter="filterStockItems"
              @new-value="addNewItemOption"
              :rules="[value => !!value || 'Select or enter an item']"
            >
              <template #no-option>
                <q-item><q-item-section class="text-grey">Enter a new item name</q-item-section></q-item>
              </template>
            </q-select>
            <div class="row q-col-gutter-sm">
              <div class="col-12 col-sm-6">
                <q-input v-model="batchForm.lot_number" outlined dense label="Lot number *" maxlength="100" />
              </div>
              <div class="col-12 col-sm-6">
                <q-input v-model="batchForm.expiry_date" type="date" outlined dense label="Expiry date" />
              </div>
              <div class="col-12">
                <q-input v-model="batchForm.source" outlined dense label="Source *" maxlength="191" />
              </div>
              <div class="col-6">
                <q-input v-model.number="batchForm.vials" type="number" outlined dense label="Vials *" min="1" />
              </div>
              <div class="col-6">
                <q-input
                  v-model.number="batchForm.doses_per_vial"
                  type="number"
                  outlined
                  dense
                  label="Doses per vial *"
                  min="1"
                />
              </div>
            </div>
          </q-card-section>
          <q-card-actions align="right" class="q-pa-md">
            <q-btn flat no-caps label="Cancel" v-close-popup />
            <q-btn unelevated color="primary" no-caps type="submit" label="Add" :loading="saving" />
          </q-card-actions>
        </q-form>
      </q-card>
    </q-dialog>

    <q-dialog v-model="itemDialog" maximized>
      <q-card v-if="activeItem" id="stock-history-print" class="stock-history-dialog">
        <div class="stock-dialog-head">
          <div>
            <div class="text-h6 text-weight-bold">{{ activeItem.name }}</div>
            <div class="text-caption">{{ programLabel(activeItem.program) }} · Injection log</div>
          </div>
          <q-btn flat round dense icon="close" color="white" class="no-print" v-close-popup />
        </div>

        <q-card-section class="stock-dialog-content">
          <div v-if="historySummary" class="expiring-banner q-mb-lg">
            <div class="row items-center q-col-gutter-md">
              <div class="col-12 col-md">
                <div class="text-weight-bold">Expiring soon: Batch {{ historySummary.lot_number }}</div>
                <div class="text-caption">Use these vials first. They are highlighted in the log below.</div>
              </div>
              <div class="col-6 col-md-auto">
                <div class="text-caption">Vials left</div>
                <div class="text-weight-bold">{{ historySummary.vials_left }} ({{ historySummary.units_left }} units)</div>
              </div>
              <div class="col-6 col-md-auto">
                <div class="text-caption">Expires</div>
                <div class="text-weight-bold">{{ formatDate(historySummary.expiry_date) }}</div>
              </div>
            </div>
          </div>

          <div class="row items-center justify-between q-gutter-sm q-mb-md no-print">
            <div class="text-subtitle1 text-weight-bold">Injection log</div>
            <div class="row items-center q-gutter-sm">
              <q-select
                v-model="selectedBatchId"
                dense
                outlined
                emit-value
                map-options
                label="Active batch"
                :options="activeBatchOptions"
                style="min-width: 220px"
                :disable="!activeBatchOptions.length"
              />
              <q-btn
                outline
                no-caps
                color="primary"
                label="Use stock"
                :disable="!selectedBatch"
                @click="openUseDialog"
              />
            </div>
          </div>

          <q-input
            v-model="historySearch"
            dense
            outlined
            clearable
            class="history-search q-mb-md no-print"
            placeholder="Search pet or owner"
          >
            <template #prepend><q-icon name="search" /></template>
          </q-input>

          <div class="vrms-table-wrap">
            <q-table
              flat
              :rows="historyRows"
              :columns="historyColumns"
              row-key="id"
              :loading="historyLoading"
              :pagination="{ rowsPerPage: 0 }"
              hide-pagination
              no-data-label="No injections recorded"
            >
              <template #body="props">
                <q-tr :props="props" :class="{ 'history-row--expiring': props.row.is_expiring_batch }">
                  <q-td key="date" :props="props">{{ formatDate(props.row.given_at) }}</q-td>
                  <q-td key="time" :props="props">{{ formatTime(props.row.given_at) }}</q-td>
                  <q-td key="pet_name" :props="props">
                    <div class="text-weight-medium">{{ props.row.pet_name || '—' }}</div>
                    <div class="text-caption text-grey-7">{{ props.row.species || '—' }}</div>
                  </q-td>
                  <q-td key="owner_name" :props="props">{{ props.row.owner_name || '—' }}</q-td>
                  <q-td key="dose" :props="props">{{ props.row.dose }}</q-td>
                  <q-td key="batch_lot_number" :props="props">{{ props.row.batch_lot_number || '—' }}</q-td>
                  <q-td key="given_by" :props="props">{{ props.row.given_by || '—' }}</q-td>
                </q-tr>
              </template>
            </q-table>
          </div>

          <div class="row items-center justify-between q-mt-md no-print">
            <div class="text-caption text-grey-7">
              Showing {{ historyMeta.to ? historyMeta.to - historyMeta.from + 1 : 0 }} of {{ historyMeta.total }} entries
            </div>
            <div class="row items-center q-gutter-xs">
              <span class="text-caption text-grey-7">Page {{ historyMeta.current_page }} of {{ historyMeta.last_page }}</span>
              <q-btn
                flat
                dense
                no-caps
                color="primary"
                label="Previous"
                :disable="historyMeta.current_page <= 1"
                @click="loadHistory(historyMeta.current_page - 1)"
              />
              <q-btn
                flat
                dense
                no-caps
                color="primary"
                label="Next page"
                :disable="historyMeta.current_page >= historyMeta.last_page"
                @click="loadHistory(historyMeta.current_page + 1)"
              />
            </div>
          </div>
        </q-card-section>

        <q-card-actions class="stock-dialog-footer no-print">
          <div class="text-caption text-grey-7">Last updated {{ formatDateTime(activeItem.updated_at) }}</div>
          <q-space />
          <q-btn
            outline
            no-caps
            color="negative"
            label="Discard"
            :disable="!selectedBatch"
            @click="openDisposeDialog"
          />
          <q-btn
            v-if="auth.can('st', 'adj')"
            unelevated
            no-caps
            color="negative"
            label="Delete item"
            @click="openDeleteDialog"
          />
          <q-btn flat no-caps label="Close" v-close-popup />
          <q-btn outline no-caps color="grey-8" icon="print" label="Print log" @click="printLog" />
          <q-btn-dropdown unelevated color="primary" no-caps label="Export">
            <q-list>
              <q-item v-for="option in exportOptions" :key="option.format" clickable v-close-popup @click="exportHistory(option.format)">
                <q-item-section>{{ option.label }}</q-item-section>
              </q-item>
            </q-list>
          </q-btn-dropdown>
        </q-card-actions>
      </q-card>
    </q-dialog>

    <q-dialog v-model="useDialog">
      <q-card class="vrms-dialog-card action-dialog">
        <div class="vrms-dialog-head">
          <div class="text-subtitle1 text-weight-bold">Use stock</div>
          <q-btn flat round dense icon="close" color="white" v-close-popup />
        </div>
        <q-form @submit.prevent="submitUse">
          <q-card-section class="q-gutter-y-md">
            <div class="text-caption text-grey-7">
              Batch {{ selectedBatch?.lot_number }} · {{ selectedBatch?.remaining_units }} {{ activeItem?.unit }} left
            </div>
            <q-select
              v-model="useForm.animal"
              outlined
              dense
              use-input
              hide-selected
              fill-input
              input-debounce="0"
              label="Animal *"
              :options="animalOptions"
              option-label="label"
              @filter="filterAnimals"
              :rules="[value => !!value || 'Select an animal']"
            >
              <template #no-option><q-item><q-item-section class="text-grey">Search by pet or owner name</q-item-section></q-item></template>
            </q-select>
            <div class="row q-col-gutter-sm">
              <div class="col-7">
                <q-input v-model.number="useForm.amount" type="number" step="0.01" min="0.01" outlined dense label="Dose amount *" />
              </div>
              <div class="col-5">
                <q-input v-model="useForm.unit" outlined dense label="Unit *" maxlength="30" />
              </div>
            </div>
            <div class="text-caption text-grey-7">One injection uses one stock dose.</div>
          </q-card-section>
          <q-card-actions align="right" class="q-pa-md">
            <q-btn flat no-caps label="Cancel" v-close-popup />
            <q-btn unelevated color="primary" no-caps type="submit" label="Save" :loading="saving" />
          </q-card-actions>
        </q-form>
      </q-card>
    </q-dialog>

    <q-dialog v-model="disposeDialog">
      <q-card class="vrms-dialog-card action-dialog">
        <div class="vrms-dialog-head">
          <div class="text-subtitle1 text-weight-bold">Dispose batch</div>
          <q-btn flat round dense icon="close" color="white" v-close-popup />
        </div>
        <q-form @submit.prevent="submitDispose">
          <q-card-section class="q-gutter-y-md">
            <div class="text-h6 text-weight-bold">Dispose {{ selectedBatch?.remaining_units ?? 0 }} units?</div>
            <div class="text-caption text-grey-7">Batch {{ selectedBatch?.lot_number || '—' }}</div>
            <div class="text-body2">
              This removes the batch from available stock and records it in the audit log. It can't be undone.
            </div>
            <q-select
              v-model="disposeReason"
              outlined
              dense
              emit-value
              map-options
              label="Reason *"
              :options="disposeReasons"
              :rules="[value => !!value || 'Select a reason']"
            />
          </q-card-section>
          <q-card-actions align="right" class="q-pa-md">
            <q-btn flat no-caps label="Cancel" v-close-popup />
            <q-btn unelevated color="negative" no-caps type="submit" label="Dispose batch" :loading="saving" />
          </q-card-actions>
        </q-form>
      </q-card>
    </q-dialog>

    <q-dialog v-model="deleteDialog">
      <q-card class="vrms-dialog-card action-dialog">
        <div class="vrms-dialog-head delete-dialog-head">
          <div class="text-subtitle1 text-weight-bold">Delete item</div>
          <q-btn flat round dense icon="close" color="white" v-close-popup />
        </div>
        <q-card-section class="q-gutter-y-md">
          <div class="text-h6 text-weight-bold">Delete {{ activeItem?.name }}?</div>
          <div class="text-body2">
            This removes the item and all of its batches from stock. It can't be undone.
          </div>
          <q-input
            v-model="deleteConfirmName"
            outlined
            dense
            label="Type the item name to confirm"
          />
        </q-card-section>
        <q-card-actions align="right" class="q-pa-md">
          <q-btn flat no-caps label="Cancel" v-close-popup />
          <q-btn
            unelevated
            color="negative"
            no-caps
            label="Delete item"
            :disable="!deleteNameMatches"
            :loading="deleteSaving"
            @click="submitDeleteItem"
          />
        </q-card-actions>
      </q-card>
    </q-dialog>

  </q-page>
</template>

<script setup>
import { computed, onMounted, onUnmounted, reactive, ref, watch } from 'vue'
import { formatDate } from '@/assets/tagumBarangays'
import { stocksApi } from '@/services/vrmsService'
import { useAuthStore } from '@/stores/auth'
import { useUiStore } from '@/stores/ui'

const auth = useAuthStore()
const ui = useUiStore()
const loading = ref(false)
const historyLoading = ref(false)
const saving = ref(false)
const items = ref([])
const addDialog = ref(false)
const itemDialog = ref(false)
const useDialog = ref(false)
const disposeDialog = ref(false)
const deleteDialog = ref(false)
const deleteSaving = ref(false)
const deleteConfirmName = ref('')
const activeItem = ref(null)
const selectedBatchId = ref(null)
const historyRows = ref([])
const historySummary = ref(null)
const historySearch = ref('')
const historyMeta = reactive({ current_page: 1, last_page: 1, from: null, to: null, total: 0 })
const stockCatalog = ref([])
const itemOptions = ref([])
const animalOptions = ref([])
const filters = reactive({ q: '', status: 'all' })
const batchForm = reactive({
  program: 'v',
  stock_item: null,
  lot_number: '',
  source: 'LGU Purchase',
  expiry_date: '',
  vials: 1,
  doses_per_vial: 10,
})
const useForm = reactive({ animal: null, amount: 1, unit: 'mL' })
const disposeReason = ref('')

const statusOptions = [
  { label: 'All statuses', value: 'all' },
  { label: 'Low Stock', value: 'low' },
  { label: 'About to Expire', value: 'expiring' },
  { label: 'Good', value: 'good' },
]
const programOptions = [
  { label: 'Vaccination', value: 'v' },
  { label: 'Livestock', value: 'l' },
  { label: 'Castration', value: 'c' },
  { label: 'Others', value: 'all' },
]
const disposeReasons = ['Expired', 'Damaged', 'Contaminated', 'Other']
const exportOptions = [
  { label: 'Excel (.xlsx)', format: 'xlsx' },
  { label: 'PDF', format: 'pdf' },
  { label: 'CSV', format: 'csv' },
]
const itemColumns = [
  { name: 'name', label: 'Item', field: 'name', align: 'left', sortable: true },
  { name: 'program', label: 'Category', field: 'program', align: 'left' },
  { name: 'remaining', label: 'In Stock', field: 'remaining_units', align: 'left' },
  { name: 'status_label', label: 'Status', field: 'status_label', align: 'left' },
]
const historyColumns = [
  { name: 'date', label: 'Date', field: 'given_at', align: 'left' },
  { name: 'time', label: 'Time in', field: 'given_at', align: 'left' },
  { name: 'pet_name', label: 'Pet', field: 'pet_name', align: 'left' },
  { name: 'owner_name', label: 'Owner', field: 'owner_name', align: 'left' },
  { name: 'dose', label: 'Dose', field: 'dose', align: 'left' },
  { name: 'batch_lot_number', label: 'Batch', field: 'batch_lot_number', align: 'left' },
  { name: 'given_by', label: 'Given by', field: 'given_by', align: 'left' },
]
let itemSearchTimer
let historySearchTimer
let animalSearchTimer

const activeBatchOptions = computed(() => (activeItem.value?.batches || []).map(batch => ({
  label: `${batch.lot_number} · ${batch.remaining_units} ${activeItem.value.unit} left`,
  value: batch.id,
})))
const selectedBatch = computed(() => activeItem.value?.batches?.find(batch => batch.id === selectedBatchId.value) || null)
const deleteNameMatches = computed(() => deleteConfirmName.value === activeItem.value?.name)

watch(() => filters.q, () => {
  clearTimeout(itemSearchTimer)
  itemSearchTimer = setTimeout(loadItems, 250)
})
watch(() => filters.status, loadItems)
watch(historySearch, () => {
  clearTimeout(historySearchTimer)
  historySearchTimer = setTimeout(() => loadHistory(1), 300)
})
watch(() => batchForm.stock_item, (item) => {
  if (item?.program) batchForm.program = normalizeProgram(item.program)
})

function normalizeProgram(value) {
  const normalized = String(value || '').toLowerCase()
  return ({ vaccination: 'v', livestock: 'l', castration: 'c', others: 'all' })[normalized] || normalized || 'v'
}

function programLabel(value) {
  const normalized = normalizeProgram(value)
  return programOptions.find(option => option.value === normalized)?.label || value || 'Others'
}

function programColor(value) {
  const normalized = normalizeProgram(value)
  return `program-dot--${normalized === 'all' ? 'other' : normalized}`
}

function statusClass(row) {
  return row.is_expiring ? 'vrms-pill--warning' : row.is_low ? 'vrms-pill--danger' : 'vrms-pill--success'
}

function formatTime(value) {
  if (!value) return '—'
  return new Date(value).toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' })
}

function formatDateTime(value) {
  return value ? `${formatDate(value)} at ${formatTime(value)}` : '—'
}

async function loadItems() {
  loading.value = true
  try {
    const response = await stocksApi.list({ q: filters.q || '', status: filters.status })
    items.value = response.data || []
    if (activeItem.value) {
      activeItem.value = items.value.find(item => item.id === activeItem.value.id) || activeItem.value
    }
  } catch (error) {
    ui.toast(error?.response?.data?.message || 'Unable to load stocks.', 'negative')
  } finally {
    loading.value = false
  }
}

async function openItem(item) {
  activeItem.value = item
  selectedBatchId.value = null
  historySearch.value = ''
  itemDialog.value = true
  await loadHistory(1)
  selectDefaultBatch()
}

function selectDefaultBatch() {
  const batches = activeItem.value?.batches || []
  const expiringId = historySummary.value?.batch_id
  const expiringBatch = batches.find(batch => String(batch.id) === String(expiringId))
  const soonestBatch = [...batches]
    .filter(batch => batch.expiry_date)
    .sort((left, right) => String(left.expiry_date).localeCompare(String(right.expiry_date)))[0]
  selectedBatchId.value = expiringBatch?.id || soonestBatch?.id || batches[0]?.id || null
}

async function loadHistory(page = 1) {
  if (!activeItem.value) return
  historyLoading.value = true
  try {
    const response = await stocksApi.history(activeItem.value.id, {
      page,
      search: historySearch.value || '',
    })
    historyRows.value = response.data || []
    historySummary.value = response.summary
    Object.assign(historyMeta, response.meta || {})
  } catch (error) {
    ui.toast(error?.response?.data?.message || 'Unable to load the injection log.', 'negative')
  } finally {
    historyLoading.value = false
  }
}

async function openAddDialog() {
  try {
    const response = await stocksApi.list({ status: 'all' })
    stockCatalog.value = response.data || []
    itemOptions.value = stockCatalog.value
  } catch (error) {
    ui.toast(error?.response?.data?.message || 'Unable to load existing stock items.', 'negative')
  }
  Object.assign(batchForm, {
    program: 'v',
    stock_item: null,
    lot_number: '',
    source: 'LGU Purchase',
    expiry_date: '',
    vials: 1,
    doses_per_vial: 10,
  })
  addDialog.value = true
}

function filterStockItems(value, update) {
  update(() => {
    const search = value.toLowerCase()
    itemOptions.value = stockCatalog.value.filter(item => item.name.toLowerCase().includes(search))
  })
}

function addNewItemOption(value, done) {
  const name = value.trim()
  if (name) done({ id: null, name, program: batchForm.program }, 'add-unique')
}

async function submitBatch() {
  const selected = batchForm.stock_item
  if (!selected || !batchForm.lot_number.trim() || !batchForm.source.trim()) {
    ui.toast('Type, item, lot number, and source are required.', 'warning')
    return
  }
  saving.value = true
  try {
    const payload = {
      lot_number: batchForm.lot_number.trim(),
      source: batchForm.source.trim(),
      expiry_date: batchForm.expiry_date || null,
      vials: Number(batchForm.vials),
      doses_per_vial: Number(batchForm.doses_per_vial),
    }
    if (selected.id) {
      payload.stock_item_id = selected.id
    } else {
      payload.item_name = selected.name
      payload.category = 'vaccine'
      payload.program = batchForm.program
      payload.unit = 'doses'
    }
    await stocksApi.addBatch(payload)
    addDialog.value = false
    ui.toast('Stock batch added.')
    await loadItems()
  } catch (error) {
    ui.toast(error?.response?.data?.message || 'Could not add stock batch.', 'negative')
  } finally {
    saving.value = false
  }
}

function openUseDialog() {
  Object.assign(useForm, { animal: null, amount: 1, unit: 'mL' })
  animalOptions.value = []
  useDialog.value = true
}

function filterAnimals(value, update) {
  clearTimeout(animalSearchTimer)
  const search = value.trim()
  if (!search) {
    update(() => { animalOptions.value = [] })
    return
  }
  animalSearchTimer = setTimeout(async () => {
    try {
      const response = await stocksApi.searchAnimals({ q: search })
      update(() => {
        animalOptions.value = (response.data || []).map(animal => ({
          ...animal,
          label: `${animal.name} (${animal.species || 'Unknown'}) - ${animal.owner_name || 'Unknown owner'}`,
        }))
      })
    } catch (error) {
      update(() => { animalOptions.value = [] })
      ui.toast(error?.response?.data?.message || 'Unable to search animals.', 'negative')
    }
  }, 250)
}

async function submitUse() {
  if (!selectedBatch.value || !useForm.animal || Number(useForm.amount) <= 0 || !useForm.unit.trim()) {
    ui.toast('Select an animal and enter a valid dose.', 'warning')
    return
  }
  const itemName = activeItem.value?.name
  saving.value = true
  try {
    const response = await stocksApi.useBatch(selectedBatch.value.id, {
      animal_id: useForm.animal.id,
      amount: Number(useForm.amount),
      unit: useForm.unit.trim(),
    })
    useDialog.value = false
    if (response.item_removed) {
      itemDialog.value = false
      activeItem.value = null
      selectedBatchId.value = null
      await loadItems()
      ui.toast(`${response.item_name || itemName} is out of stock and was removed.`)
      return
    }

    ui.toast('Injection recorded.')
    await Promise.all([loadItems(), loadHistory(historyMeta.current_page)])
  } catch (error) {
    ui.toast(error?.response?.data?.message || 'Could not record the injection.', 'negative')
  } finally {
    saving.value = false
  }
}

function openDisposeDialog() {
  disposeReason.value = ''
  disposeDialog.value = true
}

function openDeleteDialog() {
  deleteConfirmName.value = ''
  deleteDialog.value = true
}

async function submitDeleteItem() {
  const item = activeItem.value
  if (!item || !deleteNameMatches.value || !auth.can('st', 'adj')) return

  deleteSaving.value = true
  try {
    const response = await stocksApi.deleteItem(item.id)
    deleteDialog.value = false
    itemDialog.value = false
    activeItem.value = null
    await loadItems()
    ui.toast(`${response.item_name || item.name} deleted.`)
  } catch (error) {
    ui.toast(error?.response?.data?.message || 'Could not delete stock item.', 'negative')
  } finally {
    deleteSaving.value = false
  }
}

async function submitDispose() {
  const batchId = selectedBatch.value?.id
  const itemId = activeItem.value?.id
  const itemName = activeItem.value?.name
  if (!batchId || !itemId || !disposeReason.value) {
    ui.toast('Select a disposal reason.', 'warning')
    return
  }
  saving.value = true
  try {
    const response = await stocksApi.disposeBatch(batchId, { reason: disposeReason.value })
    disposeDialog.value = false
    if (response.item_removed) {
      itemDialog.value = false
      activeItem.value = null
      selectedBatchId.value = null
      await loadItems()
      ui.toast(`${response.item_name || itemName} is out of stock and was removed.`)
      return
    }

    ui.toast('Batch disposed.')
    await loadItems()
    try {
      const response = await stocksApi.list({ q: activeItem.value.name, status: 'all' })
      activeItem.value = response.data?.find(item => item.id === itemId) || activeItem.value
      await loadHistory(1)
      selectDefaultBatch()
    } catch (error) {
      ui.toast(error?.response?.data?.message || 'Batch disposed, but the popup could not be refreshed.', 'negative')
    }
  } catch (error) {
    ui.toast(error?.response?.data?.message || 'Could not dispose batch.', 'negative')
  } finally {
    saving.value = false
  }
}

async function exportHistory(format) {
  try {
    const blob = await stocksApi.exportHistory(activeItem.value.id, {
      format,
      search: historySearch.value || '',
    })
    const url = URL.createObjectURL(blob)
    const link = document.createElement('a')
    link.href = url
    link.download = `${activeItem.value.name.toLowerCase().replace(/[^a-z0-9]+/g, '-')}-injection-log.${format}`
    link.click()
    URL.revokeObjectURL(url)
    ui.toast('Injection log exported.')
  } catch (error) {
    let message = error?.response?.data?.message
    if (!message && error?.response?.data instanceof Blob) {
      try {
        message = JSON.parse(await error.response.data.text()).message
      } catch {
        message = ''
      }
    }
    ui.toast(message || 'Unable to export the injection log.', 'negative')
  }
}

function printLog() {
  window.print()
}

onMounted(loadItems)
onUnmounted(() => {
  clearTimeout(itemSearchTimer)
  clearTimeout(historySearchTimer)
  clearTimeout(animalSearchTimer)
})
</script>

<style scoped>
.date-chip {
  border: 1px solid #e3e8e5;
}

.stock-row--alert {
  background: #fff3f1;
}

.program-dot {
  display: inline-block;
  width: 9px;
  height: 9px;
  border-radius: 50%;
}

.program-dot--v {
  background: #4a9b70;
}

.program-dot--l {
  background: #e2a543;
}

.program-dot--c {
  background: #7386d8;
}

.program-dot--other {
  background: #9a7ac7;
}

.stock-history-dialog {
  display: flex;
  flex-direction: column;
  width: 100%;
  min-height: 100%;
  background: #fff;
}

.stock-dialog-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 18px 24px;
  color: #fff;
  background: #28865c;
}

.stock-dialog-head .text-caption {
  opacity: 0.88;
}

.delete-dialog-head {
  background: #b3261e;
}

.stock-dialog-content {
  flex: 1;
  padding: 24px;
}

.stock-dialog-footer {
  gap: 8px;
  padding: 14px 24px;
  border-top: 1px solid #e7ece9;
}

.expiring-banner {
  padding: 14px 16px;
  color: #8e2929;
  background: #fff0ef;
  border: 1px solid #f4c9c6;
  border-radius: 8px;
}

.history-row--expiring {
  background: #fff3f1;
}

.history-search {
  max-width: 420px;
}

.add-stock-dialog,
.action-dialog {
  width: min(560px, 95vw);
  max-width: 95vw;
}

@media print {
  :global(body * ) {
    visibility: hidden !important;
  }

  :global(#stock-history-print),
  :global(#stock-history-print *) {
    visibility: visible !important;
  }

  :global(#stock-history-print) {
    position: absolute;
    inset: 0;
    width: 100%;
    min-height: 0;
    box-shadow: none !important;
  }

  .stock-dialog-head {
    color: #111;
    background: #fff;
  }

  .stock-dialog-content {
    padding: 8px;
  }
}
</style>
