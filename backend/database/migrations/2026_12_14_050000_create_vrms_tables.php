<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $legacySchema = $this->usesLegacySchema();
        $userColumns = [
            'role' => ! Schema::hasColumn('users', 'role'),
            'role_label' => ! Schema::hasColumn('users', 'role_label'),
            'status' => ! Schema::hasColumn('users', 'status'),
            'permissions' => ! Schema::hasColumn('users', 'permissions'),
            'last_login_at' => ! Schema::hasColumn('users', 'last_login_at'),
            'otp_code' => ! Schema::hasColumn('users', 'otp_code'),
            'otp_expires_at' => ! Schema::hasColumn('users', 'otp_expires_at'),
        ];

        Schema::table('users', function (Blueprint $table) use ($userColumns) {
            if ($userColumns['role']) {
                $table->string('role', 32)->default('head')->after('password');
            }
            if ($userColumns['role_label']) {
                $table->string('role_label', 64)->default('Head admin')->after('role');
            }
            if ($userColumns['status']) {
                $table->string('status', 24)->default('active')->after('role_label');
            }
            if ($userColumns['permissions']) {
                $table->json('permissions')->nullable()->after('status');
            }
            if ($userColumns['last_login_at']) {
                $table->timestamp('last_login_at')->nullable()->after('permissions');
            }
            if ($userColumns['otp_code']) {
                $table->string('otp_code', 10)->nullable()->after('last_login_at');
            }
            if ($userColumns['otp_expires_at']) {
                $table->timestamp('otp_expires_at')->nullable()->after('otp_code');
            }
        });

        if ($legacySchema) {
            if (! Schema::hasTable('audit_logs')) {
                Schema::create('audit_logs', function (Blueprint $table) {
                    $table->id();
                    $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                    $table->string('actor_name', 100);
                    $table->string('actor_role', 64)->default('Head admin');
                    $table->string('area', 64);
                    $table->string('action', 120);
                    $table->string('target', 160)->nullable();
                    $table->text('details')->nullable();
                    $table->timestamp('logged_at')->nullable();
                    $table->timestamps();
                });
            }

            return;
        }

        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('client_code', 32)->unique();
            $table->string('name');
            $table->string('contact', 40);
            $table->string('barangay', 100);
            $table->string('address');
            $table->string('sex', 8)->default('M');
            $table->date('birthday')->nullable();
            $table->date('registered_at')->nullable();
            $table->boolean('is_banned')->default(false);
            $table->string('ban_reason')->nullable();
            $table->timestamps();
        });

        Schema::create('animals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->string('category', 20)->default('pet'); // pet | livestock
            $table->string('animal_code', 40)->nullable(); // PET-2026-0001 or Tag SW-10
            $table->string('name');
            $table->string('species', 60);
            $table->string('breed', 80)->nullable();
            $table->string('sex', 8)->default('M');
            $table->date('birthday')->nullable();
            $table->string('age_label', 40)->nullable();
            $table->string('color', 80)->nullable();
            $table->unsignedInteger('head_count')->default(1);
            $table->boolean('is_castrated')->default(false);
            $table->string('approval_status', 24)->default('approved'); // approved | pending | rejected
            $table->string('rejection_reason')->nullable();
            $table->string('photo_url')->nullable();
            $table->date('registered_at')->nullable();
            $table->timestamps();
        });

        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('event_code', 32)->unique();
            $table->string('program', 8); // v | l | c
            $table->string('title');
            $table->string('status', 24)->default('Ongoing'); // Upcoming | Ongoing | Closed | Cancelled
            $table->date('event_date');
            $table->string('time_window', 64)->nullable();
            $table->string('location');
            $table->string('barangay', 100)->nullable();
            $table->string('veterinarian')->nullable();
            $table->string('technician')->nullable();
            $table->string('medicine_lot_no', 64)->nullable();
            $table->string('medicine_source', 120)->nullable();
            $table->date('medicine_expiry')->nullable();
            $table->string('reason')->nullable();
            $table->unsignedInteger('slots')->default(50);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('event_registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->json('animal_ids')->nullable();
            $table->string('status', 24)->default('Pending'); // Pending | Approved | Rejected | Completed
            $table->string('rejection_reason')->nullable();
            $table->timestamp('registered_at')->nullable();
            $table->timestamps();
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('booking_code', 32)->unique();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->string('program', 8)->default('v'); // v | l | c
            $table->string('service');
            $table->string('visit_place', 80)->default('City Veterinary Office');
            $table->string('barangay', 100)->nullable();
            $table->json('animal_ids')->nullable();
            $table->date('booking_date');
            $table->string('time_slot', 40);
            $table->string('status', 24)->default('Pending'); // Pending | Approved | Rejected | Completed | Cancelled
            $table->text('notes')->nullable();
            $table->string('rejection_reason')->nullable();
            $table->timestamps();
        });

        Schema::create('booking_schedule_blocks', function (Blueprint $table) {
            $table->id();
            $table->date('schedule_date');
            $table->string('time_slot', 40);
            $table->boolean('is_blocked')->default(true);
            $table->string('reason')->nullable();
            $table->timestamps();

            $table->unique(['schedule_date', 'time_slot']);
        });

        Schema::create('service_records', function (Blueprint $table) {
            $table->id();
            $table->string('program', 8); // v | l | c
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('animal_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('event_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('booking_id')->nullable()->constrained()->nullOnDelete();
            $table->date('service_date');
            $table->string('treatment_type', 80)->nullable();
            $table->string('vaccine_or_drug', 120)->nullable();
            $table->string('batch_lot_no', 64)->nullable();
            $table->date('next_due_date')->nullable();
            $table->string('handled_by', 100)->nullable();
            $table->string('technician', 100)->nullable();
            $table->string('remarks', 160)->default('Done');
            $table->json('head_counts')->nullable(); // For livestock e.g. {"Goat": 4, "Swine": 2}
            $table->timestamps();
        });

        Schema::create('stock_items', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('category', 40)->default('vaccine'); // vaccine | medicine | vitamin | supply
            $table->string('program', 8)->default('v'); // v | l | c | all
            $table->string('unit', 32)->default('doses');
            $table->unsignedInteger('low_stock_threshold')->default(30);
            $table->timestamps();
        });

        Schema::create('stock_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_item_id')->constrained()->cascadeOnDelete();
            $table->string('lot_number', 64);
            $table->string('source', 120)->default('LGU Purchase');
            $table->date('expiry_date')->nullable();
            $table->unsignedInteger('vials')->default(1);
            $table->unsignedInteger('doses_per_vial')->default(10);
            $table->unsignedInteger('total_units')->default(10);
            $table->unsignedInteger('remaining_units')->default(10);
            $table->string('status', 24)->default('active'); // active | disposed
            $table->string('disposal_reason')->nullable();
            $table->timestamp('disposed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('stock_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('stock_batch_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 24); // received | used | adjusted | disposed
            $table->integer('quantity_change');
            $table->string('animal_details')->nullable();
            $table->string('owner_name')->nullable();
            $table->string('given_by', 100)->nullable();
            $table->string('reason')->nullable();
            $table->timestamp('logged_at')->nullable();
            $table->timestamps();
        });

        Schema::create('incidents', function (Blueprint $table) {
            $table->id();
            $table->string('incident_no', 32)->unique();
            $table->date('incident_date');
            $table->string('incident_time', 16)->nullable();
            $table->string('reporter_name')->default('Anonymous');
            $table->string('contact', 40)->nullable();
            $table->string('purok', 32)->nullable();
            $table->string('barangay', 100);
            $table->unsignedTinyInteger('type_index')->default(0); // 0..4
            $table->string('type_label', 60);
            $table->string('animal', 60)->default('Dog');
            $table->string('specific_details')->nullable();
            $table->string('landmark')->nullable();
            $table->text('details');
            $table->text('action_taken')->nullable();
            $table->unsignedTinyInteger('status')->default(0); // 0=New, 1=Acknowledged, 2=Resolved
            $table->timestamp('acknowledged_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->decimal('latitude', 10, 6)->nullable();
            $table->decimal('longitude', 10, 6)->nullable();
            $table->boolean('on_map')->default(true);
            $table->json('photos')->nullable();
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('actor_name', 100);
            $table->string('actor_role', 64)->default('Head admin');
            $table->string('area', 64);
            $table->string('action', 120);
            $table->string('target', 160)->nullable();
            $table->text('details')->nullable();
            $table->timestamp('logged_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        if ($this->usesLegacySchema()) {
            return;
        }

        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('incidents');
        Schema::dropIfExists('stock_logs');
        Schema::dropIfExists('stock_batches');
        Schema::dropIfExists('stock_items');
        Schema::dropIfExists('service_records');
        Schema::dropIfExists('booking_schedule_blocks');
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('event_registrations');
        Schema::dropIfExists('events');
        Schema::dropIfExists('animals');
        Schema::dropIfExists('clients');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'role', 'role_label', 'status', 'permissions',
                'last_login_at', 'otp_code', 'otp_expires_at',
            ]);
        });
    }

    private function usesLegacySchema(): bool
    {
        return Schema::hasColumn('users', 'programs')
            || Schema::hasColumn('users', 'custom_permissions');
    }
};
