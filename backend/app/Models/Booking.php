<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class Booking extends Model
{
    protected $fillable = [
        'booking_code',
        'client_id',
        'program',
        'service',
        'visit_place',
        'barangay',
        'animal_ids',
        'booking_date',
        'time_slot',
        'status',
        'notes',
        'rejection_reason',
    ];

    protected static function booted(): void
    {
        static::creating(function (Booking $booking) {
            if (!empty($booking->booking_code)) {
                return;
            }

            $prefix = 'BK-' . now()->year . '-';

            $last = DB::table('bookings')
                ->where('booking_code', 'like', $prefix . '%')
                ->orderByDesc('booking_code')
                ->value('booking_code');

            $next = $last ? ((int) substr($last, -4)) + 1 : 1;

            $booking->booking_code = $prefix . str_pad($next, 4, '0', STR_PAD_LEFT);
        });
    }

    protected function casts(): array
    {
        return [
            'animal_ids' => 'array',
            'booking_date' => 'date:Y-m-d',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
}
