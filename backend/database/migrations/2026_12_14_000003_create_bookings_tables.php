<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('bookings')) {
            Schema::create('bookings', function (Blueprint $table): void {
                $table->string('id')->primary();
                $table->string('client_id')->nullable()->index();
                $table->string('client_name');
                $table->string('booking_where', 30);
                $table->string('location');
                $table->string('service', 100);
                $table->date('booking_date')->index();
                $table->unsignedTinyInteger('booking_hour');
                $table->string('status', 30)->default('Pending')->index();
                $table->string('contact', 50)->nullable();
                $table->string('address')->nullable();
                $table->text('reason')->nullable();
                $table->string('cancelled_by')->nullable();
                $table->text('notes')->nullable();
                $table->json('animals')->nullable();
                $table->timestamps();

                $table->index(['booking_date', 'booking_hour', 'status']);
            });
        } else {
            Schema::table('bookings', function (Blueprint $table): void {
                if (! Schema::hasColumn('bookings', 'contact')) {
                    $table->string('contact', 50)->nullable();
                }
                if (! Schema::hasColumn('bookings', 'address')) {
                    $table->string('address')->nullable();
                }
                if (! Schema::hasColumn('bookings', 'cancelled_by')) {
                    $table->string('cancelled_by')->nullable();
                }
                if (! Schema::hasColumn('bookings', 'notes')) {
                    $table->text('notes')->nullable();
                }
                if (! Schema::hasColumn('bookings', 'animals')) {
                    $table->json('animals')->nullable();
                }
            });
        }

        if (! Schema::hasTable('booking_schedules')) {
            Schema::create('booking_schedules', function (Blueprint $table): void {
                $table->date('schedule_date')->primary();
                $table->json('hours');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_schedules');
    }
};
