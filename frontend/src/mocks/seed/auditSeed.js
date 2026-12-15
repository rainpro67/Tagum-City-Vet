/**
 * Immutable Audit Log Seed Entries (Tagum City Veterinary Office)
 */
export function createAuditSeed() {
  return [
    {
      id: 'AUD-1012',
      at: '2026-12-10T08:12:00+08:00',
      user: 'Dr. Assel Rhaine Doydora',
      role: 'Head admin',
      area: 'Events',
      action: 'Published event',
      target: 'Free Anti-Rabies Vaccination Day',
      detail:
        'Event opened for Brgy. Magugpo East registration (max 150 registrants).'
    },
    {
      id: 'AUD-1011',
      at: '2026-12-10T07:55:00+08:00',
      user: 'Jennifer Bacalso',
      role: 'Vaccination admin',
      area: 'Stocks',
      action: 'Restocked batch',
      target: 'Anti-rabies vaccine · RB-2026-0801',
      detail: 'Added +100 vials from LGU Purchase; new balance 300 vials.'
    },
    {
      id: 'AUD-1010',
      at: '2026-12-09T16:40:00+08:00',
      user: 'Maria Santos',
      role: 'Livestock admin',
      area: 'Incidents',
      action: 'Marked in progress',
      target: 'INC-2026-0159 · Brgy. La Filipina',
      detail: 'Dispatched livestock quarantine team to Purok 5.'
    },
    {
      id: 'AUD-1009',
      at: '2026-12-09T15:18:00+08:00',
      user: 'Aldrin Ocampo',
      role: 'Encoder',
      area: 'Bookings',
      action: 'Approved booking',
      target: 'BK-2026-0001 · Juan Dela Cruz',
      detail: 'Scheduled clinic vaccination at 9:00 AM for Bantay.'
    },
    {
      id: 'AUD-1008',
      at: '2026-12-09T11:30:00+08:00',
      user: 'Rogelio Dela Cruz',
      role: 'Castration admin',
      area: 'Reports',
      action: 'Exported Castration Log',
      target: 'December 2026 Castration Summary',
      detail: 'Generated printable A4 landscape summary (.xlsx).'
    },
    {
      id: 'AUD-1007',
      at: '2026-12-08T14:25:00+08:00',
      user: 'Dr. Assel Rhaine Doydora',
      role: 'Head admin',
      area: 'Client Records',
      action: 'Verified animal record',
      target: 'CL-2026-0004 · Angelica Reyes',
      detail: 'Verified residency ID and updated pet registry.'
    },
    {
      id: 'AUD-1006',
      at: '2026-12-08T09:10:00+08:00',
      user: 'Dr. Assel Rhaine Doydora',
      role: 'Head admin',
      area: 'Settings',
      action: 'Updated role permissions',
      target: 'Averil Santillan',
      detail: 'Invited encoder with Vaccination and Livestock record access.'
    },
    {
      id: 'AUD-1005',
      at: '2026-12-07T10:05:00+08:00',
      user: 'Jennifer Bacalso',
      role: 'Vaccination admin',
      area: 'Heat Map',
      action: 'Submitted field incident',
      target: 'Brgy. Visayan Village · Bite',
      detail: 'Logged stray dog bite near Public Market South Wing.'
    }
  ]
}
