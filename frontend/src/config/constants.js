/**
 * Tagum City Veterinary Office – Domain & Geographic Constants
 * Normalized to the 23 official barangays of Tagum City, Davao del Norte.
 */

export const OFFICE_INFO = {
  name: 'City Veterinary Office',
  city: 'Tagum City',
  province: 'Davao del Norte',
  country: 'Philippines',
  systemTitle: 'VRMS · Office Portal',
  hours: '8:00 AM – 5:00 PM',
  lunchBreak: '11:00 AM – 1:00 PM',
  slotHours: [8, 9, 10, 13, 14, 15, 16],
  slotCapacity: 20,
  otpExpirySeconds: 300,
  otpResendSeconds: 30,
  sessionRememberMs: 30 * 864e5,
  sessionStandardMs: 8 * 36e5
}

/**
 * 23 Barangays of Tagum City:
 * [name, population, clusterTier, lat, lng, isApproxBoundary]
 */
export const TAGUM_BARANGAYS = [
  {
    index: 0,
    name: 'Apokon',
    population: 40500,
    tier: 3,
    lat: 7.4122,
    lng: 125.8279,
    approx: false
  },
  {
    index: 1,
    name: 'Bincungan',
    population: 4113,
    tier: 5,
    lat: 7.3812,
    lng: 125.7639,
    approx: false
  },
  {
    index: 2,
    name: 'Busaon',
    population: 3450,
    tier: 5,
    lat: 7.3678,
    lng: 125.7775,
    approx: false
  },
  {
    index: 3,
    name: 'Canocotan',
    population: 9510,
    tier: 3,
    lat: 7.4058,
    lng: 125.7731,
    approx: false
  },
  {
    index: 4,
    name: 'Cuambogan',
    population: 13416,
    tier: 3,
    lat: 7.4936,
    lng: 125.7927,
    approx: false
  },
  {
    index: 5,
    name: 'La Filipina',
    population: 23556,
    tier: 3,
    lat: 7.475,
    lng: 125.8135,
    approx: false
  },
  {
    index: 6,
    name: 'Liboganon',
    population: 3035,
    tier: 5,
    lat: 7.3472,
    lng: 125.7649,
    approx: false
  },
  {
    index: 7,
    name: 'Madaum',
    population: 15454,
    tier: 4,
    lat: 7.38,
    lng: 125.8175,
    approx: false
  },
  {
    index: 8,
    name: 'Magdum',
    population: 13331,
    tier: 3,
    lat: 7.4746,
    lng: 125.8369,
    approx: false
  },
  {
    index: 9,
    name: 'Magugpo East',
    population: 15065,
    tier: 2,
    lat: 7.4494,
    lng: 125.8243,
    approx: false
  },
  {
    index: 10,
    name: 'Magugpo North',
    population: 8530,
    tier: 1,
    lat: 7.4628,
    lng: 125.8229,
    approx: false
  },
  {
    index: 11,
    name: 'Magugpo Poblacion',
    population: 2081,
    tier: 1,
    lat: 7.447,
    lng: 125.8117,
    approx: false
  },
  {
    index: 12,
    name: 'Magugpo South',
    population: 10182,
    tier: 1,
    lat: 7.4488,
    lng: 125.8029,
    approx: false
  },
  {
    index: 13,
    name: 'Magugpo West',
    population: 12710,
    tier: 1,
    lat: 7.4578,
    lng: 125.8117,
    approx: false
  },
  {
    index: 14,
    name: 'Mankilam',
    population: 42540,
    tier: 3,
    lat: 7.4608,
    lng: 125.7861,
    approx: false
  },
  {
    index: 15,
    name: 'New Balamban',
    population: 1654,
    tier: 5,
    lat: 7.498,
    lng: 125.8559,
    approx: false
  },
  {
    index: 16,
    name: 'Nueva Fuerza',
    population: 2709,
    tier: 5,
    lat: 7.4988,
    lng: 125.8203,
    approx: false
  },
  {
    index: 17,
    name: 'Pagsabangan',
    population: 5332,
    tier: 4,
    lat: 7.4832,
    lng: 125.7606,
    approx: false
  },
  {
    index: 18,
    name: 'Pandapan',
    population: 2471,
    tier: 5,
    lat: 7.4846,
    lng: 125.8649,
    approx: false
  },
  {
    index: 19,
    name: 'San Agustin',
    population: 1628,
    tier: 5,
    lat: 7.497,
    lng: 125.8292,
    approx: false
  },
  {
    index: 20,
    name: 'San Isidro',
    population: 4832,
    tier: 4,
    lat: 7.3837,
    lng: 125.7831,
    approx: false
  },
  {
    index: 21,
    name: 'San Miguel',
    population: 23022,
    tier: 2,
    lat: 7.439,
    lng: 125.7746,
    approx: false
  },
  {
    index: 22,
    name: 'Visayan Village',
    population: 40921,
    tier: 2,
    lat: 7.4176,
    lng: 125.8051,
    approx: true
  }
]

export const BARANGAY_NAMES = TAGUM_BARANGAYS.map(b => b.name)

export const PROGRAMS = {
  all: { key: 'all', label: 'Overview', color: '#136c3a' },
  vaccination: { key: 'vaccination', label: 'Vaccination', color: '#1d9a6c' },
  livestock: { key: 'livestock', label: 'Livestock', color: '#e08a1e' },
  castration: { key: 'castration', label: 'Castration', color: '#7c3aed' }
}

export const STOCK_CATEGORIES = {
  all: { key: 'all', label: 'All stocks', color: '#136c3a' },
  vaccination: { key: 'vaccination', label: 'Vaccination', color: '#8b5cf6' },
  castration: { key: 'castration', label: 'Castration', color: '#f0568a' },
  livestock: { key: 'livestock', label: 'Livestock', color: '#2f9bff' },
  others: { key: 'others', label: 'Others', color: '#1d4ed8' }
}

export const INCIDENT_TYPES = [
  { key: 'stray', index: 0, label: 'Stray animals', color: '#3b82f6' },
  { key: 'sick_dead', index: 1, label: 'Sick / dead animal', color: '#f59e0b' },
  { key: 'bite', index: 2, label: 'Animal bite', color: '#ef4444' },
  { key: 'outbreak', index: 3, label: 'Suspected outbreak', color: '#9333ea' },
  { key: 'other', index: 4, label: 'Other', color: '#64748b' }
]

export const INCIDENT_STATUSES = [
  {
    key: 'new',
    index: 0,
    label: 'Received',
    shortLabel: 'New',
    color: '#3d5a80'
  },
  {
    key: 'acknowledged',
    index: 1,
    label: 'In progress',
    shortLabel: 'Acknowledged',
    color: '#e0a100'
  },
  {
    key: 'resolved',
    index: 2,
    label: 'Resolved',
    shortLabel: 'Resolved',
    color: '#1b7a3a'
  }
]

export const AUDIT_AREAS = [
  'Dashboard',
  'Heat Map',
  'Incidents',
  'Bookings',
  'Events',
  'Stocks',
  'Client Records',
  'Reports',
  'Settings'
]

export const PET_SPECIES = {
  Dog: [
    'Aspin',
    'Shih Tzu',
    'Labrador',
    'Beagle',
    'Poodle',
    'Pomeranian',
    'Golden Retriever',
    'Mixed'
  ],
  Cat: ['Puspin', 'Persian', 'Siamese', 'Mixed']
}

export const LIVESTOCK_SPECIES = [
  'Swine',
  'Cattle',
  'Goat',
  'Carabao',
  'Poultry'
]

export const EVENT_LOT_TYPE_MAP = {
  Vaccination: 'Vaccine',
  Deworming: 'Deworming',
  Castration: 'Anesthesia'
}
