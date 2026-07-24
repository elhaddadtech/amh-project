<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BroadcastMessageResource;
use App\Http\Resources\UserResource;
use App\Models\BroadcastMessage;
use App\Models\BroadcastMessageRecipient;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BroadcastMessageController extends Controller
{
    private const SENDER_ROLES = ['admin', 'dv'];

    public function index(Request $request): JsonResponse
    {
        $uid = (int) $request->user()->id;

        $list = BroadcastMessage::query()
            ->whereHas('recipients', fn ($q) => $q->where('user_id', $uid))
            ->with(['expediteur:id,nom,role'])
            ->orderByDesc('sent_at')
            ->orderByDesc('id')
            ->limit(80)
            ->get();

        $readMap = BroadcastMessageRecipient::query()
            ->whereIn('broadcast_message_id', $list->pluck('id'))
            ->where('user_id', $uid)
            ->get()
            ->keyBy('broadcast_message_id');

        foreach ($list as $m) {
            $m->viewer_read_at = $readMap->get($m->id)?->read_at;
        }

        return response()->json([
            'data' => BroadcastMessageResource::collection($list),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $actor = $request->user();
        if (! $actor->hasRole(self::SENDER_ROLES)) {
            return response()->json(['message' => 'Seuls les profils administrateur ou ADV peuvent envoyer une diffusion générale.'], 403);
        }

        $data = $request->validate([
            'sujet' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:65535'],
        ]);

        $bm = DB::transaction(function () use ($actor, $data) {
            $row = BroadcastMessage::query()->create([
                'expediteur_id' => $actor->id,
                'sujet' => trim($data['sujet']),
                'message' => trim($data['message']),
                'is_sent' => true,
                'sent_at' => now(),
            ]);

            $userIds = User::query()->where('active', true)->pluck('id');
            foreach ($userIds as $userId) {
                BroadcastMessageRecipient::query()->create([
                    'broadcast_message_id' => $row->id,
                    'user_id' => (int) $userId,
                    'read_at' => (int) $userId === (int) $actor->id ? now() : null,
                ]);
            }

            return $row;
        });

        $bm->load(['expediteur:id,nom,role']);
        $bm->viewer_read_at = now();

        return response()->json([
            'data' => new BroadcastMessageResource($bm),
        ], 201);
    }

    public function markRead(Request $request, BroadcastMessage $broadcastMessage): JsonResponse
    {
        $uid = (int) $request->user()->id;
        $recipient = BroadcastMessageRecipient::query()
            ->where('broadcast_message_id', $broadcastMessage->id)
            ->where('user_id', $uid)
            ->first();

        if ($recipient === null) {
            return response()->json(['message' => 'Diffusion introuvable pour votre compte.'], 404);
        }

        if ($recipient->read_at === null) {
            $recipient->read_at = now();
            $recipient->save();
        }

        return response()->json(['ok' => true]);
    }

    public function destroy(Request $request, BroadcastMessage $broadcastMessage): JsonResponse
    {
        $actor = $request->user();
        if (! $actor->hasRole(self::SENDER_ROLES)) {
            return response()->json(['message' => 'Action réservée aux profils administrateur ou ADV.'], 403);
        }

        $broadcastMessage->delete();

        return response()->json(['message' => 'Diffusion supprimée.']);
    }

    public function destroyMany(Request $request): JsonResponse
    {
        $actor = $request->user();
        if (! $actor->hasRole(self::SENDER_ROLES)) {
            return response()->json(['message' => 'Action réservée aux profils administrateur ou ADV.'], 403);
        }

        $data = $request->validate([
            'broadcast_ids' => ['required', 'array', 'min:1'],
            'broadcast_ids.*' => ['integer', 'exists:broadcast_messages,id'],
        ]);

        $ids = collect($data['broadcast_ids'])
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values()
            ->all();

        if ($ids === []) {
            return response()->json(['message' => 'Aucune diffusion valide à supprimer.'], 422);
        }

        $deleted = BroadcastMessage::query()->whereIn('id', $ids)->delete();

        return response()->json([
            'message' => 'Diffusions supprimées.',
            'deleted_count' => $deleted,
        ]);
    }
}
