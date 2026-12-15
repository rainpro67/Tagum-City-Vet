<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('events') && ! Schema::hasColumn('events', 'medicine')) {
            Schema::table('events', function (Blueprint $table): void {
                $table->string('medicine', 100)->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('events') && Schema::hasColumn('events', 'medicine')) {
            Schema::table('events', function (Blueprint $table): void {
                $table->dropColumn('medicine');
            });
        }
    }
};
