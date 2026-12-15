<template>
  <ReportShell
    report-type="castration"
    title="Castration Report"
    subtitle="Spay & neuter surgical log for dogs and cats in Tagum City."
    form-title="CASTRATION & SPAY LOG"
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
    label: 'Owner',
    field: 'client',
    align: 'left',
    sortable: true
  },
  {
    name: 'address',
    label: 'Address',
    field: r => `${r.purok}, ${r.barangay}`,
    align: 'left'
  },
  {
    name: 'pet',
    label: 'Pet & Breed',
    field: r => `${r.pet?.name} · ${r.pet?.breed}`,
    align: 'left'
  },
  {
    name: 'species',
    label: 'Species',
    field: r => r.pet?.species,
    align: 'left'
  },
  {
    name: 'remarks',
    label: 'Procedure',
    field: 'remarks',
    align: 'left',
    sortable: true
  },
  { name: 'staff', label: 'Personnel', field: 'staff', align: 'left' }
]

const exportHeaders = [
  'Date',
  'Owner',
  'Contact',
  'Address',
  'Pet Name',
  'Species',
  'Breed',
  'Age',
  'Procedure',
  'Personnel'
]

function mapExportRow(r) {
  return [
    r.date,
    r.client,
    r.contact,
    `${r.purok}, ${r.barangay}, Tagum City`,
    r.pet?.name || '',
    r.pet?.species || '',
    r.pet?.breed || '',
    r.pet?.age || '',
    r.remarks,
    r.staff
  ]
}

function buildSummary(rows) {
  const spay = rows.filter(r => r.remarks === 'Spay').length
  const neuter = rows.filter(r => r.remarks === 'Neuter').length
  return `Total surgeries: ${rows.length} · Spay: ${spay} · Neuter: ${neuter}`
}
</script>
