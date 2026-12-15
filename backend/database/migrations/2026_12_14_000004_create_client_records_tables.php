<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('clients')) {
            Schema::create('clients', function (Blueprint $table): void {
                $table->string('id', 32)->primary();
                $table->string('name', 191);
                $table->string('email', 191)->nullable();
                $table->string('contact', 50)->nullable();
                $table->string('address')->nullable();
                $table->string('purok', 100)->nullable();
                $table->string('barangay', 100);
                $table->string('gender', 1)->nullable();
                $table->date('date_of_birth')->nullable();
                $table->string('status', 20)->default('Active');
                $table->timestamps();
            });
        } else {
            Schema::table('clients', function (Blueprint $table): void {
                if (! Schema::hasColumn('clients', 'gender')) {
                    $table->string('gender', 1)->nullable();
                }
                if (! Schema::hasColumn('clients', 'date_of_birth')) {
                    $table->date('date_of_birth')->nullable();
                }
            });
        }

        if (! Schema::hasTable('animals')) {
            Schema::create('animals', function (Blueprint $table): void {
                $table->string('id', 32)->primary();
                $table->string('client_id', 32)->index();
                $table->string('name', 191);
                $table->string('type', 50);
                $table->string('breed', 100)->nullable();
                $table->string('sex', 20)->nullable();
                $table->date('birth_date')->nullable();
                $table->string('animal_group', 20)->default('pet');
                $table->string('status', 20)->default('Active');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        // Client and animal records may predate this migration; preserve them on rollback.
    }
};
