<?php

namespace App\Models;

use App\Services\DocumentNumeroSequenceService;
use App\Policies\DemandePolicy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

#[UsePolicy(DemandePolicy::class)]
class Demande extends Model
{
    /** @use HasFactory<\Database\Factories\DemandeFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'numero_demande',
        'type_demande_id',
        'client_id',
        'vehicule_id',
        'chronotachygraphe_id',
        'chauffeur_nom',
        'chauffeur_cin',
        'chauffeur_tel',
        'statut',
        'rejet_categorie',
        'workflow_stage',
        'current_phase',
        'numero_ordre_service',
        'numero_rapport_verification',
        'numero_fiche_intervention',
        'numero_certificat',
        'numero_certificat_provisoire',
        'pdf_final_path',
        'date_demande',
        'date_acceptation_client',
        'date_debut_traitement',
        'date_fin_traitement',
        'created_by',
        'assigned_to',
        'signalement_reaffectation_at',
        'signalement_reaffectation_par',
        'signalement_reaffectation_motif',
        'wizard_metadata',
    ];

    protected function casts(): array
    {
        return [
            'wizard_metadata' => 'array',
            'date_demande' => 'datetime',
            'date_acceptation_client' => 'datetime',
            'date_debut_traitement' => 'datetime',
            'date_fin_traitement' => 'datetime',
            'current_phase' => 'integer',
            'signalement_reaffectation_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function demandeType(): BelongsTo
    {
        return $this->belongsTo(DemandeType::class, 'type_demande_id');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function vehicule(): BelongsTo
    {
        return $this->belongsTo(Vehicule::class);
    }

    public function chronotachygraphe(): BelongsTo
    {
        return $this->belongsTo(Chronotachygraphe::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function signalementReaffectationPar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'signalement_reaffectation_par');
    }

    public function workflowAffectations(): HasMany
    {
        return $this->hasMany(WorkflowAffectation::class);
    }

    public function historique(): HasMany
    {
        return $this->hasMany(HistoriqueDemande::class);
    }

    /**
     * Entrées d'historique « technicien a terminé son intervention » (role vérifié via utilisateur).
     */
    public function historiqueClotureTechnicien(): HasMany
    {
        return $this->hasMany(HistoriqueDemande::class)->where('nouveau_statut', 'terminee_technicien');
    }

    public function interventions(): HasMany
    {
        return $this->hasMany(Intervention::class);
    }

    public function photosDocuments(): HasMany
    {
        return $this->hasMany(PhotoDocument::class, 'client_id', 'client_id')
            ->whereIn('type_document', PhotoDocument::CLIENT_SCOPED_TYPES)
            ->orderBy('id');
    }

    public function validations(): HasMany
    {
        return $this->hasMany(Validation::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class);
    }

    public function demandeMessages(): HasMany
    {
        return $this->hasMany(DemandeMessage::class);
    }

    /** Clôture workflow après validation RTC (rôle `rts`, manuelle ou automatique lorsque toutes les étapes sont OK). */
    public function markAsValideeByRts(int $userId, ?string $historiqueCommentaire = null): void
    {
        $old = $this->statut;
        $this->statut = 'validee';
        $this->date_fin_traitement = now();
        $this->save();

        HistoriqueDemande::query()->create([
            'demande_id' => $this->id,
            'ancien_statut' => $old,
            'nouveau_statut' => $this->statut,
            'utilisateur_id' => $userId,
            'commentaire' => $historiqueCommentaire ?? 'Validation RTC',
        ]);

        $this->refresh();
        $this->ensureNumerosDocumentsApresValidationRtc();
    }

    /**
     * Numéros de documents (RV, certificat définitif) réservés à la création de la demande.
     * L’ordre de service est attribué par le contrôleur ; les compteurs s’incrémentent à chaque nouvelle demande.
     */
    public function ensureNumerosDocumentsALaCreation(): void
    {
        $year = (int) ($this->date_demande?->format('Y') ?: now()->format('Y'));
        $codes = $this->effectivePrestationCodes();

        if ($this->supportsRapportVerification()) {
            $this->ensureNumeroRapportVerificationAllocated($year);
            $this->ensureNumeroFicheInterventionAllocated($year);
        }

        if ($this->isVpPrestationSeule()) {
            $this->ensureNumeroCertificatDefinitifAllocated($year);
        } elseif (in_array('vai', $codes, true)) {
            $this->ensureNumeroCertificatDefinitifAllocated($year);
        }
    }

    /**
     * Complète les numéros non encore attribués à la validation RTC.
     */
    public function ensureNumerosDocumentsApresValidationRtc(): void
    {
        if ($this->statut !== 'validee') {
            return;
        }

        $year = $this->yearForDocumentNumerotation();

        if ($this->supportsRapportVerification()) {
            $this->ensureNumeroRapportVerificationAllocated($year);
            $this->ensureNumeroFicheInterventionAllocated($year);
        }

        if ($this->supportsCertificatInstallation() || $this->supportsCertificatVerificationPeriodique()) {
            $this->ensureNumeroCertificatDefinitifAllocated($year);
        }
    }

    /**
     * Prestation « installation » seule au sens wizard (pas de lot VAI ni VP).
     */
    public function isInstallationPrestationSeule(): bool
    {
        $codes = $this->effectivePrestationCodes();

        return count($codes) === 1 && ($codes[0] ?? null) === 'installation';
    }

    /**
     * Certificat provisoire d’installation : réservé aux demandes installation seule, après validation RTC.
     */
    public function supportsCertificatInstallationProvisoire(): bool
    {
        return $this->statut === 'validee' && $this->isInstallationPrestationSeule();
    }

    /**
     * Photo « clé » pour le certificat provisoire : sur l’intervention d’installation la plus récente (phase, id),
     * téléversée par un compte admin ou ADV uniquement (pas installateur / vérificateur).
     */
    public function hasCertificatProvisoireKeyPhoto(): bool
    {
        $intervention = $this->interventions()
            ->where('type_intervention', 'installation')
            ->orderByDesc('phase')
            ->orderByDesc('id')
            ->first();

        if ($intervention === null) {
            return false;
        }

        return PhotoVehicule::query()
            ->where('intervention_id', $intervention->id)
            ->whereNotNull('chemin_fichier')
            ->where('chemin_fichier', '!=', '')
            ->whereHas('prisePar', fn ($q) => $q->whereIn('role', ['admin', 'dv']))
            ->exists();
    }

    /**
     * Certificat d’installation (EN-VER-04) : parcours incluant la VAI (seule ou avec installation), après validation RTC.
     */
    public function supportsCertificatInstallation(): bool
    {
        if ($this->statut !== 'validee') {
            return false;
        }

        return in_array('vai', $this->effectivePrestationCodes(), true);
    }

    /**
     * Prestation « VP » seule (pas de lot VAI ni installation).
     */
    public function isVpPrestationSeule(): bool
    {
        $codes = $this->effectivePrestationCodes();

        return count($codes) === 1 && ($codes[0] ?? null) === 'vp';
    }

    /**
     * Certificat de vérification périodique : VP seule, après validation RTC.
     */
    public function supportsCertificatVerificationPeriodique(): bool
    {
        return $this->statut === 'validee' && $this->isVpPrestationSeule();
    }

    public function yearForDocumentNumerotation(): int
    {
        return (int) ($this->date_fin_traitement?->format('Y')
            ?: $this->date_demande?->format('Y')
            ?: now()->format('Y'));
    }

    public function ensureNumeroCertificatInstallationSeule(): void
    {
        if (! $this->isInstallationPrestationSeule()) {
            return;
        }
        $this->ensureNumeroCertificatProvisoireAllocated($this->yearForDocumentNumerotation());
    }

    /**
     * @deprecated Parcours « installation seule » retiré — numérotation provisoire désactivée.
     */
    public function ensureNumeroCertificatProvisoireAllocated(int $year): void
    {
        // Numérotation certificat provisoire supprimée (parcours installation seule inexistant).
    }

    /**
     * Format d’affichage : CERT- 0005 /2026 (certificat définitif installation / VP — colonne numero_certificat).
     */
    public function ensureNumeroCertificatDefinitifAllocated(int $year): void
    {
        if (filled(trim((string) ($this->numero_certificat ?? '')))) {
            return;
        }

        $maxAttempts = 5;
        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            $docType = $this->isVpPrestationSeule()
                ? DocumentNumeroSequenceService::TYPE_CERTIFICAT_VP
                : DocumentNumeroSequenceService::TYPE_CERTIFICAT_INSTALLATION;
            $next = DocumentNumeroSequenceService::allocateNext($docType, $year);
            $this->numero_certificat = sprintf('CERT- %04d /%d', $next, $year);
            try {
                $this->save();

                return;
            } catch (\Throwable $e) {
                $this->numero_certificat = null;
                if ($attempt >= $maxAttempts) {
                    throw $e;
                }
            }
        }
    }

    /**
     * Format : RV- 0005 /2026 — rapport EN-VER-01 (séquence rapport_verification).
     */
    public function ensureNumeroRapportVerificationAllocated(int $year): void
    {
        if (filled(trim((string) ($this->numero_rapport_verification ?? '')))) {
            return;
        }

        $maxAttempts = 5;
        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            $next = DocumentNumeroSequenceService::allocateNext(
                DocumentNumeroSequenceService::TYPE_RAPPORT_VERIFICATION,
                $year,
            );
            $this->numero_rapport_verification = sprintf('RV- %04d /%d', $next, $year);
            try {
                $this->save();

                return;
            } catch (\Throwable $e) {
                $this->numero_rapport_verification = null;
                if ($attempt >= $maxAttempts) {
                    throw $e;
                }
            }
        }
    }

    /**
     * Format : RV- 0005 /2026 — fiche EN-VER-03 (VAI) ou EN-VER-12 (VP).
     */
    public function ensureNumeroFicheInterventionAllocated(int $year): void
    {
        if (filled(trim((string) ($this->numero_fiche_intervention ?? '')))) {
            return;
        }

        $docType = DocumentNumeroSequenceService::documentTypeForDemandeFicheIntervention($this);

        $maxAttempts = 5;
        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            $next = DocumentNumeroSequenceService::allocateNext($docType, $year);
            $this->numero_fiche_intervention = sprintf('RV- %04d /%d', $next, $year);
            try {
                $this->save();

                return;
            } catch (\Throwable $e) {
                $this->numero_fiche_intervention = null;
                if ($attempt >= $maxAttempts) {
                    throw $e;
                }
            }
        }
    }

    public static function allocateNextCertificatNumero(): string
    {
        return self::allocateNextCertificatNumeroForYear((int) now()->format('Y'), 'vai_seul');
    }

    /** Certificat définitif / VP (colonne numero_certificat), ou fallback PDF hors validation. */
    public function ensureNumeroCertificatForEmission(): void
    {
        $this->ensureNumeroCertificatDefinitifAllocated($this->yearForDocumentNumerotation());
    }

    /**
     * @param  string  $prestationBucket  Profil identique à {@see Demande::prestationBucket()} pour cette séquence.
     */
    public static function allocateNextCertificatNumeroForYear(int $year, string $prestationBucket): string
    {
        $docType = $prestationBucket === 'vp_seul'
            ? DocumentNumeroSequenceService::TYPE_CERTIFICAT_VP
            : DocumentNumeroSequenceService::TYPE_CERTIFICAT_INSTALLATION;
        $next = DocumentNumeroSequenceService::allocateNext($docType, $year);

        return sprintf('CERT- %04d /%d', $next, $year);
    }

    /** Numéro du certificat définitif (VAI). */
    public function ensureNumeroCertificatInstallationVai(): void
    {
        if ($this->isInstallationPrestationSeule()) {
            return;
        }
        if (! in_array('vai', $this->effectivePrestationCodes(), true)) {
            return;
        }
        $this->ensureNumeroCertificatDefinitifAllocated($this->yearForDocumentNumerotation());
    }

    public static function allocateNextCertificatNumeroCi(): string
    {
        return self::allocateNextCertificatNumeroForYear((int) now()->format('Y'), 'vai_et_installation');
    }

    /** Certificat VP : même colonne et même séquence que le définitif VAI (parcours exclusifs). */
    public function ensureNumeroCertificatVerificationPeriodique(): void
    {
        if (! $this->isVpPrestationSeule()) {
            return;
        }
        $this->ensureNumeroCertificatDefinitifAllocated($this->yearForDocumentNumerotation());
    }

    public static function allocateNextCertificatNumeroCvp(): string
    {
        return self::allocateNextCertificatNumeroForYear((int) now()->format('Y'), 'vp_seul');
    }

    /**
     * Séquence certificat provisoire : uniquement les demandes « installation seul » (même bucket).
     */
    private static function maxSequenceCertificatProvisoireForYearAndBucket(int $year, string $bucket): int
    {
        $max = 0;
        foreach (static::query()->whereNotNull('numero_certificat_provisoire')->cursor() as $demande) {
            if ($demande->prestationBucket() !== $bucket) {
                continue;
            }
            $max = max($max, self::sequenceFromCertificatStyleNumero((string) $demande->numero_certificat_provisoire, $year));
        }

        return $max;
    }

    /**
     * Nouveau format CERT- 0005 /2026 ; ancien CERT-2026-0005.
     */
    private static function sequenceFromCertificatStyleNumero(string $val, int $year): int
    {
        if (preg_match('/^CERT-\s*(\d{4})\s*\/(\d{4})$/', $val, $m)) {
            return (int) $m[2] === $year ? (int) $m[1] : 0;
        }
        if (preg_match('/^CERT-(\d{4})-(\d{4})$/', $val, $m)) {
            return (int) $m[1] === $year ? (int) $m[2] : 0;
        }

        return 0;
    }

    /**
     * Affichage num/année : 1199/2026 → 1199/26, RV- 0895 /2026 → RV- 0895 /26.
     */
    public static function formatNumeroAnneeCourtePourAffichage(mixed $raw): string
    {
        if ($raw === null) {
            return '—';
        }
        $val = trim((string) $raw);
        if ($val === '' || $val === '—') {
            return '—';
        }
        $val = preg_replace('/\x{00A0}/u', ' ', $val) ?? $val;
        $short = preg_replace_callback(
            '/(\/)\s*(\d{4})(?=\s*$)/',
            static fn (array $m): string => $m[1].substr($m[2], -2),
            $val
        );

        return $short ?? $val;
    }

    /**
     * Affichage documents : « 0005 /2026 » (séquence 4 digits, espace avant / puis année), sans préfixe CERT.
     * Tolère CERT- 0005 /2026, CERT-0005 /2026, CERT 0005 /2026 et l’ancien CERT-YYYY-SEQ.
     * Année affichée sur 2 chiffres : 0005 /26.
     */
    public static function formatCertificatNumeroPourAffichage(mixed $raw): string
    {
        if ($raw === null) {
            return '—';
        }
        $val = trim((string) $raw);
        if ($val === '' || $val === '—') {
            return '—';
        }

        // Normalise espaces (dont espaces insécables)
        $val = preg_replace('/\x{00A0}/u', ' ', $val) ?? $val;
        $val = trim(preg_replace('/\s+/u', ' ', $val) ?? $val);

        // Ancien format CERT-YYYY-SEQ (ex. CERT-2026-0005)
        if (preg_match('/^CERT[\s_-]*(\d{4})[\s_-]*(\d{4})\s*$/iu', $val, $m)) {
            return self::formatNumeroAnneeCourtePourAffichage(sprintf('%04d /%d', (int) $m[2], (int) $m[1]));
        }

        // Nouveau : enlever tout préfixe CERT (tiret / espaces / ponctuation) puis lire NNNN / AAAA
        if (preg_match('/^CERT\b/iu', $val)) {
            $rest = preg_replace('/^CERT[\s:._-]*/iu', '', $val);
            $rest = trim((string) $rest);
            if (preg_match('/^(\d+)\s*\/\s*(\d{4})\s*$/', $rest, $m)) {
                return self::formatNumeroAnneeCourtePourAffichage(sprintf('%04d /%d', (int) $m[1], (int) $m[2]));
            }
        }

        if (preg_match('/^(\d+)\s*\/\s*(\d{4})\s*$/', $val, $m)) {
            return self::formatNumeroAnneeCourtePourAffichage(sprintf('%04d /%d', (int) $m[1], (int) $m[2]));
        }

        return self::formatNumeroAnneeCourtePourAffichage($val);
    }

    /**
     * Nouveau RV- 0005 /2026 ; tolère RV-2026-0005 si présent en base.
     */
    private static function sequenceFromRapportStyleNumero(string $val, int $year): int
    {
        if (preg_match('/^RV-\s*(\d{4})\s*\/(\d{4})$/', $val, $m)) {
            return (int) $m[2] === $year ? (int) $m[1] : 0;
        }
        if (preg_match('/^RV-(\d{4})-(\d{4})$/', $val, $m)) {
            return (int) $m[1] === $year ? (int) $m[2] : 0;
        }

        return 0;
    }

    public function rejets(): HasMany
    {
        return $this->hasMany(RejetDemande::class);
    }

    public function latestRejet(): HasOne
    {
        return $this->hasOne(RejetDemande::class)->latestOfMany();
    }

    public function ensureInterventionPhases(?int $createdByUserId = null): void
    {
        if (in_array($this->statut, ['rejetee', 'validee', 'annulee'], true)) {
            return;
        }

        if (! $this->assigned_to && $this->nextAutoRole() === null) {
            return;
        }

        $codes = $this->effectivePrestationCodes();
        $typesToEnsure = [];
        if (in_array('installation', $codes, true)) {
            $typesToEnsure[] = 'installation';
        }
        if (in_array('vai', $codes, true)) {
            $typesToEnsure[] = 'vai';
        }
        if (in_array('vp', $codes, true)) {
            $typesToEnsure[] = 'vp';
        }
        if ($typesToEnsure === []) {
            $typesToEnsure = ['vp'];
        }

        foreach ($typesToEnsure as $typeIntervention) {
            $hasType = $this->interventions()
                ->where('type_intervention', $typeIntervention)
                ->exists();
            if ($hasType) {
                continue;
            }

            for ($phase = 1; $phase <= 3; $phase++) {
                Intervention::query()->create([
                    'demande_id' => $this->id,
                    'phase' => $phase,
                    'type_intervention' => $typeIntervention,
                    'technicien_id' => $this->assigned_to,
                    'date_intervention' => now()->toDateString(),
                    'created_by' => $createdByUserId,
                ]);
            }
        }
    }

    /**
     * Codes prestation effectifs (wizard + repli sur le type de demande), en minuscules.
     *
     * @return list<string>
     */
    public function effectivePrestationCodes(): array
    {
        $meta = is_array($this->wizard_metadata) ? $this->wizard_metadata : [];
        $codes = [];
        if (isset($meta['prestation_codes']) && is_array($meta['prestation_codes'])) {
            foreach ($meta['prestation_codes'] as $c) {
                $c = is_string($c) ? strtolower(trim($c)) : '';
                if (in_array($c, ['installation', 'vai', 'vp'], true)) {
                    $codes[] = $c;
                }
            }
            $codes = array_values(array_unique($codes));
        }
        if ($codes === []) {
            $this->loadMissing('demandeType');
            $code = strtolower((string) ($this->demandeType?->code ?? ''));
            if ($code !== '') {
                $codes = [$code];
            }
        }

        return $codes;
    }

    /**
     * Profil de prestation pour statistiques (agrégation tableau de bord).
     */
    public function prestationBucket(): string
    {
        $codes = $this->effectivePrestationCodes();
        $codes = array_values(array_unique($codes));
        sort($codes);

        if ($codes === []) {
            return 'non_defini';
        }

        if (count($codes) === 1) {
            return match ($codes[0]) {
                'vai' => 'vai_seul',
                'vp' => 'vp_seul',
                'installation' => 'installation_seul',
                default => 'autre',
            };
        }

        $set = array_flip($codes);

        if (isset($set['vai'], $set['installation'], $set['vp'])) {
            return 'vai_installation_vp';
        }
        if (isset($set['vai'], $set['installation'])) {
            return 'vai_et_installation';
        }
        if (isset($set['vai'], $set['vp'])) {
            return 'vai_et_vp';
        }
        if (isset($set['installation'], $set['vp'])) {
            return 'installation_et_vp';
        }

        return 'combine_autre';
    }

    /** Tableau de bord DV : VP seule ou Installation + VAI uniquement. */
    public function isEligibleForDashboard(): bool
    {
        return in_array($this->prestationBucket(), ['vp_seul', 'vai_et_installation'], true);
    }

    /**
     * Clé prestation pour le tableau de bord (`vp` | `installation_vai`), ou null si hors périmètre.
     */
    public function dashboardPrestationKey(): ?string
    {
        return match ($this->prestationBucket()) {
            'vp_seul' => 'vp',
            'vai_et_installation' => 'installation_vai',
            default => null,
        };
    }

    /** Rapport EN-VER-01 : réservé aux parcours incluant VAI ou VP (pas installation seule). */
    public function supportsRapportVerification(): bool
    {
        $codes = $this->effectivePrestationCodes();

        return in_array('vai', $codes, true) || in_array('vp', $codes, true);
    }

    /** Fiche d'installation (EN-VER-14) : parcours incluant la prestation installation (l’API exige en plus le statut `validee`). */
    public function supportsFicheInstallation(): bool
    {
        return in_array('installation', $this->effectivePrestationCodes(), true);
    }

    /** Fiche d'intervention VP (EN-VER-12) : prestation VP seule, après validation RTC. */
    public function supportsFicheInterventionVp(): bool
    {
        return $this->statut === 'validee' && $this->isVpPrestationSeule();
    }

    /** Parcours installation + VAI (deux prestations). */
    public function isInstallationPlusVaiPrestation(): bool
    {
        $codes = $this->effectivePrestationCodes();

        return in_array('installation', $codes, true) && in_array('vai', $codes, true);
    }

    /** Fiche d'intervention VAI (EN-VER-03) : installation + VAI, après validation RTC. */
    public function supportsFicheInterventionVai(): bool
    {
        return $this->statut === 'validee' && $this->isInstallationPlusVaiPrestation();
    }

    /** Intervention VAI avec date de passage saisie (parcours installation + VAI). */
    public function hasCompletedVaiIntervention(): bool
    {
        return Intervention::query()
            ->where('demande_id', $this->id)
            ->where('type_intervention', 'vai')
            ->whereNotNull('date_intervention')
            ->exists();
    }

    /**
     * Plaquette d’installation physique (70×60 mm) : installation seule, VAI seule, ou installation + VAI après phase VAI.
     * Exclut la VP seule (plaquette de contrôle VP).
     */
    public function supportsPlaquetteInstallation(): bool
    {
        if ($this->isVpPrestationSeule()) {
            return false;
        }

        $codes = $this->effectivePrestationCodes();
        $hasInst = in_array('installation', $codes, true);
        $hasVai = in_array('vai', $codes, true);

        if (! $hasInst && ! $hasVai) {
            return false;
        }

        if ($hasInst && $hasVai) {
            return $this->hasCompletedVaiIntervention();
        }

        return true;
    }

    /** Rapport d’archivage pour demande rejetée (refus client, non-conformité, rejet RTC). */
    public function supportsRapportDemandeRejetee(): bool
    {
        return $this->statut === 'rejetee';
    }

    /**
     * Refus du client à la création (assistant : accord à la validation = non).
     *
     * @param  array<string, mixed>|null  $meta
     */
    public static function wizardMetadataIndiqueRefusClient(?array $meta): bool
    {
        if (! is_array($meta) || ! array_key_exists('validation_accord', $meta)) {
            return false;
        }
        $v = $meta['validation_accord'];

        return $v === false || $v === 0 || $v === '0' || $v === 'false';
    }

    public function isRejetRefusClient(): bool
    {
        if ($this->statut !== 'rejetee') {
            return false;
        }
        $code = $this->rejet_categorie !== null ? trim((string) $this->rejet_categorie) : '';
        if ($code !== '') {
            return $code === 'refus_client';
        }

        return self::wizardMetadataIndiqueRefusClient(
            is_array($this->wizard_metadata) ? $this->wizard_metadata : null
        );
    }

    /** Rejet "Non conforme" (question type nok / classification terrain non conforme). */
    public function isRejetNok(): bool
    {
        if ($this->statut !== 'rejetee') {
            return false;
        }
        $code = $this->rejet_categorie !== null ? trim((string) $this->rejet_categorie) : '';
        return $code === 'nok';
    }

    /** Rejet pour refus/non-conformité terrain (bucket "Refus" dashboard), hors refus client. */
    public function isRejetNonConforme(): bool
    {
        if ($this->statut !== 'rejetee') {
            return false;
        }
        $code = $this->rejet_categorie !== null ? trim((string) $this->rejet_categorie) : '';
        if ($code !== '') {
            return $code === 'non_conforme';
        }

        return ! self::wizardMetadataIndiqueRefusClient(
            is_array($this->wizard_metadata) ? $this->wizard_metadata : null
        );
    }

    public function scopeWhereRejetRefusClient(Builder $query): Builder
    {
        $sansCategorie = function (Builder $q): void {
            $q->whereNull('rejet_categorie')->orWhere('rejet_categorie', '');
        };

        return $query->where('statut', 'rejetee')->where(function (Builder $w) use ($sansCategorie) {
            $w->where('rejet_categorie', 'refus_client')
                ->orWhere(function (Builder $w2) use ($sansCategorie) {
                    $w2->where($sansCategorie)
                        ->where(function (Builder $w3) {
                            $w3->where('wizard_metadata->validation_accord', false)
                                ->orWhere('wizard_metadata->validation_accord', 0)
                                ->orWhere('wizard_metadata->validation_accord', '0')
                                ->orWhere('wizard_metadata->validation_accord', 'false');
                        });
                });
        })->where(function (Builder $w) {
            /* Exclure les demandes explicitement classées « non conforme ». */
            $w->whereNull('rejet_categorie')
                ->orWhere('rejet_categorie', '!=', 'non_conforme');
        });
    }

    public function scopeWhereRejetNonConforme(Builder $query): Builder
    {
        $sansCategorie = function (Builder $q): void {
            $q->whereNull('rejet_categorie')->orWhere('rejet_categorie', '');
        };

        return $query->where('statut', 'rejetee')->where(function (Builder $w) use ($sansCategorie) {
            $w->where('rejet_categorie', 'non_conforme')
                ->orWhere(function (Builder $w2) use ($sansCategorie) {
                    $w2->where($sansCategorie)
                        ->whereNot(function (Builder $w3) {
                            $w3->where('wizard_metadata->validation_accord', false)
                                ->orWhere('wizard_metadata->validation_accord', 0)
                                ->orWhere('wizard_metadata->validation_accord', '0')
                                ->orWhere('wizard_metadata->validation_accord', 'false');
                        });
                });
        })->where(function (Builder $w) {
            $w->whereNull('rejet_categorie')
                ->orWhereNotIn('rejet_categorie', ['refus_client', 'nok']);
        });
    }

    public function scopeWhereRejetNok(Builder $query): Builder
    {
        return $query->where('statut', 'rejetee')->where('rejet_categorie', 'nok');
    }

    /**
     * Même logique que la file « poste signature » (PublicSignatureController::me) :
     * la demande est encore éligible à la signature / refus client sur la tablette.
     */
    public function isAwaitingClientSignatureOnTablet(): bool
    {
        if (in_array((string) $this->statut, ['validee', 'rejetee'], true)) {
            return false;
        }
        if ($this->date_acceptation_client !== null) {
            return false;
        }
        if ($this->validations()->where('type_validation', 'client')->exists()) {
            return false;
        }
        $meta = is_array($this->wizard_metadata) ? $this->wizard_metadata : [];
        $sigStatus = isset($meta['client_signature_status']) ? strtolower(trim((string) $meta['client_signature_status'])) : '';

        return $sigStatus !== 'signee';
    }

    /**
     * Auto-routage : rôle (installateur / verificateur / rts) censé traiter la demande
     * dans la file, selon son état courant. Retourne null si aucun rôle (tech ou RTC)
     * n'est attendu. Utilisé uniquement par le workflow automatique (toggle dédié).
     */
    public function nextAutoRole(): ?string
    {
        $meta = is_array($this->wizard_metadata) ? $this->wizard_metadata : [];
        $codes = $this->effectivePrestationCodes();
        $statut = (string) $this->statut;

        $this->loadMissing('assignedUser');
        $assignRole = strtolower((string) ($this->assignedUser?->role ?? ''));
        $forced = strtolower((string) ($meta['reaffect_role_cible'] ?? ''));

        $isInstVai = $this->isInstallationPlusVaiPrestation();
        $isInstSeule = $this->isInstallationPrestationSeule();
        $hasVai = in_array('vai', $codes, true);
        $isVpSeule = $this->isVpPrestationSeule();

        if ($statut === 'en_attente_validation_rts') {
            return 'rts';
        }

        if ($statut === 'terminee_technicien') {
            if ($assignRole === 'installateur' && $isInstVai) {
                return 'verificateur';
            }
            if ($assignRole === 'installateur') {
                return 'rts';
            }
            if ($assignRole === 'verificateur') {
                return 'rts';
            }
            return 'rts';
        }

        if (in_array($statut, ['brouillon', 'en_attente_affectation'], true)) {
            if ($this->isAwaitingClientSignatureOnTablet()) {
                return null;
            }
            if (in_array($forced, ['installateur', 'verificateur'], true)) {
                return $forced;
            }
            if ($isInstVai || $isInstSeule) {
                return 'installateur';
            }
            if ($hasVai || $isVpSeule) {
                return 'verificateur';
            }

            return null;
        }

        return null;
    }

    /**
     * Auto-routage : la demande est-elle réclamable par un compte du rôle donné ?
     * Vrai si ce rôle correspond au prochain rôle attendu et que la demande n'est pas
     * déjà verrouillée par un autre traitement actif.
     */
    public function isClaimableByRole(string $role): bool
    {
        if (in_array((string) $this->statut, ['validee', 'rejetee', 'annulee'], true)) {
            return false;
        }

        $expected = $this->nextAutoRole();
        if ($expected === null) {
            return false;
        }

        if ($expected === 'rts') {
            return in_array($role, ['rts', 'sous_rts'], true);
        }

        return $expected === $role;
    }
}
