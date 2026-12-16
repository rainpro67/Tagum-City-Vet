<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ServiceRecord;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    /**
     * List service records for the Vaccination, Livestock, and Castration report tabs with multi-field filtering.
     */
    public function index(Request $request): JsonResponse
    {
        $query = ServiceRecord::with([
            'client:id,client_code,name,sex,contact,barangay,address,birthday,registered_at',
            'client.animals:id,client_id,category,animal_code,name,species,breed,sex,birthday,age_label,color,head_count,photo_url,approval_status',
            'client.serviceRecords' => fn ($q) => $q->select('id', 'client_id', 'animal_id', 'program', 'service_date', 'treatment_type', 'handled_by', 'technician')
                ->orderByDesc('service_date')
                ->orderByDesc('id'),
            'animal:id,animal_code,name,species,breed,sex,age_label,color,head_count,photo_url',
            'event:id,event_code,title,medicine_lot_no,medicine_source,medicine_expiry,reason',
        ]);

        if ($program = $request->string('program')->toString()) {
            if (in_array($program, ['v', 'l', 'c'], true)) {
                $query->where('program', $program);
            }
        }

        if ($from = $request->string('from')->toString()) {
            $query->whereDate('service_date', '>=', $from);
        }

        if ($to = $request->string('to')->toString()) {
            $query->whereDate('service_date', '<=', $to);
        }

        if ($brgy = $request->string('barangay')->toString()) {
            if ($brgy !== 'all') {
                $query->whereHas('client', fn ($c) => $c->where('barangay', $brgy));
            }
        }

        if ($species = $request->string('species')->toString()) {
            if ($species !== 'all') {
                $query->whereHas('animal', fn ($a) => $a->where('species', 'like', "%{$species}%"));
            }
        }

        if ($staff = trim($request->string('staff')->toString())) {
            $query->where(function ($sub) use ($staff) {
                $sub->where('handled_by', 'like', "%{$staff}%")
                    ->orWhere('technician', 'like', "%{$staff}%");
            });
        }

        if ($lot = trim($request->string('lot')->toString())) {
            $query->where('batch_lot_no', 'like', "%{$lot}%");
        }

        if ($q = trim($request->string('q')->toString())) {
            $like = "%{$q}%";
            $query->where(function ($sub) use ($like) {
                $sub->where('vaccine_or_drug', 'like', $like)
                    ->orWhere('batch_lot_no', 'like', $like)
                    ->orWhere('remarks', 'like', $like)
                    ->orWhereHas('client', fn ($c) => $c->where('name', 'like', $like)->orWhere('barangay', 'like', $like))
                    ->orWhereHas('animal', fn ($a) => $a->where('name', 'like', $like)->orWhere('species', 'like', $like));
            });
        }

        return response()->json([
            'data' => $query->orderByDesc('service_date')->orderByDesc('id')->get(),
        ]);
    }

    /**
     * Create a new service report entry directly from the Reports page.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'program' => ['required', 'in:v,l,c'],
            'client_id' => ['required', 'exists:clients,id'],
            'animal_id' => ['nullable', 'exists:animals,id'],
            'event_id' => ['nullable', 'exists:events,id'],
            'service_date' => ['required', 'date'],
            'treatment_type' => ['nullable', 'string', 'max:80'],
            'vaccine_or_drug' => ['nullable', 'string', 'max:120'],
            'batch_lot_no' => ['nullable', 'string', 'max:64'],
            'next_due_date' => ['nullable', 'date'],
            'handled_by' => ['nullable', 'string', 'max:100'],
            'technician' => ['nullable', 'string', 'max:100'],
            'remarks' => ['nullable', 'string', 'max:160'],
            'head_counts' => ['nullable', 'array'],
        ]);

        $record = ServiceRecord::create([
            ...$data,
            'remarks' => $data['remarks'] ?? 'Done',
        ]);

        AuditLogger::record($request->user(), 'Reports', 'Added report entry', strtoupper($data['program']) . ' · #' . $record->id, $record->treatment_type ?: 'Service recorded');

        return response()->json(['data' => $record->load(['client', 'animal', 'event'])], 201);
    }

    /**
     * Update an existing report entry.
     */
    public function update(Request $request, ServiceRecord $report): JsonResponse
    {
        $data = $request->validate([
            'service_date' => ['sometimes', 'date'],
            'treatment_type' => ['nullable', 'string', 'max:80'],
            'vaccine_or_drug' => ['nullable', 'string', 'max:120'],
            'batch_lot_no' => ['nullable', 'string', 'max:64'],
            'next_due_date' => ['nullable', 'date'],
            'handled_by' => ['nullable', 'string', 'max:100'],
            'technician' => ['nullable', 'string', 'max:100'],
            'remarks' => ['nullable', 'string', 'max:160'],
        ]);

        $report->update($data);
        AuditLogger::record($request->user(), 'Reports', 'Updated report entry', '#' . $report->id, 'Entry updated');

        return response()->json(['data' => $report->fresh(['client', 'animal', 'event'])]);
    }

    /**
     * Delete a report entry.
     */
    public function destroy(Request $request, ServiceRecord $report): JsonResponse
    {
        $id = $report->id;
        $report->delete();
        AuditLogger::record($request->user(), 'Reports', 'Deleted report entry', '#' . $id, 'Entry removed');

        return response()->json(['ok' => true]);
    }
}
