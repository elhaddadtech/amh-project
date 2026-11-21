<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ConversationDetailResource;
use App\Http\Resources\ConversationMessageResource;
use App\Http\Resources\ConversationSummaryResource;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\ConversationParticipant;
use App\Models\Demande;
use App\Models\User;
use App\Policies\DemandePolicy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ConversationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $search = $request->query('q');

        $list = Conversation::query()
            ->whereHas('participants', fn ($q) => $q->where('user_id', $user->id))
            ->with(['demande:id,numero_demande', 'latestMessage', 'participants.user:id,nom,role'])
            ->withCount('participants')
            ->when($search, function ($b) use ($search) {
                $term = '%'.$search.'%';
                $b->where(function ($q) use ($term) {
                    $q->whereHas('demande', fn ($d) => $d->where('numero_demande', 'like', $term))
                        ->orWhere('name', 'like', $term);
                });
            })
            ->orderByDesc('updated_at')
            ->limit(120)
            ->get();

        return response()->json([
            'data' => ConversationSummaryResource::collection($list),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'demande_id' => ['required', 'integer', 'exists:demandes,id'],
            'is_group' => ['sometimes', 'boolean'],
            'name' => ['nullable', 'string', 'max:100'],
            'participant_ids' => ['required', 'array', 'min:1'],
            'participant_ids.*' => ['integer', 'exists:users,id'],
        ]);

        $demande = Demande::query()->findOrFail((int) $data['demande_id']);
        $this->authorize('view', $demande);

        if ($demande->isRejetRefusClient()) {
            return response()->json([
                'message' => 'La discussion sur la demande n’est pas disponible pour les dossiers en refus client.',
            ], 403);
        }

        $viewer = $request->user();
        $isGroup = filter_var($data['is_group'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if ($isGroup && ! $viewer->hasRole(['admin', 'dv'])) {
            return response()->json([
                'message' => 'Seuls les profils administrateur ou ADV peuvent créer un groupe de conversation personnalisé.',
            ], 403);
        }

        $participantIds = collect($data['participant_ids'])
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->filter(fn ($id) => $id > 0 && $id !== (int) $viewer->id)
            ->values()
            ->all();

        if ($participantIds === []) {
            return response()->json(['message' => 'Ajoutez au moins un autre participant.'], 422);
        }

        if ($isGroup && empty(trim((string) ($data['name'] ?? '')))) {
            return response()->json(['message' => 'Indiquez un nom pour le groupe.'], 422);
        }

        if (! $isGroup && count($participantIds) !== 1) {
            return response()->json(['message' => 'Une conversation individuelle ne peut avoir qu’un seul interlocuteur.'], 422);
        }

        foreach ($participantIds as $uid) {
            $u = User::query()->find($uid);
            if ($u === null || ! $u->active || ! (new DemandePolicy)->view($u, $demande)) {
                return response()->json(['message' => "Le participant #{$uid} n’a pas accès à cette demande."], 422);
            }
        }

        if (! $isGroup) {
            $existing = $this->findDirectConversation((int) $demande->id, (int) $viewer->id, $participantIds[0]);
            if ($existing !== null) {
                $existing->load(['demande:id,numero_demande', 'participants.user:id,nom,role']);
                $existing->loadCount('participants');

                return response()->json([
                    'data' => new ConversationSummaryResource($existing),
                    'meta' => ['existing' => true],
                ]);
            }
        }

        $conversation = DB::transaction(function () use ($demande, $viewer, $isGroup, $data, $participantIds) {
            $conv = Conversation::query()->create([
                'demande_id' => $demande->id,
                'is_group' => $isGroup,
                'name' => $isGroup ? trim((string) $data['name']) : null,
                'created_by' => $viewer->id,
            ]);

            $allUserIds = array_values(array_unique(array_merge([(int) $viewer->id], $participantIds)));
            $now = now();
            foreach ($allUserIds as $uid) {
                ConversationParticipant::query()->create([
                    'conversation_id' => $conv->id,
                    'user_id' => $uid,
                    'last_read_at' => $uid === (int) $viewer->id ? $now : null,
                    'joined_at' => $now,
                ]);
            }

            return $conv;
        });

        $conversation->load(['demande:id,numero_demande', 'latestMessage', 'participants.user:id,nom,role']);
        $conversation->loadCount('participants');

        return response()->json([
            'data' => new ConversationSummaryResource($conversation),
        ], 201);
    }

    public function show(Request $request, Conversation $conversation): JsonResponse
    {
        $this->authorize('view', $conversation);

        if ($this->conversationDemandeIsRefusClient($conversation)) {
            return response()->json([
                'message' => 'La discussion sur la demande n’est pas disponible pour les dossiers en refus client.',
            ], 403);
        }

        $participant = $conversation->participants()->where('user_id', $request->user()->id)->first();
        if ($participant) {
            $participant->last_read_at = now();
            $participant->save();
        }

        $perPage = min((int) $request->query('per_page', 60), 120);
        $messagesQuery = $conversation->messages()
            ->with('user:id,nom,role')
            ->orderBy('created_at')
            ->orderBy('id');

        $pageRaw = $request->query('page');
        $page = null;
        if ($pageRaw === null || $pageRaw === '' || $pageRaw === 'last') {
            $total = (clone $messagesQuery)->count();
            $page = max(1, (int) ceil($total / $perPage));
        } else {
            $page = max(1, (int) $pageRaw);
        }

        $messages = $messagesQuery->paginate($perPage, ['*'], 'page', $page);

        $conversation->load(['demande:id,numero_demande,statut', 'participants.user:id,nom,role', 'creator:id,nom,role']);

        return response()->json([
            'conversation' => new ConversationDetailResource($conversation),
            'messages' => ConversationMessageResource::collection($messages->items()),
            'meta' => [
                'current_page' => $messages->currentPage(),
                'last_page' => $messages->lastPage(),
                'per_page' => $messages->perPage(),
                'total' => $messages->total(),
            ],
        ]);
    }

    public function storeMessage(Request $request, Conversation $conversation): JsonResponse
    {
        $this->authorize('participate', $conversation);

        if ($this->conversationDemandeIsRefusClient($conversation)) {
            return response()->json([
                'message' => 'La discussion sur la demande n’est pas disponible pour les dossiers en refus client.',
            ], 403);
        }

        $data = $request->validate([
            'message' => ['required', 'string', 'max:65535'],
        ]);

        $body = trim($data['message']);
        $msg = DB::transaction(function () use ($conversation, $request, $body) {
            $row = ConversationMessage::query()->create([
                'conversation_id' => $conversation->id,
                'user_id' => $request->user()->id,
                'message' => $body,
                'created_at' => now(),
            ]);
            $conversation->touch();

            return $row;
        });

        $msg->load('user:id,nom,role');

        return response()->json([
            'data' => new ConversationMessageResource($msg),
        ], 201);
    }

    public function markRead(Request $request, Conversation $conversation): JsonResponse
    {
        $this->authorize('view', $conversation);
        $p = $conversation->participants()->where('user_id', $request->user()->id)->first();
        if ($p) {
            $p->last_read_at = now();
            $p->save();
        }

        return response()->json(['ok' => true]);
    }

    public function addParticipants(Request $request, Conversation $conversation): JsonResponse
    {
        $this->authorize('participate', $conversation);

        if ($this->conversationDemandeIsRefusClient($conversation)) {
            return response()->json([
                'message' => 'La discussion sur la demande n’est pas disponible pour les dossiers en refus client.',
            ], 403);
        }

        if (! $conversation->is_group) {
            return response()->json(['message' => 'Impossible d’ajouter des participants à une conversation individuelle.'], 422);
        }

        $data = $request->validate([
            'user_ids' => ['required', 'array', 'min:1'],
            'user_ids.*' => ['integer', 'exists:users,id'],
        ]);

        $demande = $conversation->demande ?? Demande::query()->find($conversation->demande_id);
        if ($demande === null) {
            return response()->json(['message' => 'Demande introuvable.'], 422);
        }

        $added = [];
        DB::transaction(function () use ($conversation, $request, $demande, $data, &$added) {
            foreach ($data['user_ids'] as $uid) {
                $uid = (int) $uid;
                if ($uid === (int) $request->user()->id) {
                    continue;
                }
                if ($conversation->participants()->where('user_id', $uid)->exists()) {
                    continue;
                }
                $u = User::query()->find($uid);
                if ($u === null || ! $u->active || ! (new DemandePolicy)->view($u, $demande)) {
                    continue;
                }
                ConversationParticipant::query()->create([
                    'conversation_id' => $conversation->id,
                    'user_id' => $uid,
                    'last_read_at' => null,
                    'joined_at' => now(),
                ]);
                $added[] = $uid;
            }
            if ($added !== []) {
                $conversation->touch();
            }
        });

        $conversation->load(['participants.user:id,nom,role']);

        return response()->json([
            'added_user_ids' => $added,
            'conversation' => new ConversationDetailResource($conversation),
        ]);
    }

    public function destroy(Request $request, Conversation $conversation): JsonResponse
    {
        $user = $request->user();
        if (! $user->active || ! $user->hasRole('admin')) {
            return response()->json(['message' => 'Action réservée à l’administrateur.'], 403);
        }

        $conversation->delete();

        return response()->json(['message' => 'Conversation supprimée.']);
    }

    public function destroyAll(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user->active || ! $user->hasRole('admin')) {
            return response()->json(['message' => 'Action réservée à l’administrateur.'], 403);
        }

        $deleted = Conversation::query()->count();
        Conversation::query()->delete();

        return response()->json([
            'message' => 'Toutes les conversations ont été supprimées.',
            'deleted_count' => $deleted,
        ]);
    }

    public function prune(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user->active || ! $user->hasRole('admin')) {
            return response()->json(['message' => 'Action réservée à l’administrateur.'], 403);
        }

        $data = $request->validate([
            'older_than_days' => ['required', 'integer', 'min:1', 'max:3650'],
            'empty_only' => ['sometimes', 'boolean'],
        ]);

        $olderThanDays = (int) $data['older_than_days'];
        $emptyOnly = filter_var($data['empty_only'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $cutoff = now()->subDays($olderThanDays);

        $query = Conversation::query()
            ->where('updated_at', '<', $cutoff);

        if ($emptyOnly) {
            $query->whereDoesntHave('messages');
        }

        $deleted = (clone $query)->count();
        $query->delete();

        return response()->json([
            'message' => $emptyOnly
                ? 'Conversations vides anciennes supprimées.'
                : 'Conversations anciennes supprimées.',
            'deleted_count' => $deleted,
            'older_than_days' => $olderThanDays,
            'empty_only' => $emptyOnly,
        ]);
    }

    public function destroyMany(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user->active || ! $user->hasRole('admin')) {
            return response()->json(['message' => 'Action réservée à l’administrateur.'], 403);
        }

        $data = $request->validate([
            'conversation_ids' => ['required', 'array', 'min:1'],
            'conversation_ids.*' => ['integer', 'exists:conversations,id'],
        ]);

        $ids = collect($data['conversation_ids'])
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values()
            ->all();

        if ($ids === []) {
            return response()->json(['message' => 'Aucune conversation valide à supprimer.'], 422);
        }

        $deleted = Conversation::query()->whereIn('id', $ids)->delete();

        return response()->json([
            'message' => 'Conversations supprimées.',
            'deleted_count' => $deleted,
        ]);
    }

    private function conversationDemandeIsRefusClient(Conversation $conversation): bool
    {
        $demandeId = $conversation->demande_id;
        if ($demandeId === null || (int) $demandeId <= 0) {
            return false;
        }
        $demande = Demande::query()->find((int) $demandeId);

        return $demande !== null && $demande->isRejetRefusClient();
    }

    private function findDirectConversation(int $demandeId, int $userA, int $userB): ?Conversation
    {
        return Conversation::query()
            ->where('demande_id', $demandeId)
            ->where('is_group', false)
            ->has('participants', '=', 2)
            ->whereHas('participants', fn ($q) => $q->where('user_id', $userA))
            ->whereHas('participants', fn ($q) => $q->where('user_id', $userB))
            ->first();
    }

    public static function unreadMessengerTotalForUser(int $userId): int
    {
        $convIds = ConversationParticipant::query()->where('user_id', $userId)->pluck('conversation_id');
        if ($convIds->isEmpty()) {
            return 0;
        }

        // Un seul SELECT au lieu d'un find() par conversation.
        $total = 0;
        foreach (Conversation::query()->whereIn('id', $convIds)->get(['id']) as $conversation) {
            $total += $conversation->unreadCountForUser($userId);
        }

        return $total;
    }
}