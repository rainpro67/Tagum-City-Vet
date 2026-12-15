<template>
  <q-page class="vrms-page">
    <div class="vrms-page-header">
      <div>
        <div class="vrms-title-bar"></div>
        <h1 class="vrms-h1">Stocks</h1>
        <p class="vrms-sub">Track vaccines, medicines, batch expiry dates, and injection logs.</p>
      </div>

      <div class="row items-center q-gutter-sm no-print">
        <q-btn outline color="grey-8" no-caps rounded icon="download" label="Export CSV" @click="exportCsv" />
        <q-btn outline color="grey-8" no-caps rounded icon="print" label="Print" @click="printPage" />
        <q-btn unelevated color="primary" no-caps rounded icon="add" label="Add Stock" @click="addDialog = true" />
      </div>
    </div>

    <!-- Search & Status Filter -->
    <div class="vrms-card q-pa-md q-mb-md no-print">
      <div class="row q-col-gutter-sm items-center">
        <div class="col-12 col-md-6">
          <q-input v-model="filters.q" dense outlined clearable placeholder="Search for vaccines, vitamins etc." @update:model-value="load">
            <template #prepend><q-icon name="search" /></template>
          </q-input>
        </div>
        <div class="col-12 col-md-6 row justify-end">
          <q-btn-toggle
            v-model="filters.status"
            dense
            unelevated
            no-caps
            toggle-color="primary"
            color="grey-2"
            text-color="grey-8"
            :options="[
              { label: 'All', value: 'all' },
              { label: 'Expiring soon', value: 'expiring' },
              { label: 'Low stock', value: 'low' },
              { label: 'Good', value: 'good' },
            ]"
            @update:model-value="load"
          />
        </div>
      </div>
    </div>

    <q-tabs v-model="tab" dense align="left" active-color="primary" indicator-color="primary" class="q-mb-md no-print">
      <q-tab name="inventory" no-caps label="Inventory & Batches" />
      <q-tab name="logs" no-caps label="Injection & Stock Log" />
    </q-tabs>

    <q-tab-panels v-model="tab" animated class="bg-transparent">
      <q-tab-panel name="inventory" class="q-pa-none">
        <div class="vrms-table-wrap">
          <q-table flat :rows="items" :columns="itemColumns" row-key="id" :loading="loading" :pagination="{ rowsPerPage: 10 }">
            <template #body-cell-remaining="{ row }">
              <q-td style="min-width: 170px">
                <div class="row items-center q-gutter-sm">
                  <div class="col">
                    <q-linear-progress
                      :value="Math.min(1, row.remaining_units / Math.max(1, row.total_units))"
                      :color="row.is_low ? 'warning' : 'primary'"
                      rounded
                      size="7px"
                    />
                  </div>
                  <span class="text-caption text-weight-bold">{{ row.remaining_units }} {{ row.unit }}</span>
                </div>
              </q-td>
            </template>
            <template #body-cell-status_label="{ row }">
              <q-td>
                <span
                  class="vrms-pill"
                  :class="row.is_expiring ? 'vrms-pill--warning' : row.is_low ? 'vrms-pill--danger' : 'vrms-pill--success'"
                >
                  {{ row.status_label }}
                </span>
              </q-td>
            </template>
            <template #body-cell-actions="{ row }">
              <q-td class="text-right">
                <q-btn flat dense no-caps size="sm" color="primary" label="Batches & Adjust" @click="openBatches(row)" />
              </q-td>
            </template>
          </q-table>
        </div>
      </q-tab-panel>

      <q-tab-panel name="logs" class="q-pa-none">
        <div class="vrms-table-wrap">
          <q-table flat :rows="logs" :columns="logColumns" row-key="id" :pagination="{ rowsPerPage: 12 }" />
        </div>
      </q-tab-panel>
    </q-tab-panels>

    <!-- Add Stock Batch Dialog -->
    <q-dialog v-model="addDialog">
      <q-card class="vrms-dialog-card">
        <div class="vrms-dialog-head">
          <div class="text-subtitle1 text-weight-bold">Add Stock Batch</div>
          <q-btn flat round dense icon="close" color="white" v-close-popup />
        </div>
        <q-form @submit.prevent="submitBatch">
          <q-card-section class="q-gutter-y-sm">
            <q-input v-model="batchForm.item_name" outlined dense label="Item name *" placeholder="e.g. Anti-rabies vaccine" />
            <div class="row q-col-gutter-sm">
              <div class="col-6">
                <q-select v-model="batchForm.category" outlined dense label="Category" :options="['vaccine', 'medicine', 'vitamin', 'supply']" />
              </div>
              <div class="col-6">
                <q-input v-model="batchForm.unit" outlined dense label="Unit" placeholder="doses" />
              </div>
              <div class="col-6">
                <q-input v-model="batchForm.lot_number" outlined dense label="Lot number *" placeholder="RB-2026-0801" />
              </div>
              <div class="col-6">
                <q-input v-model="batchForm.expiry_date" type="date" outlined dense label="Expiry date" />
              </div>
              <div class="col-12">
                <q-input v-model="batchForm.source" outlined dense label="Source *" placeholder="LGU Purchase" />
              </div>
              <div class="col-6">
                <q-input v-model.number="batchForm.vials" type="number" outlined dense label="Vials / Boxes *" />
              </div>
              <div class="col-6">
                <q-input v-model.number="batchForm.doses_per_vial" type="number" outlined dense label="Doses per vial *" />
              </div>
            </div>
          </q-card-section>
          <q-card-actions align="right" class="q-pa-md">
            <q-btn flat no-caps label="Cancel" v-close-popup />
            <q-btn unelevated color="primary" no-caps type="submit" label="Add Stock" :loading="saving" />
          </q-card-actions>
        </q-form>
      </q-card>
    </q-dialog>

    <!-- Batches & Adjust Dialog -->
    <q-dialog v-model="batchesDialog">
      <q-card v-if="activeItem" class="vrms-dialog-card" style="width: min(760px, 95vw)">
        <div class="vrms-dialog-head">
          <div>
            <div class="text-subtitle1 text-weight-bold">{{ activeItem.name }}</div>
            <div class="text-caption" style="opacity: 0.85">{{ activeItem.remaining_units }} {{ activeItem.unit }} remaining</div>
          </div>
          <q-btn flat round dense icon="close" color="white" v-close-popup />
        </div>
        <q-card-section>
          <q-markup-table flat bordered dense separator="horizontal">
            <thead>
              <tr>
                <th class="text-left">Lot No.</th>
                <th class="text-left">Source</th>
                <th class="text-left">Expiry</th>
                <th class="text-left">Remaining</th>
                <th class="text-left">Status</th>
                <th class="text-right">Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="b in activeItem.batches" :key="b.id">
                <td class="text-weight-bold">{{ b.lot_number }}</td>
                <td>{{ b.source }}</td>
                <td>{{ formatDate(b.expiry_date) }}</td>
                <td>{{ b.remaining_units }} / {{ b.total_units }}</td>
                <td>
                  <span class="vrms-pill" :class="b.status === 'active' ? 'vrms-pill--success' : 'vrms-pill--neutral'">{{ b.status }}</span>
                </td>
                <td class="text-right q-gutter-xs">
                  <q-btn v-if="b.status === 'active'" flat dense no-caps size="sm" color="primary" label="Use / Adjust" @click="adjustBatch(b)" />
                  <q-btn v-if="b.status === 'active'" flat dense no-caps size="sm" color="negative" label="Dispose" @click="disposeBatch(b)" />
                </td>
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
import { useQuasar } from 'quasar'
import { downloadCsv, formatDate } from '@/assets/tagumBarangays'
import { stocksApi } from '@/services/vrmsService'
import { useUiStore } from '@/stores/ui'

const $q = useQuasar()
const ui = useUiStore()

const loading = ref(false)
const saving = ref(false)
const tab = ref('inventory')
const items = ref([])
const logs = ref([])
const addDialog = ref(false)
const batchesDialog = ref(false)
const activeItem = ref(null)

const filters = reactive({ q: '', status: 'all' })
const batchForm = reactive({
  item_name: '',
  category: 'vaccine',
  unit: 'doses',
  lot_number: '',
  source: 'LGU Purchase',
  expiry_date: '',
  vials: 5,
  doses_per_vial: 10,
})

const itemColumns = [
  { name: 'name', label: 'Item', field: 'name', align: 'left', sortable: true },
  { name: 'category', label: 'Category', field: 'category', align: 'left' },
  { name: 'remaining', label: 'Stock level', field: 'remaining_units', align: 'left' },
  { name: 'batches', label: 'Batches', field: r => r.batches.filter(b => b.status === 'active').length, align: 'left' },
  { name: 'status_label', label: 'Status', field: 'status_label', align: 'left' },
  { name: 'actions', label: '', field: 'id', align: 'right' },
]

const logColumns = [
  { name: 'logged_at', label: 'Date', field: r => formatDate(r.logged_at), align: 'left' },
  { name: 'item', label: 'Item', field: r => r.stock_item?.name, align: 'left' },
  { name: 'batch', label: 'Batch', field: r => r.batch?.lot_number || '—', align: 'left' },
  { name: 'action', label: 'Action', field: 'action', align: 'left' },
  { name: 'qty', label: 'Change', field: 'quantity_change', align: 'left' },
  { name: 'given_by', label: 'Given by', field: 'given_by', align: 'left' },
  { name: 'reason', label: 'Notes', field: 'reason', align: 'left' },
]

async function load() {
  loading.value = true
  try {
    const res = await stocksApi.list(filters)
    items.value = res.data
    logs.value = res.logs
    if (activeItem.value) {
      activeItem.value = items.value.find(x => x.id === activeItem.value.id) || null
    }
  } finally {
    loading.value = false
  }
}

async function submitBatch() {
  if (!batchForm.item_name.trim() || !batchForm.lot_number.trim()) {
    ui.toast('Item name and lot number are required.', 'warning')
    return
  }
  saving.value = true
  try {
    await stocksApi.addBatch(batchForm)
    addDialog.value = false
    Object.assign(batchForm, { item_name: '', lot_number: '', expiry_date: '', vials: 5, doses_per_vial: 10 })
    ui.toast('Stock batch added.')
    await load()
  } finally {
    saving.value = false
  }
}

function openBatches(item) {
  activeItem.value = item
  batchesDialog.value = true
}

function adjustBatch(batch) {
  $q.dialog({
    title: `Adjust ${batch.lot_number}`,
    message: 'Enter quantity change (negative to deduct, e.g. -5):',
    prompt: { model: '-1', type: 'number' },
    cancel: true,
  }).onOk(async (delta) => {
    const num = Number(delta)
    if (!num) return
    await stocksApi.adjustBatch(batch.id, { delta: num, reason: 'Manual adjustment from Stocks' })
    ui.toast('Stock adjusted.')
    await load()
  })
}

function disposeBatch(batch) {
  $q.dialog({
    title: `Dispose ${batch.lot_number}?`,
    message: 'Describe the reason for disposing this batch:',
    prompt: { model: 'Expired / damaged vial', type: 'text' },
    cancel: true,
  }).onOk(async (reason) => {
    if (!reason?.trim()) return
    await stocksApi.disposeBatch(batch.id, { reason })
    ui.toast('Batch disposed.')
    await load()
  })
}

function printPage() {
  window.print()
}

function exportCsv() {
  downloadCsv(
    'tagum-vet-stocks.csv',
    ['Item', 'Category', 'Remaining', 'Unit', 'Status'],
    items.value.map(i => [i.name, i.category, i.remaining_units, i.unit, i.status_label]),
  )
}

onMounted(load)
</script>
