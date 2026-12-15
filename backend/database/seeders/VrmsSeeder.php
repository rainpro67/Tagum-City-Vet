<?php

namespace Database\Seeders;

use App\Models\Animal;
use App\Models\AuditLog;
use App\Models\Barangay;
use App\Models\Booking;
use App\Models\Client;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Incident;
use App\Models\ServiceRecord;
use App\Models\StockBatch;
use App\Models\StockItem;
use App\Models\StockLog;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class VrmsSeeder extends Seeder
{
    public const BARANGAYS = [
        ['name' => 'Apokon', 'lat' => 7.4122, 'lng' => 125.8279],
        ['name' => 'Bincungan', 'lat' => 7.3812, 'lng' => 125.7639],
        ['name' => 'Busaon', 'lat' => 7.3678, 'lng' => 125.7775],
        ['name' => 'Canocotan', 'lat' => 7.4058, 'lng' => 125.7731],
        ['name' => 'Cuambogan', 'lat' => 7.4936, 'lng' => 125.7927],
        ['name' => 'La Filipina', 'lat' => 7.4750, 'lng' => 125.8135],
        ['name' => 'Liboganon', 'lat' => 7.3472, 'lng' => 125.7649],
        ['name' => 'Madaum', 'lat' => 7.3800, 'lng' => 125.8175],
        ['name' => 'Magdum', 'lat' => 7.4746, 'lng' => 125.8369],
        ['name' => 'Magugpo East', 'lat' => 7.4494, 'lng' => 125.8243],
        ['name' => 'Magugpo North', 'lat' => 7.4628, 'lng' => 125.8229],
        ['name' => 'Magugpo Poblacion', 'lat' => 7.4470, 'lng' => 125.8117],
        ['name' => 'Magugpo South', 'lat' => 7.4488, 'lng' => 125.8029],
        ['name' => 'Magugpo West', 'lat' => 7.4578, 'lng' => 125.8117],
        ['name' => 'Mankilam', 'lat' => 7.4608, 'lng' => 125.7861],
        ['name' => 'New Balamban', 'lat' => 7.4980, 'lng' => 125.8559],
        ['name' => 'Nueva Fuerza', 'lat' => 7.4988, 'lng' => 125.8203],
        ['name' => 'Pagsabangan', 'lat' => 7.4832, 'lng' => 125.7606],
        ['name' => 'Pandapan', 'lat' => 7.4846, 'lng' => 125.8649],
        ['name' => 'San Agustin', 'lat' => 7.4970, 'lng' => 125.8292],
        ['name' => 'San Isidro', 'lat' => 7.3837, 'lng' => 125.7831],
        ['name' => 'San Miguel', 'lat' => 7.4390, 'lng' => 125.7746],
        ['name' => 'Visayan Village', 'lat' => 7.4176, 'lng' => 125.8051],
    ];

    public function run(): void
    {
        $this->seedBarangays();

        if (User::exists()) {
            return;
        }

        $head = $this->seedUsers();
        $clients = $this->seedClientsAndAnimals();
        $events = $this->seedEvents($clients);
        $bookings = $this->seedBookings($clients);
        $this->seedServiceRecords($clients, $events, $bookings);
        $this->seedStocks();
        $this->seedIncidents();
        $this->seedAuditLogs($head);
    }

    private function seedBarangays(): void
    {
        foreach (self::BARANGAYS as $b) {
            Barangay::firstOrCreate(
                ['name' => $b['name']],
                ['latitude' => $b['lat'], 'longitude' => $b['lng']],
            );
        }
    }

    private function seedUsers(): User
    {
        $password = Hash::make('Admin@12345');

        $head = User::create([
            'name' => 'Head Admin',
            'email' => 'admin@yourcity.gov',
            'password' => $password,
            'role' => 'head',
            'role_label' => User::ROLES['head'],
            'status' => 'active',
            'permissions' => User::defaultPermissionsForRole('head'),
            'last_login_at' => now()->subMinutes(15),
        ]);

        $staff = [
            ['Dr. Assel Doydora', 'admin@tagumvet.gov.ph', 'head', 'active'],
            ['Maria Santos', 'maria.santos@tagumvet.gov.ph', 'liv', 'active'],
            ['Rogelio Dela Cruz', 'rogelio.delacruz@tagumvet.gov.ph', 'cas', 'active'],
            ['Jennifer Bacalso', 'jennifer.bacalso@tagumvet.gov.ph', 'vac', 'active'],
            ['Aldrin Ocampo', 'aldrin.ocampo@tagumvet.gov.ph', 'cus', 'active'],
            ['Edwin Ramirez', 'edwin.ramirez@tagumvet.gov.ph', 'cas', 'pending'],
        ];

        foreach ($staff as [$name, $email, $role, $status]) {
            User::create([
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'role' => $role,
                'role_label' => User::ROLES[$role],
                'status' => $status,
                'permissions' => User::defaultPermissionsForRole($role),
                'last_login_at' => $status === 'active' ? now()->subHours(rand(2, 48)) : null,
            ]);
        }

        return $head;
    }

    private function seedClientsAndAnimals(): array
    {
        $seedClients = [
            ['Juan Dela Cruz', '0917 000 0000', 'Apokon', 'Purok 1, Apokon', 'M', '1985-06-15', [
                ['pet', 'PET-2026-0001', 'Bantay', 'Dog', 'Aspin', 'M', '2023-03-14', '3 yrs', 'Brown, white chest', 1, false, 'approved'],
                ['pet', 'PET-2026-0002', 'Mingming', 'Cat', 'Puspin', 'F', '2024-06-10', '2 yrs', 'Gray tabby', 1, false, 'approved'],
                ['pet', 'PET-2026-0003', 'Brownie', 'Dog', 'Shih Tzu', 'M', '2025-02-01', '1 yr', 'Brown', 1, true, 'approved'],
            ]],
            ['Assel Rhaine Doydora', '0917 000 0001', 'Magugpo Poblacion', 'Purok 2, Magugpo Poblacion', 'F', '1992-03-21', [
                ['pet', 'PET-2026-0004', 'Luna', 'Cat', 'Puspin', 'F', '2024-05-01', '2 yrs', 'White', 1, true, 'approved'],
                ['pet', 'PET-2026-0005', 'Max', 'Dog', 'Aspin', 'M', '2025-04-12', '1 yr', 'Brown', 1, false, 'approved'],
                ['livestock', 'SW-101', 'Swine Herd A', 'Swine', 'Native', 'F', null, '8 mos', 'Black', 6, false, 'approved'],
            ]],
            ['Christine Olavidez', '0917 000 0002', 'Magdum', 'Purok 5, Magdum', 'F', '1990-09-08', [
                ['pet', 'PET-2026-0006', 'Lucky', 'Dog', 'Shih Tzu', 'M', '2026-03-01', '9 mos', 'Tricolor', 1, false, 'pending'],
                ['pet', 'PET-2026-0007', 'Mimi', 'Cat', 'Persian', 'F', '2025-07-15', '1 yr', 'Gray', 1, false, 'approved'],
            ]],
            ['Johnrey Ubay', '0917 000 0003', 'Busaon', 'Purok 8, Busaon', 'M', '1988-12-02', [
                ['pet', 'PET-2026-0008', 'Rambo', 'Dog', 'Aspin', 'M', '2022-08-20', '4 yrs', 'Black', 1, true, 'approved'],
                ['livestock', 'GT-204', 'Goat Flock', 'Goat', 'Native', 'M', null, '14 mos', 'Tan', 5, false, 'approved'],
            ]],
            ['Eli Samuel Torrenueva', '0917 000 0004', 'San Miguel', 'Purok 3, San Miguel', 'M', '1987-04-27', [
                ['pet', 'PET-2026-0009', 'Whitey', 'Cat', 'Puspin', 'F', '2025-01-19', '1 yr', 'White', 1, false, 'approved'],
                ['pet', 'PET-2026-0010', 'Titan', 'Dog', 'Labrador', 'M', '2024-09-03', '2 yrs', 'Golden yellow', 1, false, 'pending'],
                ['livestock', 'CB-301', 'Carabao Pair', 'Carabao', 'Native', 'M', null, '28 mos', 'Dark gray', 2, false, 'approved'],
            ]],
            ['Pedro Aquino', '0918 412 5509', 'Mankilam', 'Purok 4, Mankilam', 'M', '1979-11-11', [
                ['pet', 'PET-2026-0011', 'Hunter', 'Dog', 'Aspin', 'M', '2023-07-02', '3 yrs', 'Brindle', 1, false, 'approved'],
                ['livestock', 'CT-402', 'Cattle', 'Cattle', 'Brahman Mix', 'F', null, '20 mos', 'Fawn', 3, false, 'approved'],
            ]],
            ['Liza Mae Tumulak', '0927 891 3340', 'Visayan Village', 'Purok 6, Visayan Village', 'F', '1994-02-18', [
                ['pet', 'PET-2026-0012', 'Pepper', 'Dog', 'Golden retriever', 'F', '2024-02-14', '2 yrs', 'Golden yellow', 1, false, 'approved'],
                ['pet', 'PET-2026-0013', 'Misty', 'Cat', 'Siamese', 'F', '2025-06-21', '1 yr', 'White, cream ears', 1, false, 'approved'],
            ]],
            ['Carlo Villanueva', '0939 551 8821', 'La Filipina', 'Purok 2, La Filipina', 'M', '1982-08-30', [
                ['pet', 'PET-2026-0014', 'Bruno', 'Dog', 'Aspin', 'M', '2022-11-12', '4 yrs', 'Tan, black muzzle', 1, true, 'approved'],
                ['livestock', 'SW-509', 'Swine Pen 2', 'Swine', 'Large White', 'F', null, '10 mos', 'White', 8, false, 'approved'],
            ]],
            ['Rosa Bautista', '0917 645 9012', 'Madaum', 'Purok 1, Madaum', 'F', '1975-05-09', [
                ['pet', 'PET-2026-0015', 'Coco', 'Cat', 'Puspin', 'M', '2024-10-04', '2 yrs', 'Orange tabby', 1, false, 'approved'],
            ]],
            ['Marlon Reyes', '0920 334 7765', 'Magugpo East', 'Purok 7, Magugpo East', 'M', '1991-01-25', [
                ['pet', 'PET-2026-0016', 'Rocky', 'Dog', 'Chihuahua', 'M', '2025-03-17', '1 yr', 'Fawn, white paws', 1, false, 'approved'],
            ]],
        ];

        $clients = [];
        foreach ($seedClients as $i => [$name, $contact, $brgy, $addr, $sex, $bday, $animals]) {
            $client = Client::create([
                'client_code' => 'CL-2026-' . str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT),
                'name' => $name,
                'contact' => $contact,
                'barangay' => $brgy,
                'address' => $addr,
                'sex' => $sex,
                'birthday' => $bday,
                'registered_at' => now()->subDays(60 - $i * 4)->toDateString(),
            ]);

            foreach ($animals as [$cat, $code, $aname, $sp, $breed, $asex, $abday, $age, $col, $cnt, $cast, $app]) {
                Animal::create([
                    'client_id' => $client->id,
                    'category' => $cat,
                    'animal_code' => $code,
                    'name' => $aname,
                    'species' => $sp,
                    'breed' => $breed,
                    'sex' => $asex,
                    'birthday' => $abday,
                    'age_label' => $age,
                    'color' => $col,
                    'head_count' => $cnt,
                    'is_castrated' => $cast,
                    'approval_status' => $app,
                    'registered_at' => $client->registered_at,
                ]);
            }

            $clients[] = $client->load('animals');
        }

        return $clients;
    }

    private function seedEvents(array $clients): array
    {
        $defs = [
            ['RB-2026-0620', 'v', 'Free Rabies Vaccination Day', 'Ongoing', now()->toDateString(), '08:00 AM - 04:00 PM', 'Magugpo East Covered Court', 'Magugpo East', 'Dr. R. Santos', 'Eli Torrenueva', 'RB-2026-0620', 'LGU Purchase', '2030-07-22', 'Mass Rabies Vaccination', 60],
            ['CS-2026-0412', 'c', 'Free Castration Day', 'Ongoing', now()->addDays(2)->toDateString(), '08:00 AM - 03:00 PM', 'City Veterinary Clinic', 'Magugpo Poblacion', 'Dr. R. Santos', 'Assel Rhaine Doydora', 'KT-2503-044', 'LGU Purchase', '2028-09-15', 'Spay and Neuter Drive', 30],
            ['LV-2026-0305', 'l', 'Livestock Deworming & Vitamins', 'Ongoing', now()->addDays(5)->toDateString(), '07:30 AM - 02:00 PM', 'Visayan Village Gym', 'Visayan Village', 'Dr. A. Bendazde', 'Maria Santos', 'IV-2026-210', 'DA-RFO XI Allocation', '2028-06-30', 'Livestock Health Outreach', 45],
            ['RB-2026-0488', 'v', 'Barangay Rabies Round', 'Closed', now()->subDays(18)->toDateString(), '08:00 AM - 04:00 PM', 'Mankilam Barangay Hall', 'Mankilam', 'Dr. R. Santos', 'Lea Padilla', 'RB-2026-0488', 'LGU Purchase', '2029-12-15', 'Barangay Rabies Round', 80],
            ['CS-2026-0377', 'c', 'Spay and Neuter Drive', 'Closed', now()->subDays(28)->toDateString(), '08:00 AM - 03:00 PM', 'Apokon Covered Court', 'Apokon', 'Dr. R. Santos', 'Rogelio Dela Cruz', 'KT-2503-044', 'LGU Purchase', '2028-09-15', 'Community Spay/Neuter', 35],
            ['LV-2026-0211', 'l', 'Swine Vitamin Support', 'Closed', now()->subDays(40)->toDateString(), '08:00 AM - 02:00 PM', 'Madaum Covered Court', 'Madaum', 'Dr. A. Bendazde', 'Eli Torrenueva', 'VD-2026-102', 'LGU Purchase', '2028-11-20', 'Swine Nutrition Support', 40],
        ];

        $events = [];
        foreach ($defs as $idx => $d) {
            $event = Event::create([
                'event_code' => $d[0],
                'program' => $d[1],
                'title' => $d[2],
                'status' => $d[3],
                'event_date' => $d[4],
                'time_window' => $d[5],
                'location' => $d[6],
                'barangay' => $d[7],
                'veterinarian' => $d[8],
                'technician' => $d[9],
                'medicine_lot_no' => $d[10],
                'medicine_source' => $d[11],
                'medicine_expiry' => $d[12],
                'reason' => $d[13],
                'slots' => $d[14],
            ]);

            foreach (array_slice($clients, 0, 5) as $cIdx => $client) {
                $animalIds = $client->animals->take(2)->pluck('id')->all();
                EventRegistration::create([
                    'event_id' => $event->id,
                    'client_id' => $client->id,
                    'animal_ids' => $animalIds,
                    'status' => $event->status === 'Closed' ? 'Completed' : ($cIdx < 2 ? 'Pending' : 'Approved'),
                    'registered_at' => now()->subDays(5 - $cIdx),
                ]);
            }

            $events[] = $event;
        }

        return $events;
    }

    private function seedBookings(array $clients): array
    {
        $slots = ['08:00 AM - 09:00 AM', '09:00 AM - 10:00 AM', '10:00 AM - 11:00 AM', '01:00 PM - 02:00 PM', '02:00 PM - 03:00 PM'];
        $services = [
            ['v', 'Anti-rabies vaccination', 'City Veterinary Office'],
            ['c', 'Spay / neuter', 'City Veterinary Office'],
            ['l', 'Deworming and vitamins', 'Home Visit'],
            ['v', 'Anti-rabies vaccination', 'City Veterinary Office'],
            ['c', 'Spay / neuter', 'City Veterinary Office'],
            ['l', 'Livestock health checkup', 'Barangay'],
        ];

        $statuses = ['Pending', 'Approved', 'Pending', 'Completed', 'Approved', 'Cancelled'];
        $bookings = [];

        foreach ($services as $i => [$prog, $svc, $place]) {
            $client = $clients[$i % count($clients)];
            $bookings[] = Booking::create([
                'booking_code' => 'BK-2026-' . str_pad((string) (101 + $i), 4, '0', STR_PAD_LEFT),
                'client_id' => $client->id,
                'program' => $prog,
                'service' => $svc,
                'visit_place' => $place,
                'barangay' => $client->barangay,
                'animal_ids' => $client->animals->take(2)->pluck('id')->all(),
                'booking_date' => now()->addDays($i === 3 ? -2 : $i)->toDateString(),
                'time_slot' => $slots[$i % count($slots)],
                'status' => $statuses[$i],
                'notes' => 'Scheduled via VRMS portal',
            ]);
        }

        return $bookings;
    }

    private function seedServiceRecords(array $clients, array $events, array $bookings): void
    {
        foreach ($clients as $idx => $client) {
            $pet = $client->animals->firstWhere('category', 'pet');
            $livestock = $client->animals->firstWhere('category', 'livestock');

            if ($pet) {
                ServiceRecord::create([
                    'program' => 'v',
                    'client_id' => $client->id,
                    'animal_id' => $pet->id,
                    'event_id' => $events[0]->id,
                    'service_date' => now()->subDays($idx * 2 + 1)->toDateString(),
                    'treatment_type' => 'Anti-rabies vaccination',
                    'vaccine_or_drug' => 'Anti-rabies vaccine',
                    'batch_lot_no' => 'RB-2026-0620',
                    'next_due_date' => now()->addYear()->toDateString(),
                    'handled_by' => 'Dr. R. Santos',
                    'technician' => 'Eli Torrenueva',
                    'remarks' => 'Done',
                ]);

                if ($idx % 2 === 0) {
                    ServiceRecord::create([
                        'program' => 'c',
                        'client_id' => $client->id,
                        'animal_id' => $pet->id,
                        'event_id' => $events[1]->id,
                        'service_date' => now()->subDays($idx + 3)->toDateString(),
                        'treatment_type' => $pet->sex === 'F' ? 'Spay' : 'Neuter',
                        'vaccine_or_drug' => 'Ketamine + Xylazine',
                        'batch_lot_no' => 'KT-2503-044',
                        'next_due_date' => now()->addDays(7)->toDateString(),
                        'handled_by' => 'Dr. R. Santos',
                        'technician' => 'Rogelio Dela Cruz',
                        'remarks' => $pet->sex === 'F' ? 'Spay' : 'Neuter',
                    ]);
                }
            }

            if ($livestock) {
                ServiceRecord::create([
                    'program' => 'l',
                    'client_id' => $client->id,
                    'animal_id' => $livestock->id,
                    'event_id' => $events[2]->id,
                    'service_date' => now()->subDays($idx + 4)->toDateString(),
                    'treatment_type' => 'Deworming & Vitamins',
                    'vaccine_or_drug' => 'Ivermectin + Vitamin D',
                    'batch_lot_no' => 'IV-2026-210',
                    'handled_by' => 'Dr. A. Bendazde',
                    'technician' => 'Maria Santos',
                    'remarks' => 'Done',
                    'head_counts' => [$livestock->species => $livestock->head_count],
                ]);
            }
        }
    }

    private function seedStocks(): void
    {
        $items = [
            ['Anti-rabies vaccine', 'vaccine', 'v', 'doses', 50, [
                ['RB-2026-0620', 'LGU Purchase', now()->addMonths(18)->toDateString(), 15, 10, 150, 124],
                ['RB-2025-0911', 'DA-RFO XI', now()->addDays(22)->toDateString(), 5, 10, 50, 24],
            ]],
            ['Ketamine HCl', 'medicine', 'c', 'mL', 40, [
                ['KT-2503-044', 'LGU Purchase', now()->addMonths(10)->toDateString(), 8, 10, 80, 62],
            ]],
            ['Syringe 3 ml', 'supply', 'all', 'pcs', 100, [
                ['SY-2026-110', 'LGU Purchase', now()->addYears(3)->toDateString(), 10, 50, 500, 410],
            ]],
            ['Ivermectin', 'medicine', 'l', 'doses', 30, [
                ['IV-2026-210', 'DA-RFO XI', now()->addMonths(14)->toDateString(), 6, 10, 60, 18],
            ]],
            ['Vitamin D3 + ADE', 'vitamin', 'l', 'doses', 40, [
                ['VD-2026-102', 'LGU Purchase', now()->addMonths(12)->toDateString(), 10, 10, 100, 84],
            ]],
            ['Antiseptic solution', 'supply', 'c', 'bottles', 10, [
                ['AN-2026-009', 'LGU Purchase', now()->addMonths(24)->toDateString(), 12, 1, 12, 9],
            ]],
        ];

        foreach ($items as [$name, $cat, $prog, $unit, $thresh, $batches]) {
            $item = StockItem::create([
                'name' => $name,
                'category' => $cat,
                'program' => $prog,
                'unit' => $unit,
                'low_stock_threshold' => $thresh,
            ]);

            foreach ($batches as [$lot, $src, $exp, $vials, $dpv, $tot, $rem]) {
                $batch = StockBatch::create([
                    'stock_item_id' => $item->id,
                    'lot_number' => $lot,
                    'source' => $src,
                    'expiry_date' => $exp,
                    'vials' => $vials,
                    'doses_per_vial' => $dpv,
                    'total_units' => $tot,
                    'remaining_units' => $rem,
                    'status' => 'active',
                ]);

                StockLog::create([
                    'stock_item_id' => $item->id,
                    'stock_batch_id' => $batch->id,
                    'action' => 'received',
                    'quantity_change' => $tot,
                    'given_by' => 'Head Admin',
                    'reason' => 'Initial stock batch received',
                    'logged_at' => now()->subDays(10),
                ]);

                if ($tot > $rem) {
                    StockLog::create([
                        'stock_item_id' => $item->id,
                        'stock_batch_id' => $batch->id,
                        'action' => 'used',
                        'quantity_change' => -($tot - $rem),
                        'animal_details' => 'Bantay · Dog (Aspin)',
                        'owner_name' => 'Juan Dela Cruz',
                        'given_by' => 'Eli Torrenueva',
                        'reason' => 'Outreach vaccination & clinic usage',
                        'logged_at' => now()->subDays(2),
                    ]);
                }
            }
        }
    }

    private function seedIncidents(): void
    {
        $coordMap = collect(self::BARANGAYS)->keyBy('name');

        $rows = [
            ['RI-2026-0160', 2, 'Jocelyn Torres', '0967 145 6986', '7', 'Pandapan', 2, 'Dog', 1, 'Near the barangay hall', 'Child bitten on left leg by a neighbor\'s dog, unvaccinated.', 'Victim referred for anti-rabies shots; dog under 10-day observation.', null],
            ['RI-2026-0161', 3, 'Carlo Aquino', '0989 549 5508', '3', 'Nueva Fuerza', 0, 'Dog', 0, 'Public market', 'Group of 4 strays near the public market.', '', null],
            ['RI-2026-0162', 5, 'Maricel Aquino', '0997 772 8439', '1', 'San Miguel', 2, 'Dog', 1, 'Beside the chapel', 'Dog drooling and aggressive, bit 2 people.', 'Dog isolated; sample pending.', null],
            ['RI-2026-0163', 9, 'Rigel Torres', '0969 583 3067', '4', 'Liboganon', 2, 'Cat', 2, '', 'Shallow scratch/bite on hand.', 'Wound washed, victim advised to get vaccinated.', null],
            ['RI-2026-0164', 12, 'Ruel Mendoza', '0927 759 6273', '4', 'Magugpo West', 4, 'Dog', 0, '', 'Dog kept chained without food or water.', '', 'Animal cruelty'],
            ['RI-2026-0165', 14, 'Cynthia Santos', '0985 576 7748', '2', 'San Agustin', 3, 'Pig', 1, 'Piggery lane', '6 pigs with fever and skin redness.', 'Pen quarantined; awaiting lab result.', null],
            ['RI-2026-0166', 1, 'Rigel Torres', '0969 583 3067', '4', 'Liboganon', 3, 'Cattle', 0, '', '2 cattle with lameness and mouth sores.', '', null],
            ['RI-2026-0167', 10, 'Juan Dela Cruz', '0912 345 6789', '3', 'Apokon', 0, 'Dog', 2, 'Near the school', 'Stray dogs near the school.', 'Dogs picked up by the pound team.', null],
            ['RI-2026-0168', 4, 'Alvin Reyes', '0917 555 0101', '6', 'Busaon', 4, 'Snake', 0, 'Near the rice field', 'Large python seen crossing the road near the houses.', '', 'Snake on the loose'],
            ['RI-2026-0169', 6, 'Fe Santos', '0917 555 0102', '8', 'Mankilam', 4, 'Monkey', 1, 'Beside the elementary school', 'A monkey keeps grabbing food from people.', 'Team sent to check the area; coordinating with wildlife office.', 'Monkey harassing people'],
            ['RI-2026-0170', 0, 'Elena Garcia', '0918 221 9944', '2', 'Visayan Village', 2, 'Dog', 0, 'Near crossing', 'Bitten by a stray dog near the market stall.', '', null],
            ['RI-2026-0171', 1, 'Ramon Lim', '0919 332 1100', '5', 'Magugpo South', 1, 'Chicken', 0, 'Backyard coop', 'Sudden deaths of backyard chickens overnight.', '', null],
        ];

        foreach ($rows as $idx => [$no, $ago, $name, $contact, $purok, $brgy, $typeIdx, $animal, $st, $landmark, $details, $action, $spec]) {
            $pos = $coordMap->get($brgy) ?? ['lat' => 7.4470, 'lng' => 125.8117];
            $jitterLat = (($idx % 5) - 2) * 0.0022;
            $jitterLng = ((($idx * 3) % 5) - 2) * 0.0022;

            Incident::create([
                'incident_no' => $no,
                'incident_date' => now()->subDays($ago)->toDateString(),
                'incident_time' => sprintf('%02d:%02d', 8 + ($idx % 9), ($idx * 13) % 60),
                'reporter_name' => $name,
                'contact' => $contact,
                'purok' => $purok,
                'barangay' => $brgy,
                'type_index' => $typeIdx,
                'type_label' => Incident::TYPES[$typeIdx],
                'animal' => $animal,
                'specific_details' => $spec,
                'landmark' => $landmark,
                'details' => $details,
                'action_taken' => $action,
                'status' => $st,
                'acknowledged_at' => $st >= 1 ? now()->subDays(max(0, $ago - 1)) : null,
                'resolved_at' => $st === 2 ? now()->subDays(max(0, $ago - 2)) : null,
                'latitude' => $pos['lat'] + $jitterLat,
                'longitude' => $pos['lng'] + $jitterLng,
                'on_map' => true,
                'photos' => [],
            ]);
        }
    }

    private function seedAuditLogs(User $head): void
    {
        $entries = [
            ['Dashboard', 'Signed in', 'Office Portal', 'Signed in successfully'],
            ['Client Records', 'Added client', 'Juan Dela Cruz · CL-2026-0001', 'New client registered'],
            ['Events', 'Created event', 'RB-2026-0620 · Free Rabies Vaccination Day', 'Event created'],
            ['Stocks', 'Received stock', 'Anti-rabies vaccine · RB-2026-0620', '150 doses received'],
            ['Incidents', 'Acknowledged incident', 'RI-2026-0160', 'Victim referred for anti-rabies shots'],
            ['Bookings', 'Approved booking', 'BK-2026-0102', 'Booking confirmed'],
            ['Settings', 'Invited user', 'Edwin Ramirez', 'Castration admin · invite sent'],
        ];

        foreach ($entries as $idx => [$area, $action, $target, $details]) {
            AuditLog::create([
                'user_id' => $head->id,
                'actor_name' => $head->name,
                'actor_role' => $head->role_label,
                'area' => $area,
                'action' => $action,
                'target' => $target,
                'details' => $details,
                'logged_at' => now()->subHours(($idx + 1) * 3),
            ]);
        }
    }
}
