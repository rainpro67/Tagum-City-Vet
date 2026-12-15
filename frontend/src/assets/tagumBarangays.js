export const TAGUM_BARANGAYS = [
  { name: 'Apokon', pop: 40500, lat: 7.4122, lng: 125.8279 },
  { name: 'Bincungan', pop: 4113, lat: 7.3812, lng: 125.7639 },
  { name: 'Busaon', pop: 3450, lat: 7.3678, lng: 125.7775 },
  { name: 'Canocotan', pop: 9510, lat: 7.4058, lng: 125.7731 },
  { name: 'Cuambogan', pop: 13416, lat: 7.4936, lng: 125.7927 },
  { name: 'La Filipina', pop: 23556, lat: 7.4750, lng: 125.8135 },
  { name: 'Liboganon', pop: 3035, lat: 7.3472, lng: 125.7649 },
  { name: 'Madaum', pop: 15454, lat: 7.3800, lng: 125.8175 },
  { name: 'Magdum', pop: 13331, lat: 7.4746, lng: 125.8369 },
  { name: 'Magugpo East', pop: 15065, lat: 7.4494, lng: 125.8243 },
  { name: 'Magugpo North', pop: 8530, lat: 7.4628, lng: 125.8229 },
  { name: 'Magugpo Poblacion', pop: 2081, lat: 7.4470, lng: 125.8117 },
  { name: 'Magugpo South', pop: 10182, lat: 7.4488, lng: 125.8029 },
  { name: 'Magugpo West', pop: 12710, lat: 7.4578, lng: 125.8117 },
  { name: 'Mankilam', pop: 42540, lat: 7.4608, lng: 125.7861 },
  { name: 'New Balamban', pop: 1654, lat: 7.4980, lng: 125.8559 },
  { name: 'Nueva Fuerza', pop: 2709, lat: 7.4988, lng: 125.8203 },
  { name: 'Pagsabangan', pop: 5332, lat: 7.4832, lng: 125.7606 },
  { name: 'Pandapan', pop: 2471, lat: 7.4846, lng: 125.8649 },
  { name: 'San Agustin', pop: 1628, lat: 7.4970, lng: 125.8292 },
  { name: 'San Isidro', pop: 4832, lat: 7.3837, lng: 125.7831 },
  { name: 'San Miguel', pop: 23022, lat: 7.4390, lng: 125.7746 },
  { name: 'Visayan Village', pop: 40921, lat: 7.4176, lng: 125.8051 },
]

export const BARANGAY_NAMES = TAGUM_BARANGAYS.map(b => b.name)

export const PROGRAMS = {
  v: { key: 'v', label: 'Vaccination', full: 'Anti-rabies vaccination', color: '#8b5cf6' },
  l: { key: 'l', label: 'Livestock', full: 'Deworming and vitamins', color: '#3b9cf0' },
  c: { key: 'c', label: 'Castration', full: 'Spay / neuter', color: '#ec4899' },
}

export const INCIDENT_TYPES = [
  { value: 0, label: 'Stray animals', color: '#f59e0b' },
  { value: 1, label: 'Sick / dead animal', color: '#8b5cf6' },
  { value: 2, label: 'Animal bite', color: '#dc2626' },
  { value: 3, label: 'Suspected outbreak', color: '#b91c1c' },
  { value: 4, label: 'Other', color: '#3b82f6' },
]

export function formatDate(value) {
  if (!value) return '—'
  const date = new Date(value)
  if (Number.isNaN(date.getTime())) return String(value)
  return date.toLocaleDateString('en-US', { month: 'short', day: '2-digit', year: 'numeric' })
}

export function downloadCsv(filename, headers, rows) {
  const escapeCell = (cell) => {
    const str = String(cell ?? '').replaceAll('"', '""')
    return `"${str}"`
  }
  const lines = [
    headers.map(escapeCell).join(','),
    ...rows.map(row => row.map(escapeCell).join(',')),
  ]
  const blob = new Blob([lines.join('\n')], { type: 'text/csv;charset=utf-8;' })
  const url = URL.createObjectURL(blob)
  const link = document.createElement('a')
  link.href = url
  link.download = filename
  link.click()
  URL.revokeObjectURL(url)
}
