<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Adds only the booking columns the approval workflow needs. Safe to re-run:
// every column is checked first, so it will not clash with other migrations.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            if (! Schema::hasColumn('bookings', 'client_name')) {
                $table->string('client_name')->nullable();
            }
            if (! Schema::hasColumn('bookings', 'contact')) {
                $table->string('contact', 40)->nullable();
            }
            if (! Schema::hasColumn('bookings', 'address')) {
                $table->string('address')->nullable();
            }
            if (! Schema::hasColumn('bookings', 'location')) {
                $table->string('location')->nullable();
            }
            if (! Schema::hasColumn('bookings', 'animals')) {
                $table->json('animals')->nullable();
            }
            if (! Schema::hasColumn('bookings', 'booking_hour')) {
                $table->unsignedTinyInteger('booking_hour')->nullable()->index();
            }
            if (! Schema::hasColumn('bookings', 'lot_no')) {
                $table->string('lot_no', 60)->nullable();
            }
            if (! Schema::hasColumn('bookings', 'cancelled_by')) {
                $table->string('cancelled_by')->nullable();
            }
        });

        // Fill booking_hour from time_slot ("01:00 PM - 02:00 PM" -> 13)
        DB::table('bookings')->whereNull('booking_hour')->orderBy('id')->each(function ($booking) {
            if (preg_match('/^(\d{1,2}):\d{2}\s*(AM|PM)/i', (string) $booking->time_slot, $m)) {
                $hour = ((int) $m[1]) % 12 + (strtoupper($m[2]) === 'PM' ? 12 : 0);
                DB::table('bookings')->where('id', $booking->id)->update(['booking_hour' => $hour]);
            }
        });

        // Copy the client's details onto existing bookings
        if (DB::getDriverName() === 'sqlite') {
            DB::statement('UPDATE bookings
                SET client_name = (SELECT name FROM clients WHERE clients.id = bookings.client_id),
                    contact = (SELECT contact FROM clients WHERE clients.id = bookings.client_id),
                    address = (SELECT address FROM clients WHERE clients.id = bookings.client_id)
                WHERE client_name IS NULL
                    AND EXISTS (SELECT 1 FROM clients WHERE clients.id = bookings.client_id)');
        } else {
            DB::statement('UPDATE bookings b JOIN clients c ON c.id = b.client_id
                SET b.client_name = c.name, b.contact = c.contact, b.address = c.address
                WHERE b.client_name IS NULL');
        }
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            foreach (['client_name', 'contact', 'address', 'location', 'animals', 'booking_hour', 'lot_no', 'cancelled_by'] as $column) {
                if (Schema::hasColumn('bookings', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};