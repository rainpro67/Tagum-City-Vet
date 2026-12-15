/**
 * Field Reports Seed Data (F-VET-11 Vaccination, Castration Log, Livestock Drugs & Meds Liquidation)
 * Normalized to Tagum City's 23 barangays and matched to client/animal seed IDs.
 */

export function createReportsSeed() {
  const vaccination = [
    {
      id: 'RPT-VAC-001',
      date: '2026-12-10',
      clientId: 'CL-2026-0001',
      client: 'Juan Dela Cruz',
      sex: 'M',
      bday: '1986-04-12',
      contact: '0917 000 0000',
      purok: 'Purok 2',
      barangay: 'Apokon',
      pet: {
        name: 'Bantay',
        species: 'Dog',
        breed: 'Aspin',
        sex: 'M',
        age: '3y 8m',
        color: 'Bicolor'
      },
      event: 'Free Anti-Rabies Vaccination Day',
      province: 'Davao del Norte',
      city: 'Tagum City',
      source: 'LGU Purchase',
      lotNo: 'RB-2026-0801',
      expiryDate: '2027-10-26',
      vaccinator: 'Dr. Assel Rhaine Doydora',
      technician: 'Jennifer Bacalso',
      reason: 'Mass Barangay Vaccination'
    },
    {
      id: 'RPT-VAC-002',
      date: '2026-12-09',
      clientId: 'CL-2026-0003',
      client: 'Roberto Villanueva',
      sex: 'M',
      bday: '1979-08-19',
      contact: '0927 000 0002',
      purok: 'Purok 4',
      barangay: 'Visayan Village',
      pet: {
        name: 'Max',
        species: 'Dog',
        breed: 'Aspin',
        sex: 'M',
        age: '3y 7m',
        color: 'Black'
      },
      event: 'Free Anti-Rabies Vaccination Day',
      province: 'Davao del Norte',
      city: 'Tagum City',
      source: 'LGU Purchase',
      lotNo: 'RB-2026-0801',
      expiryDate: '2027-10-26',
      vaccinator: 'Dr. Assel Rhaine Doydora',
      technician: 'Jennifer Bacalso',
      reason: 'Mass Barangay Vaccination'
    },
    {
      id: 'RPT-VAC-003',
      date: '2026-12-08',
      clientId: 'CL-2026-0004',
      client: 'Angelica Reyes',
      sex: 'F',
      bday: '1993-02-23',
      contact: '0935 000 0003',
      purok: 'Purok 1',
      barangay: 'Mankilam',
      pet: {
        name: 'Luna',
        species: 'Cat',
        breed: 'Puspin',
        sex: 'F',
        age: '1y 10m',
        color: 'Gray tabby'
      },
      event: 'Walk-in Clinic Vaccination',
      province: 'Davao del Norte',
      city: 'Tagum City',
      source: 'DA-RFO XI Allocation',
      lotNo: 'RB-2026-0412',
      expiryDate: '2027-07-08',
      vaccinator: 'Dr. Assel Rhaine Doydora',
      technician: 'Johnrey Turing Ubay',
      reason: 'Walk-in Request'
    },
    {
      id: 'RPT-VAC-004',
      date: '2026-12-06',
      clientId: 'CL-2026-0008',
      client: 'Liza Fernandez',
      sex: 'F',
      bday: '1990-11-03',
      contact: '0970 000 0007',
      purok: 'Purok 2',
      barangay: 'San Miguel',
      pet: {
        name: 'Brownie',
        species: 'Dog',
        breed: 'Mixed',
        sex: 'M',
        age: '2y 5m',
        color: 'Brown, white chest'
      },
      event: 'Barangay Outreach - San Miguel',
      province: 'Davao del Norte',
      city: 'Tagum City',
      source: 'LGU Purchase',
      lotNo: 'RB-2026-0801',
      expiryDate: '2027-10-26',
      vaccinator: 'Dr. Assel Rhaine Doydora',
      technician: 'Jennifer Bacalso',
      reason: 'Annual Booster'
    },
    {
      id: 'RPT-VAC-005',
      date: '2026-12-04',
      clientId: 'CL-2026-0002',
      client: 'Maria Santos',
      sex: 'F',
      bday: '1988-06-15',
      contact: '0918 000 0001',
      purok: 'Purok 4',
      barangay: 'Magugpo Poblacion',
      pet: {
        name: 'Bella',
        species: 'Dog',
        breed: 'Shih Tzu',
        sex: 'F',
        age: '4y 3m',
        color: 'White'
      },
      event: 'Walk-in Clinic Vaccination',
      province: 'Davao del Norte',
      city: 'Tagum City',
      source: 'DA-RFO XI Allocation',
      lotNo: 'RB-2026-0412',
      expiryDate: '2027-07-08',
      vaccinator: 'Dr. Assel Rhaine Doydora',
      technician: 'Jennifer Bacalso',
      reason: 'Walk-in Request'
    },
    {
      id: 'RPT-VAC-006',
      date: '2026-12-02',
      clientId: 'CL-2026-0007',
      client: 'Carlos Mendoza',
      sex: 'M',
      bday: '1981-09-29',
      contact: '0961 000 0006',
      purok: 'Purok 3',
      barangay: 'Apokon',
      pet: {
        name: 'Rocky',
        species: 'Dog',
        breed: 'Aspin',
        sex: 'M',
        age: '5y 1m',
        color: 'Tan, black muzzle'
      },
      event: 'Free Anti-Rabies Vaccination Day',
      province: 'Davao del Norte',
      city: 'Tagum City',
      source: 'LGU Purchase',
      lotNo: 'RB-2026-0801',
      expiryDate: '2027-10-26',
      vaccinator: 'Dr. Assel Rhaine Doydora',
      technician: 'Johnrey Turing Ubay',
      reason: 'Mass Barangay Vaccination'
    }
  ]

  const castration = [
    {
      id: 'RPT-CAS-001',
      date: '2026-12-09',
      clientId: 'CL-2026-0001',
      client: 'Juan Dela Cruz',
      sex: 'M',
      contact: '0917 000 0000',
      purok: 'Purok 2',
      barangay: 'Apokon',
      pet: {
        name: 'Brownie',
        species: 'Dog',
        breed: 'Shih Tzu',
        sex: 'M',
        age: '2 yrs'
      },
      staff: 'Dr. Assel Rhaine Doydora / Rogelio Dela Cruz',
      event: 'Mobile Spay & Neuter Drive',
      remarks: 'Neuter'
    },
    {
      id: 'RPT-CAS-002',
      date: '2026-12-08',
      clientId: 'CL-2026-0004',
      client: 'Angelica Reyes',
      sex: 'F',
      contact: '0935 000 0003',
      purok: 'Purok 1',
      barangay: 'Mankilam',
      pet: {
        name: 'Mingming',
        species: 'Cat',
        breed: 'Puspin',
        sex: 'F',
        age: '1 yr 6 mos'
      },
      staff: 'Dr. Assel Rhaine Doydora / Christine Olavidez',
      event: 'Mobile Spay & Neuter Drive',
      remarks: 'Spay'
    },
    {
      id: 'RPT-CAS-003',
      date: '2026-12-05',
      clientId: 'CL-2026-0010',
      client: 'Grace Tan',
      sex: 'F',
      contact: '0985 000 0009',
      purok: 'Purok 5',
      barangay: 'Pandapan',
      pet: {
        name: 'Milo',
        species: 'Cat',
        breed: 'Puspin',
        sex: 'M',
        age: '1 yr 2 mos'
      },
      staff: 'Dr. Assel Rhaine Doydora / Rogelio Dela Cruz',
      event: 'Clinic Surgery Schedule',
      remarks: 'Neuter'
    },
    {
      id: 'RPT-CAS-004',
      date: '2026-12-03',
      clientId: 'CL-2026-0005',
      client: 'Eduardo Macaraeg',
      sex: 'M',
      contact: '0949 000 0004',
      purok: 'Purok 5',
      barangay: 'La Filipina',
      pet: {
        name: 'Daisy',
        species: 'Dog',
        breed: 'Aspin',
        sex: 'F',
        age: '2 yrs 4 mos'
      },
      staff: 'Dr. Assel Rhaine Doydora / Christine Olavidez',
      event: 'Clinic Surgery Schedule',
      remarks: 'Spay'
    }
  ]

  const livestock = [
    {
      id: 'RPT-LIV-001',
      date: '2026-12-09',
      clientId: 'CL-2026-0005',
      client: 'Eduardo Macaraeg',
      sex: 'M',
      purok: 'Purok 5',
      barangay: 'La Filipina',
      event: 'Livestock Deworming & Vitamin Outreach',
      staff: 'Maria Santos',
      counts: {
        Swine: 8,
        Cattle: 2,
        Goat: 4,
        Carabao: 1,
        Horse: 0,
        Poultry: 15,
        Dog: 0,
        Cat: 0,
        Others: 0
      },
      drugs:
        'Albendazole 10% (200 mL), Vitamin B-Complex (2 vials), Oxytetracycline LA (1 bottle)'
    },
    {
      id: 'RPT-LIV-002',
      date: '2026-12-07',
      clientId: 'CL-2026-0006',
      client: 'Jocelyn Bautista',
      sex: 'F',
      purok: 'Purok 6',
      barangay: 'Pagsabangan',
      event: 'Barangay Livestock Health Check',
      staff: 'Maria Santos',
      counts: {
        Swine: 3,
        Cattle: 0,
        Goat: 6,
        Carabao: 2,
        Horse: 0,
        Poultry: 0,
        Dog: 1,
        Cat: 0,
        Others: 0
      },
      drugs: 'Ivermectin 1% (50 mL), Multivitamins ADE (1 bottle)'
    },
    {
      id: 'RPT-LIV-003',
      date: '2026-12-04',
      clientId: 'CL-2026-0001',
      client: 'Juan Dela Cruz',
      sex: 'M',
      purok: 'Purok 2',
      barangay: 'Apokon',
      event: 'Barangay Livestock Health Check',
      staff: 'Maria Santos',
      counts: {
        Swine: 4,
        Cattle: 3,
        Goat: 5,
        Carabao: 0,
        Horse: 0,
        Poultry: 20,
        Dog: 0,
        Cat: 0,
        Others: 0
      },
      drugs:
        'Hog Cholera Vaccine (1 vial), Albendazole 10% (120 mL), Iron Dextran (50 mL)'
    },
    {
      id: 'RPT-LIV-004',
      date: '2026-12-01',
      clientId: 'CL-2026-0009',
      client: 'Ramon Dela Pena',
      sex: 'M',
      purok: 'Purok 3',
      barangay: 'Madaum',
      event: 'Carabao & Cattle Haemorrhagic Septicemia Drive',
      staff: 'Maria Santos',
      counts: {
        Swine: 0,
        Cattle: 4,
        Goat: 2,
        Carabao: 3,
        Horse: 1,
        Poultry: 0,
        Dog: 0,
        Cat: 0,
        Others: 0
      },
      drugs: 'Anthrax / HemSep Vaccine (2 vials), Vitamin B-Complex (1 vial)'
    }
  ]

  return { vaccination, castration, livestock }
}
