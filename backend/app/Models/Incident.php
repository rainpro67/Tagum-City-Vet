<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Incident extends Model
{
    public const TYPES = [
        0 => 'Stray animals',
        1 => 'Sick / dead animal',
        2 => 'Animal bite',
        3 => 'Suspected outbreak',
        4 => 'Other',
    ];

    public const STATUSES = [
        0 => 'Received',
        1 => 'In progress',
        2 => 'Resolved',
    ];

    protected $appends = [
        'days_open',
        'status_label',
        'reporter_banned',
    ];

    protected $fillable = [
        'incident_no',
        'incident_date',
        'incident_time',
        'reporter_name',
        'contact',
        'purok',
        'barangay',
        'type_index',
        'type_label',
        'animal',
        'specific_details',
        'landmark',
        'details',
        'action_taken',
        'status',
        'acknowledged_at',
        'resolved_at',
        'latitude',
        'longitude',
        'on_map',
        'photos',
    ];

    protected function casts(): array
    {
        return [
            'incident_date' => 'date:Y-m-d',
            'type_index' => 'integer',
            'status' => 'integer',
            'acknowledged_at' => 'datetime',
            'resolved_at' => 'datetime',
            'latitude' => 'float',
            'longitude' => 'float',
            'on_map' => 'boolean',
            'photos' => 'array',
        ];
    }

    public function getDaysOpenAttribute(): int
    {
        if (! $this->incident_date) {
            return 0;
        }

        $start = Carbon::parse($this->incident_date)->startOfDay();
        $end = ($this->status === 2 && $this->resolved_at)
            ? $this->resolved_at->copy()->startOfDay()
            : now()->startOfDay();

        return max(0, (int) $start->diffInDays($end, false));
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? 'Received';
    }

    public function getReporterBannedAttribute(): bool
    {
        if (array_key_exists('reporter_banned', $this->attributes)) {
            return (bool) $this->attributes['reporter_banned'];
        }

        $name = trim((string) $this->reporter_name);
        if ($name === '' || strcasecmp($name, 'Anonymous') === 0) {
            return false;
        }

        $ban = BannedReporter::where('name', $name)
            ->where('is_active', true)
            ->latest('id')
            ->first();

        if ($ban && $ban->isCurrentlyActive()) {
            return true;
        }

        return Client::where('name', $name)->where('is_banned', true)->exists();
    }
}
