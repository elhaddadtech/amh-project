<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Support\SuperAdminIdentity;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user || ! SuperAdminIdentity::is($user)) {
            abort(403);
        }

        $query = AuditLog::query()->orderByDesc('id');

        if (($q = trim((string) $request->query('q', ''))) !== '') {
            $term = '%'.$q.'%';
            $query->where(function ($w) use ($term): void {
                $w->where('user_nom', 'like', $term)
                    ->orWhere('description', 'like', $term)
                    ->orWhere('model_type', 'like', $term)
                    ->orWhere('action', 'like', $term);
            });
        }
        if (($action = trim((string) $request->query('action', ''))) !== '') {
            $query->where('action', $action);
        }
        if (($modelType = trim((string) $request->query('model_type', ''))) !== '') {
            $query->where('model_type', $modelType);
        }
        if (($from = $request->query('date_from')) !== null && $from !== '') {
            $query->where('created_at', '>=', $from.' 00:00:00');
        }
        if (($to = $request->query('date_to')) !== null && $to !== '') {
            $query->where('created_at', '<=', $to.' 23:59:59');
        }

        $perPage = min(max((int) $request->query('per_page', 25), 1), 100);
        $page = $query->paginate($perPage);

        return response()->json([
            'data' => collect($page->items())->map(fn (AuditLog $log) => $log->toApiPayload())->values(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
            ],
        ]);
    }
}
