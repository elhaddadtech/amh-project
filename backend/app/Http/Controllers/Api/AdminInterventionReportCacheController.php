<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MaterielControle;
use App\Services\InterventionReportCacheService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminInterventionReportCacheController extends Controller
{
    public function clear(Request $request, InterventionReportCacheService $reportCacheService): JsonResponse
    {
        $this->authorize('create', MaterielControle::class);

        $data = $request->validate([
            'days' => ['nullable', 'integer', 'min:1', 'max:3650'],
        ]);

        $days = isset($data['days']) ? (int) $data['days'] : null;
        $result = $reportCacheService->clearAllCached($days);

        return response()->json($result);
    }
}
