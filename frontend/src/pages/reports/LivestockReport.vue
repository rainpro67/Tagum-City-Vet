<template>
  <ReportShell
    report-type="livestock"
    title="Livestock Report"
    subtitle="Animal Health Services — Drugs & Medicines Liquidation across barangay livestock drives."
    form-title="ANIMAL HEALTH SERVICES — DRUGS AND MEDICINES LIQUIDATION"
    form-meta="City Veterinary Office · Tagum City, Davao del Norte"
    :columns="columns"
    :export-headers="exportHeaders"
    :map-export-row="mapExportRow"
    :build-summary="buildSummary"
  />
</template>

<script setup>
import ReportShell from '@/components/reports/ReportShell.vue'
import { formatDate } from '@/utils/formatters'

const SPECIES_KEYS = ['Swine', 'Cattle', 'Goat', 'Carabao', 'Poultry']

function totalHeads(row) {
  return Object.values(row.counts || {}).reduce((s, v) => s + Number(v || 0), 0)
}

const columns = [
  {
    name: 'date',
    label: 'Date',
    field: r => formatDate(r.date),
    align: 'left',
    sortable: true
  },
  {
    name: 'client',
    label: 'Recipient',
    field: 'client',
    align: 'left',
    sortable: true
  },
  {
    name: 'barangay',
    label: 'Barangay',
    field: 'barangay',
    align: 'left',
    sortable: true
  },
  {
    name: 'heads',
    label: 'Total Heads',
    field: r => totalHeads(r),
    align: 'left',
    sortable: true
  },
  {
    name: 'drugs',
    label: 'Drugs & Meds Dispensed',
    field: 'drugs',
    align: 'left'
  },
  { name: 'staff', label: 'Staff', field: 'staff', align: 'left' }
]

const exportHeaders = [
  'Date',
  'Recipient',
  'Sex',
  'Barangay',
  ...SPECIES_KEYS,
  'Drugs & Meds Dispensed',
  'Event',
  'Staff'
]

function mapExportRow(r) {
  return [
    r.date,
    r.client,
    r.sex,
    r.barangay,
    ...SPECIES_KEYS.map(k => r.counts?.[k] || 0),
    r.drugs,
    r.event,
    r.staff
  ]
}

function buildSummary(rows) {
  const sums = SPECIES_KEYS.map(k => {
    const tot = rows.reduce((s, r) => s + Number(r.counts?.[k] || 0), 0)
    return `${k}: ${tot}`
  })
  return `Records: ${rows.length} · ${sums.join(' · ')}`
}
</script>
