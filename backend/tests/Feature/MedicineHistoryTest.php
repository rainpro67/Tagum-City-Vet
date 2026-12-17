<?php

namespace Tests\Feature;

use App\Models\Animal;
use App\Models\Client;
use App\Models\MedicineHistory;
use App\Models\StockBatch;
use App\Models\StockItem;
use App\Models\User;
use Database\Seeders\VrmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MedicineHistoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(VrmsSeeder::class);
    }

    public function test_recording_a_dose_deducts_stock_and_exposes_owner_and_pet_in_history(): void
    {
        [$batch, $animal, $client] = $this->makeStockAndAnimal();
        $user = User::where('email', 'admin@yourcity.gov')->firstOrFail();

        $this->actingAs($user)
            ->getJson('/api/v1/animals/search?q=Test%20Pet')
            ->assertOk()
            ->assertJsonFragment([
                'name' => $animal->name,
                'owner_name' => $client->name,
            ]);

        $this->actingAs($user)
            ->postJson("/api/v1/stocks/batches/{$batch->id}/use", [
                'animal_id' => $animal->id,
                'amount' => 2.5,
                'unit' => 'mL',
            ])
            ->assertCreated()
            ->assertJsonPath('data.stock_batch_id', $batch->id)
            ->assertJsonPath('data.amount', 2.5);

        $this->assertEquals(9, (int) DB::table('stock_batches')->where('id', $batch->id)->value('remaining_units'));
        $this->assertDatabaseHas('medicine_history', [
            'stock_batch_id' => $batch->id,
            'animal_id' => $animal->id,
            'amount' => 2.5,
            'unit' => 'mL',
        ]);

        $this->actingAs($user)
            ->getJson("/api/v1/stocks/{$batch->stock_item_id}/history")
            ->assertOk()
            ->assertJsonPath('data.0.owner_name', $client->name)
            ->assertJsonPath('data.0.pet_name', $animal->name)
            ->assertJsonPath('data.0.species', $animal->species)
            ->assertJsonPath('data.0.batch_lot_number', 'LOT-TEST')
            ->assertJsonPath('data.0.amount', 2.5)
            ->assertJsonPath('data.0.unit', 'mL')
            ->assertJsonPath('data.0.given_by', $user->name)
            ->assertJsonStructure(['data' => [['id', 'given_at', 'dose']]]);
    }

    public function test_dose_larger_than_available_stock_is_rejected_without_writing_history(): void
    {
        [$batch, $animal] = $this->makeStockAndAnimal();
        $batch->update(['remaining_units' => 0]);
        $user = User::where('email', 'admin@yourcity.gov')->firstOrFail();

        $this->actingAs($user)
            ->postJson("/api/v1/stocks/batches/{$batch->id}/use", [
                'animal_id' => $animal->id,
                'amount' => 1,
                'unit' => 'mL',
            ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.batch.0', 'There is not enough stock in this batch.');

        $this->assertEquals(0, (int) DB::table('stock_batches')->where('id', $batch->id)->value('remaining_units'));
        $this->assertDatabaseCount('medicine_history', 0);
    }

    public function test_disposed_batch_rejects_dose_without_writing_history(): void
    {
        [$batch, $animal] = $this->makeStockAndAnimal();
        $batch->update(['status' => 'disposed']);
        $user = User::where('email', 'admin@yourcity.gov')->firstOrFail();

        $this->actingAs($user)
            ->postJson("/api/v1/stocks/batches/{$batch->id}/use", [
                'animal_id' => $animal->id,
                'amount' => 1,
                'unit' => 'mL',
            ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.batch.0', 'This batch is not active and cannot be used.');

        $this->assertEquals(10, (float) DB::table('stock_batches')->where('id', $batch->id)->value('remaining_units'));
        $this->assertDatabaseCount('medicine_history', 0);
    }

    public function test_stock_list_includes_batch_fields_and_computed_low_status(): void
    {
        [$batch] = $this->makeStockAndAnimal();
        $batch->update(['remaining_units' => 2]);
        $user = User::where('email', 'admin@yourcity.gov')->firstOrFail();

        $this->actingAs($user)
            ->getJson('/api/v1/stocks?q=Test%20medicine')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Test medicine')
            ->assertJsonPath('data.0.is_low', true)
            ->assertJsonPath('data.0.status_label', 'Low stock')
            ->assertJsonPath('data.0.remaining_units', 2)
            ->assertJsonPath('data.0.total_units', 10)
            ->assertJsonPath('data.0.batches.0.id', $batch->id)
            ->assertJsonPath('data.0.batches.0.lot_number', 'LOT-TEST')
            ->assertJsonPath('data.0.batches.0.total_units', 10)
            ->assertJsonPath('data.0.batches.0.remaining_units', 2)
            ->assertJsonPath('data.0.batches.0.status', 'active');
    }

    public function test_item_history_includes_doses_from_all_batches_newest_first(): void
    {
        [$firstBatch, $animal, $client] = $this->makeStockAndAnimal();
        $secondBatch = StockBatch::create([
            'stock_item_id' => $firstBatch->stock_item_id,
            'lot_number' => 'LOT-SECOND',
            'source' => 'Test',
            'vials' => 1,
            'doses_per_vial' => 10,
            'total_units' => 10,
            'remaining_units' => 10,
            'status' => 'active',
        ]);
        $user = User::where('email', 'admin@yourcity.gov')->firstOrFail();

        MedicineHistory::create([
            'stock_batch_id' => $firstBatch->id,
            'animal_id' => $animal->id,
            'user_id' => $user->id,
            'amount' => 1,
            'unit' => 'mL',
            'given_at' => now()->subMinute(),
        ]);
        MedicineHistory::create([
            'stock_batch_id' => $secondBatch->id,
            'animal_id' => $animal->id,
            'user_id' => $user->id,
            'amount' => 2,
            'unit' => 'mL',
            'given_at' => now(),
        ]);

        $this->actingAs($user)
            ->getJson("/api/v1/stocks/{$firstBatch->stock_item_id}/history")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.batch_lot_number', 'LOT-SECOND')
            ->assertJsonPath('data.0.owner_name', $client->name)
            ->assertJsonPath('data.0.pet_name', $animal->name)
            ->assertJsonPath('data.0.species', $animal->species)
            ->assertJsonPath('data.0.given_by', $user->name)
            ->assertJsonPath('data.1.batch_lot_number', 'LOT-TEST');
    }

    public function test_add_batch_creates_a_new_item_and_returns_server_batch_columns(): void
    {
        $user = User::where('email', 'admin@yourcity.gov')->firstOrFail();

        $this->actingAs($user)
            ->postJson('/api/v1/stocks/batches', [
                'item_name' => 'New API medicine',
                'category' => 'medicine',
                'program' => 'all',
                'unit' => 'mL',
                'lot_number' => 'API-LOT',
                'source' => 'Test',
                'expiry_date' => now()->addYear()->toDateString(),
                'vials' => 3,
                'doses_per_vial' => 10,
            ])
            ->assertCreated()
            ->assertJsonPath('data.item.name', 'New API medicine')
            ->assertJsonPath('data.lot_number', 'API-LOT')
            ->assertJsonPath('data.total_units', 30)
            ->assertJsonPath('data.remaining_units', 30)
            ->assertJsonPath('data.status', 'active');
    }

    public function test_add_batch_for_existing_item_returns_both_batches_in_stock_list(): void
    {
        $user = User::where('email', 'admin@yourcity.gov')->firstOrFail();
        $item = StockItem::create([
            'name' => 'Existing API medicine',
            'category' => 'medicine',
            'program' => 'all',
            'unit' => 'mL',
            'low_stock_threshold' => 5,
        ]);
        StockBatch::create([
            'stock_item_id' => $item->id,
            'lot_number' => 'FIRST-LOT',
            'source' => 'Test',
            'vials' => 1,
            'doses_per_vial' => 10,
            'total_units' => 10,
            'remaining_units' => 10,
            'status' => 'active',
        ]);

        $this->actingAs($user)
            ->postJson('/api/v1/stocks/batches', [
                'stock_item_id' => $item->id,
                'lot_number' => 'SECOND-LOT',
                'source' => 'Test',
                'vials' => 2,
                'doses_per_vial' => 5,
            ])
            ->assertCreated()
            ->assertJsonPath('data.item.name', 'Existing API medicine')
            ->assertJsonPath('data.total_units', 10);

        $this->actingAs($user)
            ->getJson('/api/v1/stocks?q=Existing%20API%20medicine')
            ->assertOk()
            ->assertJsonCount(2, 'data.0.batches')
            ->assertJsonPath('data.0.total_units', 20)
            ->assertJsonPath('data.0.remaining_units', 20);
    }

    private function makeStockAndAnimal(): array
    {
        $client = Client::create([
            'client_code' => 'CL-TEST-0001',
            'name' => 'Test Client',
            'contact' => '09123456789',
            'barangay' => 'Apokon',
            'address' => 'Test address',
            'sex' => 'M',
        ]);
        $animal = Animal::create([
            'client_id' => $client->id,
            'category' => 'pet',
            'name' => 'Test Pet',
            'species' => 'Dog',
            'sex' => 'M',
            'approval_status' => 'approved',
        ]);
        $item = StockItem::create([
            'name' => 'Test medicine',
            'category' => 'medicine',
            'program' => 'all',
            'unit' => 'mL',
            'low_stock_threshold' => 5,
        ]);
        $batch = StockBatch::create([
            'stock_item_id' => $item->id,
            'lot_number' => 'LOT-TEST',
            'source' => 'Test',
            'vials' => 1,
            'doses_per_vial' => 10,
            'total_units' => 10,
            'remaining_units' => 10,
            'status' => 'active',
        ]);

        return [$batch, $animal, $client];
    }
}
