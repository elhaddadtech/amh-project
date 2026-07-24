<?php

namespace App\Services;

use App\Models\Demande;
use App\Models\HistoriqueDemande;
use App\Models\Intervention;
use App\Models\RejetDemande;
use App\Models\User;
use App\Models\WorkflowAffectation;

class DemandeRefusClientService
{
    /**
     * Clôture métier « refus client » après signature : statut rejetée, désaffectation, rapport rejet.
     */
    public function applyClosure(Demande $demande, User $actor, string $motif): void
    {
        $motif = trim($motif);
        if ($motif === '') {
            throw new \InvalidArgumentException('Le motif de refus est obligatoire pour clôturer le refus client.');
        }

        $demande->refresh();

        if ($demande->statut === 'rejetee') {
            return;
        }

        $oldStatut = $demande->statut;

        foreach (
            WorkflowAffectation::query()
                ->where('demande_id', $demande->id)
                ->where('statut', 'en_cours')
                ->get() as $wf
        ) {
            $prefix = trim((string) ($wf->commentaire ?? ''));
            $note = 'Annulé : refus client (signature).';
            $wf->update([
                'statut' => 'annulee',
                'date_fin' => now(),
                'commentaire' => $prefix !== '' ? $prefix."\n".$note : $note,
            ]);
        }

        Intervention::query()->where('demande_id', $demande->id)->delete();

        $demande->assigned_to = null;
        $demande->statut = 'rejetee';
        $demande->rejet_categorie = 'refus_client';
        $demande->date_fin_traitement = now();

        RejetDemande::query()->create([
            'demande_id' => $demande->id,
            'workflow_affectation_id' => null,
            'cause_id' => null,
            'description' => $motif,
            'commentaire_rejeteur' => null,
            'peut_etre_ressoumis' => false,
            'rejete_par' => $actor->id,
        ]);

        HistoriqueDemande::query()->create([
            'demande_id' => $demande->id,
            'ancien_statut' => $oldStatut,
            'nouveau_statut' => 'rejetee',
            'utilisateur_id' => $actor->id,
            'commentaire' => 'Demande classée Refus client suite à la signature. Motif : '.$motif,
        ]);

        $demande->save();
    }
}
