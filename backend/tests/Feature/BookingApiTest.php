<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingSchedule;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BookingApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_booking_endpoints_require_authentication(): void
    {
        $this->getJson('/api/bookings')->assertUnauthorized();
        $this->getJson('/api/bookings/schedule')->assertUnauthorized();
        $this->getJson('/api/reports/vaccination')->assertUnauthorized();
    }

    public function test_authenticated_user_can_manage_schedule_and_bookings(): void
    {
        $this->actingAs(User::factory()->create(), 'sanctum');

        $this->putJson('/api/bookings/schedule', [
            'date' => '2026-12-20',
            'hours' => [14, 8, 9],
        ])->assertOk()
            ->assertJsonPath('data.2026-12-20', [8, 9, 14]);

        $created = $this->postJson('/api/bookings', [
            'clientName' => 'Juan Dela Cruz',
            'where' => 'Clinic',
            'location' => 'City Vet Office · Main Clinic',
            'service' => 'Vaccination',
            'date' => '2026-12-20',
            'hour' => 9,
            'contact' => '0917 000 0000',
            'animals' => [[
                'id' => 'TCV-0001',
                'category' => 'pet',
                'name' => 'Bantay',
                'species' => 'Dog',
            ]],
        ])->assertCreated()
            ->assertJsonPath('data.clientName', 'Juan Dela Cruz')
            ->assertJsonPath('data.date', '2026-12-20')
            ->assertJsonPath('data.status', 'Pending')
            ->assertJsonPath('data.animals.0.category', 'pet')
            ->assertJsonPath('data.animals.0.name', 'Bantay');

        $bookingId = $created->json('data.id');

        $this->patchJson("/api/bookings/{$bookingId}", [
            'status' => 'Approved',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('lotNo');

        $this->assertDatabaseHas('bookings', [
            'id' => $bookingId,
            'status' => 'Pending',
        ]);

        $this->patchJson("/api/bookings/{$bookingId}", [
            'status' => 'Approved',
            'lotNo' => 'ARV-2601',
        ])->assertOk()
            ->assertJsonPath('data.status', 'Approved')
            ->assertJsonPath('data.lotNo', 'ARV-2601');

        $this->getJson('/api/bookings?status=Approved&from=2026-12-20&to=2026-12-20')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $bookingId);

        $this->patchJson("/api/bookings/{$bookingId}", [
            'status' => 'Rejected',
            'reason' => 'Schedule conflict',
        ])->assertOk()
            ->assertJsonPath('data.status', 'Rejected')
            ->assertJsonPath('data.reason', 'Schedule conflict');

        $this->assertDatabaseHas('bookings', [
            'id' => $bookingId,
            'status' => 'Rejected',
            'reason' => 'Schedule conflict',
        ]);
        $this->assertDatabaseHas('booking_schedules', [
            'schedule_date' => '2026-12-20',
        ]);
    }

    public function test_booking_creation_rejects_closed_and_full_slots(): void
    {
        $this->actingAs(User::factory()->create(), 'sanctum');

        $this->postJson('/api/bookings', [
            'clientName' => 'Juan Dela Cruz',
            'where' => 'Clinic',
            'location' => 'City Vet Office · Main Clinic',
            'service' => 'Vaccination',
            'date' => '2026-12-20',
            'hour' => 9,
        ])->assertUnprocessable()
            ->assertJsonPath('message', 'That time slot is not open. Update the schedule and try again.');

        BookingSchedule::query()->create([
            'schedule_date' => '2026-12-20',
            'hours' => [9],
        ]);

        for ($index = 1; $index <= 20; $index++) {
            Booking::query()->create([
                'id' => sprintf('BK-2026-%04d', $index),
                'client_name' => "Client {$index}",
                'booking_where' => 'Clinic',
                'location' => 'City Vet Office · Main Clinic',
                'service' => 'Vaccination',
                'booking_date' => '2026-12-20',
                'booking_hour' => 9,
                'status' => 'Approved',
                'animals' => [],
            ]);
        }

        $this->postJson('/api/bookings', [
            'clientName' => 'Juan Dela Cruz',
            'where' => 'Clinic',
            'location' => 'City Vet Office · Main Clinic',
            'service' => 'Vaccination',
            'date' => '2026-12-20',
            'hour' => 9,
        ])->assertUnprocessable()
            ->assertJsonPath('message', 'That time slot is full. Choose another time.');
    }

    public function test_animals_can_be_approved_rejected_and_completed_individually(): void
    {
        $this->actingAs(User::factory()->create(), 'sanctum');

        $animals = [
            [
                'id' => 'TCV-2026-0101',
                'category' => 'pet',
                'name' => 'Daisy',
                'species' => 'Dog',
                'breed' => 'Pomeranian',
                'sex' => 'Female',
                'age' => '2 yrs',
                'healthStatus' => 'Alive',
                'status' => 'pending',
            ],
            [
                'id' => 'TCV-2026-0102',
                'category' => 'pet',
                'name' => 'Snow',
                'species' => 'Cat',
                'breed' => 'Persian',
                'sex' => 'Female',
                'age' => '4 yrs',
                'status' => 'pending',
            ],
        ];

        $booking = Booking::query()->create([
            'id' => 'BK-ANIMAL-REVIEW',
            'client_name' => 'Sofia Ramirez',
            'booking_where' => 'Clinic',
            'location' => 'City Vet Office · Main Clinic',
            'service' => 'Vaccination',
            'booking_date' => '2026-12-20',
            'booking_hour' => 9,
            'lot_no' => 'ARV-2601',
            'status' => 'Pending',
            'animals' => $animals,
        ]);

        $invalidAnimals = $animals;
        $invalidAnimals[0]['status'] = 'Approved';

        $this->patchJson("/api/bookings/{$booking->id}", [
            'animals' => $invalidAnimals,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('animals');

        $this->patchJson("/api/bookings/{$booking->id}", [
            'status' => 'Approved',
        ])->assertOk()
            ->assertJsonPath('data.status', 'Approved');

        $invalidAnimals[0]['status'] = 'Completed';
        $this->patchJson("/api/bookings/{$booking->id}", [
            'animals' => $invalidAnimals,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('animals.0.status');

        $animals[0]['status'] = 'Approved';
        $this->patchJson("/api/bookings/{$booking->id}", [
            'animals' => $animals,
        ])->assertOk()
            ->assertJsonPath('data.status', 'Approved')
            ->assertJsonPath('data.animals.0.status', 'Approved')
            ->assertJsonPath('data.animals.1.status', 'pending');

        $animals[1]['status'] = 'Rejected';
        $animals[1]['reason'] = 'Incomplete info';

        $this->patchJson("/api/bookings/{$booking->id}", [
            'animals' => $animals,
        ])->assertOk()
            ->assertJsonPath('data.status', 'Approved')
            ->assertJsonPath('data.animals.0.healthStatus', 'Alive')
            ->assertJsonPath('data.animals.0.status', 'Approved')
            ->assertJsonPath('data.animals.1.status', 'Rejected')
            ->assertJsonPath('data.animals.1.reason', 'Incomplete info');

        $animals[0]['status'] = 'Completed';

        $this->patchJson("/api/bookings/{$booking->id}", [
            'animals' => $animals,
        ])->assertOk()
            ->assertJsonPath('data.status', 'Completed')
            ->assertJsonPath('data.animals.0.status', 'Completed')
            ->assertJsonPath('data.animals.0.vaccines.0.name', 'Anti-rabies vaccine');

        $this->getJson('/api/reports/vaccination')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.sourceBookingId', $booking->id)
            ->assertJsonPath('data.0.sourceAnimalId', 'TCV-2026-0101')
            ->assertJsonPath('data.0.lotNo', 'ARV-2601');
    }

    public function test_vaccination_booking_must_be_approved_before_animal_review_and_requires_lot(): void
    {
        $this->actingAs(User::factory()->create(), 'sanctum');

        $booking = Booking::query()->create([
            'id' => 'BK-ANIMAL-LOT',
            'client_name' => 'Maria Santos',
            'booking_where' => 'Clinic',
            'location' => 'City Vet Office · Main Clinic',
            'service' => 'Vaccination',
            'booking_date' => '2026-12-20',
            'booking_hour' => 9,
            'status' => 'Pending',
            'animals' => [[
                'id' => 'TCV-LOT-1',
                'name' => 'Coco',
                'species' => 'Cat',
                'status' => 'pending',
            ]],
        ]);

        $this->patchJson("/api/bookings/{$booking->id}", [
            'animals' => [[
                'id' => 'TCV-LOT-1',
                'status' => 'Approved',
            ]],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('animals');

        $this->patchJson("/api/bookings/{$booking->id}", [
            'status' => 'Approved',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('lotNo');

        $this->patchJson("/api/bookings/{$booking->id}", [
            'status' => 'Approved',
            'lotNo' => 'ARV-2602',
        ])->assertOk()
            ->assertJsonPath('data.status', 'Approved')
            ->assertJsonPath('data.lotNo', 'ARV-2602');

        $this->patchJson("/api/bookings/{$booking->id}", [
            'animals' => [[
                'id' => 'TCV-LOT-1',
                'status' => 'Approved',
            ]],
        ])->assertOk()
            ->assertJsonPath('data.animals.0.status', 'Approved');
    }

    public function test_medicine_services_require_a_lot_number_for_booking_approval(): void
    {
        $this->actingAs(User::factory()->create(), 'sanctum');

        foreach (['Vaccination', 'Deworming', 'Castration'] as $index => $service) {
            $booking = Booking::query()->create([
                'id' => 'BK-MED-REQUIRED-'.$index,
                'client_name' => 'Sample Client',
                'booking_where' => 'Clinic',
                'location' => 'City Vet Office · Main Clinic',
                'service' => $service,
                'booking_date' => '2026-12-20',
                'booking_hour' => 9,
                'status' => 'Pending',
                'animals' => [],
            ]);

            $this->patchJson("/api/bookings/{$booking->id}", [
                'status' => 'Approved',
            ])->assertUnprocessable()
                ->assertJsonValidationErrors('lotNo');

            $this->patchJson("/api/bookings/{$booking->id}", [
                'status' => 'Approved',
                'lotNo' => "LOT-{$index}",
            ])->assertOk()
                ->assertJsonPath('data.status', 'Approved')
                ->assertJsonPath('data.lotNo', "LOT-{$index}");
        }
    }

    public function test_optional_medicine_services_require_a_choice_and_only_require_lot_when_used(): void
    {
        $this->actingAs(User::factory()->create(), 'sanctum');

        foreach (['Check-up', 'Livestock Health'] as $index => $service) {
            $booking = Booking::query()->create([
                'id' => 'BK-MED-OPTIONAL-'.$index,
                'client_name' => 'Sample Client',
                'booking_where' => 'Clinic',
                'location' => 'City Vet Office · Main Clinic',
                'service' => $service,
                'booking_date' => '2026-12-20',
                'booking_hour' => 9,
                'status' => 'Pending',
                'animals' => [],
            ]);

            $this->patchJson("/api/bookings/{$booking->id}", [
                'status' => 'Approved',
            ])->assertUnprocessable()
                ->assertJsonValidationErrors('medicineUsed');

            $this->patchJson("/api/bookings/{$booking->id}", [
                'status' => 'Approved',
                'medicineUsed' => true,
            ])->assertUnprocessable()
                ->assertJsonValidationErrors('lotNo');

            $this->patchJson("/api/bookings/{$booking->id}", [
                'status' => 'Approved',
                'medicineUsed' => true,
                'lotNo' => "LOT-OPTIONAL-{$index}",
            ])->assertOk()
                ->assertJsonPath('data.lotNo', "LOT-OPTIONAL-{$index}");

            $noMedicineBooking = Booking::query()->create([
                'id' => 'BK-MED-NONE-'.$index,
                'client_name' => 'Sample Client',
                'booking_where' => 'Clinic',
                'location' => 'City Vet Office · Main Clinic',
                'service' => $service,
                'booking_date' => '2026-12-20',
                'booking_hour' => 10,
                'lot_no' => 'STALE-LOT',
                'status' => 'Pending',
                'animals' => [],
            ]);

            $this->patchJson("/api/bookings/{$noMedicineBooking->id}", [
                'status' => 'Approved',
                'medicineUsed' => false,
            ])->assertOk()
                ->assertJsonPath('data.status', 'Approved')
                ->assertJsonPath('data.lotNo', '');
        }
    }

    public function test_completing_booking_completes_non_rejected_animals_and_records_services(): void
    {
        $this->actingAs(User::factory()->create(), 'sanctum');

        $booking = Booking::query()->create([
            'id' => 'BK-BULK-COMPLETE',
            'client_name' => 'Sample Client',
            'booking_where' => 'Clinic',
            'location' => 'City Vet Office · Main Clinic',
            'service' => 'Vaccination',
            'booking_date' => '2026-12-20',
            'booking_hour' => 9,
            'lot_no' => 'ARV-2601',
            'status' => 'Approved',
            'animals' => [
                [
                    'id' => 'TCV-BULK-1',
                    'name' => 'Bingo',
                    'species' => 'Dog',
                    'status' => 'approved',
                ],
                [
                    'id' => 'TCV-BULK-2',
                    'name' => 'Mimi',
                    'species' => 'Cat',
                    'status' => 'rejected',
                    'reason' => 'Incomplete info',
                ],
            ],
        ]);

        $animals = $booking->animals;
        $animals[0]['status'] = 'pending';
        $booking->animals = $animals;
        $booking->save();
        $this->patchJson("/api/bookings/{$booking->id}", [
            'status' => 'Completed',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('animals');

        $animals[0]['status'] = 'approved';
        $booking->animals = $animals;
        $booking->save();
        $this->patchJson("/api/bookings/{$booking->id}", [
            'status' => 'Completed',
        ])->assertOk()
            ->assertJsonPath('data.status', 'Completed')
            ->assertJsonPath('data.animals.0.status', 'Completed')
            ->assertJsonPath('data.animals.1.status', 'rejected');

        $this->patchJson("/api/bookings/{$booking->id}", [
            'status' => 'Pending',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('status');

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => 'Completed',
        ]);

        $this->getJson('/api/reports/vaccination')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.sourceBookingId', $booking->id);
    }

    public function test_pending_migration_upgrades_existing_legacy_bookings_without_losing_rows(): void
    {
        Schema::drop('bookings');
        Schema::create('bookings', function (Blueprint $table): void {
            $table->string('id')->primary();
            $table->string('client_id')->nullable();
            $table->string('client_name');
            $table->string('booking_where');
            $table->string('location');
            $table->string('service');
            $table->date('booking_date');
            $table->unsignedTinyInteger('booking_hour');
            $table->string('status');
            $table->text('reason')->nullable();
            $table->timestamps();
        });
        DB::table('bookings')->insert([
            'id' => 'BK-LEGACY-1',
            'client_name' => 'Legacy Client',
            'booking_where' => 'Clinic',
            'location' => 'City Vet Office · Main Clinic',
            'service' => 'Vaccination',
            'booking_date' => '2026-12-20',
            'booking_hour' => 9,
            'status' => 'Pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $migration = require database_path('migrations/2026_12_14_000003_create_bookings_tables.php');
        $migration->up();

        $this->assertSame('Legacy Client', DB::table('bookings')->where('id', 'BK-LEGACY-1')->value('client_name'));
        $this->assertTrue(Schema::hasColumn('bookings', 'animals'));
        $this->assertTrue(Schema::hasColumn('bookings', 'contact'));
        $this->assertTrue(Schema::hasTable('booking_schedules'));
    }
}
