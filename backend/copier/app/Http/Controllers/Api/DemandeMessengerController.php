<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ConversationSummaryResource;
use App\Http\Resources\UserResource;
use App\Models\Conversation;
use App\Models\Demande;
use App\Models\User;
use App\Services\DemandeChatParticipantResolver;
use App\Services\DemandeDefaultConversationSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DemandeMessengerController extends Controller
{
    public function autoParticipants(Request $request, Demande $demande): JsonResponse
    {
        $this->authorize('view', $demande);

        $ids = app(DemandeChatParticipantResolver::class)->resolveUserIds($demande);
        $ids[] = (int) $request->user()->id;
        $ids = array_values(array_unique(array_filter($ids)));

        $users = User::query()
            ->whereIn('id', $ids)
            ->where('active', true)
            ->orderBy('nom')
            ->get();

        return response()->json([
            'data' => UserResource::collection($users),
            'meta' => ['user_ids' => $ids],
        ]);
    }

    public function ensureDefaultConversation(Request $request, Demande $demande): JsonResponse
    {
        $this->authorize('view', $demande);

        $viewer = $request->user();
        $hadExisting = Conversation::query()
            ->where('demande_id', $demande->id)
            ->where('is_demande_default', true)
            ->exists();

        $conv = app(DemandeDefaultConversationSyncService::class)->ensureDefaultConversation($demande, $viewer, []);

        $conv->refresh();
        $conv->load(['demande:id,numero_demande', 'latestMessage', 'participants.user:id,nom,role']);
        $conv->loadCount('participants');

        return response()->json([
            'data' => new ConversationSummaryResource($conv),
            'meta' => ['created' => ! $hadExisting],
        ], $hadExisting ? 200 : 201);
    }
}
