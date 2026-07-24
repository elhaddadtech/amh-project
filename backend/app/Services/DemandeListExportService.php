<?php

namespace App\Services;

use App\Models\Demande;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DemandeListExportService
{
    private const CHUNK_SIZE = 500;

    public function streamXlsx(Builder $query, User $user, bool $useFifoOrdering): StreamedResponse
    {
        $techOnly = $user->hasRole(['installateur', 'verificateur'])
            && ! $user->hasRole(['admin', 'dv', 'rts', 'sous_rts', 'rc', 'dr', 'rq']);

        $headers = $techOnly ? $this->techHeaders() : $this->fullHeaders();
        $filename = 'demandes-export-'.now()->format('Y-m-d_His').'.xlsx';

        if ($useFifoOrdering) {
            $query->reorder()
                ->orderByRaw('COALESCE(date_demande, created_at) ASC')
                ->orderBy('id');
        } else {
            $query->reorder()->orderByDesc('id');
        }

        return new StreamedResponse(function () use ($query, $headers, $techOnly): void {
            $writer = new Writer;
            $writer->openToFile('php://output');
            $writer->addRow(Row::fromValues($headers));

            $query->chunkById(self::CHUNK_SIZE, function ($demandes) use ($writer, $techOnly): void {
                foreach ($demandes as $demande) {
                    if (! $demande instanceof Demande) {
                        continue;
                    }
                    $writer->addRow(Row::fromValues(
                        $techOnly ? $this->techRow($demande) : $this->fullRow($demande)
                    ));
                }
            }, 'id');

            $writer->close();
        }, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'max-age=0, no-cache, no-store, must-revalidate',
            'Pragma' => 'no-cache',
        ]);
    }

    /**
     * @return list<string>
     */
    private function fullHeaders(): array
    {
        return [
            'N° ODS',
            'N° Certificat',
            'N° Rapport vérification',
            'Date demande',
            'Statut',
            'Type prestation',
            'Immatriculation',
            'Propriétaire',
            'Marque véhicule',
            'N° châssis',
            'Client',
            'CIN / ICE client',
            'Assigné à',
            'Rôle assigné',
            'Étape',
            'Installation',
            'Vérification',
            'Décision RTC',
            'Accepté par',
            'Motif rejet',
            'Date fin traitement',
        ];
    }

    /**
     * @return list<string>
     */
    private function techHeaders(): array
    {
        return [
            'N° ODS',
            'N° Certificat',
            'Date demande',
            'Statut',
            'Immatriculation',
            'Propriétaire',
        ];
    }

    /**
     * @return list<string|int|float|null>
     */
    private function fullRow(Demande $demande): array
    {
        $demande->loadMissing(['demandeType', 'client', 'vehicule', 'assignedUser', 'latestRejet', 'validations.utilisateur']);

        return [
            Demande::formatNumeroAnneeCourtePourAffichage($demande->numero_demande),
            $this->certificatColonne($demande),
            Demande::formatNumeroAnneeCourtePourAffichage($demande->numero_rapport_verification),
            $this->dateCell($demande->date_demande),
            $this->statutLabel($demande),
            $this->prestationLabel($demande),
            $this->cell($demande->vehicule?->immatriculation),
            $this->cell($demande->vehicule?->proprietaire),
            $this->cell($demande->vehicule?->marque),
            $this->cell($demande->vehicule?->numero_chassis),
            $this->cell($demande->client?->nom),
            $this->clientReference($demande),
            $this->cell($demande->assignedUser?->nom),
            $this->roleLibelleFr($demande->assignedUser?->role),
            $this->etapeAffichage($demande),
            $this->installationColonne($demande),
            $this->verificationColonne($demande),
            $this->decisionRtsColonne($demande),
            $this->accepteParColonne($demande),
            $this->cell($demande->latestRejet?->description),
            $this->dateCell($demande->date_fin_traitement),
        ];
    }

    /**
     * @return list<string|int|float|null>
     */
    private function techRow(Demande $demande): array
    {
        $demande->loadMissing(['vehicule']);

        return [
            Demande::formatNumeroAnneeCourtePourAffichage($demande->numero_demande),
            $this->certificatColonne($demande),
            $this->dateCell($demande->date_demande),
            $this->statutLabel($demande),
            $this->cell($demande->vehicule?->immatriculation),
            $this->cell($demande->vehicule?->proprietaire),
        ];
    }

    private function certificatColonne(Demande $demande): string
    {
        $raw = $demande->numero_certificat;
        if ($raw === null || trim((string) $raw) === '') {
            return '—';
        }

        return Demande::formatCertificatNumeroPourAffichage($raw);
    }

    private function clientReference(Demande $demande): string
    {
        $c = $demande->client;
        if ($c === null) {
            return '—';
        }
        $cin = trim((string) ($c->cin ?? ''));
        if ($cin !== '') {
            return $cin;
        }
        $ice = trim((string) ($c->ice ?? ''));
        if ($ice !== '') {
            return $ice;
        }

        return $c->id !== null ? (string) $c->id : '—';
    }

    private function prestationLabel(Demande $demande): string
    {
        $codes = $demande->effectivePrestationCodes();
        if ($codes === []) {
            $code = strtolower(trim((string) ($demande->demandeType?->code ?? '')));
            if ($code === 'installation') {
                return 'Installation';
            }
            if ($code === 'vai') {
                return 'VAI';
            }
            if ($code === 'vp') {
                return 'VP';
            }
            $lib = trim((string) ($demande->demandeType?->libelle ?? ''));

            return $lib !== '' ? $lib : '—';
        }

        $hasInst = in_array('installation', $codes, true);
        $hasVai = in_array('vai', $codes, true);
        if ($hasInst && $hasVai) {
            return 'Installation + VAI';
        }

        $parts = [];
        foreach ($codes as $c) {
            $parts[] = match ($c) {
                'installation' => 'Installation',
                'vai' => 'VAI',
                'vp' => 'VP',
                default => strtoupper($c),
            };
        }

        return implode(' + ', $parts);
    }

    private function statutLabel(Demande $demande): string
    {
        if ($demande->statut === 'rejetee' && $demande->isRejetNonConforme()) {
            return 'Non conforme';
        }

        return match ($demande->statut) {
            'brouillon' => 'Brouillon',
            'en_attente_affectation' => 'En attente affectation',
            'en_cours' => 'En cours',
            'terminee_technicien' => 'Terminée technicien',
            'en_attente_validation_rts' => 'En attente validation RTC',
            'validee' => 'Validée',
            'rejetee' => 'Rejetée',
            'annulee' => 'Annulée',
            default => (string) ($demande->statut ?? '—'),
        };
    }

    private function etapeAffichage(Demande $demande): string
    {
        $statut = (string) $demande->statut;
        $typeCode = strtolower(trim((string) ($demande->demandeType?->code ?? '')));
        $codes = $demande->effectivePrestationCodes();
        $isInstPlusVai = in_array('installation', $codes, true) && in_array('vai', $codes, true);
        $isInstSeule = (in_array('installation', $codes, true) || $typeCode === 'installation') && ! $isInstPlusVai;

        if ($statut === 'en_attente_affectation' && $demande->signalement_reaffectation_at !== null) {
            return 'À réaffecter (ADV)';
        }

        if ($statut === 'rejetee') {
            if ($demande->isRejetRefusClient()) {
                return 'Refus client';
            }
            if ($demande->isRejetNonConforme()) {
                return 'Non conforme';
            }

            return 'Rejetée';
        }

        if (in_array($typeCode, ['vai', 'vp'], true)) {
            if (in_array($statut, ['en_attente_validation_rts', 'validee', 'rejetee'], true)) {
                return 'RTC / S-RTC (2/2)';
            }

            return 'Vérificateur (1/2)';
        }

        if ($isInstSeule) {
            if (in_array($statut, ['en_attente_validation_rts', 'validee', 'rejetee'], true)) {
                return 'RTC / S-RTC (2/2)';
            }

            return 'Installateur (1/2)';
        }

        if ($isInstPlusVai) {
            if (in_array($statut, ['en_attente_validation_rts', 'validee', 'rejetee'], true)) {
                return 'RTC / S-RTC (3/3)';
            }
            if ($statut === 'terminee_technicien') {
                return 'Vérificateur (2/3)';
            }

            return 'Vérificateur (1/3)';
        }

        $phase = $demande->current_phase !== null ? (int) $demande->current_phase : 1;
        $p = max(1, min($phase, 3));
        $label = $this->roleLibelleFr($demande->assignedUser?->role);

        return $label.' ('.$p.'/3)';
    }

    private function installationColonne(Demande $demande): string
    {
        if ($demande->statut === 'rejetee') {
            return 'N/A';
        }

        $codes = $demande->effectivePrestationCodes();
        $typeCode = strtolower(trim((string) ($demande->demandeType?->code ?? '')));
        $hasInstallation = in_array('installation', $codes, true) || $typeCode === 'installation';
        if (! $hasInstallation || in_array($typeCode, ['vai', 'vp'], true)) {
            return 'N/A';
        }

        $s = (string) $demande->statut;
        if ($s === 'brouillon') {
            return 'N/A';
        }

        if ($this->phaseTechniqueTerminee($s)) {
            return 'Terminé';
        }
        if ($this->phaseTechniqueEnCours($s)) {
            return 'En cours';
        }

        return $this->statutCourt($s);
    }

    private function verificationColonne(Demande $demande): string
    {
        if ($demande->statut === 'rejetee') {
            return 'N/A';
        }

        $typeCode = strtolower(trim((string) ($demande->demandeType?->code ?? '')));
        $codes = $demande->effectivePrestationCodes();
        $isInstPlusVai = in_array('installation', $codes, true) && in_array('vai', $codes, true);
        $s = (string) $demande->statut;
        $role = strtolower(trim((string) ($demande->assignedUser?->role ?? '')));

        if (in_array($typeCode, ['vai', 'vp'], true)) {
            if ($s === 'brouillon') {
                return 'N/A';
            }
            if ($this->phaseTechniqueEnCours($s)) {
                return 'En cours';
            }
            if ($this->phaseTechniqueTerminee($s)) {
                return 'Terminé';
            }

            return $this->statutCourt($s);
        }

        if (! $isInstPlusVai) {
            return 'N/A';
        }

        if ($role === 'installateur') {
            return 'N/A';
        }

        if (in_array($s, ['en_attente_validation_rts', 'validee', 'rejetee'], true)) {
            return 'Terminé';
        }

        if ($role === 'verificateur') {
            if (in_array($s, ['en_cours', 'en_attente_affectation'], true)) {
                return 'En cours';
            }
            if ($this->phaseTechniqueTerminee($s)) {
                return 'Terminé';
            }
        }

        return 'N/A';
    }

    private function decisionRtsColonne(Demande $demande): string
    {
        $s = (string) $demande->statut;
        if ($s === 'rejetee') {
            return 'N/A';
        }
        if ($s === 'en_attente_validation_rts') {
            return 'En attente validation';
        }
        if ($s === 'validee') {
            return 'Validé';
        }

        return 'N/A';
    }

    private function accepteParColonne(Demande $demande): string
    {
        $validations = $demande->relationLoaded('validations') ? $demande->validations : collect();
        if ($validations->isNotEmpty()) {
            $sorted = $validations->sortByDesc(fn ($v) => $v->date_validation ?? $v->created_at);
            $rtsLike = $sorted->first(function ($v) {
                $role = strtolower((string) ($v->utilisateur?->role ?? ''));

                return in_array($role, ['rts', 'sous_rts'], true);
            });
            $picked = $rtsLike ?? $sorted->first(fn ($v) => filled($v->utilisateur?->nom));
            if ($picked?->utilisateur?->nom) {
                return (string) $picked->utilisateur->nom;
            }
        }

        if ($demande->statut === 'validee' && filled($demande->assignedUser?->nom)) {
            return (string) $demande->assignedUser->nom;
        }

        if ($demande->date_acceptation_client !== null) {
            return 'Client · '.$this->dateCell($demande->date_acceptation_client);
        }

        return 'N/A';
    }

    private function phaseTechniqueEnCours(string $statut): bool
    {
        return in_array($statut, ['en_cours', 'en_attente_affectation'], true);
    }

    private function phaseTechniqueTerminee(string $statut): bool
    {
        return in_array($statut, ['terminee_technicien', 'en_attente_validation_rts', 'validee'], true);
    }

    private function statutCourt(string $statut): string
    {
        return match ($statut) {
            'en_attente_affectation' => 'En attente',
            'en_cours' => 'En cours',
            'terminee_technicien' => 'Terminée',
            default => $this->statutLabelFromCode($statut),
        };
    }

    private function statutLabelFromCode(string $statut): string
    {
        return match ($statut) {
            'brouillon' => 'Brouillon',
            'en_attente_affectation' => 'En attente affectation',
            'en_cours' => 'En cours',
            'terminee_technicien' => 'Terminée technicien',
            'en_attente_validation_rts' => 'En attente validation RTC',
            'validee' => 'Validée',
            'rejetee' => 'Rejetée',
            'annulee' => 'Annulée',
            default => $statut,
        };
    }

    private function roleLibelleFr(?string $role): string
    {
        return match (strtolower(trim((string) ($role ?? '')))) {
            'super_admin' => 'Super administrateur',
            'installateur' => 'Installateur',
            'verificateur' => 'Vérificateur',
            'rts' => 'RTC',
            'sous_rts' => 'S-RTC',
            'dv' => 'ADV',
            'admin' => 'Administrateur',
            'rc' => 'RC',
            'dr' => 'DR',
            'rq' => 'RQ',
            default => trim((string) ($role ?? '')) !== '' ? (string) $role : '—',
        };
    }

    private function dateCell(mixed $value): string
    {
        if ($value === null) {
            return '—';
        }
        try {
            if ($value instanceof \DateTimeInterface) {
                return $value->format('d/m/Y');
            }

            return \Carbon\Carbon::parse((string) $value)->format('d/m/Y');
        } catch (\Throwable) {
            return '—';
        }
    }

    private function cell(mixed $value): string
    {
        if ($value === null) {
            return '—';
        }
        $s = trim((string) $value);

        return $s !== '' ? $s : '—';
    }
}
