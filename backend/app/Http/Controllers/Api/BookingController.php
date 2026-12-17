<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Animal;
use App\Models\Booking;
use App\Models\BookingScheduleBlock;
use App\Models\Client;
use App\Models\MedicineHistory;
use App\Models\ServiceRecord;
use App\Models\StockBatch;
use App\Models\StockItem;
use App\Models\StockLog;
use App\Services\AuditLogger;
use App\Services\StockItemLifecycle;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BookingController extends Controller
{
    public function __construct(private readonly StockItemLifecycle $stockItemLifecycle)
    {
    }

    public const TIME_SLOTS = [
        '08:00 AM - 09:00 AM',
        '09:00 AM - 10:00 AM',
        '10:00 AM - 11:00 AM',
        '01:00 PM - 02:00 PM',
        '02:00 PM - 03:00 PM',
        '03:00 PM - 04:00 PM',
        '04:00 PM - 05:00 PM',
    ];

    /**
     * List bookings with filters for search, status, place, service, program, date range, and time of day.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Booking::with('client.animals');

        if ($status = $request->string('status')->toString()) {
            if ($status !== 'all') {
                $query->where('status', $status);
            }
        }

        if ($place = $request->string('visit_place')->toString()) {
            if ($place !== 'all') {
                $query->where('visit_place', $place);
            }
        }

        if ($service = $request->string('service')->toString()) {
            if ($service !== 'all') {
                $query->where('service', $service);
            }
        }

        if ($program = $request->string('program')->toString()) {
            if ($program !== 'all') {
                $query->where('program', $program);
            }
        }

        if ($timeOfDay = $request->string('time_of_day')->toString()) {
            if ($timeOfDay === 'morning') {
                $query->where('booking_hour', '<', 12);
            } elseif ($timeOfDay === 'afternoon') {
                $query->where('booking_hour', '>=', 12);
            }
        }

        if ($from = $request->string('from')->toString()) {
            $query->whereDate('booking_date', '>=', $from);
        }

        if ($to = $request->string('to')->toString()) {
            $query->whereDate('booking_date', '<=', $to);
        }

        if ($q = trim($request->string('q')->toString())) {
            $like = "%{$q}%";
            $query->where(function (Builder $sub) use ($like) {
                $sub->where('booking_code', 'like', $like)
                    ->orWhere('client_name', 'like', $like)
                    ->orWhere('service', 'like', $like)
                    ->orWhere('visit_place', 'like', $like)
                    ->orWhere('barangay', 'like', $like)
                    ->orWhere('address', 'like', $like)
                    ->orWhere('status', 'like', $like)
                    ->orWhere('booking_date', 'like', $like);
            });
        }

        $filteredTotal = (clone $query)->count();

        $query->orderByRaw("CASE status WHEN 'Pending' THEN 0 WHEN 'Approved' THEN 1 WHEN 'Completed' THEN 2 WHEN 'Cancelled' THEN 3 WHEN 'Rejected' THEN 4 ELSE 5 END ASC")
            ->orderBy('booking_date')
            ->orderBy('id');

        $rawLimit = $request->input('limit');
        $limit = (is_numeric($rawLimit) && (int) $rawLimit > 0) ? min((int) $rawLimit, 500) : null;
        if ($limit !== null) {
            $query->limit($limit);
        }

        $bookings = $query->get()->map(fn (Booking $b) => $this->present($b))->values();

        $places = Booking::query()->whereNotNull('visit_place')->where('visit_place', '!=', '')->distinct()->orderBy('visit_place')->pluck('visit_place')->values();
        $services = Booking::query()->whereNotNull('service')->where('service', '!=', '')->distinct()->orderBy('service')->pluck('service')->values();

        return response()->json([
            'data' => $bookings,
            'time_slots' => self::TIME_SLOTS,
            'meta' => [
                'total' => $filteredTotal,
                'total_all' => Booking::count(),
                'showing' => $bookings->count(),
                'has_more' => $limit !== null && $filteredTotal > $bookings->count(),
                'pending_count' => Booking::where('status', 'Pending')->count(),
                'places' => $places,
                'services' => $services,
            ],
        ]);
    }

    /**
     * Create a new client booking.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'service' => ['required', 'string', 'max:120'],
            'visit_place' => ['required', 'string', 'max:30'],
            'animal_ids' => ['required', 'array', 'min:1'],
            'animal_ids.*' => ['exists:animals,id,client_id,' . $request->input('client_id')],
            'booking_date' => ['required', 'date'],
            'time_slot' => ['required', 'string', 'max:40'],
            'notes' => ['nullable', 'string'],
        ]);

        $block = BookingScheduleBlock::where('schedule_date', $data['booking_date'])
            ->where('time_slot', $data['time_slot'])
            ->first();

        if (! $block || $block->is_blocked) {
            return response()->json([
                'message' => 'This time slot is locked. Turn it on in Manage Schedule before booking.',
            ], 422);
        }

        $client = Client::findOrFail($data['client_id']);
        $animalIds = array_values(array_map('intval', $data['animal_ids']));

        $booking = new Booking();
        $booking->forceFill([
            'booking_code' => $this->nextBookingCode(),
            'client_id' => $client->id,
            'client_name' => $client->name,
            'contact' => $client->contact,
            'address' => $client->address,
            'barangay' => $client->barangay,
            'location' => $data['visit_place'] === 'Clinic' ? 'City Vet Office · Main Clinic' : $client->address,
            'program' => $this->programFor($data['service']),
            'service' => $data['service'],
            'visit_place' => $data['visit_place'],
            'animal_ids' => $this->packed('animal_ids', $animalIds),
            'animals' => $this->packed('animals', $this->animalSnapshots($animalIds)),
            'booking_date' => $data['booking_date'],
            'time_slot' => $data['time_slot'],
            'booking_hour' => self::hourFor($data['time_slot']),
            'status' => 'Pending',
            'notes' => $data['notes'] ?? '',
        ])->save();

        AuditLogger::record($request->user(), 'Bookings', 'Created booking', $booking->booking_code, $client->name . ' · ' . $booking->service);

        $booking->load('client');

        return response()->json(['data' => $this->present($booking)], 201);
    }

    private function nextBookingCode(): string
    {
        $prefix = 'BK-' . now()->year . '-';
        $lastCode = Booking::query()
            ->where('booking_code', 'like', $prefix . '%')
            ->orderByDesc('booking_code')
            ->value('booking_code');
        $nextNumber = $lastCode
            ? (int) substr($lastCode, strlen($prefix)) + 1
            : 1;

        return $prefix . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Approve, reject, complete or cancel the booking itself. Animals keep their own status.
     */
    public function updateStatus(Request $request, Booking $booking): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:Approved,Rejected,Completed,Cancelled'],
            'rejection_reason' => ['nullable', 'required_if:status,Rejected', 'string', 'max:200'],
            'stock_item_id' => ['nullable', 'integer'],
            'stock_batch_id' => ['nullable', 'integer'],
        ]);

        DB::transaction(function () use ($request, $booking, $data) {
            $locked = Booking::query()->lockForUpdate()->findOrFail($booking->id);
            $status = $data['status'];
            $allowed = ['Pending' => ['Approved', 'Rejected'], 'Approved' => ['Completed', 'Cancelled']];
            abort_unless(in_array($status, $allowed[$locked->status] ?? [], true), 422, "A {$locked->status} booking cannot be marked {$status}.");

            $animals = $this->animalsOf($locked);
            $changes = ['status' => $status];

            if ($status === 'Approved') {
                if (self::needsMedicine($locked->service)) {
                    abort_if(empty($data['stock_item_id']) || empty($data['stock_batch_id']), 422, 'Choose a medicine and lot number.');
                    $batch = $this->usableBatch((int) $data['stock_batch_id'], (int) $data['stock_item_id'], $this->headsNeeded($animals));
                    $itemName = StockItem::find($batch->stock_item_id)?->name;

                    $changes['lot_no'] = $batch->lot_number;
                    $animals = array_map(fn (array $animal) => [
                        ...$animal,
                        'medicine' => [
                            'stockItemId' => (int) $batch->stock_item_id,
                            'stockBatchId' => (int) $batch->id,
                            'name' => $itemName,
                            'lotNo' => $batch->lot_number,
                        ],
                    ], $animals);
                }

                // Saving here also stores animal details for bookings that only had animal ids
                $changes['animals'] = $this->packed('animals', $animals);
            }

            if ($status === 'Completed') {
                $statuses = array_map(fn (array $a) => $a['status'] ?? 'Pending', $animals);
                abort_if(array_intersect($statuses, ['Pending', 'Approved']) !== [], 422, 'Complete or reject each animal first.');
                abort_unless($animals === [] || in_array('Completed', $statuses, true), 422, 'No animal was completed. Cancel the booking instead.');
            }

            if (in_array($status, ['Rejected', 'Cancelled'], true)) {
                $changes['rejection_reason'] = $data['rejection_reason'] ?? null;
                if ($status === 'Cancelled') {
                    $changes['cancelled_by'] = $request->user()?->name;
                }
            }

            $locked->forceFill($changes)->save();
        });

        $fresh = $booking->fresh('client');
        AuditLogger::record($request->user(), 'Bookings', $data['status'] . ' booking', $fresh->booking_code, $data['rejection_reason'] ?? 'Booking ' . $data['status']);

        return response()->json(['data' => $this->present($fresh)]);
    }

    /**
     * Approve, reject or complete one animal in a booking.
     */
    public function updateAnimalStatus(Request $request, Booking $booking, string $animalId): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:Approved,Rejected,Completed'],
            'reason' => ['nullable', 'required_if:status,Rejected', 'string', 'max:200'],
        ]);

        DB::transaction(function () use ($request, $booking, $animalId, $data) {
            $locked = Booking::query()->lockForUpdate()->findOrFail($booking->id);
            abort_unless(in_array($locked->status, ['Pending', 'Approved'], true), 422, "This booking is already {$locked->status}.");

            $animals = $this->animalsOf($locked);
            $index = array_search((string) $animalId, array_map('strval', array_column($animals, 'id')), true);
            abort_if($index === false, 404, 'That animal is not in this booking.');

            $animal = $animals[$index];
            $current = $animal['status'] ?? 'Pending';
            $status = $data['status'];
            $allowed = ['Pending' => ['Approved', 'Rejected'], 'Approved' => ['Completed']];
            abort_unless(in_array($status, $allowed[$current] ?? [], true), 422, "A {$current} animal cannot be marked {$status}.");

            $animal['status'] = $status;
            $animal['reason'] = $status === 'Rejected' ? $data['reason'] : null;

            if ($status === 'Completed') {
                abort_unless($locked->status === 'Approved', 422, 'Approve the booking first.');
                $animal = $this->recordService($request, $locked, $animal);
            }

            $animals[$index] = $animal;
            $locked->forceFill(['animals' => $this->packed('animals', $animals)])->save();
        });

        $fresh = $booking->fresh('client');
        AuditLogger::record($request->user(), 'Bookings', $data['status'] . ' animal', $fresh->booking_code, $animalId . (empty($data['reason']) ? '' : ' · ' . $data['reason']));

        return response()->json(['data' => $this->present($fresh)]);
    }

    /**
     * Medicines and lot numbers that are in stock for this booking.
     */
    public function medicines(Booking $booking): JsonResponse
    {
        $heads = $this->headsNeeded($this->animalsOf($booking));

        $batches = StockBatch::query()
            ->where('status', 'active')
            ->where('remaining_units', '>=', $heads)
            ->where(fn ($d) => $d->whereNull('expiry_date')->orWhereDate('expiry_date', '>=', now()->toDateString()))
            ->orderBy('expiry_date')
            ->get()
            ->groupBy('stock_item_id');

        $items = StockItem::query()
            ->whereIn('id', $batches->keys()->all())
            ->where(fn ($q) => $q->whereNull('category')->orWhere('category', '!=', 'supply'))
            ->orderBy('name')
            ->get()
            ->map(fn (StockItem $item) => [
                ...$item->toArray(),
                'batches' => $batches->get($item->id)->values()->toArray(),
            ])
            ->values();

        // Prefer medicines filed under this program; show everything if none are
        $matching = $items->filter(fn (array $i) => in_array($i['program'] ?? null, [$booking->program, 'all'], true))->values();

        return response()->json([
            'data' => $matching->isNotEmpty() ? $matching : $items,
            'heads' => $heads,
        ]);
    }

    /**
     * Past treatments for one animal.
     */
    public function animalRecords(Booking $booking, string $animalId): JsonResponse
    {
        $known = array_map('strval', array_merge(
            $this->idsOf($booking),
            array_column($this->animalsOf($booking), 'id'),
        ));
        abort_unless(in_array((string) $animalId, $known, true), 404);

        return response()->json([
            'data' => ServiceRecord::where('animal_id', $animalId)->orderByDesc('service_date')->get(),
        ]);
    }

    public static function needsMedicine(string $service): bool
    {
        return Str::contains(Str::lower($service), ['vaccin', 'spay', 'neuter', 'castrat']);
    }

    // One dose per head; rejected and already completed animals need none
    private function headsNeeded(array $animals): int
    {
        $heads = 0;
        foreach ($animals as $animal) {
            if (! in_array($animal['status'] ?? 'Pending', ['Rejected', 'Completed'], true)) {
                $heads += (int) ($animal['headCount'] ?? 1);
            }
        }

        return max(1, $heads);
    }

    private function usableBatch(int $batchId, int $itemId, int $units): StockBatch
    {
        $batch = StockBatch::lockForUpdate()->find($batchId);

        abort_unless($batch && (int) $batch->stock_item_id === $itemId, 422, 'That lot does not belong to the chosen medicine.');
        abort_unless(strtolower((string) $batch->status) === 'active', 422, 'That lot is no longer active.');
        abort_if($batch->expiry_date && Carbon::parse($batch->expiry_date)->lt(today()), 422, 'That lot has expired.');
        abort_if($batch->remaining_units < $units, 422, "Not enough stock: {$batch->remaining_units} left, {$units} needed.");

        return $batch;
    }

    // Deducts stock (if a medicine is used) and writes the service record
    private function recordService(Request $request, Booking $booking, array $animal): array
    {
        $staff = $request->user()?->name ?? 'Admin';
        $heads = (int) ($animal['headCount'] ?? 1);
        $medicine = null;
        $lotNo = null;

        if (self::needsMedicine($booking->service)) {
            $chosen = $animal['medicine'] ?? null;
            abort_unless($chosen, 422, 'No medicine was chosen for this animal.');

            StockItem::query()->lockForUpdate()->findOrFail((int) $chosen['stockItemId']);
            $batch = $this->usableBatch((int) $chosen['stockBatchId'], (int) $chosen['stockItemId'], $heads);
            $batch->decrement('remaining_units', $heads);
            if ($batch->fresh()->remaining_units <= 0) {
                $batch->update(['status' => 'depleted']);

                StockLog::create([
                    'stock_item_id' => $batch->stock_item_id,
                    'stock_batch_id' => $batch->id,
                    'user_id' => $request->user()->id,
                    'action' => 'depleted',
                    'quantity_change' => 0,
                    'reason' => 'Batch used up',
                    'logged_at' => now(),
                ]);
            }
            $medicine = StockItem::find($batch->stock_item_id)?->name;
            $lotNo = $batch->lot_number;
            MedicineHistory::insert(array_fill(0, $heads, [
                'stock_batch_id' => $batch->id,
                'animal_id' => $animal['id'],
                'user_id' => $request->user()->id,
                'amount' => 1,
                'unit' => $batch->item?->unit ?? 'dose',
                'given_at' => now(),
            ]));
            $this->stockItemLifecycle->removeIfOutOfStock(
                (int) $batch->stock_item_id,
                (int) $request->user()->id
            );
        }

        ServiceRecord::forceCreate([
            'program' => $booking->program,
            'client_id' => $booking->client_id,
            'animal_id' => $animal['id'],
            'booking_id' => $booking->id,
            'service_date' => now()->toDateString(),
            'treatment_type' => $booking->service,
            'vaccine_or_drug' => $medicine,
            'batch_lot_no' => $lotNo,
            'handled_by' => $staff,
            'technician' => $staff,
            'remarks' => 'Done',
        ]);

        if ($booking->program === 'c') {
            Animal::whereKey($animal['id'])->update(['is_castrated' => true]);
        }

        $animal['completedAt'] = now()->toIso8601String();
        $animal['completedBy'] = $staff;

        // Same shape the booking page already stores
        if ($medicine) {
            $key = $booking->program === 'c' ? 'castrations' : 'vaccinations';
            $animal[$key][] = [
                'id' => $booking->id . ':' . $animal['id'],
                'name' => $medicine,
                'dateGiven' => now()->toDateString(),
                'nextDue' => null,
                'batchNo' => $lotNo,
                'givenBy' => $staff,
            ];
        }

        return $animal;
    }

    /**
     * Verify a client ID (CL-2026-0001) or a pet tag (PET-2026-0001) and return their bookings and animals.
     */
    public function verifyClient(Request $request): JsonResponse
    {
        $code = trim($request->string('client_code')->toString());
        if ($code === '') {
            return response()->json(['found' => false, 'message' => 'Enter a client or pet ID first.'], 422);
        }

        $client = Client::with(['animals', 'bookings' => fn ($q) => $q->orderBy('booking_date')->orderByDesc('id')])
            ->where('client_code', $code)
            ->orWhereHas('animals', fn (Builder $a) => $a->where('animal_code', $code))
            ->orWhere('name', 'like', "%{$code}%")
            ->first();

        if (! $client) {
            return response()->json(['found' => false, 'message' => 'No client or pet found for that ID.'], 404);
        }

        $bookings = $client->bookings->map(fn (Booking $b) => $this->present($b))->values();

        return response()->json([
            'found' => true,
            'client' => $client,
            'bookings' => $bookings,
            'latest_booking' => $bookings->first(),
        ]);
    }

    /**
     * List 1-hour time slots for schedule management. Slots stay locked until turned on.
     */
    public function scheduleBlocks(Request $request): JsonResponse
    {
        $date = $request->string('date', now()->toDateString())->toString();

        return response()->json($this->buildSchedulePayload($date));
    }

    /**
     * Toggle a single 1-hour booking slot on or off for a given date.
     */
    public function toggleScheduleBlock(Request $request): JsonResponse
    {
        $data = $request->validate([
            'schedule_date' => ['required', 'date'],
            'time_slot' => ['required', 'string', 'max:40'],
            'is_blocked' => ['required', 'boolean'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $block = BookingScheduleBlock::updateOrCreate(
            ['schedule_date' => $data['schedule_date'], 'time_slot' => $data['time_slot']],
            ['is_blocked' => $data['is_blocked'], 'reason' => $data['reason'] ?? null]
        );

        AuditLogger::record(
            $request->user(),
            'Bookings',
            $data['is_blocked'] ? 'Locked booking slot' : 'Opened booking slot',
            $data['schedule_date'] . ' · ' . $data['time_slot'],
            $data['reason'] ?? 'Schedule updated'
        );

        return response()->json(['data' => $block]);
    }

    /**
     * Save all slot open/locked states for a given date in one batch.
     */
    public function saveScheduleBatch(Request $request): JsonResponse
    {
        $data = $request->validate([
            'schedule_date' => ['required', 'date'],
            'slots' => ['required', 'array', 'min:1'],
            'slots.*.time_slot' => ['required', 'string', 'max:40'],
            'slots.*.is_open' => ['required', 'boolean'],
        ]);

        $date = $data['schedule_date'];
        $openCount = 0;

        foreach ($data['slots'] as $slot) {
            $isOpen = (bool) $slot['is_open'];
            if ($isOpen) {
                $openCount++;
            }

            BookingScheduleBlock::updateOrCreate(
                ['schedule_date' => $date, 'time_slot' => $slot['time_slot']],
                ['is_blocked' => ! $isOpen, 'reason' => $isOpen ? 'Open for bookings' : 'Locked']
            );
        }

        AuditLogger::record(
            $request->user(),
            'Bookings',
            'Updated booking schedule',
            $date,
            "{$openCount} of " . count(self::TIME_SLOTS) . ' hours open'
        );

        return response()->json($this->buildSchedulePayload($date));
    }

    private function buildSchedulePayload(string $date): array
    {
        $blocks = BookingScheduleBlock::where('schedule_date', $date)->get()->keyBy('time_slot');
        $bookingCounts = Booking::whereDate('booking_date', $date)
            ->whereNotIn('status', ['Cancelled', 'Rejected'])
            ->selectRaw('booking_hour, COUNT(*) as cnt')
            ->groupBy('booking_hour')
            ->pluck('cnt', 'booking_hour');

        $slots = collect(self::TIME_SLOTS)->map(function (string $slot) use ($blocks, $bookingCounts) {
            $block = $blocks->get($slot);
            // Every time slot is locked by default until explicitly turned on (is_blocked = false).
            $isOpen = $block ? ! $block->is_blocked : false;
            $isMorning = str_contains($slot, 'AM -');

            return [
                'time_slot' => $slot,
                'period' => $isMorning ? 'morning' : 'afternoon',
                'is_open' => $isOpen,
                'is_blocked' => ! $isOpen,
                'booking_count' => (int) ($bookingCounts->get(self::hourFor($slot)) ?? 0),
                'reason' => $block?->reason,
            ];
        })->values();

        return [
            'date' => $date,
            'open_count' => $slots->where('is_open', true)->count(),
            'total_slots' => $slots->count(),
            'slots' => $slots,
        ];
    }

    /* ---------- helpers (work whether or not Booking casts animals / animal_ids) ---------- */

    // "01:00 PM - 02:00 PM" -> 13
    public static function hourFor(string $slot): int
    {
        if (preg_match('/^(\d{1,2}):\d{2}\s*(AM|PM)/i', $slot, $m)) {
            return ((int) $m[1]) % 12 + (strtoupper($m[2]) === 'PM' ? 12 : 0);
        }

        return 0;
    }

    private function programFor(string $service): string
    {
        $s = Str::lower($service);

        return match (true) {
            Str::contains($s, ['spay', 'neuter', 'castrat']) => 'c',
            Str::contains($s, ['deworm', 'livestock']) => 'l',
            default => 'v',
        };
    }

    private function decoded(mixed $value): array
    {
        if (is_string($value)) {
            $value = json_decode($value, true);
        }

        return is_array($value) ? $value : [];
    }

    private function packed(string $attribute, array $value): array|string
    {
        return (new Booking())->hasCast($attribute) ? $value : json_encode($value);
    }

    private function idsOf(Booking $booking): array
    {
        return array_values($this->decoded($booking->getAttribute('animal_ids')));
    }

    // Stored animal details; built from the animal ids when none are stored yet
    private function animalsOf(Booking $booking): array
    {
        $stored = $this->decoded($booking->getAttribute('animals'));
        if ($stored !== []) {
            return $stored;
        }

        $ids = $this->idsOf($booking);

        return $ids === [] ? [] : $this->animalSnapshots($ids);
    }

    // Booking as the frontend expects it: animals and animal_ids always arrays
    private function present(Booking $booking): array
    {
        $payload = $booking->toArray();
        $payload['animals'] = $this->animalsOf($booking);
        $payload['animal_ids'] = $this->idsOf($booking);
        $payload['reason'] = $payload['rejection_reason'] ?? null;

        return $payload;
    }

    // One entry per animal, using the real animals table columns
    private function animalSnapshots(array $ids): array
    {
        return Animal::whereIn('id', $ids)->get()->map(function (Animal $animal) {
            $row = $animal->getAttributes();
            $heads = max(1, (int) ($row['head_count'] ?? 1));

            return [
                'id' => (int) $row['id'],
                'animal_code' => $row['animal_code'] ?? null,
                'category' => $row['category'] ?? null,
                'name' => $row['name'] ?? null,
                'species' => $row['species'] ?? null,
                'breed' => $row['breed'] ?? null,
                'sex' => $row['sex'] ?? null,
                'color' => $row['color'] ?? null,
                'birthday' => $row['birthday'] ?? null,
                'age' => $row['age_label'] ?? null,
                'age_label' => $row['age_label'] ?? null,
                'headCount' => $heads,
                'head_count' => $heads,
                'photo_url' => $row['photo_url'] ?? null,
                'healthStatus' => 'Alive',
                'status' => 'Pending',
                'reason' => null,
            ];
        })->values()->all();
    }
}