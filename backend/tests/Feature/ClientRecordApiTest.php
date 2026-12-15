<?php

namespace Tests\Feature;

use App\Models\Animal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientRecordApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_endpoints_require_authentication(): void
    {
        $this->getJson('/api/clients')->assertUnauthorized();
        $this->postJson('/api/clients', [])->assertUnauthorized();
    }

    public function test_authenticated_users_can_create_list_and_lookup_clients(): void
    {
        $this->actingAs(User::factory()->create(), 'sanctum');

        $created = $this->postJson('/api/clients', [
            'name' => 'Sample Client',
            'gender' => 'F',
            'contact' => '09000000000',
            'dob' => '1990-01-01',
            'barangay' => 'Apokon',
            'address' => 'Purok 1, Apokon, Tagum City',
            'active' => true,
        ])->assertCreated()
            ->assertJsonPath('data.name', 'Sample Client')
            ->assertJsonPath('data.barangay', 'Apokon')
            ->assertJsonPath('data.active', true)
            ->assertJsonPath('data.pets', []);

        $clientId = $created->json('data.id');
        $animal = Animal::query()->create([
            'id' => 'TCV-2026-0001',
            'client_id' => $clientId,
            'name' => 'Bingo',
            'type' => 'Dog',
            'breed' => 'Aspin',
            'sex' => 'Male',
            'birth_date' => '2022-05-10',
            'animal_group' => 'pet',
            'status' => 'Active',
        ]);

        $listResponse = $this->getJson('/api/clients?status=active');
        $listResponse
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.pets.0.id', $animal->id);

        $this->getJson("/api/clients/lookup/{$animal->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $clientId)
            ->assertJsonPath('data.pets.0.name', 'Bingo');

        $this->assertDatabaseHas('clients', [
            'id' => $clientId,
            'name' => 'Sample Client',
        ]);
    }
}
