<?php

namespace App\Policies;

use App\Models\Demande;
use App\Models\User;

class DemandePolicy
{
    private const STAFF_ROLES = ['admin', 'dv', 'rts', 'sous_rts', 'rc', 'dr', 'rq'];

    public function viewAny(User $user): bool
    {
        return (bool) $user->active;
    }

    public function view(User $user, Demande $demande): bool
    {
        if (! $user->active) {
            return false;
        }

        if ($user->hasRole(self::STAFF_ROLES)) {
            return true;
        }

        if ($demande->created_by === $user->id || $demande->assigned_to === $user->id) {
            return true;
        }

        if ($user->hasRole(['installateur', 'verificateur'])) {
            if ($demande->isClaimableByRole(strtolower((string) $user->role))) {
                return true;
            }

            return $demande->interventions()
                ->where('technicien_id', $user->id)
                ->exists();
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->active && $user->hasRole(['admin', 'dv']);
    }

    public function update(User $user, Demande $demande): bool
    {
        if (! $user->active) {
            return false;
        }

        if ($user->hasRole('admin')) {
            return true;
        }

        if ($user->hasRole('dv') && $demande->statut === 'brouillon') {
            return true;
        }

        if ($user->hasRole(['installateur', 'verificateur']) && $demande->assigned_to === $user->id) {
            return true;
        }

        if ($user->hasRole(['installateur', 'verificateur'])
            && $demande->isClaimableByRole(strtolower((string) $user->role))) {
            return true;
        }

        return false;
    }

    /**
     * Réinitialiser choix + signature client (wizard étape 7) et renvoyer la demande à la file du compte signature.
     */
    public function resetClientSignature(User $user, Demande $demande): bool
    {
        if (! $user->active || ! $user->hasRole(['admin', 'dv'])) {
            return false;
        }
        if (! $this->view($user, $demande)) {
            return false;
        }

        /* Tout statut sauf annulée : permettre de renvoyer à la signature après refus client, brouillon, etc. */
        return (string) $demande->statut !== 'annulee';
    }

    /**
     * Enregistrer le choix + signature client depuis le wizard (ADV/admin), sans compte tablette.
     */
    public function storeClientSignature(User $user, Demande $demande): bool
    {
        return $this->resetClientSignature($user, $demande);
    }

    /**
     * Renvoyer pour signature sans effacer la décision (acceptation/refus).
     * Utilisé quand la signature n'a pas été persistée (fichier manquant).
     */
    public function resetClientSignatureOnly(User $user, Demande $demande): bool
    {
        if (! $user->active || ! $user->hasRole(['admin', 'dv'])) {
            return false;
        }
        if (! $this->view($user, $demande)) {
            return false;
        }

        return (string) $demande->statut !== 'annulee';
    }

    /**
     * Document ordre de service (aperçu / PDF) : interdit aux rôles terrain (traitement).
     */
    public function viewOrdreService(User $user, Demande $demande): bool
    {
        if (! $this->view($user, $demande)) {
            return false;
        }

        if ($user->hasRole(['installateur', 'verificateur'])) {
            return false;
        }

        return true;
    }

    public function delete(User $user, Demande $demande): bool
    {
        return $user->active && $user->hasRole('admin');
    }

    public function assign(User $user, Demande $demande): bool
    {
        return $user->active && $user->hasRole(['admin', 'dv']);
    }

    public function submitToRts(User $user, Demande $demande): bool
    {
        return $user->active
            && $user->hasRole(['admin', 'dv'])
            && $demande->statut === 'terminee_technicien';
    }

    public function validateRts(User $user, Demande $demande): bool
    {
        return $user->active
            && $user->hasRole(['admin', 'rts', 'sous_rts'])
            && $demande->statut === 'en_attente_validation_rts';
    }

    public function rejectRts(User $user, Demande $demande): bool
    {
        return $this->validateRts($user, $demande);
    }

    public function reaffecterApresRejet(User $user, Demande $demande): bool
    {
        return $user->active
            && $user->hasRole(['admin', 'dv'])
            && $demande->statut === 'rejetee';
    }

        /**
     * Marquage non conforme depuis le terrain (installateur / vérificateur) lors d'une différence
     * entre les données ressaisies et celles de la création de la demande.
     */
    public function marquerNonConformeTerrain(User $user, Demande $demande): bool {
        if (! $user->active || ! $user->hasRole(['installateur', 'verificateur'])) {
            return false;
        }

        if (! in_array($demande->statut, ['en_cours', 'en_attente_affectation'], true)) {
            return false;
        }

        if ((int) $demande->assigned_to === (int) $user->id) {
            return true;
        }

        return $demande->isClaimableByRole(strtolower((string) $user->role));
    }

    /**
     * Refus de la prise en charge par le technicien actuellement affecté (retour en attente d’affectation + signalement ADV).
     */
    public function declinerAffectationTechnicien(User $user, Demande $demande): bool {
        if (! $user->active || ! $user->hasRole(['installateur', 'verificateur'])) {
            return false;
        }

        if ($demande->statut !== 'en_cours') {
            return false;
        }

        return (int) $demande->assigned_to === (int) $user->id;
    }

    /**
     * ADV / administrateur : annuler une affectation en cours pour réassigner un autre technicien.
     */
    public function annulerAffectationManager(User $user, Demande $demande): bool
    {
        return $user->active
            && $user->hasRole(['admin', 'dv'])
            && in_array($demande->statut, ['en_cours', 'terminee_technicien', 'en_attente_validation_rts'], true)
            && (int) ($demande->assigned_to ?? 0) > 0;
    }

    /**
     * RTC / S-RTC : libère sa propre affectation pour qu'ADV / administrateur réaffecte un autre RTC / S-RTC.
     */
    public function annulerAffectationRtc(User $user, Demande $demande): bool
    {
        return $user->active
            && $user->hasRole(['rts', 'sous_rts'])
            && $demande->statut === 'en_attente_validation_rts'
            && (int) ($demande->assigned_to ?? 0) === (int) $user->id;
    }
}
