<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\DemandeMessageResource;
use App\Models\ConversationMessage;
use App\Models\Demande;
use App\Models\DemandeMessage;
use App\Models\User;
use App\Policies\DemandePolicy;
use App\Services\DemandeDefaultConversationSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DemandeMessageController extends Controller
{
    public function index(Demande $demande): JsonResponse
    {
        $this->authorize('view', $demande);

        if ($demande->isRejetRefusClient()) {
            return response()->json([
                'message' => 'La discussion sur la demande n’est pas disponible pour les dossiers en refus client.',
            ], 403);
        }

        $rows = DemandeMessage::query()
            ->with('expediteur')
            ->where('demande_id', $demande->id)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        return response()->json([
            'data' => DemandeMessageResource::collection($rows),
        ]);
    }

    public function store(Request $request, Demande $demande): JsonResponse
    {
        $this->authorize('view', $demande);

        if ($demande->isRejetRefusClient()) {
            return response()->json([
                'message' => 'La discussion sur la demande n’est pas disponible pour les dossiers en refus client.',
            ], 403);
        }

        $data = $request->validate([
            'destinataire_ids' => ['required', 'array', 'min:1'],
            'destinataire_ids.*' => ['integer', 'exists:users,id'],
            'message' => ['required', 'string', 'max:65535'],
        ]);

        $sender = $request->user();
        $messagable = collect($this->messagableUserIds($demande, $sender))
            ->map(fn ($id) => (int) $id)
            ->all();

        $recipientIds = collect($data['destinataire_ids'])
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->filter(fn (int $id) => $id > 0 && $id !== (int) $sender->id)
            ->values()
            ->all();

        if ($recipientIds === []) {
            return response()->json(['message' => 'Aucun destinataire valide.'], 422);
        }

        foreach ($recipientIds as $rid) {
            if (! in_array($rid, $messagable, true)) {
                return response()->json(['message' => "Le destinataire #{$rid} ne peut pas être contacté sur cette demande."], 422);
            }
        }

        foreach ($recipientIds as $rid) {
            $dest = User::query()->find($rid);
            if ($dest === null || ! $dest->active || ! (new DemandePolicy)->view($dest, $demande)) {
                return response()->json(['message' => "Destinataire #{$rid} indisponible ou sans accès à la demande."], 422);
            }
        }

        $numero = (string) ($demande->numero_demande ?? $demande->id);
        $body = trim((string) $data['message']);
        $prefixed = '['.$numero.'] '.$body;

        $message = DB::transaction(function () use ($demande, $sender, $recipientIds, $prefixed) {
            $row = DemandeMessage::query()->create([
                'demande_id' => $demande->id,
                'expediteur_id' => $sender->id,
                'destinataire_ids' => array_values($recipientIds),
                'read_by_user_ids' => [],
                'message' => $prefixed,
                'created_at' => now(),
            ]);

            $conv = app(DemandeDefaultConversationSyncService::class)->ensureDefaultConversation(
                $demande,
                $sender,
                $recipientIds,
            );

            ConversationMessage::query()->create([
                'conversation_id' => $conv->id,
                'user_id' => $sender->id,
                'message' => $prefixed,
                'created_at' => now(),
            ]);
            $conv->touch();

            return $row;
        });

        $message->load('expediteur');

        return response()->json([
            'data' => new DemandeMessageResource($message),
        ], 201);
    }

    /**
     * Marque comme lus (pour l’utilisateur courant) tous les messages de la demande dont il est destinataire.
     */
    public function markRead(Request $request, Demande $demande): JsonResponse
    {
        $this->authorize('view', $demande);

        if ($demande->isRejetRefusClient()) {
            return response()->json([
                'message' => 'La discussion sur la demande n’est pas disponible pour les dossiers en refus client.',
            ], 403);
        }

        $userId = (int) $request->user()->id;
        $updated = 0;

        DemandeMessage::query()
            ->where('demande_id', $demande->id)
            ->whereJsonContains('destinataire_ids', $userId)
            ->orderBy('id')
            ->chunkById(200, function ($messages) use ($userId, &$updated) {
                foreach ($messages as $m) {
                    $read = array_map('intval', $m->read_by_user_ids ?? []);
                    if (! in_array($userId, $read, true)) {
                        $read[] = $userId;
                        $m->read_by_user_ids = array_values(array_unique($read));
                        $m->save();
                        $updated++;
                    }
                }
            });

        return response()->json(['marked' => $updated]);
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
