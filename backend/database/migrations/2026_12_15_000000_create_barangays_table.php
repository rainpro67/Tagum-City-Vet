<?php

use Database\Seeders\VrmsSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('barangays')) {
            Schema::create('barangays', function (Blueprint $table) {
                $table->id();
                $table->string('name', 100)->unique();
                $table->decimal('latitude', 10, 6);
                $table->decimal('longitude', 10, 6);
                $table->timestamps();
            });
        }

        $now = now();
        $rows = array_map(fn (array $b) => [
            'name' => $b['name'],
            'latitude' => $b['lat'],
            'longitude' => $b['lng'],
            'created_at' => $now,
            'updated_at' => $now,
        ], VrmsSeeder::BARANGAYS);

        DB::table('barangays')->insertOrIgnore($rows);
    }

    public function down(): void
    {
        Schema::dropIfExists('barangays');
    }
};
