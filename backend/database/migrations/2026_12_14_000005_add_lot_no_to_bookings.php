<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('bookings') && ! Schema::hasColumn('bookings', 'lot_no')) {
            Schema::table('bookings', function (Blueprint $table): void {
                $table->string('lot_no', 100)->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('bookings') && Schema::hasColumn('bookings', 'lot_no')) {
            Schema::table('bookings', function (Blueprint $table): void {
                $table->dropColumn('lot_no');
            });
        }
    }
};
