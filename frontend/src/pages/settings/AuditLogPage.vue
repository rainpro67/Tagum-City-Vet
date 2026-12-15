<template>
  <div class="vrms-page">
    <div class="vrms-page-header">
      <div class="vrms-title-bar">
        <h1 class="vrms-page-title">Audit Log</h1>
        <p class="vrms-page-subtitle">
          Immutable trail of staff sign-ins, record edits, approvals, exports,
          and permission updates.
        </p>
      </div>

      <div
        v-if="authStore.can('audit.export')"
        class="row items-center q-gutter-sm no-print"
      >
        <q-btn
          outline
          no-caps
          color="primary"
          icon="download"
          label="Export CSV"
          @click="exportCsv"
        />
        <q-btn
          outline
          no-caps
          color="primary"
          icon="print"
          label="Print"
          @click="printLog"
        />
      </div>
    </div>

    <!-- Filters -->
    <q-card class="vrms-card q-pa-md q-mb-md no-print" flat>
      <div class="row q-col-gutter-sm items-center">
        <div class="col-12 col-md-4">
          <q-input
            v-model="search"
            outlined
            dense
            clearable
            placeholder="Search user, action, target, detail…"
          >
            <template #prepend><q-icon name="search" /></template>
          </q-input>
        </div>
        <div class="col-6 col-md-2">
          <q-select

            use-input
            v-model="areaFilter"
            outlined
            dense
            emit-value
            map-options
            label="Area"
            :options="[
              { label: 'All areas', value: '' },
              ...AUDIT_AREAS.map(a => ({ label: a, value: a }))
            ]"
          />
        </div>
        <div class="col-6 col-md-2">
          <q-select

            use-input
            v-model="userFilter"
            outlined
            dense
            emit-value
            map-options
            label="Staff"
            :options="userOptions"
          />
        </div>
        <div class="col-6 col-md-2">
          <q-input v-model="dateFrom" outlined dense type="date" label="From" />
        </div>
        <div class="col-6 col-md-2">
          <q-input v-model="dateTo" outlined dense type="date" label="To" />
        </div>
      </div>

      <div class="row items-center q-gutter-xs q-mt-sm">
        <span class="text-caption vrms-muted q-mr-xs">Quick dates:</span>
        <q-btn
          flat
          dense
          no-caps
          size="sm"
          color="primary"
          label="Today"
          @click="setPreset('today')"
        />
        <q-btn
          flat
          dense
          no-caps
          size="sm"
          color="primary"
          label="Last 7 days"
          @click="setPreset('week')"
        />
        <q-btn
          flat
          dense
          no-caps
          size="sm"
          color="grey-7"
          label="Clear all"
          @click="resetFilters"
        />
      </div>
    </q-card>

    <SkeletonCards v-if="loading" :count="3" height="80px" />
    <ErrorState v-else-if="error" :message="error" @retry="loadLogs" />

    <DataTable
      v-else
      :rows="filteredLogs"
      :columns="columns"
      row-key="id"
      @row-click="selectedEntry = $event"
    >
      <template #body-cell-at="props">
        <q-td :props="props">
          {{ formatDateTime(props.row.at) }}
        </q-td>
      </template>

      <template #body-cell-area="props">
        <q-td :props="props">
          <q-badge outline color="primary" :label="props.row.area" />
        </q-td>
      </template>
    </DataTable>

    <AppDrawer
      :model-value="Boolean(selectedEntry)"
      :title="selectedEntry?.action || ''"
      :subtitle="
        selectedEntry
          ? `${selectedEntry.id} · ${formatDateTime(selectedEntry.at)}`
          : ''
      "
      @update:model-value="
        v => {
          if (!v) selectedEntry = null
        }
      "
    >
      <q-list v-if="selectedEntry" bordered separator class="rounded-borders">
        <q-item>
          <q-item-section>Actor</q-item-section>
          <q-item-section side class="text-weight-bold">
            {{ selectedEntry.user }} ({{ selectedEntry.role }})
          </q-item-section>
        </q-item>
        <q-item>
          <q-item-section>Module Area</q-item-section>
          <q-item-section side>{{ selectedEntry.area }}</q-item-section>
        </q-item>
        <q-item>
          <q-item-section>Target Record</q-item-section>
          <q-item-section side>{{ selectedEntry.target }}</q-item-section>
        </q-item>
        <q-item>
          <q-item-section>Details</q-item-section>
          <q-item-section side>{{
            selectedEntry.detail || '—'
          }}</q-item-section>
        </q-item>
      </q-list>
    </AppDrawer>
  </div>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import AppDrawer from '@/components/shared/AppDrawer.vue'
import DataTable from '@/components/shared/DataTable.vue'
import ErrorState from '@/components/shared/ErrorState.vue'
import SkeletonCards from '@/components/shared/SkeletonCards.vue'
import { AUDIT_AREAS } from '@/config/constants'
import { fetchAuditLogs } from '@/services/audit-log/auditService'
import { useAuthStore } from '@/stores/authStore'
import { downloadCsv, formatDateTime } from '@/utils/formatters'

const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()

const loading = ref(true)
const error = ref('')
const logs = ref([])
const selectedEntry = ref(null)

const search = ref(String(route.query.q || ''))
const areaFilter = ref(String(route.query.area || ''))
const userFilter = ref(String(route.query.user || ''))
const dateFrom = ref(String(route.query.from || ''))
const dateTo = ref(String(route.query.to || ''))

const columns = [
  {
    name: 'at',
    label: 'Timestamp',
    field: 'at',
    align: 'left',
    sortable: true
  },
  { name: 'user', label: 'User', field: 'user', align: 'left', sortable: true },
  { name: 'area', label: 'Area', field: 'area', align: 'left', sortable: true },
  {
    name: 'action',
    label: 'Action',
    field: 'action',
    align: 'left',
    sortable: true
  },
  { name: 'target', label: 'Target', field: 'target', align: 'left' },
  { name: 'detail', label: 'Details', field: 'detail', align: 'left' }
]

const userOptions = computed(() => {
  const names = [...new Set(logs.value.map(l => l.user))].sort()
  return [
    { label: 'All staff', value: '' },
    ...names.map(n => ({ label: n, value: n }))
  ]
})

const filteredLogs = computed(() => {
  const q = search.value.trim().toLowerCase()
  return logs.value.filter(entry => {
    if (areaFilter.value && entry.area !== areaFilter.value) return false
    if (userFilter.value && entry.user !== userFilter.value) return false
    const day = entry.at.slice(0, 10)
    if (dateFrom.value && day < dateFrom.value) return false
    if (dateTo.value && day > dateTo.value) return false
    if (q) {
      const hay = [
        entry.user,
        entry.role,
        entry.area,
        entry.action,
        entry.target,
        entry.detail
      ]
        .join(' ')
        .toLowerCase()
      if (!hay.includes(q)) return false
    }
    return true
  })
})

function setPreset(kind) {
  if (kind === 'today') {
    dateFrom.value = '2026-12-10'
    dateTo.value = '2026-12-10'
  } else if (kind === 'week') {
    dateFrom.value = '2026-12-03'
    dateTo.value = '2026-12-10'
  }
}

function resetFilters() {
  search.value = ''
  areaFilter.value = ''
  userFilter.value = ''
  dateFrom.value = ''
  dateTo.value = ''
}

async function loadLogs() {
  loading.value = true
  error.value = ''
  try {
    const res = await fetchAuditLogs()
    logs.value = res?.data || []
  } catch (err) {
    error.value = err?.response?.data?.message || 'Unable to load audit trail.'
  } finally {
    loading.value = false
  }
}

function exportCsv() {
  const headers = [
    'ID',
    'Timestamp',
    'User',
    'Role',
    'Area',
    'Action',
    'Target',
    'Detail'
  ]
  const rows = filteredLogs.value.map(l => [
    l.id,
    l.at,
    l.user,
    l.role,
    l.area,
    l.action,
    l.target,
    l.detail
  ])
  downloadCsv('vrms-audit-log.csv', headers, rows)
}

function printLog() {
  window.print()
}

watch(
  [search, areaFilter, userFilter, dateFrom, dateTo],
  ([q, area, user, f, t]) => {
    router.replace({
      query: {
        ...route.query,
        q: q || undefined,
        area: area || undefined,
        user: user || undefined,
        from: f || undefined,
        to: t || undefined
      }
    })
  }
)

onMounted(loadLogs)
</script>
