<?php

namespace App\Policies;

use App\Models\Intervention;
use App\Models\User;

class InterventionPolicy
{
    public function viewAny(User $user): bool
    {
        return (bool) $user->active;
    }

    public function view(User $user, Intervention $intervention): bool
    {
        if (! $user->active) {
            return false;
        }

        if ($user->hasRole('admin')) {
            return true;
        }

        $intervention->loadMissing('demande');

        if ($user->hasRole('dv') && $intervention->demande && $user->can('view', $intervention->demande)) {
            return true;
        }

        if ($user->hasRole(['installateur', 'verificateur'])) {
            $allowedTypes = $user->hasRole('installateur') ? ['installation'] : ['vai', 'vp'];
            if (
                $intervention->demande
                && in_array($intervention->type_intervention, $allowedTypes, true)
                && $intervention->demande->isClaimableByRole(strtolower((string) $user->role))
            ) {
                return true;
            }
        }

        if ($intervention->technicien_id === $user->id) {
            return true;
        }

        return $intervention->demande
            && $intervention->demande->assigned_to === $user->id;
    }

    public function update(User $user, Intervention $intervention): bool
    {
        return $this->view($user, $intervention)
            && $user->hasRole(['admin', 'dv', 'installateur', 'verificateur']);
    }

    /**
     * RTS / sous-RTC en audit uniquement : enregistrer des réponses « questions conformité RTC »
     * sur une intervention vérif VAI / VP (payload restreint côté contrôleur).
     */
    public function attachRtcAuditReponses(User $user, Intervention $intervention): bool
    {
        if (! $user->active) {
            return false;
        }

        $intervention->loadMissing('demande');

        return $user->hasRole(['rts', 'sous_rts'])
            && $intervention->demande !== null
            && $user->can('validateRts', $intervention->demande);
    }

    public function terminer(User $user, Intervention $intervention): bool
    {
        return $this->update($user, $intervention);
    }

    /**
     * Rejet terrain (non-conformité) : technicien affecté sur la demande, statut encore en traitement.
     */
    public function rejeterDemande(User $user, Intervention $intervention): bool
    {
        if (! $this->update($user, $intervention)) {
            return false;
        }

        $intervention->loadMissing('demande');
        $demande = $intervention->demande;
        if ($demande === null) {
            return false;
        }

        if ($user->hasRole(['installateur', 'verificateur'])) {
            $allowedTypes = $user->hasRole('installateur') ? ['installation'] : ['vai', 'vp'];
            if (in_array($intervention->type_intervention, $allowedTypes, true)
                && $demande->isClaimableByRole(strtolower((string) $user->role))) {
                return true;
            }
        }

        return (int) $demande->assigned_to === (int) $user->id
            && in_array($demande->statut, ['en_cours', 'en_attente_affectation'], true);
    }

    public function delete(User $user, Intervention $intervention): bool
    {
        return $user->active && $user->hasRole('admin');
    }
}
