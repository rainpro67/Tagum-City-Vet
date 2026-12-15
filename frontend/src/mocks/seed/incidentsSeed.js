import { TAGUM_BARANGAYS } from '@/config/constants'

/**
 * Deterministic Incident Reports Seed (Normalized to Tagum City's 23 Barangays)
 */
export function createIncidentsSeed() {
  const byName = name =>
    TAGUM_BARANGAYS.find(b => b.name === name) || TAGUM_BARANGAYS[0]

  const items = [
    {
      id: 'INC-2026-0160',
      no: 'INC-2026-0160',
      date: '2026-12-10',
      ack: '',
      closed: '',
      st: 0,
      status: 'new',
      type: 'bite',
      typeIndex: 2,
      spec: '',
      animal: 'Dog',
      name: 'Juan Dela Cruz',
      contact: '0917 000 0000',
      barangay: 'Apokon',
      purok: 'Purok 2',
      landmark: 'Near Apokon Elementary School',
      details:
        'Unvaccinated loose dog bit a pedestrian along the school perimeter around 7:40 AM.',
      flag: '',
      off: false,
      clientId: 'CL-2026-0001'
    },
    {
      id: 'INC-2026-0159',
      no: 'INC-2026-0159',
      date: '2026-12-09',
      ack: '2026-12-09',
      closed: '',
      st: 1,
      status: 'acknowledged',
      type: 'outbreak',
      typeIndex: 3,
      spec: '',
      animal: 'Pig',
      name: 'Eduardo Macaraeg',
      contact: '0949 000 0004',
      barangay: 'La Filipina',
      purok: 'Purok 5',
      landmark: 'Behind La Filipina Covered Court',
      details:
        'Three backyard swine showing sudden loss of appetite and high fever over two days.',
      flag: '',
      off: false,
      clientId: 'CL-2026-0005'
    },
    {
      id: 'INC-2026-0158',
      no: 'INC-2026-0158',
      date: '2026-12-09',
      ack: '',
      closed: '',
      st: 0,
      status: 'new',
      type: 'stray',
      typeIndex: 0,
      spec: '',
      animal: 'Dog',
      name: 'Angelica Reyes',
      contact: '0935 000 0003',
      barangay: 'Mankilam',
      purok: 'Purok 1',
      landmark: 'Tagum City Hall Annex Gate',
      details:
        'Pack of 5 stray dogs roaming near parked tricycles and food stalls.',
      flag: '',
      off: false,
      clientId: 'CL-2026-0004'
    },
    {
      id: 'INC-2026-0157',
      no: 'INC-2026-0157',
      date: '2026-12-08',
      ack: '2026-12-08',
      closed: '2026-12-09',
      st: 2,
      status: 'resolved',
      type: 'sick_dead',
      typeIndex: 1,
      spec: '',
      animal: 'Cat',
      name: 'Maria Santos',
      contact: '0918 000 0001',
      barangay: 'Magugpo Poblacion',
      purok: 'Purok 4',
      landmark: 'Corner Rizal St. and Mabini St.',
      details:
        'Deceased stray cat found near drainage canal; retrieved for proper disposal.',
      flag: '',
      off: false,
      clientId: 'CL-2026-0002'
    },
    {
      id: 'INC-2026-0156',
      no: 'INC-2026-0156',
      date: '2026-12-07',
      ack: '',
      closed: '',
      st: 0,
      status: 'new',
      type: 'bite',
      typeIndex: 2,
      spec: '',
      animal: 'Dog',
      name: 'Carlos Mendoza',
      contact: '0961 000 0006',
      barangay: 'Visayan Village',
      purok: 'Purok 3',
      landmark: 'Near Public Market South Wing',
      details: 'Stray dog snapped at market vendor; dog remains in the area.',
      flag: '',
      off: false,
      clientId: 'CL-2026-0007'
    },
    {
      id: 'INC-2026-0155',
      no: 'INC-2026-0155',
      date: '2026-12-05',
      ack: '2026-12-06',
      closed: '',
      st: 1,
      status: 'acknowledged',
      type: 'sick_dead',
      typeIndex: 1,
      spec: '',
      animal: 'Goat',
      name: 'Jocelyn Bautista',
      contact: '0956 000 0005',
      barangay: 'Pagsabangan',
      purok: 'Purok 6',
      landmark: 'Along Barangay Farm Road',
      details:
        'Two goats limping with nasal discharge; owner requests field vet inspection.',
      flag: '',
      off: false,
      clientId: 'CL-2026-0006'
    },
    {
      id: 'INC-2026-0154',
      no: 'INC-2026-0154',
      date: '2026-12-03',
      ack: '2026-12-03',
      closed: '2026-12-04',
      st: 2,
      status: 'resolved',
      type: 'stray',
      typeIndex: 0,
      spec: '',
      animal: 'Dog',
      name: 'Liza Fernandez',
      contact: '0970 000 0007',
      barangay: 'San Miguel',
      purok: 'Purok 2',
      landmark: 'San Miguel Chapel Plaza',
      details:
        'Aggressive uncollared dog spotted chasing cyclists; captured and impounded.',
      flag: '',
      off: false,
      clientId: 'CL-2026-0008'
    },
    {
      id: 'INC-2026-0153',
      no: 'INC-2026-0153',
      date: '2026-12-02',
      ack: '2026-12-02',
      closed: '2026-12-02',
      st: 2,
      status: 'resolved',
      type: 'other',
      typeIndex: 4,
      spec: 'Abandoned litter',
      animal: 'Puppy',
      name: 'Grace Tan',
      contact: '0985 000 0009',
      barangay: 'Magugpo East',
      purok: 'Purok 5',
      landmark: 'Magugpo East Covered Court',
      details:
        'Four abandoned puppies found in a cardboard box beside court bleachers.',
      flag: '',
      off: false,
      clientId: 'CL-2026-0010'
    },
    {
      id: 'INC-2026-0152',
      no: 'INC-2026-0152',
      date: '2026-11-30',
      ack: '2026-11-30',
      closed: '2026-12-01',
      st: 2,
      status: 'resolved',
      type: 'stray',
      typeIndex: 0,
      spec: '',
      animal: 'Dog',
      name: 'Ramon Dela Pena',
      contact: '0977 000 0008',
      barangay: 'Madaum',
      purok: 'Purok 3',
      landmark: 'Madaum Barangay Hall',
      details: 'Repeated report matching INC-2026-0154 patrol log.',
      flag: 'dup',
      off: true,
      clientId: 'CL-2026-0009'
    },
    {
      id: 'INC-2026-0151',
      no: 'INC-2026-0151',
      date: '2026-11-28',
      ack: '2026-11-29',
      closed: '',
      st: 1,
      status: 'acknowledged',
      type: 'bite',
      typeIndex: 2,
      spec: '',
      animal: 'Dog',
      name: 'Roberto Villanueva',
      contact: '0927 000 0002',
      barangay: 'Cuambogan',
      purok: 'Purok 4',
      landmark: 'Cuambogan National High School',
      details:
        'Resident bitten on calf while jogging early morning; referred to ABTC and animal observed.',
      flag: '',
      off: false,
      clientId: 'CL-2026-0003'
    },
    {
      id: 'INC-2026-0150',
      no: 'INC-2026-0150',
      date: '2026-11-25',
      ack: '',
      closed: '',
      st: 0,
      status: 'new',
      type: 'sick_dead',
      typeIndex: 1,
      spec: '',
      animal: 'Cattle',
      name: 'Marlon Ocampo',
      contact: '0919 312 4401',
      barangay: 'Canocotan',
      purok: 'Purok 7',
      landmark: 'Near Canocotan Bridge',
      details:
        'Weakness and bloating reported in one tethered cow since yesterday.',
      flag: '',
      off: false,
      clientId: ''
    },
    {
      id: 'INC-2026-0149',
      no: 'INC-2026-0149',
      date: '2026-11-20',
      ack: '2026-11-20',
      closed: '2026-11-22',
      st: 2,
      status: 'resolved',
      type: 'outbreak',
      typeIndex: 3,
      spec: '',
      animal: 'Carabao',
      name: 'Dennis Tumulak',
      contact: '0920 884 1120',
      barangay: 'Magdum',
      purok: 'Purok 2',
      landmark: 'Magdum Rice Mill Area',
      details:
        'Suspected hemorrhagic septicemia symptoms in two draft carabaos; vaccinated and treated.',
      flag: '',
      off: false,
      clientId: ''
    }
  ]

  return items.map((item, idx) => {
    const b = byName(item.barangay)
    const jitterLat = ((idx % 5) - 2) * 0.0022
    const jitterLng = ((idx % 3) - 1) * 0.0025
    return {
      ...item,
      lat: Number((b.lat + jitterLat).toFixed(5)),
      lng: Number((b.lng + jitterLng).toFixed(5)),
      photos: []
    }
  })
}

export function createBannedReportersSeed() {
  return [
    {
      contact: '0999 111 2233',
      name: 'Unknown Prank Caller',
      why: 'Fake or prank',
      note: 'Submitted 4 fabricated bite alerts in New Balamban.',
      until: '2026-12-17',
      bannedAt: '2026-12-10'
    }
  ]
}
