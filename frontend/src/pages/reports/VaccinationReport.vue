<template>
  <ReportShell
    report-type="vaccination"
    title="Vaccination Report"
    subtitle="Official F-VET-11 anti-rabies vaccination log across Tagum City barangays."
    form-title="VACCINATION REPORT (F-VET-11)"
    form-meta="Issue No. 00 · Revision No. 01 · City Veterinary Office, Tagum City"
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
    label: 'Barangay',
    field: r => `${r.purok}, ${r.barangay}`,
    align: 'left',
    sortable: true
  },
  {
    name: 'pet',
    label: 'Pet & Species',
    field: r => `${r.pet?.name} (${r.pet?.species})`,
    align: 'left'
  },
  { name: 'lotNo', label: 'Lot No.', field: 'lotNo', align: 'left' },
  {
    name: 'vaccinator',
    label: 'Vaccinator',
    field: 'vaccinator',
    align: 'left'
  }
]

const exportHeaders = [
  'Date',
  'Owner',
  'Sex',
  'Purok',
  'Barangay',
  'Pet Name',
  'Species',
  'Breed',
  'Pet Sex',
  'Age',
  'Lot No.',
  'Source',
  'Vaccinator',
  'Technician'
]

function mapExportRow(r) {
  return [
    r.date,
    r.client,
    r.sex,
    r.purok,
    r.barangay,
    r.pet?.name || '',
    r.pet?.species || '',
    r.pet?.breed || '',
    r.pet?.sex || '',
    r.pet?.age || '',
    r.lotNo,
    r.source,
    r.vaccinator,
    r.technician
  ]
}

function buildSummary(rows) {
  const dogs = rows.filter(r => r.pet?.species === 'Dog').length
  const cats = rows.filter(r => r.pet?.species === 'Cat').length
  return `Total records: ${rows.length} · Canine: ${dogs} · Feline: ${cats}`
}
</script>
