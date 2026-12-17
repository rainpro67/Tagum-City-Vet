<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\VrmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class VrmsApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(VrmsSeeder::class);
    }

    public function test_health_endpoint_returns_ok(): void
    {
        $this->getJson('/api/v1/health')
            ->assertOk()
            ->assertJson(['ok' => true]);
    }

    public function test_two_step_otp_login_and_authenticated_endpoints(): void
    {
        $login = $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@yourcity.gov',
            'password' => 'Admin@12345',
        ])->assertOk()->assertJson(['ok' => true]);

        $otp = $login->json('demo_otp');
        $this->assertNotEmpty($otp);

        $verify = $this->postJson('/api/v1/auth/verify-otp', [
            'email' => 'admin@yourcity.gov',
            'code' => $otp,
        ])->assertOk()->assertJson(['ok' => true]);

        $token = $verify->json('token');
        $headers = ['Authorization' => "Bearer {$token}"];

        $dashboard = $this->getJson('/api/v1/dashboard', $headers)
            ->assertOk()
            ->assertJsonStructure([
                'records_count',
                'walk_ins',
                'animal_stats' => ['pets', 'livestock', 'pet_total', 'livestock_total'],
                'stocks',
                'stock_attention',
                'kpis' => ['incidents', 'open_incidents'],
                'charts',
                'upcoming_bookings',
                'ongoing_events',
                'latest_records',
                'trend_records',
                'trend_incidents',
                'heatmap',
            ]);

        $this->getJson('/api/v1/dashboard?from=2100-01-01&to=2100-01-31', $headers)
            ->assertOk()
            ->assertJsonPath('records_count', 0)
            ->assertJsonPath('walk_ins', 0)
            ->assertJsonPath('latest_records', []);

        $created = $this->postJson('/api/v1/incidents', [
            'reporter_name' => '   ',
            'barangay' => 'Apokon',
            'type_index' => 2,
            'animal' => 'Dog',
            'details' => 'Stray dog bite reported near crossing.',
        ], $headers)->assertCreated()
            ->assertJsonPath('data.reporter_name', 'Anonymous')
            ->assertJsonPath('data.status_label', 'Received')
            ->assertJsonPath('data.days_open', 0);

        $incidentId = $created->json('data.id');

        $allIncidents = $this->getJson('/api/v1/incidents', $headers)->assertOk()->json('data');
        $statuses = array_column($allIncidents, 'status');
        $sortedStatuses = $statuses;
        sort($sortedStatuses);
        $this->assertSame($sortedStatuses, $statuses);

        $this->getJson('/api/v1/incidents?limit=5', $headers)
            ->assertOk()
            ->assertJsonCount(5, 'data')
            ->assertJsonStructure([
                'data',
                'meta' => [
                    'total',
                    'total_all',
                    'showing',
                    'has_more',
                    'animals',
                    'counts' => ['total', 'received', 'in_progress', 'resolved'],
                ],
            ])
            ->assertJsonPath('meta.has_more', true);

        $dogOnly = $this->getJson('/api/v1/incidents?animal=Dog', $headers)->assertOk()->json('data');
        $this->assertNotEmpty($dogOnly);
        foreach ($dogOnly as $row) {
            $this->assertSame('Dog', $row['animal']);
        }

        $this->patchJson("/api/v1/incidents/{$incidentId}", [
            'status' => 1,
            'action_taken' => 'Field team dispatched.',
        ], $headers)->assertOk()
            ->assertJsonPath('data.status', 1)
            ->assertJsonPath('data.status_label', 'In progress');

        $dogOnly = $this->getJson('/api/v1/incidents?animal=Dog', $headers)->assertOk()->json('data');
        $this->assertNotEmpty($dogOnly);
        foreach ($dogOnly as $row) {
            $this->assertSame('Dog', $row['animal']);
        }

        $this->patchJson("/api/v1/incidents/{$incidentId}", [
            'status' => 2,
            'action_taken' => 'Dog vaccinated and owner counselled.',
        ], $headers)->assertOk()
            ->assertJsonPath('data.status', 2)
            ->assertJsonPath('data.status_label', 'Resolved');

        $this->get('/api/v1/incidents/export', $headers)
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $this->get('/api/v1/incidents/export?format=xlsx', $headers)
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $namedIncident = $this->postJson('/api/v1/incidents', [
            'reporter_name' => 'Ruel Mendoza',
            'barangay' => 'Magugpo West',
            'type_index' => 4,
            'animal' => 'Dog',
            'details' => 'Dog kept chained without food or water.',
        ], $headers)->assertCreated()->json('data.id');

        $this->postJson("/api/v1/incidents/{$namedIncident}/ban", [
            'duration' => '3d',
            'reason' => 'Repeated false alarms',
        ], $headers)->assertOk()
            ->assertJsonPath('banned', true)
            ->assertJsonPath('duration', '3d');

        $this->postJson("/api/v1/incidents/{$namedIncident}/ban", [], $headers)
            ->assertOk()
            ->assertJsonPath('banned', false);

        $this->deleteJson("/api/v1/incidents/{$namedIncident}", [], $headers)->assertOk();
        $this->deleteJson("/api/v1/incidents/{$incidentId}", [], $headers)
            ->assertOk()
            ->assertJson(['ok' => true]);

        // Bookings: list with pagination, default-locked schedule, batch open, create, verify-client, status update
        $this->getJson('/api/v1/bookings?limit=2', $headers)
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.showing', 2)
            ->assertJsonPath('meta.has_more', true)
            ->assertJsonStructure(['data', 'time_slots', 'meta' => ['total', 'total_all', 'showing', 'has_more', 'pending_count', 'places', 'services']]);

        $targetDate = now()->addDays(10)->toDateString();
        $this->getJson("/api/v1/bookings/schedule?date={$targetDate}", $headers)
            ->assertOk()
            ->assertJsonPath('open_count', 0)
            ->assertJsonPath('total_slots', 7);

        $client = $this->getJson('/api/v1/clients', $headers)->assertOk()->json('data.0');
        $animalId = $client['animals'][0]['id'];

        $this->postJson('/api/v1/bookings', [
            'client_id' => $client['id'],
            'service' => 'Anti-rabies vaccination',
            'visit_place' => 'City Veterinary Office',
            'animal_ids' => [$animalId],
            'booking_date' => $targetDate,
            'time_slot' => '09:00 AM - 10:00 AM',
        ], $headers)->assertUnprocessable();

        $this->postJson('/api/v1/bookings/schedule/batch', [
            'schedule_date' => $targetDate,
            'slots' => [
                ['time_slot' => '09:00 AM - 10:00 AM', 'is_open' => true],
                ['time_slot' => '10:00 AM - 11:00 AM', 'is_open' => false],
            ],
        ], $headers)->assertOk()->assertJsonPath('open_count', 1);

        $createdBooking = $this->postJson('/api/v1/bookings', [
            'client_id' => $client['id'],
            'service' => 'Anti-rabies vaccination',
            'visit_place' => 'City Veterinary Office',
            'animal_ids' => [$animalId],
            'booking_date' => $targetDate,
            'time_slot' => '09:00 AM - 10:00 AM',
        ], $headers)->assertCreated()->json('data');

        $medicine = $this->getJson("/api/v1/bookings/{$createdBooking['id']}/medicines", $headers)
            ->assertOk()
            ->json('data.0');
        $this->assertNotEmpty($medicine['batches']);

        $this->patchJson("/api/v1/bookings/{$createdBooking['id']}/status", [
            'status' => 'Approved',
            'stock_item_id' => $medicine['id'],
            'stock_batch_id' => $medicine['batches'][0]['id'],
        ], $headers)->assertOk()->assertJsonPath('data.status', 'Approved');

        $this->patchJson("/api/v1/bookings/{$createdBooking['id']}/animals/{$animalId}/status", [
            'status' => 'Approved',
        ], $headers)->assertOk();
        $this->patchJson("/api/v1/bookings/{$createdBooking['id']}/animals/{$animalId}/status", [
            'status' => 'Completed',
        ], $headers)->assertOk();

        $this->patchJson("/api/v1/bookings/{$createdBooking['id']}/status", [
            'status' => 'Completed',
        ], $headers)->assertOk()->assertJsonPath('data.status', 'Completed');

        $this->getJson('/api/v1/bookings/verify-client?client_code=' . urlencode($client['client_code']), $headers)
            ->assertOk()
            ->assertJsonPath('found', true);

        // Events list, creation, publish/lock, registrations, verify-client, end-event workflow
        $this->getJson('/api/v1/events?limit=2&status=Published', $headers)
            ->assertOk()
            ->assertJsonStructure(['data', 'meta' => ['total', 'total_all', 'showing', 'has_more', 'veterinarians']]);

        $createdEvent = $this->postJson('/api/v1/events', [
            'program' => 'l',
            'title' => 'Free Deworming Drive',
            'event_date' => $targetDate,
            'time_window' => '8am - 3pm',
            'location' => 'Apokon Barangay Hall',
            'barangay' => 'Apokon',
            'veterinarian' => 'Dr. Ana Reyes',
            'medicine_lot_no' => 'DW-2026-099',
            'medicine_type' => 'Deworming',
            'slots' => 80,
        ], $headers)->assertCreated()->assertJsonPath('data.status', 'Upcoming')->json('data');

        $this->postJson("/api/v1/events/{$createdEvent['id']}/registrations", [
            'client_id' => $client['id'],
            'animal_ids' => [$animalId],
            'status' => 'Pending',
        ], $headers)->assertCreated();

        // Start event -> Ongoing (Published)
        $this->postJson("/api/v1/events/{$createdEvent['id']}/start", [], $headers)
            ->assertOk()
            ->assertJsonPath('data.status', 'Ongoing');

        // Locked once live
        $this->patchJson("/api/v1/events/{$createdEvent['id']}", [
            'title' => 'Should Be Locked',
        ], $headers)->assertStatus(422);

        $this->deleteJson("/api/v1/events/{$createdEvent['id']}", [], $headers)
            ->assertStatus(422);

        $this->getJson("/api/v1/events/{$createdEvent['id']}/registrations?status=Pending", $headers)
            ->assertOk()
            ->assertJsonPath('meta.counts.pending', 1);

        $this->getJson('/api/v1/events/verify-client?client_code=' . urlencode($client['client_code']), $headers)
            ->assertOk()
            ->assertJsonPath('found', true);

        $this->postJson("/api/v1/events/{$createdEvent['id']}/end", [], $headers)
            ->assertOk()
            ->assertJsonPath('data.status', 'Closed')
            ->assertJsonPath('rejected_count', 1);

        // Client Records pagination, edit status, and animal birthday->age_label flow
        $this->getJson('/api/v1/clients?per_page=10&page=1', $headers)
            ->assertOk()
            ->assertJsonStructure(['data', 'meta' => ['current_page', 'last_page', 'per_page', 'total', 'from', 'to']]);

        $this->patchJson("/api/v1/clients/{$client['id']}", [
            'status' => 'Non-active',
            'address' => 'Apokon, Tagum City, Davao del Norte',
        ], $headers)->assertOk()->assertJsonPath('data.status', 'Non-active');

        $this->getJson("/api/v1/clients/{$client['id']}", $headers)
            ->assertOk()
            ->assertJsonPath('data.status', 'Non-active')
            ->assertJsonStructure(['data' => ['next_pet_code', 'next_livestock_code']]);

        $this->postJson("/api/v1/clients/{$client['id']}/animals", [
            'category' => 'pet',
            'name' => 'Bantay Junior',
            'species' => 'Dog',
            'breed' => 'Aspin',
            'sex' => 'M',
            'birthday' => '2024-03-01',
        ], $headers)->assertCreated()->assertJsonPath('data.approval_status', 'approved');

        $this->getJson('/api/v1/audit-logs', $headers)
            ->assertOk()
            ->assertJsonStructure(['data', 'filters']);
    }

    public function test_disabled_user_cannot_log_in(): void
    {
        User::where('email', 'maria.santos@tagumvet.gov.ph')->update(['status' => 'disabled']);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'maria.santos@tagumvet.gov.ph',
            'password' => 'Admin@12345',
        ])->assertForbidden();
    }

    public function test_dashboard_endpoints_require_authentication(): void
    {
        $this->getJson('/api/dashboard/summary')->assertUnauthorized();
        $this->getJson('/api/dashboard/bookings/upcoming')->assertUnauthorized();
        $this->getJson('/api/dashboard/events')->assertUnauthorized();
    }

    public function test_event_creation_and_lifecycle_follow_publish_and_end_flow(): void
    {
        $admin = User::where('email', 'admin@yourcity.gov')->firstOrFail();
        $this->actingAs($admin, 'sanctum');

        $created = $this->postJson('/api/v1/events', [
            'program' => 'v',
            'title' => 'Community Vaccination Day',
            'event_date' => now()->addDays(10)->toDateString(),
            'time_window' => '08:00 - 15:00',
            'location' => 'Tagum City Hall',
            'barangay' => 'Magugpo Poblacion',
            'veterinarian' => 'Dr. Maria Santos',
            'medicine_lot_no' => 'VX-2026-014',
            'medicine_type' => 'Vaccine',
            'slots' => 80,
        ])->assertCreated()
            ->assertJsonPath('data.status', 'Upcoming')
            ->assertJsonPath('data.medicine_type', 'Vaccine');

        $eventId = $created->json('data.id');
        $this->getJson("/api/v1/events/{$eventId}")
            ->assertOk()
            ->assertJsonPath('data.title', 'Community Vaccination Day')
            ->assertJsonPath('data.active_registrations_count', 0);

        $this->getJson('/api/v1/events?status=Pending&q=Community')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $eventId);

        $this->patchJson("/api/v1/events/{$eventId}", ['status' => 'Ongoing'])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Use the start or end event action to change event status.');

        $this->postJson("/api/v1/events/{$eventId}/start")
            ->assertOk()
            ->assertJsonPath('data.status', 'Ongoing');

        $liveEvent = \App\Models\Event::where('status', 'Ongoing')->where('id', '!=', $eventId)->firstOrFail();
        $this->postJson("/api/v1/events/{$liveEvent->id}/end")
            ->assertOk()
            ->assertJsonPath('data.status', 'Closed')
            ->assertJsonPath('cancelled_count', 3)
            ->assertJsonPath('rejected_count', 2);

        $this->postJson("/api/v1/events/{$liveEvent->id}/end")
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Only live events can be ended.');
    }

    public function test_event_registration_filters_and_status_transitions_are_scoped(): void
    {
        $admin = User::where('email', 'admin@yourcity.gov')->firstOrFail();
        $this->actingAs($admin, 'sanctum');

        $event = \App\Models\Event::where('status', 'Ongoing')->firstOrFail();
        $pending = \App\Models\EventRegistration::where('event_id', $event->id)
            ->where('status', 'Pending')
            ->firstOrFail();

        $filtered = $this->getJson("/api/v1/events/{$event->id}/registrations?status=Pending&animal=pet")
            ->assertOk()
            ->assertJsonPath('meta.counts.pending', 2)
            ->assertJsonPath('data.0.status', 'Pending');

        foreach ($filtered->json('data') as $registration) {
            $this->assertContains('pet', array_column($registration['animals'], 'category'));
        }

        $verified = $this->getJson('/api/v1/events/verify-client?client_code=' . urlencode($pending->client->client_code))
            ->assertOk()
            ->assertJsonPath('found', true);
        $this->assertTrue(collect($verified->json('registrations'))->contains(
            fn (array $registration) => $registration['event']['id'] === $event->id
        ));

        $this->patchJson("/api/v1/events/{$event->id}/registrations/{$pending->id}", [
            'status' => 'Approved',
        ])->assertOk()->assertJsonPath('data.status', 'Approved');

        $this->patchJson("/api/v1/events/{$event->id}/registrations/{$pending->id}", [
            'status' => 'Completed',
        ])->assertOk()->assertJsonPath('data.status', 'Completed');

        $otherEvent = \App\Models\Event::where('status', 'Ongoing')->where('id', '!=', $event->id)->firstOrFail();
        $this->patchJson("/api/v1/events/{$otherEvent->id}/registrations/{$pending->id}", [
            'status' => 'Approved',
        ])->assertNotFound();
    }

    public function test_dashboard_endpoints_read_seeded_database_data(): void
    {
        $user = User::where('email', 'admin@yourcity.gov')->firstOrFail();
        $token = $user->createToken('test-token')->plainTextToken;
        $headers = ['Authorization' => "Bearer {$token}"];

        $summary = $this->getJson('/api/dashboard/summary?period=30', $headers)
            ->assertOk()
            ->assertJsonStructure([
                'records',
                'reports',
                'incidents',
                'kpis' => ['all_animals', 'pets', 'livestock', 'bookings', 'pending_bookings', 'incidents'],
                'walk_ins',
                'stocks',
                'stock_attention',
                'barangays',
            ]);

        $this->assertNotEmpty($summary->json('records'));
        $this->assertNotEmpty($summary->json('incidents'));
        $this->assertNotEmpty($summary->json('stocks'));
        $this->assertCount(23, $summary->json('barangays'));
        $this->assertGreaterThan(0, $summary->json('kpis.all_animals'));

        $vacOnly = $this->getJson('/api/dashboard/summary?period=30&category=v', $headers)->assertOk();
        $vacPrograms = collect($vacOnly->json('records'))->pluck('program')->unique()->all();
        $this->assertSame(['v'], $vacPrograms);

        $bookings = $this->getJson('/api/dashboard/bookings/upcoming', $headers)
            ->assertOk()
            ->assertJsonStructure(['bookings']);
        $this->assertNotEmpty($bookings->json('bookings'));

        $events = $this->getJson('/api/dashboard/events', $headers)
            ->assertOk()
            ->assertJsonStructure(['events']);
        $this->assertNotEmpty($events->json('events'));
    }

    public function test_heatmap_endpoint_requires_authentication(): void
    {
        $this->getJson('/api/v1/heatmap')->assertUnauthorized();
        $this->getJson('/api/heatmap')->assertUnauthorized();
    }

    public function test_heatmap_endpoint_reads_barangays_incidents_and_events_from_database(): void
    {
        $user = User::where('email', 'admin@yourcity.gov')->firstOrFail();
        $token = $user->createToken('test-token')->plainTextToken;
        $headers = ['Authorization' => "Bearer {$token}"];

        $response = $this->getJson('/api/v1/heatmap', $headers)
            ->assertOk()
            ->assertJsonStructure([
                'barangays' => [
                    ['id', 'name', 'lat', 'lng', 'incidents_total', 'incidents_open', 'services_total', 'events_total'],
                ],
                'incidents',
                'events',
                'summary' => ['total_barangays', 'incidents_on_map', 'open_incidents', 'active_events', 'services_total'],
            ]);

        $this->assertCount(23, $response->json('barangays'));
        $this->assertGreaterThan(0, $response->json('summary.incidents_on_map'));
        $this->assertGreaterThan(0, $response->json('summary.active_events'));

        $filtered = $this->getJson('/api/heatmap?barangay=Apokon', $headers)->assertOk();
        $incidentBarangays = collect($filtered->json('incidents'))->pluck('barangay')->unique()->all();
        $this->assertSame(['Apokon'], $incidentBarangays);
    }

    public function test_audit_log_records_failed_sign_ins_without_summary_stats(): void
    {
        $admin = User::where('email', 'admin@yourcity.gov')->firstOrFail();

        $this->postJson('/api/v1/auth/login', [
            'email' => $admin->email,
            'password' => 'incorrect-password',
        ])->assertUnauthorized();

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/audit-logs')
            ->assertOk()
            ->assertJsonPath('data.0.action', 'Failed sign-in')
            ->assertJsonStructure([
                'data' => [['id', 'actor_name', 'action', 'area', 'logged_at']],
                'filters' => ['areas', 'actors'],
            ])
            ->assertJsonMissingPath('stats');
    }

    public function test_staff_without_audit_permission_cannot_read_audit_logs(): void
    {
        $staff = User::where('email', 'maria.santos@tagumvet.gov.ph')->firstOrFail();
        $staff->update([
            'role' => 'vac',
            'role_label' => User::ROLES['vac'],
            'permissions' => User::defaultPermissionsForRole('vac'),
        ]);

        $this->actingAs($staff, 'sanctum')
            ->getJson('/api/v1/audit-logs')
            ->assertForbidden();
    }

    public function test_staff_without_user_management_permission_cannot_list_users(): void
    {
        $staff = User::where('email', 'maria.santos@tagumvet.gov.ph')->firstOrFail();
        $staff->update([
            'role' => 'vac',
            'role_label' => User::ROLES['vac'],
            'permissions' => User::defaultPermissionsForRole('vac'),
        ]);

        $this->actingAs($staff, 'sanctum')
            ->getJson('/api/v1/users')
            ->assertForbidden();
    }

    public function test_head_admin_can_add_pending_user_with_selected_permissions(): void
    {
        $admin = User::where('email', 'admin@yourcity.gov')->firstOrFail();
        $permissions = User::defaultPermissionsForRole('cus');
        $permissions['map'] = ['pr' => [], 'ac' => ['view', 'print']];

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/users', [
                'name' => 'New Clinic Worker',
                'email' => 'new.worker@tagumvet.gov.ph',
                'role' => 'cus',
                'permissions' => $permissions,
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.permissions.map.ac', ['view', 'print']);

        $user = User::where('email', 'new.worker@tagumvet.gov.ph')->firstOrFail();
        $this->assertFalse(Hash::check('Admin@12345', $user->password));
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'Added pending user',
            'target' => 'New Clinic Worker',
            'details' => 'Pending account created; invitation email not sent',
        ]);
    }

    public function test_head_admin_can_reset_password_and_reset_is_audited(): void
    {
        $admin = User::where('email', 'admin@yourcity.gov')->firstOrFail();
        $target = User::where('email', 'maria.santos@tagumvet.gov.ph')->firstOrFail();
        $target->createToken('existing-session');

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/users/{$target->id}/password", [
                'password' => 'TemporaryPass123!',
                'password_confirmation' => 'TemporaryPass123!',
            ])
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertTrue(Hash::check('TemporaryPass123!', $target->fresh()->password));
        $this->assertCount(0, $target->fresh()->tokens);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'Reset user password',
            'target' => $target->name,
        ]);
    }

    public function test_deactivating_a_user_revokes_existing_tokens(): void
    {
        $admin = User::where('email', 'admin@yourcity.gov')->firstOrFail();
        $target = User::where('email', 'maria.santos@tagumvet.gov.ph')->firstOrFail();
        $target->createToken('existing-session');

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/users/{$target->id}/status", ['status' => 'disabled'])
            ->assertOk();

        $this->assertCount(0, $target->fresh()->tokens);
    }
}