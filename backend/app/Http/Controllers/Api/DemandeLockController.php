<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Demande;
use App\Services\DemandeEditLockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DemandeLockController extends Controller
{
    public function __construct(private DemandeEditLockService $locks)
    {
    }

    public function show(Request $request, Demande $demande): JsonResponse
    {
        $this->authorize('view', $demande);

        return response()->json([
            'lock' => $this->locks->status($demande),
            'locked_by_me' => (int) ($this->locks->status($demande)['user_id'] ?? 0) === (int) $request->user()->id,
        ]);
    }

    public function acquire(Request $request, Demande $demande): JsonResponse
    {
        $this->authorize('update', $demande);

        $result = $this->locks->acquire($demande, $request->user());
        if (! $result['acquired']) {
            return response()->json([
                'message' => 'Cette demande est en cours de modification par '.($result['locked_by'] ?? 'un autre utilisateur').'.',
                'locked_by' => $result['locked_by'],
            ], 423);
        }

        return response()->json([
            'message' => 'Verrou d\'edition acquis.',
            'lock' => $result['lock'],
        ]);
    }

    public function release(Request $request, Demande $demande): JsonResponse
    {
        $this->locks->release($demande, $request->user());

        return response()->json(['message' => 'Verrou libere.']);
    }
}
