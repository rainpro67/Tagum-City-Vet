<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('events')) {
            Schema::create('events', function (Blueprint $table): void {
                $table->string('id', 32)->primary();
                $table->string('name', 191);
                $table->string('type', 30);
                $table->string('program', 30)->default('vaccination');
                $table->date('event_date')->index();
                $table->time('start_time');
                $table->time('end_time');
                $table->string('location', 191);
                $table->string('barangay', 100)->nullable();
                $table->unsignedInteger('max_registrants');
                $table->string('veterinarian', 191);
                $table->string('medicine', 100);
                $table->string('lot_no', 100);
                $table->string('lot_type', 100)->nullable();
                $table->string('status', 20)->default('Pending')->index();
                $table->timestamps();

                $table->index(['event_date', 'status']);
            });
        }

        Schema::create('event_registrations', function (Blueprint $table): void {
            $table->string('id', 32)->primary();
            $table->string('event_id', 32);
            $table->string('client_id', 32);
            $table->string('status', 20)->default('Pending')->index();
            $table->string('reason', 200)->nullable();
            $table->timestamps();

            $table->foreign('event_id')->references('id')->on('events')->cascadeOnDelete();
            $table->foreign('client_id')->references('id')->on('clients')->restrictOnDelete();
            $table->index(['event_id', 'client_id', 'status']);
        });

        Schema::create('event_registration_animals', function (Blueprint $table): void {
            $table->string('event_registration_id', 32);
            $table->string('animal_id', 32);
            $table->string('status', 20)->default('Pending');
            $table->string('reason', 200)->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->primary(['event_registration_id', 'animal_id']);
            $table->foreign('event_registration_id')->references('id')->on('event_registrations')->cascadeOnDelete();
            $table->foreign('animal_id')->references('id')->on('animals')->restrictOnDelete();
            $table->index(['animal_id', 'status']);
        });

        Schema::create('animal_services', function (Blueprint $table): void {
            $table->string('id', 32)->primary();
            $table->string('animal_id', 32);
            $table->string('event_id', 32);
            $table->string('registration_id', 32);
            $table->string('kind', 30);
            $table->string('service_name', 100);
            $table->date('date_given');
            $table->date('next_due')->nullable();
            $table->string('batch_no', 100);
            $table->string('given_by', 191);
            $table->timestamps();

            $table->foreign('animal_id')->references('id')->on('animals')->restrictOnDelete();
            $table->foreign('event_id')->references('id')->on('events')->cascadeOnDelete();
            $table->foreign('registration_id')->references('id')->on('event_registrations')->cascadeOnDelete();
            $table->unique(['event_id', 'animal_id']);
            $table->index(['animal_id', 'kind', 'date_given']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('animal_services');
        Schema::dropIfExists('event_registration_animals');
        Schema::dropIfExists('event_registrations');
        if (Schema::hasTable('events') && ! Schema::hasColumn('events', 'served_count')) {
            Schema::dropIfExists('events');
        }
    }
};
