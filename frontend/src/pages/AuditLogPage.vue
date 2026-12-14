<template>
  <q-page class="vrms-page">
    <div class="vrms-page-header">
      <div>
        <div class="vrms-title-bar"></div>
        <h1 class="vrms-h1">Audit Log</h1>
        <p class="vrms-sub">Track every sign-in, record change, stock adjustment, and user update.</p>
      </div>

      <div class="row items-center q-gutter-sm no-print">
        <q-btn outline color="grey-8" no-caps rounded icon="download" label="Export CSV" @click="exportCsv" />
        <q-btn outline color="grey-8" no-caps rounded icon="print" label="Print" @click="printPage" />
      </div>
    </div>

    <!-- Filters -->
    <div class="vrms-card q-pa-md q-mb-md no-print">
      <div class="row q-col-gutter-sm">
        <div class="col-12 col-md-4">
          <q-input v-model="filters.q" dense outlined clearable placeholder="Search user, action or record" @update:model-value="load">
            <template #prepend><q-icon name="search" /></template>
          </q-input>
        </div>
        <div class="col-6 col-md-2">
          <q-select v-model="filters.area" dense outlined :options="['all', ...areas]" @update:model-value="load" />
        </div>
        <div class="col-6 col-md-2">
          <q-select v-model="filters.actor" dense outlined :options="['all', ...actors]" @update:model-value="load" />
        </div>
        <div class="col-6 col-md-2">
          <q-input v-model="filters.from" type="date" dense outlined label="From" @update:model-value="load" />
        </div>
        <div class="col-6 col-md-2">
          <q-input v-model="filters.to" type="date" dense outlined label="To" @update:model-value="load" />
        </div>
      </div>
    </div>

    <!-- Table -->
    <div class="vrms-table-wrap">
      <q-table flat :rows="rows" :columns="columns" row-key="id" :loading="loading" :pagination="{ rowsPerPage: 15 }" />
    </div>
  </q-page>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue'
import { downloadCsv } from '@/assets/tagumBarangays'
import { auditApi } from '@/services/vrmsService'

const loading = ref(false)
const rows = ref([])
const areas = ref([])
const actors = ref([])

const filters = reactive({ q: '', area: 'all', actor: 'all', from: '', to: '' })

const columns = [
  { name: 'logged_at', label: 'When', field: r => new Date(r.logged_at).toLocaleString(), align: 'left' },
  { name: 'actor', label: 'User', field: r => `${r.actor_name} (${r.actor_role})`, align: 'left' },
  { name: 'action', label: 'Action', field: 'action', align: 'left' },
  { name: 'target', label: 'Record', field: 'target', align: 'left' },
  { name: 'area', label: 'Area', field: 'area', align: 'left' },
  { name: 'details', label: 'Details', field: 'details', align: 'left' },
]

async function load() {
  loading.value = true
  try {
    const res = await auditApi.list(filters)
    rows.value = res.data
    areas.value = res.filters?.areas || []
    actors.value = res.filters?.actors || []
  } finally {
    loading.value = false
  }
}

function printPage() {
  window.print()
}

function exportCsv() {
  downloadCsv(
    'tagum-vet-audit-log.csv',
    ['When', 'User', 'Role', 'Area', 'Action', 'Record', 'Details'],
    rows.value.map(r => [r.logged_at, r.actor_name, r.actor_role, r.area, r.action, r.target, r.details]),
  )
}

onMounted(load)
</script>
