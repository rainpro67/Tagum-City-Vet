import { BARANGAY_NAMES, PET_SPECIES } from '@/config/constants'

/**
 * Deterministic PRNG (LCG) used ONLY at seed initialization time.
 */
function makeRng(seed = 41027) {
  let s = seed >>> 0
  return () => {
    s = (s * 1664525 + 1013904223) >>> 0
    return s / 4294967296
  }
}

const FIRST_NAMES = [
  'Juan',
  'Maria',
  'Roberto',
  'Angelica',
  'Eduardo',
  'Jocelyn',
  'Carlos',
  'Liza',
  'Ramon',
  'Grace',
  'Pedro',
  'Ana',
  'Dennis',
  'Joy',
  'Marlon',
  'Cynthia',
  'Alvin',
  'Teresita',
  'Gilbert',
  'Noel'
]

const LAST_NAMES = [
  'Dela Cruz',
  'Santos',
  'Villanueva',
  'Reyes',
  'Macaraeg',
  'Bautista',
  'Mendoza',
  'Fernandez',
  'Dela Pena',
  'Tan',
  'Aquino',
  'Lim',
  'Ocampo',
  'Tumulak',
  'Pagaduan',
  'Ramirez',
  'Bacalso',
  'Padilla',
  'Cabrera',
  'Torres'
]

const PET_NAMES = [
  'Bantay',
  'Mingming',
  'Brownie',
  'Hunter',
  'Bambi',
  'Pepper',
  'Taco',
  'Misty',
  'Leo',
  'Coco',
  'Bruno',
  'Luna',
  'Milo',
  'Choco',
  'Kobe',
  'Daisy',
  'Max',
  'Bella',
  'Rocky'
]

const COLORS = [
  'Bicolor',
  'Brown, white chest',
  'Tan, black muzzle',
  'Gray tabby',
  'Fawn, white paws',
  'Golden yellow',
  'Black',
  'White',
  'Orange tabby'
]

const LIVESTOCK_TYPES = [
  { species: 'Cattle', breed: 'Brahman cross', prefix: 'KB' },
  { species: 'Goat', breed: 'Boer', prefix: 'GT' },
  { species: 'Swine', breed: 'Native', prefix: 'PG' },
  { species: 'Carabao', breed: 'Native', prefix: 'CB' }
]

/**
 * Build 40 deterministic Tagum City client records with 1-N pets and livestock.
 */
export function createClientsSeed() {
  const rng = makeRng(41027)
  const pk = arr => arr[Math.floor(rng() * arr.length)]
  const ri = (a, b) => a + Math.floor(rng() * (b - a + 1))

  const clients = []
  const usedNames = new Set()
  let petCounter = 0

  const featured = [
    {
      name: 'Juan Dela Cruz',
      gender: 'M',
      barangay: 'Apokon',
      contact: '0917 000 0000',
      active: true
    },
    {
      name: 'Maria Santos',
      gender: 'F',
      barangay: 'Magugpo Poblacion',
      contact: '0918 000 0001',
      active: true
    },
    {
      name: 'Roberto Villanueva',
      gender: 'M',
      barangay: 'Visayan Village',
      contact: '0927 000 0002',
      active: false
    },
    {
      name: 'Angelica Reyes',
      gender: 'F',
      barangay: 'Mankilam',
      contact: '0935 000 0003',
      active: true
    },
    {
      name: 'Eduardo Macaraeg',
      gender: 'M',
      barangay: 'La Filipina',
      contact: '0949 000 0004',
      active: true
    },
    {
      name: 'Jocelyn Bautista',
      gender: 'F',
      barangay: 'Pagsabangan',
      contact: '0956 000 0005',
      active: true
    },
    {
      name: 'Carlos Mendoza',
      gender: 'M',
      barangay: 'Apokon',
      contact: '0961 000 0006',
      active: true
    },
    {
      name: 'Liza Fernandez',
      gender: 'F',
      barangay: 'San Miguel',
      contact: '0970 000 0007',
      active: true
    },
    {
      name: 'Ramon Dela Pena',
      gender: 'M',
      barangay: 'Madaum',
      contact: '0977 000 0008',
      active: false
    },
    {
      name: 'Grace Tan',
      gender: 'F',
      barangay: 'Pandapan',
      contact: '0985 000 0009',
      active: true
    }
  ]

  for (let i = 0; i < 40; i++) {
    const preset = featured[i]
    let fullName = preset?.name
    if (!fullName) {
      do {
        fullName = `${pk(FIRST_NAMES)} ${pk(LAST_NAMES)}`
      } while (usedNames.has(fullName))
    }
    usedNames.add(fullName)

    const barangay =
      preset?.barangay || BARANGAY_NAMES[i % BARANGAY_NAMES.length]
    const purok = `Purok ${ri(1, 8)}`
    const clientId = `CL-2026-${String(i + 1).padStart(4, '0')}`
    const regMonth = String(ri(1, 11)).padStart(2, '0')
    const regDay = String(ri(1, 28)).padStart(2, '0')
    const regDate = `2026-${regMonth}-${regDay}`

    const pets = []
    const numPets = i === 0 ? 3 : pk([1, 1, 2, 2, 3])
    for (let k = 0; k < numPets; k++) {
      petCounter++
      const sp =
        i === 0 ? (k === 1 ? 'Cat' : 'Dog') : rng() < 0.7 ? 'Dog' : 'Cat'
      const petName =
        i === 0 ? ['Bantay', 'Mingming', 'Brownie'][k] : pk(PET_NAMES)
      const birthYr = 2026 - ri(1, 6)
      const dob = `${birthYr}-${String(ri(1, 12)).padStart(2, '0')}-${String(ri(1, 28)).padStart(2, '0')}`
      const hasVax = k === 0 || rng() < 0.45
      const status =
        i === 0 && k === 2
          ? 'Overdue'
          : i === 0 && k === 1
            ? 'Due soon'
            : hasVax
              ? 'Up to date'
              : 'Due soon'

      pets.push({
        id: `TCV-2026-${String(petCounter).padStart(4, '0')}`,
        name: petName,
        category: 'pet',
        species: sp,
        breed: i === 0 && k === 2 ? 'Shih Tzu' : pk(PET_SPECIES[sp]),
        sex: rng() < 0.5 ? 'Male' : 'Female',
        color: pk(COLORS),
        dob,
        status,
        castrated: rng() < 0.25,
        vaccines: hasVax
          ? [
              {
                id: `VX-${petCounter}-1`,
                name: 'Anti-rabies vaccine',
                dateGiven: '2026-03-10',
                nextDue: status === 'Overdue' ? '2026-10-01' : '2027-03-10',
                batchNo: 'RB-2601',
                givenBy: 'Dr. Reyes',
                status
              }
            ]
          : [],
        dewormings:
          k === 0
            ? [
                {
                  id: `DW-${petCounter}-1`,
                  name: 'Deworming',
                  dateGiven: '2026-09-02',
                  nextDue: '2026-12-20',
                  batchNo: 'DW-2609',
                  givenBy: 'Dr. Reyes',
                  status: 'Up to date'
                }
              ]
            : [],
        castrations: []
      })
    }

    const livestock = []
    if (i === 0 || rng() < 0.35) {
      const groupCount = i === 0 ? 3 : 1
      for (let g = 0; g < groupCount; g++) {
        const lt = LIVESTOCK_TYPES[(i + g) % LIVESTOCK_TYPES.length]
        const headCount = ri(2, 6)
        livestock.push({
          id: `${lt.prefix}-2026-${String(i * 10 + g + 1).padStart(4, '0')}`,
          tag: `${lt.prefix}-${2026}-${String(i * 10 + g + 1).padStart(3, '0')}`,
          category: 'livestock',
          species: lt.species,
          breed: lt.breed,
          sex: rng() < 0.5 ? 'Male' : 'Female',
          color: pk(['Gray', 'Brown', 'Black', 'White']),
          dob: `2024-${String(ri(1, 12)).padStart(2, '0')}-11`,
          headCount,
          status: g === 0 && i === 0 ? 'Overdue' : 'Up to date',
          vaccines:
            g === 0
              ? [
                  {
                    id: `LVX-${i}-${g}`,
                    name:
                      lt.species === 'Cattle'
                        ? 'Anthrax vaccine'
                        : 'Hog cholera vaccine',
                    dateGiven: '2025-10-15',
                    nextDue: i === 0 ? '2026-10-15' : '2027-02-15',
                    batchNo: 'AN-2510',
                    givenBy: 'Dr. Maria Santos',
                    status: i === 0 ? 'Overdue' : 'Up to date'
                  }
                ]
              : [],
          dewormings: []
        })
      }
    }

    clients.push({
      id: clientId,
      name: fullName,
      gender: preset?.gender || (rng() < 0.5 ? 'M' : 'F'),
      contact:
        preset?.contact || `09${ri(17, 39)} ${ri(100, 999)} ${ri(1000, 9999)}`,
      barangay,
      address: `${purok}, ${barangay}, Tagum City, Davao del Norte`,
      dob: `${ri(1965, 2000)}-${String(ri(1, 12)).padStart(2, '0')}-${String(ri(1, 28)).padStart(2, '0')}`,
      active: preset ? preset.active : rng() > 0.12,
      registeredAt: regDate,
      pets,
      livestock
    })
  }

  return clients
}

export function createDocumentsSeed() {
  return [
    {
      id: 'DOC-2026-001',
      clientId: 'CL-2026-0001',
      clientName: 'Juan Dela Cruz',
      petId: 'TCV-2026-0001',
      petName: 'Bantay',
      petSubtitle: 'Dog · Aspin · Pet',
      title: 'Pet health booklet',
      description:
        'Vaccination record · Pet information · Belongs to Bantay (Dog · Aspin)',
      submittedAt: '2026-12-08',
      status: 'pending',
      reason: ''
    },
    {
      id: 'DOC-2026-002',
      clientId: 'CL-2026-0002',
      clientName: 'Maria Santos',
      petId: 'TCV-2026-0004',
      petName: 'Hunter',
      petSubtitle: 'Dog · Labrador · Pet',
      title: 'Rabies immunization card',
      description: 'Private clinic rabies shot certificate for verification.',
      submittedAt: '2026-12-09',
      status: 'pending',
      reason: ''
    },
    {
      id: 'DOC-2026-003',
      clientId: 'CL-2026-0004',
      clientName: 'Angelica Reyes',
      petId: 'TCV-2026-0008',
      petName: 'Misty',
      petSubtitle: 'Cat · Puspin · Pet',
      title: 'Ownership & vaccination slip',
      description: 'Barangay endorsement and previous deworming booklet.',
      submittedAt: '2026-12-09',
      status: 'pending',
      reason: ''
    }
  ]
}
