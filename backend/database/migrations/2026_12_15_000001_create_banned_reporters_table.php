<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('banned_reporters', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('contact', 40)->nullable();
            $table->string('duration', 24)->default('7d'); // 24h | 3d | 7d | 30d | permanent
            $table->string('reason')->nullable();
            $table->timestamp('banned_until')->nullable();
            $table->string('banned_by', 100)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['name', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('banned_reporters');
    }
};
