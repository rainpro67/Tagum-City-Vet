/**
 * Events Seed Data
 * Uses ONLY the `Pending` -> `Published` -> `Completed` lifecycle (from events.html).
 */

export function createEventsSeed() {
  return [
    {
      id: 'EV-2026-001',
      name: 'Free Anti-Rabies Vaccination Day',
      type: 'Vaccination',
      program: 'vaccination',
      date: '2026-12-10',
      startTime: '08:00',
      endTime: '16:00',
      location: 'Magugpo East Covered Court',
      barangay: 'Magugpo East',
      maxRegistrants: 150,
      veterinarian: 'Dr. Assel Rhaine Doydora',
      medicine: 'Anti-rabies vaccine',
      lotNo: 'RB-2026-0801',
      lotType: 'Vaccine',
      status: 'Published',
      servedCount: 34,
      registrations: [
        {
          id: 'REG-001',
          clientId: 'CL-2026-0001',
          clientName: 'Juan Dela Cruz',
          contact: '0917 000 0000',
          address: 'Purok 2, Apokon, Tagum City',
          registeredAt: '2026-12-08',
          status: 'Pending',
          reason: '',
          animals: [
            {
              id: 'TCV-2026-0001',
              name: 'Bantay',
              species: 'Dog',
              breed: 'Aspin',
              sex: 'Male',
              color: 'Bicolor',
              dob: '2023-03-14',
              category: 'Pet',
              status: 'Pending',
              reason: ''
            },
            {
              id: 'TCV-2026-0002',
              name: 'Mingming',
              species: 'Cat',
              breed: 'Puspin',
              sex: 'Female',
              color: 'Gray',
              dob: '2024-06-02',
              category: 'Pet',
              status: 'Pending',
              reason: ''
            }
          ]
        },
        {
          id: 'REG-002',
          clientId: 'CL-2026-0003',
          clientName: 'Roberto Villanueva',
          contact: '0927 000 0002',
          address: 'Purok 4, Visayan Village, Tagum City',
          registeredAt: '2026-12-08',
          status: 'Approved',
          reason: '',
          animals: [
            {
              id: 'TCV-2026-0006',
              name: 'Max',
              species: 'Dog',
              breed: 'Aspin',
              sex: 'Male',
              color: 'Black',
              dob: '2023-05-10',
              category: 'Pet',
              status: 'Approved',
              reason: ''
            },
            {
              id: 'TCV-2026-0007',
              name: 'Bella',
              species: 'Dog',
              breed: 'Shih Tzu',
              sex: 'Female',
              color: 'White',
              dob: '2022-09-01',
              category: 'Pet',
              status: 'Approved',
              reason: ''
            }
          ]
        },
        {
          id: 'REG-003',
          clientId: 'CL-2026-0004',
          clientName: 'Angelica Reyes',
          contact: '0935 000 0003',
          address: 'Purok 1, Mankilam, Tagum City',
          registeredAt: '2026-12-07',
          status: 'Completed',
          reason: '',
          animals: [
            {
              id: 'TCV-2026-0008',
              name: 'Luna',
              species: 'Cat',
              breed: 'Puspin',
              sex: 'Female',
              color: 'Orange tabby',
              dob: '2024-07-20',
              category: 'Pet',
              status: 'Approved',
              reason: ''
            }
          ]
        },
        {
          id: 'REG-004',
          clientId: 'CL-2026-0008',
          clientName: 'Liza Fernandez',
          contact: '0970 000 0007',
          address: 'Purok 6, San Miguel, Tagum City',
          registeredAt: '2026-12-07',
          status: 'Cancelled',
          reason: 'Schedule conflict.',
          animals: [
            {
              id: 'TCV-2026-0016',
              name: 'Rocky',
              species: 'Dog',
              breed: 'Beagle',
              sex: 'Male',
              color: 'Brown',
              dob: '2023-01-05',
              category: 'Pet',
              status: 'Pending',
              reason: ''
            }
          ]
        }
      ]
    },
    {
      id: 'EV-2026-002',
      name: 'Livestock Deworming & Vitamin Drive',
      type: 'Deworming',
      program: 'livestock',
      date: '2026-12-11',
      startTime: '07:00',
      endTime: '15:00',
      location: 'Apokon Barangay Hall',
      barangay: 'Apokon',
      maxRegistrants: 80,
      veterinarian: 'Dr. Maria Santos',
      medicine: 'Dewormer',
      lotNo: 'IV-2026-0220',
      lotType: 'Deworming',
      status: 'Published',
      servedCount: 21,
      registrations: [
        {
          id: 'REG-005',
          clientId: 'CL-2026-0001',
          clientName: 'Juan Dela Cruz',
          contact: '0917 000 0000',
          address: 'Purok 2, Apokon, Tagum City',
          registeredAt: '2026-12-09',
          status: 'Pending',
          reason: '',
          animals: [
            {
              id: 'KB-2026-0001',
              name: 'Tag KB-001',
              species: 'Cattle',
              breed: 'Brahman cross',
              sex: 'Male',
              color: 'Gray',
              dob: '2023-02-11',
              category: 'Livestock',
              status: 'Pending',
              reason: ''
            }
          ]
        },
        {
          id: 'REG-006',
          clientId: 'CL-2026-0005',
          clientName: 'Eduardo Macaraeg',
          contact: '0949 000 0004',
          address: 'Purok 3, La Filipina, Tagum City',
          registeredAt: '2026-12-09',
          status: 'Approved',
          reason: '',
          animals: [
            {
              id: 'CB-2026-0041',
              name: 'Tag CB-041',
              species: 'Carabao',
              breed: 'Native',
              sex: 'Male',
              color: 'Black',
              dob: '2022-04-12',
              category: 'Livestock',
              status: 'Approved',
              reason: ''
            }
          ]
        }
      ]
    },
    {
      id: 'EV-2026-003',
      name: 'Free Kapon (Castration & Spay) Day',
      type: 'Castration',
      program: 'castration',
      date: '2026-12-15',
      startTime: '08:00',
      endTime: '12:00',
      location: 'Visayan Village Covered Court',
      barangay: 'Visayan Village',
      maxRegistrants: 40,
      veterinarian: 'Dr. Rogelio Dela Cruz',
      medicine: 'Anesthesia',
      lotNo: 'AN-2026-0310',
      lotType: 'Anesthesia',
      status: 'Pending',
      servedCount: 0,
      registrations: []
    },
    {
      id: 'EV-2026-004',
      name: 'City Hall Mass Rabies Immunization',
      type: 'Vaccination',
      program: 'vaccination',
      date: '2026-12-22',
      startTime: '08:00',
      endTime: '16:00',
      location: 'Tagum City Hall Grounds',
      barangay: 'Apokon',
      maxRegistrants: 120,
      veterinarian: 'Dr. Jennifer Bacalso',
      medicine: 'Anti-rabies vaccine',
      lotNo: 'RB-2026-0412',
      lotType: 'Vaccine',
      status: 'Pending',
      servedCount: 0,
      registrations: []
    },
    {
      id: 'EV-2026-005',
      name: 'Mankilam Barangay Rabies Round',
      type: 'Vaccination',
      program: 'vaccination',
      date: '2026-11-18',
      startTime: '08:00',
      endTime: '16:00',
      location: 'Mankilam Barangay Hall',
      barangay: 'Mankilam',
      maxRegistrants: 100,
      veterinarian: 'Dr. Assel Rhaine Doydora',
      medicine: 'Anti-rabies vaccine',
      lotNo: 'RB-2026-0208',
      lotType: 'Vaccine',
      status: 'Completed',
      servedCount: 94,
      registrations: [
        {
          id: 'REG-007',
          clientId: 'CL-2026-0004',
          clientName: 'Angelica Reyes',
          contact: '0935 000 0003',
          address: 'Purok 1, Mankilam, Tagum City',
          registeredAt: '2026-11-15',
          status: 'Completed',
          reason: '',
          animals: [
            {
              id: 'TCV-2026-0009',
              name: 'Bruno',
              species: 'Dog',
              breed: 'Aspin',
              sex: 'Male',
              color: 'Brown',
              dob: '2023-01-12',
              category: 'Pet',
              status: 'Approved',
              reason: ''
            }
          ]
        }
      ]
    },
    {
      id: 'EV-2026-006',
      name: 'Madaum Swine Vitamin Support',
      type: 'Deworming',
      program: 'livestock',
      date: '2026-11-08',
      startTime: '08:00',
      endTime: '15:00',
      location: 'Madaum Covered Court',
      barangay: 'Madaum',
      maxRegistrants: 60,
      veterinarian: 'Dr. Maria Santos',
      medicine: 'Ivermectin',
      lotNo: 'VB-2026-0130',
      lotType: 'Deworming',
      status: 'Completed',
      servedCount: 52,
      registrations: []
    }
  ]
}
