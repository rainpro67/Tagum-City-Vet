<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $columns = ['client_id' => true, 'animal_id' => true, 'event_id' => true, 'booking_id' => true];

        // Foreign keys on these columns would block the type change
        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            foreach (Schema::getForeignKeys('service_records') as $key) {
                if (array_intersect($key['columns'], array_keys($columns))) {
                    Schema::table('service_records', fn (Blueprint $t) => $t->dropForeign($key['name']));
                }
            }
        }

        Schema::table('service_records', function (Blueprint $table) use ($columns) {
            foreach ($columns as $name => $nullable) {
                $table->string($name, 32)->nullable($nullable)->change();
            }
        });
    }

    public function down(): void
    {
        // Text IDs such as CL-2026-0001 cannot go back to numbers
    }
};