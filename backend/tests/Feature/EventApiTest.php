<?php

namespace Tests\Feature;

use App\Models\Animal;
use App\Models\ClientRecord;
use App\Models\EventRegistration;
use App\Models\FieldEvent;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class EventApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_medicine_migration_repairs_an_existing_events_table(): void
    {
        $existingEvent = $this->makeEvent();
        Schema::dropIfExists('animal_services');
        Schema::dropIfExists('event_registration_animals');
        Schema::dropIfExists('event_registrations');
        Schema::table('events', function (Blueprint $table): void {
            $table->dropColumn('medicine');
            $table->unsignedInteger('served_count')->default(0);
        });

        $createTablesMigration = require database_path('migrations/2026_12_14_000006_create_events_tables.php');
        $createTablesMigration->up();
        $medicineMigration = require database_path('migrations/2026_12_14_000007_add_medicine_to_events_table.php');
        $medicineMigration->up();

        $this->assertTrue(Schema::hasColumn('events', 'medicine'));
        $this->assertDatabaseHas('events', [
            'id' => $existingEvent->id,
            'name' => $existingEvent->name,
        ]);

        $admin = User::factory()->create(['role' => 'head_admin']);
        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/events', $this->eventPayload())
            ->assertCreated()
            ->assertJsonPath('data.medicine', 'Anti-rabies vaccine')
            ->assertJsonPath('data.barangay', '');
    }

    public function test_event_creation_requires_permission_and_validates_type_specific_medicine(): void
    {
        $encoder = User::factory()->create(['role' => 'encoder']);
        $this->actingAs($encoder, 'sanctum');

        $this->getJson('/api/events')->assertOk();
        $this->postJson('/api/events', $this->eventPayload())->assertForbidden();

        $admin = User::factory()->create(['role' => 'head_admin']);
        $this->actingAs($admin, 'sanctum');

        $this->postJson('/api/events', $this->eventPayload([
            'type' => 'Castration',
            'medicine' => 'Anti-rabies vaccine',
        ]))->assertUnprocessable()
            ->assertJsonValidationErrors(['medicine']);

        $this->postJson('/api/events', $this->eventPayload())
            ->assertCreated()
            ->assertJsonPath('data.status', 'Pending')
            ->assertJsonPath('data.medicine', 'Anti-rabies vaccine')
            ->assertJsonPath('data.lotType', 'Vaccine');
    }

    public function test_event_lifecycle_locks_published_events_and_resolves_registrations_when_ended(): void
    {
        $admin = User::factory()->create(['role' => 'head_admin']);
        $event = $this->makeEvent();
        [$pending] = $this->makeRegistration($event, 'CL-2026-PENDING', 'Pending', 'Pending', 'TCV-2026-PENDING');
        [$approved] = $this->makeRegistration($event, 'CL-2026-APPROVED', 'Approved', 'Approved', 'TCV-2026-APPROVED');
        [$served] = $this->makeRegistration($event, 'CL-2026-SERVED', 'Approved', 'Completed', 'TCV-2026-SERVED');

        $this->actingAs($admin, 'sanctum');
        $this->patchJson("/api/events/{$event->id}/status", ['status' => 'Published'])
            ->assertOk()
            ->assertJsonPath('data.status', 'Published');

        $this->patchJson("/api/events/{$event->id}", ['name' => 'Locked edit'])
            ->assertStatus(409);
        $this->deleteJson("/api/events/{$event->id}")->assertStatus(409);

        $this->patchJson("/api/events/{$event->id}/status", ['status' => 'Completed'])
            ->assertOk()
            ->assertJsonPath('data.status', 'Completed');

        $this->assertDatabaseHas('event_registrations', [
            'id' => $pending->id,
            'status' => 'Rejected',
            'reason' => 'The event ended before approval.',
        ]);
        $this->assertDatabaseHas('event_registrations', [
            'id' => $approved->id,
            'status' => 'Cancelled',
            'reason' => 'Did not show up.',
        ]);
        $this->assertDatabaseHas('event_registrations', [
            'id' => $served->id,
            'status' => 'Completed',
        ]);

        $this->patchJson("/api/events/{$event->id}/status", ['status' => 'Published'])
            ->assertStatus(409);
    }

    public function test_animal_review_and_completion_are_independent_and_write_history_and_reports(): void
    {
        $admin = User::factory()->create(['role' => 'head_admin']);
        $event = $this->makeEvent('Published');
        [$registration, $client, $animal] = $this->makeRegistration(
            $event,
            'CL-2026-REVIEW',
            'Pending',
            'Pending',
            'TCV-2026-REVIEW'
        );
        $otherAnimal = $this->makeAnimal($client->id, 'TCV-2026-REVIEW-2');
        $registration->animals()->attach($otherAnimal->id, ['status' => 'Pending']);

        $this->actingAs($admin, 'sanctum');
        $this->patchJson("/api/events/{$event->id}/registrations/{$registration->id}", [
            'status' => 'Approved',
        ])->assertOk()
            ->assertJsonPath('data.registrations.0.status', 'Approved')
            ->assertJsonPath('data.registrations.0.animals.0.status', 'Pending');

        $this->patchJson("/api/events/{$event->id}/registrations/{$registration->id}", [
            'animalId' => $animal->id,
            'animalStatus' => 'Completed',
        ])->assertStatus(409);

        $this->patchJson("/api/events/{$event->id}/registrations/{$registration->id}", [
            'animalId' => $animal->id,
            'animalStatus' => 'Approved',
        ])->assertOk();

        $this->patchJson("/api/events/{$event->id}/registrations/{$registration->id}", [
            'animalId' => $animal->id,
            'animalStatus' => 'Completed',
        ])->assertOk()
            ->assertJsonPath('data.servedCount', 1);

        $this->assertDatabaseHas('animal_services', [
            'event_id' => $event->id,
            'animal_id' => $animal->id,
            'service_name' => 'Anti-rabies vaccine',
            'batch_no' => 'VX-2026-014',
        ]);

        $this->getJson("/api/clients/lookup/{$animal->id}")
            ->assertOk()
            ->assertJsonPath('data.pets.0.vaccines.0.name', 'Anti-rabies vaccine');
        $this->getJson('/api/reports/vaccination')
            ->assertOk()
            ->assertJsonPath('data.0.event', 'Field Vaccination');

        $this->patchJson("/api/events/{$event->id}/registrations/{$registration->id}", [
            'animalId' => $otherAnimal->id,
            'animalStatus' => 'Rejected',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['animalReason']);

        $this->patchJson("/api/events/{$event->id}/registrations/{$registration->id}", [
            'animalId' => $otherAnimal->id,
            'animalStatus' => 'Rejected',
            'animalReason' => 'Incomplete info',
        ])->assertOk();
    }

    public function test_approved_animal_can_be_completed_while_another_animal_is_pending(): void
    {
        $admin = User::factory()->create(['role' => 'head_admin']);
        $event = $this->makeEvent('Published');
        [$registration, $client, $animal] = $this->makeRegistration(
            $event,
            'CL-2026-PARTIAL',
            'Pending',
            'Pending',
            'TCV-2026-PARTIAL'
        );
        $otherAnimal = $this->makeAnimal($client->id, 'TCV-2026-PARTIAL-2');
        $registration->animals()->attach($otherAnimal->id, ['status' => 'Pending']);

        $this->actingAs($admin, 'sanctum');
        $this->patchJson("/api/events/{$event->id}/registrations/{$registration->id}", [
            'animalId' => $animal->id,
            'animalStatus' => 'Approved',
        ])->assertOk()
            ->assertJsonPath('data.registrations.0.status', 'Pending');

        $this->patchJson("/api/events/{$event->id}/registrations/{$registration->id}", [
            'animalId' => $animal->id,
            'animalStatus' => 'Completed',
        ])->assertOk()
            ->assertJsonPath('data.servedCount', 1)
            ->assertJsonPath('data.registrations.0.status', 'Pending');

        $this->assertDatabaseHas('event_registration_animals', [
            'event_registration_id' => $registration->id,
            'animal_id' => $animal->id,
            'status' => 'Completed',
        ]);
        $this->assertDatabaseHas('event_registrations', [
            'id' => $registration->id,
            'status' => 'Pending',
        ]);
    }

    public function test_encoder_can_verify_registration_by_client_or_animal_id(): void
    {
        $encoder = User::factory()->create(['role' => 'encoder']);
        $event = $this->makeEvent('Published');
        [, , $animal] = $this->makeRegistration(
            $event,
            'CL-2026-LOOKUP',
            'Pending',
            'Pending',
            'TCV-2026-LOOKUP'
        );

        $this->actingAs($encoder, 'sanctum');
        $this->getJson("/api/events/registrations/lookup/{$animal->id}")
            ->assertOk()
            ->assertJsonPath('data.0.clientId', 'CL-2026-LOOKUP')
            ->assertJsonPath('data.0.event.name', 'Field Vaccination');

        $clientLookup = $this->getJson('/api/events/registrations/lookup/CL-2026-LOOKUP');
        $clientLookup->assertOk()->assertJsonCount(1, 'data');
    }

    private function eventPayload(array $overrides = []): array
    {
        return array_replace([
            'name' => 'Field Vaccination',
            'type' => 'Vaccination',
            'date' => now()->addDays(5)->toDateString(),
            'startTime' => '08:00',
            'endTime' => '16:00',
            'location' => 'Tagum City Hall',
            'maxRegistrants' => 100,
            'veterinarian' => 'Dr. Maria Santos',
            'medicine' => 'Anti-rabies vaccine',
            'lotNo' => 'VX-2026-014',
        ], $overrides);
    }

    private function makeEvent(string $status = 'Pending'): FieldEvent
    {
        return FieldEvent::query()->create([
            'id' => 'EV-2026-'.strtoupper(substr(sha1(uniqid('', true)), 0, 8)),
            'name' => 'Field Vaccination',
            'type' => 'Vaccination',
            'event_date' => now()->addDays(5)->toDateString(),
            'start_time' => '08:00:00',
            'end_time' => '16:00:00',
            'location' => 'Tagum City Hall',
            'max_registrants' => 100,
            'veterinarian' => 'Dr. Maria Santos',
            'medicine' => 'Anti-rabies vaccine',
            'lot_no' => 'VX-2026-014',
            'status' => $status,
        ]);
    }

    /**
     * @return array{EventRegistration, ClientRecord, Animal}
     */
    private function makeRegistration(
        FieldEvent $event,
        string $clientId,
        string $registrationStatus,
        string $animalStatus,
        string $animalId = 'TCV-2026-REG'
    ): array {
        $client = ClientRecord::query()->create([
            'id' => $clientId,
            'name' => 'Sample Client',
            'contact' => '09000000000',
            'address' => 'Apokon, Tagum City',
            'barangay' => 'Apokon',
            'status' => 'Active',
        ]);
        $animal = $this->makeAnimal($client->id, $animalId);
        $registration = EventRegistration::query()->create([
            'id' => 'REG-'.strtoupper(substr(sha1(uniqid('', true)), 0, 8)),
            'event_id' => $event->id,
            'client_id' => $client->id,
            'status' => $registrationStatus,
        ]);
        $registration->animals()->attach($animal->id, ['status' => $animalStatus]);

        return [$registration, $client, $animal];
    }

    private function makeAnimal(string $clientId, string $animalId): Animal
    {
        return Animal::query()->create([
            'id' => $animalId,
            'client_id' => $clientId,
            'name' => 'Bantay',
            'type' => 'Dog',
            'breed' => 'Aspin',
            'sex' => 'Male',
            'birth_date' => '2023-03-14',
            'animal_group' => 'pet',
            'status' => 'Active',
        ]);
    }
}
