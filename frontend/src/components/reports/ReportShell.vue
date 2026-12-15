<template>
  <div class="vrms-page">
    <div class="vrms-page-header">
      <div class="vrms-title-bar">
        <h1 class="vrms-page-title">{{ title }}</h1>
        <p class="vrms-page-subtitle">{{ subtitle }}</p>
      </div>

      <div class="row items-center q-gutter-sm no-print">
        <q-btn
          outline
          no-caps
          color="primary"
          icon="tune"
          :label="`Form & Filters${activeFilterCount ? ` (${activeFilterCount})` : ''}`"
          @click="drawerOpen = true"
        />
        <q-btn-dropdown
          v-if="authStore.can('reports.export')"
          color="primary"
          unelevated
          no-caps
          icon="download"
          label="Export / Print"
        >
          <q-list>
            <q-item clickable v-close-popup @click="exportExcel">
              <q-item-section avatar
                ><q-icon name="table_view"
              /></q-item-section>
              <q-item-section>Export Excel (.xlsx)</q-item-section>
            </q-item>
            <q-item clickable v-close-popup @click="exportCsv">
              <q-item-section avatar
                ><q-icon name="description"
              /></q-item-section>
              <q-item-section>Export CSV</q-item-section>
            </q-item>
            <q-item clickable v-close-popup @click="printReport">
              <q-item-section avatar><q-icon name="print" /></q-item-section>
              <q-item-section>Print A4 Landscape</q-item-section>
            </q-item>
          </q-list>
        </q-btn-dropdown>
      </div>
    </div>

    <!-- Print Form Header (Visible when printing) -->
    <div class="print-only q-mb-md">
      <div class="text-center text-h6 text-weight-bold">
        CITY VETERINARY OFFICE · TAGUM CITY
      </div>
      <div class="text-center text-subtitle1 text-weight-bold">{{
        formTitle
      }}</div>
      <div v-if="formMeta" class="text-center text-caption">{{ formMeta }}</div>
    </div>

    <!-- Quick Filter Bar -->
    <q-card class="vrms-card q-pa-md q-mb-md no-print" flat>
      <div class="row q-col-gutter-sm items-center">
        <div class="col-12 col-md-4">
          <q-input
            v-model="filters.q"
            outlined
            dense
            clearable
            placeholder="Search client, animal, barangay, lot, event…"
          >
            <template #prepend><q-icon name="search" /></template>
          </q-input>
        </div>
        <div class="col-6 col-md-3">
          <q-select

            use-input
            v-model="filters.barangay"
            outlined
            dense
            emit-value
            map-options
            label="Barangay"
            :options="[
              { label: 'All 23 barangays', value: '' },
              ...BARANGAY_NAMES.map(b => ({ label: b, value: b }))
            ]"
          />
        </div>
        <div class="col-6 col-md-2">
          <q-input
            v-model="filters.from"
            outlined
            dense
            type="date"
            label="From"
          />
        </div>
        <div class="col-6 col-md-2">
          <q-input v-model="filters.to" outlined dense type="date" label="To" />
        </div>
        <div class="col-6 col-md-1 text-right">
          <q-btn
            flat
            dense
            no-caps
            color="primary"
            label="Reset"
            @click="resetFilters"
          />
        </div>
      </div>
    </q-card>

    <SkeletonCards v-if="loading" :count="3" height="90px" />
    <ErrorState v-else-if="error" :message="error" @retry="loadReport" />

    <template v-else>
      <DataTable
        :rows="filteredRows"
        :columns="columns"
        row-key="id"
        @row-click="toggleExpand"
      >
        <template #body="props">
          <q-tr
            :props="props"
            class="cursor-pointer"
            @click="toggleExpand(props.row)"
          >
            <q-td v-for="col in props.cols" :key="col.name" :props="props">
              {{ col.value }}
            </q-td>
          </q-tr>
          <q-tr
            v-if="expandedId === props.row.id"
            :props="props"
            class="bg-surface-alt"
          >
            <q-td :colspan="props.cols.length">
              <div class="row q-col-gutter-md q-pa-sm">
                <div class="col-12 col-md-4">
                  <div class="text-caption text-weight-bold text-primary"
                    >CLIENT</div
                  >
                  <div class="text-weight-bold">{{ props.row.client }}</div>
                  <div class="text-caption vrms-muted">
                    {{ props.row.purok }}, Brgy. {{ props.row.barangay }}, Tagum
                    City
                  </div>
                  <div v-if="props.row.contact" class="text-caption">
                    {{ props.row.contact }}
                  </div>
                </div>
                <div class="col-12 col-md-4">
                  <div class="text-caption text-weight-bold text-primary"
                    >ANIMALS / SUPPLIES</div
                  >
                  <div v-if="props.row.pet" class="text-body2">
                    <strong>{{ props.row.pet.name }}</strong> ·
                    {{ props.row.pet.species }} ({{ props.row.pet.breed }}) ·
                    {{ props.row.pet.age }}
                  </div>
                  <div v-if="props.row.drugs" class="text-body2">
                    <strong>Dispensed:</strong> {{ props.row.drugs }}
                  </div>
                </div>
                <div class="col-12 col-md-4 row items-center justify-between">
                  <div>
                    <div class="text-caption text-weight-bold text-primary"
                      >SERVICE DETAILS</div
                    >
                    <div class="text-caption">Event: {{ props.row.event }}</div>
                    <div class="text-caption vrms-muted">
                      {{
                        props.row.lotNo
                          ? `Lot ${props.row.lotNo} · ${props.row.vaccinator}`
                          : props.row.staff
                      }}
                    </div>
                  </div>
                  <q-btn
                    v-if="props.row.clientId"
                    outline
                    dense
                    no-caps
                    size="sm"
                    color="primary"
                    label="Open client"
                    :to="`/client-records?client=${props.row.clientId}`"
                    @click.stop
                  />
                </div>
              </div>
            </q-td>
          </q-tr>
        </template>
      </DataTable>

      <!-- Summary Footer Card -->
      <q-card class="vrms-card q-pa-md q-mt-md" flat>
        <div class="row items-center justify-between q-gutter-sm">
          <div class="text-body2 text-weight-bold">
            {{ summaryText }}
          </div>
          <div class="text-caption vrms-muted">
            Prepared by: {{ filters.preparedBy }} · Noted by:
            {{ filters.notedBy }}
          </div>
        </div>
      </q-card>
    </template>

    <!-- Report Details & Extra Filter Drawer -->
    <AppDrawer
      v-model="drawerOpen"
      title="Report Filters & Signatories"
      :subtitle="formTitle"
    >
      <div class="q-gutter-md">
        <q-input v-model="filters.event" outlined dense label="Event name" />
        <q-input
          v-model="filters.staff"
          outlined
          dense
          label="Personnel / Staff"
        />
        <template v-if="reportType === 'vaccination'">
          <q-input
            v-model="filters.lotNo"
            outlined
            dense
            label="Vaccine lot no."
          />
          <q-input
            v-model="filters.source"
            outlined
            dense
            label="Vaccine source"
          />
        </template>
        <q-separator />
        <q-input
          v-model="filters.preparedBy"
          outlined
          dense
          label="Prepared by (signatory)"
        />
        <q-input
          v-model="filters.notedBy"
          outlined
          dense
          label="Noted by (signatory)"
        />
      </div>
    </AppDrawer>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import AppDrawer from '@/components/shared/AppDrawer.vue'
import DataTable from '@/components/shared/DataTable.vue'
import ErrorState from '@/components/shared/ErrorState.vue'
import SkeletonCards from '@/components/shared/SkeletonCards.vue'
import { BARANGAY_NAMES } from '@/config/constants'
import { logAction } from '@/services/audit-log/logger'
import { fetchReportRows } from '@/services/reports/reportsService'
import { useAuthStore } from '@/stores/authStore'
import { downloadCsv, downloadXlsx } from '@/utils/formatters'

const props = defineProps({
  reportType: { type: String, required: true }, // vaccination | castration | livestock
  title: { type: String, required: true },
  subtitle: { type: String, required: true },
  formTitle: { type: String, required: true },
  formMeta: { type: String, default: '' },
  columns: { type: Array, required: true },
  exportHeaders: { type: Array, required: true },
  mapExportRow: { type: Function, required: true },
  buildSummary: { type: Function, required: true }
})

const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()

const loading = ref(true)
const error = ref('')
const rows = ref([])
const expandedId = ref(null)
const drawerOpen = ref(false)

const filters = reactive({
  q: String(route.query.q || ''),
  barangay: String(route.query.barangay || ''),
  from: String(route.query.from || ''),
  to: String(route.query.to || ''),
  event: '',
  staff: '',
  lotNo: '',
  source: '',
  preparedBy: authStore.user?.name || 'Jennifer Bacalso',
  notedBy: 'Dr. Assel Rhaine Doydora'
})

const activeFilterCount = computed(
  () =>
    [
      filters.barangay,
      filters.from,
      filters.to,
      filters.event,
      filters.staff,
      filters.lotNo,
      filters.source
    ].filter(Boolean).length
)

const filteredRows = computed(() => {
  const q = filters.q.trim().toLowerCase()
  return rows.value.filter(r => {
    if (filters.barangay && r.barangay !== filters.barangay) return false
    if (filters.from && r.date < filters.from) return false
    if (filters.to && r.date > filters.to) return false
    if (
      filters.event &&
      !String(r.event || '')
        .toLowerCase()
        .includes(filters.event.toLowerCase())
    ) {
      return false
    }
    if (
      filters.lotNo &&
      !String(r.lotNo || '')
        .toLowerCase()
        .includes(filters.lotNo.toLowerCase())
    ) {
      return false
    }
    if (
      filters.source &&
      !String(r.source || '')
        .toLowerCase()
        .includes(filters.source.toLowerCase())
    ) {
      return false
    }
    if (
      filters.staff &&
      ![r.staff, r.vaccinator, r.technician]
        .filter(Boolean)
        .some(s => s.toLowerCase().includes(filters.staff.toLowerCase()))
    ) {
      return false
    }
    if (q) {
      const hay = [
        r.client,
        r.barangay,
        r.purok,
        r.event,
        r.lotNo,
        r.drugs,
        r.pet?.name,
        r.pet?.breed,
        r.pet?.species,
        r.remarks
      ]
        .filter(Boolean)
        .join(' ')
        .toLowerCase()
      if (!hay.includes(q)) return false
    }
    return true
  })
})

const summaryText = computed(() => props.buildSummary(filteredRows.value))

function toggleExpand(row) {
  expandedId.value = expandedId.value === row.id ? null : row.id
}

function resetFilters() {
  filters.q = ''
  filters.barangay = ''
  filters.from = ''
  filters.to = ''
  filters.event = ''
  filters.staff = ''
  filters.lotNo = ''
  filters.source = ''
}

async function loadReport() {
  loading.value = true
  error.value = ''
  try {
    rows.value = await fetchReportRows(props.reportType)
  } catch (err) {
    error.value = err?.response?.data?.message || 'Unable to load report.'
  } finally {
    loading.value = false
  }
}

function exportCsv() {
  const data = filteredRows.value.map(props.mapExportRow)
  downloadCsv(`vrms-${props.reportType}-report.csv`, props.exportHeaders, data)
  logAction(
    'Reports',
    `Exported ${props.reportType} CSV`,
    props.formTitle,
    `${data.length} rows`
  )
}

function exportExcel() {
  const data = filteredRows.value.map(props.mapExportRow)
  downloadXlsx(
    `vrms-${props.reportType}-report.xls`,
    `${props.formTitle} — City Veterinary Office Tagum City`,
    props.exportHeaders,
    data
  )
  logAction(
    'Reports',
    `Exported ${props.reportType} Excel`,
    props.formTitle,
    `${data.length} rows`
  )
}

function printReport() {
  logAction(
    'Reports',
    `Printed ${props.reportType} report`,
    props.formTitle,
    ''
  )
  window.print()
}

watch(
  () => [filters.q, filters.barangay, filters.from, filters.to],
  ([q, b, f, t]) => {
    router.replace({
      query: {
        ...route.query,
        q: q || undefined,
        barangay: b || undefined,
        from: f || undefined,
        to: t || undefined
      }
    })
  }
)

onMounted(loadReport)
</script>
