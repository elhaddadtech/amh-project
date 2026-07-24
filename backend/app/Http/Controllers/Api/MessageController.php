<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MessageResource;
use App\Http\Resources\UserResource;
use App\Models\BroadcastMessage;
use App\Models\Demande;
use App\Models\DemandeMessage;
use App\Models\Message;
use App\Models\User;
use App\Policies\DemandePolicy;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class MessageController extends Controller
{
    private const BROADCAST_ROLES = ['admin', 'dv', 'rts', 'sous_rts'];

    public function unreadCount(Request $request): JsonResponse
    {
        $user = $request->user();
        $uid = (int) $user->id;

        $legacy = Message::query()
            ->where('destinataire_id', $uid)
            ->where('est_lu', false)
            ->where('est_archive', false)
            ->count();

        $demandeChat = DemandeMessage::query()
            ->where('expediteur_id', '!=', $uid)
            ->whereJsonContains('destinataire_ids', $uid)
            ->where(function ($q) use ($uid) {
                $q->whereNull('read_by_user_ids')
                    ->orWhereJsonDoesntContain('read_by_user_ids', $uid);
            })
            ->count();

        $messenger = ConversationController::unreadMessengerTotalForUser($uid);
        $broadcast = BroadcastMessage::unreadCountForUser($uid);

        return response()->json([
            'count' => $legacy + $demandeChat + $messenger + $broadcast,
            'broadcast_unread' => $broadcast,
        ]);
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'demande_id' => ['nullable', 'integer', 'exists:demandes,id'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'sort' => ['nullable', 'string', 'in:asc,desc'],
        ]);

        $perPage = min((int) ($request->input('per_page', 30)), 100);
        $sortAsc = $request->input('sort') === 'asc';

        $query = Message::query()
            ->with(['expediteur', 'destinataire'])
            ->forMailbox((int) $request->user()->id);

        if ($request->filled('demande_id')) {
            $demande = Demande::query()->findOrFail((int) $request->input('demande_id'));
            $this->authorize('view', $demande);
            $query->where('demande_id', $demande->id);
        }

        if ($sortAsc) {
            $query->orderBy('created_at')->orderBy('id');
        } else {
            $query->orderByDesc('created_at')->orderByDesc('id');
        }

        return MessageResource::collection(
            $query->paginate($perPage)
        );
    }

    /**
     * Utilisateurs qu’on peut cibler comme destinataires pour cette demande (hors soi-même).
     */
    public function messagables(Request $request, Demande $demande): AnonymousResourceCollection|JsonResponse
    {
        $this->authorize('view', $demande);

        if ($demande->isRejetRefusClient()) {
            return response()->json([
                'message' => 'La discussion sur la demande n’est pas disponible pour les dossiers en refus client.',
            ], 403);
        }

        $viewer = $request->user();
        $ids = $this->messagableUserIds($demande, $viewer);

        $users = User::query()
            ->whereIn('id', $ids)
            ->where('active', true)
            ->orderBy('nom')
            ->get();

        return UserResource::collection($users);
    }

    public function store(Request $request): MessageResource|JsonResponse
    {
        $data = $request->validate([
            'demande_id' => ['required', 'integer', 'exists:demandes,id'],
            'destinataire_id' => ['nullable', 'integer', 'exists:users,id', 'required_without:broadcast_technicians'],
            'broadcast_technicians' => ['sometimes', 'boolean'],
            'type' => ['required', 'string', 'in:info,correction,refus,question,reponse'],
            'sujet' => ['nullable', 'string', 'max:255'],
            'contenu' => ['required', 'string'],
        ]);

        $demande = Demande::query()->findOrFail((int) $data['demande_id']);
        $this->authorize('view', $demande);

        if ($demande->isRejetRefusClient()) {
            return response()->json([
                'message' => 'La messagerie liée à cette demande n’est pas disponible pour les dossiers en refus client.',
            ], 403);
        }

        $broadcast = filter_var($data['broadcast_technicians'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $sender = $request->user();

        if ($broadcast) {
            if (! $sender->hasRole(self::BROADCAST_ROLES)) {
                throw new AuthorizationException('Seuls les profils encadrement peuvent notifier tous les techniciens.');
            }

            $recipientIds = $this->technicianRecipientIds($demande);
            if ($recipientIds === []) {
                return response()->json(['message' => 'Aucun technicien associé à cette demande.'], 422);
            }

            $messages = DB::transaction(function () use ($demande, $sender, $data, $recipientIds) {
                $out = [];
                foreach ($recipientIds as $uid) {
                    if ((int) $uid === (int) $sender->id) {
                        continue;
                    }
                    $dest = User::query()->find($uid);
                    if ($dest === null || ! $dest->active || ! (new DemandePolicy)->view($dest, $demande)) {
                        continue;
                    }
                    $out[] = $this->createMessageRow($demande, $sender, $dest, $data);
                }

                return $out;
            });

            if ($messages === []) {
                return response()->json(['message' => 'Aucun destinataire valide pour la diffusion.'], 422);
            }

            $last = end($messages);
            $last->load(['expediteur', 'destinataire']);

            return (new MessageResource($last))->additional([
                'meta' => [
                    'broadcast_count' => count($messages),
                ],
            ]);
        }

        $destinataire = User::query()->findOrFail((int) $data['destinataire_id']);

        if ((int) $destinataire->id === (int) $sender->id) {
            return response()->json(['message' => 'Impossible de s’envoyer un message à soi-même.'], 422);
        }

        if (! $destinataire->active) {
            return response()->json(['message' => 'Destinataire inactif.'], 422);
        }

        if (! (new DemandePolicy)->view($destinataire, $demande)) {
            return response()->json(['message' => 'Le destinataire n’a pas accès à cette demande.'], 422);
        }

        $message = DB::transaction(function () use ($demande, $sender, $destinataire, $data) {
            return $this->createMessageRow($demande, $sender, $destinataire, $data);
        });

        $message->load(['expediteur', 'destinataire']);

        return new MessageResource($message);
    }

    public function markRead(Request $request, Message $message): MessageResource
    {
        $this->authorize('view', $message);
        $this->authorize('markRead', $message);

        if (! $message->est_lu) {
            $message->est_lu = true;
            $message->lu_le = now();
            $message->save();
        }

        $message->load(['expediteur', 'destinataire']);

        return new MessageResource($message);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function createMessageRow(Demande $demande, User $expediteur, User $destinataire, array $data): Message
    {
        return Message::query()->create([
            'demande_id' => $demande->id,
            'expediteur_id' => $expediteur->id,
            'destinataire_id' => $destinataire->id,
            'type' => $data['type'],
            'sujet' => $data['sujet'] ?? null,
            'contenu' => $data['contenu'],
            'est_lu' => false,
            'lu_le' => null,
            'est_archive' => false,
            'created_at' => now(),
        ]);
    }

    /**
     * @return list<int>
     */
    private function technicianRecipientIds(Demande $demande): array
    {
        $ids = $demande->interventions()
            ->whereNotNull('technicien_id')
            ->pluck('technicien_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $assignedId = $demande->assigned_to ? (int) $demande->assigned_to : null;
        if ($assignedId !== null) {
            $assigned = User::query()->find($assignedId);
            if ($assigned && $assigned->hasRole(['installateur', 'verificateur'])) {
                $ids[] = $assignedId;
            }
        }

        return array_values(array_unique(array_filter($ids)));
    }

    /**
     * @return list<int>
     */
    private function messagableUserIds(Demande $demande, User $viewer): array
    {
        $ids = collect();

        if ($demande->created_by) {
            $ids->push((int) $demande->created_by);
        }
        if ($demande->assigned_to) {
            $ids->push((int) $demande->assigned_to);
        }

        $ids = $ids->merge(
            $demande->interventions()
                ->whereNotNull('technicien_id')
                ->pluck('technicien_id')
                ->map(fn ($id) => (int) $id)
        );

        if ($viewer->hasRole(['installateur', 'verificateur'])) {
            $ids = $ids->merge(
                User::query()
                    ->where('active', true)
                    ->whereIn('role', ['admin', 'dv', 'rts', 'sous_rts'])
                    ->pluck('id')
            );
        }

        $ids = $ids->unique()->values()->filter(fn ($id) => $id > 0 && (int) $id !== (int) $viewer->id);

        return $ids->values()->all();
    }
}
