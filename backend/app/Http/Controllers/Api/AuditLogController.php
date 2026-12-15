<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    /**
     * List audit log entries with search, area, actor, and date range filters.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user || ! $user->hasPageActionPermission('au', 'view')) {
            return response()->json(['message' => 'You are not authorized to view the audit log.'], 403);
        }

        $query = AuditLog::query();

        if ($area = $request->string('area')->toString()) {
            if ($area !== 'all') {
                $query->where('area', $area);
            }
        }

        if ($actor = $request->string('actor')->toString()) {
            if ($actor !== 'all') {
                $query->where('actor_name', $actor);
            }
        }

        if ($from = $request->string('from')->toString()) {
            $query->whereDate('logged_at', '>=', $from);
        }

        if ($to = $request->string('to')->toString()) {
            $query->whereDate('logged_at', '<=', $to);
        }

        if ($q = trim($request->string('q')->toString())) {
            $like = "%{$q}%";
            $query->where(function ($sub) use ($like) {
                $sub->where('actor_name', 'like', $like)
                    ->orWhere('action', 'like', $like)
                    ->orWhere('target', 'like', $like)
                    ->orWhere('details', 'like', $like);
            });
        }

        $logs = $query->orderByDesc('logged_at')->orderByDesc('id')->limit(300)->get();
        $areas = AuditLog::query()->distinct()->pluck('area')->sort()->values();
        $actors = AuditLog::query()->distinct()->pluck('actor_name')->sort()->values();

        return response()->json([
            'data' => $logs,
            'filters' => [
                'areas' => $areas,
                'actors' => $actors,
            ],
        ]);
    }
}
