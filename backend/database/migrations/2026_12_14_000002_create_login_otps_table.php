<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('login_otps')) {
            Schema::create('login_otps', function (Blueprint $table): void {
                $table->id();
                $table->string('email');
                $table->string('code', 255);
                $table->timestamp('expires_at');
                $table->unsignedTinyInteger('attempts')->default(0);
                $table->timestamps();
                $table->index('email');
            });

            return;
        }

        if (Schema::hasColumn('login_otps', 'code')) {
            Schema::table('login_otps', function (Blueprint $table): void {
                $table->string('code', 255)->change();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('login_otps');
    }
};
