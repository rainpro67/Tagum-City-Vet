<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\VrmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
