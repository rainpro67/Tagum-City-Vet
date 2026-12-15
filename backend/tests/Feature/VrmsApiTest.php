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

        $this->getJson('/api/v1/dashboard', $headers)
            ->assertOk()
            ->assertJsonStructure(['kpis', 'charts', 'heatmap']);

        $this->postJson('/api/v1/incidents', [
            'barangay' => 'Apokon',
            'type_index' => 2,
            'animal' => 'Dog',
            'details' => 'Stray dog bite reported near crossing.',
        ], $headers)->assertCreated();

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
}
