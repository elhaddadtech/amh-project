<?php

namespace App\Services;

use App\Models\Demande;
use Illuminate\Support\Facades\DB;

/**
 * Séquences des numéros de documents par année.
 *
 * Parcours métier : Installation + VAI | VP seule.
 */
class DocumentNumeroSequenceService
{
    public const TYPE_ORDRE_SERVICE = 'ordre_service';

    public const TYPE_RAPPORT_VERIFICATION = 'rapport_verification';

    public const TYPE_FICHE_INTERVENTION_VAI = 'fiche_intervention_vai';

    public const TYPE_FICHE_INTERVENTION_VP = 'fiche_intervention_vp';

    public const TYPE_CERTIFICAT_VP = 'certificat_vp';

    public const TYPE_CERTIFICAT_INSTALLATION = 'certificat_installation';

    public const BUCKET_GLOBAL = '_';

    /** @deprecated Parcours « installation seule » retiré. */
    public const TYPE_CERTIFICAT_PROVISOIRE = 'certificat_provisoire';

    /**
     * Prochain numéro de séquence (incrémente le compteur persistant).
     */
    public static function allocateNext(string $documentType, int $year, string $bucket = self::BUCKET_GLOBAL): int
    {
        return DB::transaction(function () use ($documentType, $year, $bucket) {
            self::ensureRow($documentType, $year, $bucket);

            $row = DB::table('document_numero_sequences')
                ->where('document_type', $documentType)
                ->where('annee', $year)
                ->where('prestation_bucket', $bucket)
                ->lockForUpdate()
                ->first();

            if ($row === null) {
                throw new \RuntimeException("Séquence document introuvable : {$documentType}/{$year}/{$bucket}");
            }

            $dbMax = self::maxFromExistingDemandes($documentType, $year, $bucket);
            $next = max((int) $row->last_num, $dbMax) + 1;

            DB::table('document_numero_sequences')
                ->where('id', $row->id)
                ->update([
                    'last_num' => $next,
                    'updated_at' => now(),
                ]);

            return $next;
        });
    }

    /**
     * Dernier numéro déjà alloué (sans incrémenter).
     */
    public static function lastAllocated(string $documentType, int $year, string $bucket = self::BUCKET_GLOBAL): int
    {
        self::ensureRow($documentType, $year, $bucket);

        $row = DB::table('document_numero_sequences')
            ->where('document_type', $documentType)
            ->where('annee', $year)
            ->where('prestation_bucket', $bucket)
            ->first();

        return (int) ($row->last_num ?? 0);
    }

    /**
     * Prochain numéro qui sera alloué (last_num + 1), sans incrémenter.
     */
    public static function nextPreview(string $documentType, int $year, string $bucket = self::BUCKET_GLOBAL): int
    {
        return self::lastAllocated($documentType, $year, $bucket) + 1;
    }

    /**
     * Fixe le dernier numéro déjà utilisé (le prochain document = last_num + 1).
     */
    public static function setLastNum(string $documentType, int $year, int $lastNum, string $bucket = self::BUCKET_GLOBAL): void
    {
        self::ensureRow($documentType, $year, $bucket);

        DB::table('document_numero_sequences')
            ->where('document_type', $documentType)
            ->where('annee', $year)
            ->where('prestation_bucket', $bucket)
            ->update([
                'last_num' => max(0, $lastNum),
                'updated_at' => now(),
            ]);
    }

    /**
     * @return array<string, string>
     */
    public static function documentTypeLabels(): array
    {
        $fromConfig = config('document_sequences.labels', []);

        return array_merge([
            self::TYPE_ORDRE_SERVICE => 'Ordre de service (EN-VER-02)',
            self::TYPE_RAPPORT_VERIFICATION => 'Rapport vérification (EN-VER-01)',
            self::TYPE_FICHE_INTERVENTION_VAI => 'Fiche intervention VAI (EN-VER-03)',
            self::TYPE_FICHE_INTERVENTION_VP => 'Fiche intervention VP (EN-VER-12)',
            self::TYPE_CERTIFICAT_VP => 'Certificat vérification périodique (VP)',
            self::TYPE_CERTIFICAT_INSTALLATION => 'Certificat installation (VAI)',
        ], is_array($fromConfig) ? $fromConfig : []);
    }

    /**
     * @return list<string>
     */
    public static function managedDocumentTypes(): array
    {
        return [
            self::TYPE_ORDRE_SERVICE,
            self::TYPE_RAPPORT_VERIFICATION,
            self::TYPE_FICHE_INTERVENTION_VAI,
            self::TYPE_FICHE_INTERVENTION_VP,
            self::TYPE_CERTIFICAT_VP,
            self::TYPE_CERTIFICAT_INSTALLATION,
        ];
    }

    public static function ensureRow(string $documentType, int $year, string $bucket = self::BUCKET_GLOBAL): void
    {
        $exists = DB::table('document_numero_sequences')
            ->where('document_type', $documentType)
            ->where('annee', $year)
            ->where('prestation_bucket', $bucket)
            ->exists();

        if ($exists) {
            return;
        }

        $floor = (int) (config("document_sequences.initial_last_num.{$year}.{$documentType}") ?? 0);

        DB::table('document_numero_sequences')->insert([
            'document_type' => $documentType,
            'annee' => $year,
            'prestation_bucket' => $bucket,
            'last_num' => max($floor, self::maxFromExistingDemandes($documentType, $year, $bucket)),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Reprise des numéros déjà présents en base (migration / import).
     */
    public static function maxFromExistingDemandes(string $documentType, int $year, string $bucket = self::BUCKET_GLOBAL): int
    {
        $max = 0;

        if ($documentType === self::TYPE_ORDRE_SERVICE) {
            foreach (Demande::query()->whereNotNull('numero_ordre_service')->cursor() as $demande) {
                $max = max($max, self::sequenceFromOrdreServiceNumero((string) $demande->numero_ordre_service, $year));
            }

            return $max;
        }

        if ($documentType === self::TYPE_RAPPORT_VERIFICATION) {
            foreach (Demande::query()->whereNotNull('numero_rapport_verification')->cursor() as $demande) {
                if (! $demande->supportsRapportVerification()) {
                    continue;
                }
                $max = max($max, self::sequenceFromRapportStyleNumero((string) $demande->numero_rapport_verification, $year));
            }

            return $max;
        }

        if ($documentType === self::TYPE_FICHE_INTERVENTION_VAI) {
            foreach (Demande::query()->whereNotNull('numero_fiche_intervention')->cursor() as $demande) {
                if ($demande->prestationBucket() !== 'vai_et_installation') {
                    continue;
                }
                $max = max($max, self::sequenceFromRapportStyleNumero((string) $demande->numero_fiche_intervention, $year));
            }

            return $max;
        }

        if ($documentType === self::TYPE_FICHE_INTERVENTION_VP) {
            foreach (Demande::query()->whereNotNull('numero_fiche_intervention')->cursor() as $demande) {
                if ($demande->prestationBucket() !== 'vp_seul') {
                    continue;
                }
                $max = max($max, self::sequenceFromRapportStyleNumero((string) $demande->numero_fiche_intervention, $year));
            }

            return $max;
        }

        if ($documentType === self::TYPE_CERTIFICAT_VP) {
            foreach (Demande::query()->whereNotNull('numero_certificat')->cursor() as $demande) {
                if ($demande->prestationBucket() !== 'vp_seul') {
                    continue;
                }
                $max = max($max, self::sequenceFromCertificatStyleNumero((string) $demande->numero_certificat, $year));
            }

            return $max;
        }

        if ($documentType === self::TYPE_CERTIFICAT_INSTALLATION) {
            foreach (Demande::query()->whereNotNull('numero_certificat')->cursor() as $demande) {
                if ($demande->prestationBucket() !== 'vai_et_installation') {
                    continue;
                }
                $max = max($max, self::sequenceFromCertificatStyleNumero((string) $demande->numero_certificat, $year));
            }

            return $max;
        }

        return $max;
    }

    public static function documentTypeForDemandeFicheIntervention(Demande $demande): string
    {
        return $demande->isVpPrestationSeule()
            ? self::TYPE_FICHE_INTERVENTION_VP
            : self::TYPE_FICHE_INTERVENTION_VAI;
    }

    public static function sequenceFromOrdreServiceNumero(string $val, int $year): int
    {
        if (preg_match('/^(\d+)\/(\d{4})$/', trim($val), $m) && (int) $m[2] === $year) {
            return (int) $m[1];
        }
        if (preg_match('/^(\d{4})\/(\d{4})$/', trim($val), $m) && (int) $m[2] === $year) {
            return (int) $m[1];
        }

        return 0;
    }

    public static function sequenceFromCertificatStyleNumero(string $val, int $year): int
    {
        if (preg_match('/^CERT-\s*(\d{4})\s*\/(\d{4})$/', $val, $m)) {
            return (int) $m[2] === $year ? (int) $m[1] : 0;
        }
        if (preg_match('/^CERT-(\d{4})-(\d{4})$/', $val, $m)) {
            return (int) $m[1] === $year ? (int) $m[2] : 0;
        }

        return 0;
    }

    public static function sequenceFromRapportStyleNumero(string $val, int $year): int
    {
        if (preg_match('/^RV-\s*(\d{4})\s*\/(\d{4})$/', $val, $m)) {
            return (int) $m[2] === $year ? (int) $m[1] : 0;
        }
        if (preg_match('/^RV-(\d{4})-(\d{4})$/', $val, $m)) {
            return (int) $m[1] === $year ? (int) $m[2] : 0;
        }

        return 0;
    }

    /** Dernier numéro de demande déjà utilisé pour l'année (table demande_numero_sequences). */
    public static function lastAllocatedDemande(int $year): int
    {
        self::ensureDemandeRow($year);

        $row = DB::table('demande_numero_sequences')->where('annee', $year)->first();

        return (int) ($row->last_num ?? 0);
    }

    public static function nextPreviewDemande(int $year): int
    {
        return self::lastAllocatedDemande($year) + 1;
    }

    public static function setLastNumDemande(int $year, int $lastNum): void
    {
        self::ensureDemandeRow($year);

        DB::table('demande_numero_sequences')
            ->where('annee', $year)
            ->update([
                'last_num' => max(0, $lastNum),
                'updated_at' => now(),
            ]);
    }

    public static function maxDemandeSequenceFromDb(int $year): int
    {
        $max = 0;
        foreach (Demande::query()->whereNotNull('numero_demande')->cursor() as $demande) {
            $max = max($max, self::sequenceFromOrdreServiceNumero((string) $demande->numero_demande, $year));
        }

        return $max;
    }

    public static function ensureDemandeRow(int $year): void
    {
        $exists = DB::table('demande_numero_sequences')->where('annee', $year)->exists();
        if ($exists) {
            return;
        }

        $floor = (int) (config("document_sequences.initial_last_num.{$year}.demande") ?? 0);

        DB::table('demande_numero_sequences')->insert([
            'annee' => $year,
            'last_num' => max($floor, self::maxDemandeSequenceFromDb($year)),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
