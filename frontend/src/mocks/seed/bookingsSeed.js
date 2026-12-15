/**
 * Bookings & Schedule Seed Data (Normalized to Tagum City)
 */

export function createScheduleSeed() {
  return {
    '2026-12-10': [8, 9, 10, 13, 14, 15, 16],
    '2026-12-11': [8, 9, 10, 13, 14],
    '2026-12-14': [8, 9, 10, 13, 14, 15, 16],
    '2026-12-15': [8, 9, 10]
  }
}

export function createBookingsSeed() {
  return [
    {
      id: 'BK-2026-0001',
      clientId: 'CL-2026-0001',
      clientName: 'Juan Dela Cruz',
      where: 'Clinic',
      location: 'City Vet Office · Main Clinic',
      service: 'Vaccination',
      date: '2026-12-10',
      hour: 9,
      status: 'Approved',
      contact: '0917 000 0000',
      address: 'Purok 2, Apokon, Tagum City',
      reason: '',
      cancelledBy: '',
      notes: '',
      animals: [
        {
          id: 'TCV-2026-0001',
          name: 'Bantay',
          species: 'Dog',
          breed: 'Aspin',
          sex: 'Male',
          age: '3 yrs, 8 mos',
          status: 'approved'
        }
      ]
    },
    {
      id: 'BK-2026-0002',
      clientId: 'CL-2026-0002',
      clientName: 'Maria Santos',
      where: 'Home visit',
      location: 'Magugpo Poblacion',
      service: 'Check-up',
      date: '2026-12-10',
      hour: 13,
      status: 'Pending',
      contact: '0918 000 0001',
      address: 'Purok 4, Magugpo Poblacion, Tagum City',
      reason: '',
      cancelledBy: '',
      notes: 'Two puppies due for initial check-up.',
      animals: [
        {
          id: 'TCV-2026-0004',
          name: 'Hunter',
          species: 'Dog',
          breed: 'Labrador',
          sex: 'Male',
          age: '2 yrs',
          status: 'pending'
        },
        {
          id: 'TCV-2026-0005',
          name: 'Coco',
          species: 'Cat',
          breed: 'Puspin',
          sex: 'Female',
          age: '1 yr',
          status: 'pending'
        }
      ]
    },
    {
      id: 'BK-2026-0003',
      clientId: 'CL-2026-0004',
      clientName: 'Angelica Reyes',
      where: 'Home visit',
      location: 'Mankilam',
      service: 'Vaccination',
      date: '2026-12-11',
      hour: 10,
      status: 'Pending',
      contact: '0935 000 0003',
      address: 'Purok 1, Mankilam, Tagum City',
      reason: '',
      cancelledBy: '',
      notes: '',
      animals: [
        {
          id: 'TCV-2026-0008',
          name: 'Misty',
          species: 'Cat',
          breed: 'Puspin',
          sex: 'Female',
          age: '2 yrs',
          status: 'pending'
        },
        {
          id: 'TCV-2026-0009',
          name: 'Bruno',
          species: 'Dog',
          breed: 'Aspin',
          sex: 'Male',
          age: '3 yrs',
          status: 'pending'
        },
        {
          id: 'TCV-2026-0010',
          name: 'Milo',
          species: 'Cat',
          breed: 'Persian',
          sex: 'Male',
          age: '1 yr',
          status: 'pending'
        }
      ]
    },
    {
      id: 'BK-2026-0004',
      clientId: 'CL-2026-0006',
      clientName: 'Jocelyn Bautista',
      where: 'Clinic',
      location: 'City Vet Office · Main Clinic',
      service: 'Castration',
      date: '2026-12-11',
      hour: 14,
      status: 'Approved',
      contact: '0956 000 0005',
      address: 'Purok 5, Pagsabangan, Tagum City',
      reason: '',
      cancelledBy: '',
      notes: 'Fasting started at 10 PM prior.',
      animals: [
        {
          id: 'TCV-2026-0012',
          name: 'Max',
          species: 'Dog',
          breed: 'Aspin',
          sex: 'Male',
          age: '4 yrs',
          status: 'approved'
        }
      ]
    },
    {
      id: 'BK-2026-0005',
      clientId: 'CL-2026-0007',
      clientName: 'Carlos Mendoza',
      where: 'Clinic',
      location: 'City Vet Office · Main Clinic',
      service: 'Deworming',
      date: '2026-12-12',
      hour: 9,
      status: 'Completed',
      contact: '0961 000 0006',
      address: 'Purok 3, Apokon, Tagum City',
      reason: '',
      cancelledBy: '',
      notes: '',
      animals: [
        {
          id: 'TCV-2026-0014',
          name: 'Daisy',
          species: 'Dog',
          breed: 'Shih Tzu',
          sex: 'Female',
          age: '2 yrs',
          status: 'approved'
        }
      ]
    },
    {
      id: 'BK-2026-0006',
      clientId: 'CL-2026-0008',
      clientName: 'Liza Fernandez',
      where: 'Clinic',
      location: 'City Vet Office · Main Clinic',
      service: 'Deworming',
      date: '2026-12-14',
      hour: 13,
      status: 'Cancelled',
      contact: '0970 000 0007',
      address: 'Purok 6, San Miguel, Tagum City',
      reason: 'Client has a schedule conflict.',
      cancelledBy: 'client',
      notes: '',
      animals: [
        {
          id: 'TCV-2026-0016',
          name: 'Rocky',
          species: 'Dog',
          breed: 'Beagle',
          sex: 'Male',
          age: '3 yrs',
          status: 'pending'
        }
      ]
    },
    {
      id: 'BK-2026-0007',
      clientId: 'CL-2026-0010',
      clientName: 'Grace Tan',
      where: 'Home visit',
      location: 'Pandapan',
      service: 'Vaccination',
      date: '2026-12-14',
      hour: 15,
      status: 'Pending',
      contact: '0985 000 0009',
      address: 'Purok 2, Pandapan, Tagum City',
      reason: '',
      cancelledBy: '',
      notes: '',
      animals: [
        {
          id: 'TCV-2026-0018',
          name: 'Bella',
          species: 'Dog',
          breed: 'Aspin',
          sex: 'Female',
          age: '2 yrs',
          status: 'pending'
        }
      ]
    }
  ]
}
