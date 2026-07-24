<?php

namespace App\Services;

use App\Models\Demande;
use App\Models\User;
use App\Models\Validation;
use App\Models\WorkflowAffectation;
use App\Policies\DemandePolicy;
use Illuminate\Support\Collection;

/**
 * Participants suggérés pour la conversation « équipe » liée à une demande
 * (types Installation, VAI, VP, Installation+VAI selon les prestations effectives).
 */
class DemandeChatParticipantResolver
{
    /**
     * @return list<int>
     */
    public function resolveUserIds(Demande $demande): array
    {
        $demande->loadMissing([
            'interventions.technicien',
            'validations.utilisateur',
            'assignedUser',
            'demandeType',
        ]);

        $codes = $demande->effectivePrestationCodes();
        $ids = collect();

        $ids = $ids->merge(
            User::query()
                ->where('active', true)
                ->whereIn('role', ['admin', 'dv'])
                ->pluck('id')
        );

        $hasInst = in_array('installation', $codes, true);
        $hasVai = in_array('vai', $codes, true);
        $hasVp = in_array('vp', $codes, true);

        if ($hasInst) {
            $iid = $this->resolveInstallateurUserId($demande);
            if ($iid !== null) {
                $ids->push($iid);
            }
        }

        if ($hasVai || $hasVp) {
            $vid = $this->resolveVerificateurUserId($demande);
            if ($vid !== null) {
                $ids->push($vid);
            }
        }

        $ids = $ids->merge($this->resolveRtcUserIds($demande));

        $policy = new DemandePolicy;

        return $ids
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->filter(fn (int $id) => $id > 0)
            ->filter(function (int $id) use ($demande, $policy) {
                $u = User::query()->find($id);

                return $u !== null && $u->active && $policy->view($u, $demande);
            })
            ->values()
            ->all();
    }

    private function resolveInstallateurUserId(Demande $demande): ?int
    {
        $installationIntervention = $demande->interventions->first(
            fn ($i) => strtolower((string) $i->type_intervention) === 'installation'
        );

        if ($installationIntervention?->technicien_id) {
            $tech = User::query()->find($installationIntervention->technicien_id);
            if ($this->userIsInstallateur($tech)) {
                return (int) $tech->id;
            }
        }

        $fromWorkflowId = WorkflowAffectation::query()
            ->where('demande_id', $demande->id)
            ->where('role_cible', 'installateur')
            ->orderByDesc('id')
            ->value('assigne_a');

        if ($fromWorkflowId) {
            $fromWf = User::query()->find($fromWorkflowId);
            if ($fromWf !== null) {
                return (int) $fromWf->id;
            }
        }

        $demande->loadMissing('assignedUser');

        return $this->userIsInstallateur($demande->assignedUser)
            ? (int) $demande->assignedUser->id
            : null;
    }

    private function resolveVerificateurUserId(Demande $demande): ?int
    {
        $demande->loadMissing('assignedUser');
        if ($this->userIsVerificateur($demande->assignedUser)) {
            return (int) $demande->assignedUser->id;
        }

        $interv = $demande->interventions->first(function ($i) {
            $t = strtolower((string) $i->type_intervention);

            return $t === 'vai' || $t === 'vp';
        });

        if ($interv?->technicien_id) {
            $tech = User::query()->find($interv->technicien_id);
            if ($this->userIsVerificateur($tech)) {
                return (int) $tech->id;
            }
        }

        $fromWorkflowId = WorkflowAffectation::query()
            ->where('demande_id', $demande->id)
            ->where('role_cible', 'verificateur')
            ->orderByDesc('id')
            ->value('assigne_a');

        if ($fromWorkflowId) {
            return (int) $fromWorkflowId;
        }

        return $this->userIsVerificateur($demande->assignedUser)
            ? (int) $demande->assignedUser->id
            : null;
    }

    /**
     * @return Collection<int, int>
     */
    private function resolveRtcUserIds(Demande $demande): Collection
    {
        $ids = collect();

        $wfIds = WorkflowAffectation::query()
            ->where('demande_id', $demande->id)
            ->whereIn('role_cible', ['rts', 'sous_rts'])
            ->whereNotNull('assigne_a')
            ->pluck('assigne_a');
        $ids = $ids->merge($wfIds);

        $valUserIds = Validation::query()
            ->where('demande_id', $demande->id)
            ->where('type_validation', 'like', 'rts_step%')
            ->pluck('utilisateur_id');

        foreach ($valUserIds as $vid) {
            $vid = (int) $vid;
            if ($vid <= 0) {
                continue;
            }
            $u = User::query()->find($vid);
            if ($u !== null && $this->userIsRtcFamily($u)) {
                $ids->push($vid);
            }
        }

        $ids = $ids->map(fn ($id) => (int) $id)->unique()->filter(fn (int $id) => $id > 0)->values();

        if ($ids->isEmpty() && $demande->statut === 'en_attente_validation_rts') {
            $ids = User::query()
                ->where('active', true)
                ->whereIn('role', ['rts', 'sous_rts'])
                ->pluck('id');
        }

        return $ids;
    }

    private function userIsRtcFamily(?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        return in_array(strtolower((string) $user->role), ['rts', 'sous_rts'], true);
    }

    private function userIsInstallateur(?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        return strtolower((string) $user->role) === 'installateur';
    }

    private function userIsVerificateur(?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        return strtolower((string) $user->role) === 'verificateur';
    }
}
