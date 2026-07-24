<?php

namespace App\Services;

use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\Demande;
use App\Models\User;
use App\Policies\DemandePolicy;
use Illuminate\Support\Facades\DB;

class DemandeDefaultConversationSyncService
{
    /**
     * Crée la conversation d’équipe si besoin, puis assure la présence des participants (règle métier + expéditeur + IDs additionnels).
     *
     * @param  list<int>  $additionalUserIds
     */
    public function ensureDefaultConversation(Demande $demande, User $actor, array $additionalUserIds = []): Conversation
    {
        $demande->refresh();

        $resolverIds = app(DemandeChatParticipantResolver::class)->resolveUserIds($demande);
        $targetIds = array_merge($resolverIds, [(int) $actor->id]);
        foreach ($additionalUserIds as $id) {
            $targetIds[] = (int) $id;
        }
        $targetIds = array_values(array_unique(array_filter(array_map(fn ($id) => (int) $id, $targetIds))));

        $conversation = Conversation::query()
            ->where('demande_id', $demande->id)
            ->where('is_demande_default', true)
            ->first();

        if ($conversation !== null) {
            $this->addMissingParticipants($conversation, $demande, $targetIds);

            return $conversation;
        }

        return DB::transaction(function () use ($demande, $actor, $targetIds) {
            $numero = $demande->numero_demande ?? (string) $demande->id;
            $conv = Conversation::query()->create([
                'demande_id' => $demande->id,
                'is_group' => true,
                'is_demande_default' => true,
                'name' => 'Équipe — Demande #'.$numero,
                'created_by' => $actor->id,
            ]);
            $this->addMissingParticipants($conv, $demande, $targetIds);
            ConversationParticipant::query()
                ->where('conversation_id', $conv->id)
                ->where('user_id', $actor->id)
                ->update(['last_read_at' => now()]);

            return $conv;
        });
    }

    /**
     * Ajoute les participants manquants à la conversation d’équipe (si elle existe).
     * N’inclut pas automatiquement l’utilisateur courant : passer les IDs en $additionalUserIds si besoin
     * (ex. ouverture depuis l’API Messenger avec le demandeur connecté).
     *
     * @param  list<int>  $additionalUserIds
     */
    public function syncForDemande(Demande $demande, array $additionalUserIds = []): void
    {
        $demande->refresh();

        $conversation = Conversation::query()
            ->where('demande_id', $demande->id)
            ->where('is_demande_default', true)
            ->first();

        if ($conversation === null) {
            return;
        }

        $targetIds = app(DemandeChatParticipantResolver::class)->resolveUserIds($demande);
        foreach ($additionalUserIds as $id) {
            $targetIds[] = (int) $id;
        }

        $targetIds = array_values(array_unique(array_filter(array_map(fn ($id) => (int) $id, $targetIds))));

        $this->addMissingParticipants($conversation, $demande, $targetIds);
    }

    /**
     * @param  list<int>  $targetIds
     */
    private function addMissingParticipants(Conversation $conversation, Demande $demande, array $targetIds): void
    {
        $policy = new DemandePolicy;
        $existing = $conversation->participants()->pluck('user_id')->map(fn ($id) => (int) $id)->all();
        $now = now();
        $added = false;

        foreach ($targetIds as $uid) {
            $uid = (int) $uid;
            if ($uid <= 0 || in_array($uid, $existing, true)) {
                continue;
            }
            $u = User::query()->find($uid);
            if ($u === null || ! $u->active || ! $policy->view($u, $demande)) {
                continue;
            }
            ConversationParticipant::query()->create([
                'conversation_id' => $conversation->id,
                'user_id' => $uid,
                'last_read_at' => null,
                'joined_at' => $now,
            ]);
            $added = true;
        }

        if ($added) {
            $conversation->touch();
        }
    }
}
