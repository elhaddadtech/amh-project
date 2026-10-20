<?php

namespace App\Services;

use App\Models\Demande;
use App\Models\Intervention;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class InterventionReportCacheService
{
    public const KEY_FICHE_INSTALLATION = 'fiche_installation';

    public const KEY_FICHE_INTERVENTION_VP = 'fiche_intervention_vp';

    public const KEY_FICHE_INTERVENTION_VAI = 'fiche_intervention_vai';

    public const KEY_RAPPORT_VERIFICATION = 'rapport_verification';

    /** Incrémenter après changement du template / payload PDF fiche intervention VP. */
    public const FICHE_INTERVENTION_VP_TEMPLATE_REV = 27;

    /** Incrémenter après changement du template / payload PDF fiche intervention VAI. */
    public const FICHE_INTERVENTION_VAI_TEMPLATE_REV = 13;

    /** Incrémenter après changement du template / payload PDF rapport vérification. */
    public const RAPPORT_VERIFICATION_TEMPLATE_REV = 36;

    public function __construct(
        private readonly DemandeReportPayloadInvoker $payloadInvoker,
    ) {}

    public function pickRapportIntervention(Demande $demande): ?Intervention
    {
        $rows = Intervention::query()
            ->where('demande_id', $demande->id)
            ->orderByDesc('phase')
            ->orderByDesc('id')
            ->get();

        if ($rows->isEmpty()) {
            return null;
        }

        $codes = $demande->effectivePrestationCodes();
        $demande->loadMissing('demandeType');
        $typeCode = strtolower(trim((string) ($demande->demandeType?->code ?? '')));
        $vpSeul = ($typeCode === 'vp')
            || (in_array('vp', $codes, true) && ! in_array('vai', $codes, true));

        if ($vpSeul) {
            $vp = $rows->first(fn (Intervention $iv) => $iv->type_intervention === 'vp');

            return $vp ?? $rows->first();
        }

        $vai = $rows->first(fn (Intervention $iv) => $iv->type_intervention === 'vai');
        if ($vai !== null) {
            return $vai;
        }

        $vp = $rows->first(fn (Intervention $iv) => $iv->type_intervention === 'vp');

        return $vp ?? $rows->first();
    }

    public function pickInstallationIntervention(Demande $demande): ?Intervention
    {
        return Intervention::query()
            ->where('demande_id', $demande->id)
            ->where('type_intervention', 'installation')
            ->orderByDesc('phase')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * Invalide les entrées JSON + fichiers PDF associés pour cette intervention.
     */
    public function invalidate(Intervention $intervention): void
    {
        $intervention->refresh();
        $cache = $intervention->reports_cache;
        if (is_array($cache)) {
            foreach ([self::KEY_FICHE_INSTALLATION, self::KEY_FICHE_INTERVENTION_VP, self::KEY_FICHE_INTERVENTION_VAI, self::KEY_RAPPORT_VERIFICATION] as $key) {
                $rel = $cache[$key]['pdf_relative'] ?? null;
                if (is_string($rel) && $rel !== '') {
                    try {
                        Storage::disk('local')->delete($rel);
                    } catch (\Throwable) {
                        // best-effort
                    }
                }
            }
        }

        $intervention->timestamps = false;
        try {
            $intervention->reports_cache = null;
            $intervention->saveQuietly();
        } finally {
            $intervention->timestamps = true;
        }
    }

    /**
     * Invalide tous les rapports liés à une demande.
     *
     * Une modification de l'intervention installateur peut alimenter les rapports VAI,
     * et inversement certains documents regroupent plusieurs interventions.
     */
    public function invalidateDemande(Demande $demande): void
    {
        $demande->loadMissing('interventions');

        foreach ($demande->interventions as $intervention) {
            $this->invalidate($intervention);
        }
    }

    /**
     * @return array{cleared_interventions: int}
     */
    public function clearAllCached(?int $onlyInterventionsUpdatedWithinDays = null): array
    {
        $q = Intervention::query()->whereNotNull('reports_cache');
        if ($onlyInterventionsUpdatedWithinDays !== null && $onlyInterventionsUpdatedWithinDays > 0) {
            $q->where('updated_at', '>=', now()->subDays($onlyInterventionsUpdatedWithinDays));
        }

        $cleared = 0;
        $q->chunkById(200, function ($rows) use (&$cleared): void {
            foreach ($rows as $row) {
                $this->invalidate($row);
                $cleared++;
            }
        });

        return ['cleared_interventions' => $cleared];
    }

    public function warmDemandeReports(Demande $demande): void
    {
        $demande->refresh();

        if ($demande->statut !== 'validee') {
            return;
        }

        if ($demande->supportsFicheInstallation()) {
            $iv = $this->pickInstallationIntervention($demande);
            if ($iv !== null) {
                $this->warmFicheInstallation($demande, $iv);
            }
        }

        if ($demande->supportsFicheInterventionVp()) {
            $iv = $this->pickRapportIntervention($demande);
            if ($iv !== null) {
                $this->warmFicheInterventionVp($demande, $iv);
            }
        }

        if ($demande->supportsFicheInterventionVai()) {
            $iv = $this->pickRapportIntervention($demande);
            if ($iv !== null) {
                $this->warmFicheInterventionVai($demande, $iv);
            }
        }

        if ($demande->supportsRapportVerification()) {
            $year = $demande->yearForDocumentNumerotation();
            $demande->ensureNumeroRapportVerificationAllocated($year);
            $demande->ensureNumeroFicheInterventionAllocated($year);
            $demande->refresh();

            $iv = $this->pickRapportIntervention($demande);
            if ($iv !== null) {
                $this->warmRapportVerification($demande, $iv);
            }
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getValidCachedJson(Demande $demande, Intervention $intervention, string $reportKey): ?array
    {
        $intervention->refresh();
        $demande->refresh();
        $demande->loadMissing('vehicule');

        $cache = $intervention->reports_cache;
        if (! is_array($cache)) {
            return null;
        }

        $entry = $cache[$reportKey] ?? null;
        if (! is_array($entry) || ! isset($entry['payload']) || ! is_array($entry['payload'])) {
            return null;
        }

        $dTs = $entry['demande_ts'] ?? null;
        $iTs = $entry['intervention_ts'] ?? null;
        $vTs = $entry['vehicule_ts'] ?? null;
        $currentVehiculeTs = $demande->vehicule?->updated_at?->getTimestamp();
        if (
            $dTs !== ($demande->updated_at?->getTimestamp())
            || $iTs !== ($intervention->updated_at?->getTimestamp())
            || $vTs !== $currentVehiculeTs
        ) {
            return null;
        }

        if ($reportKey === self::KEY_RAPPORT_VERIFICATION) {
            $rev = (int) ($entry['template_rev'] ?? 0);
            if ($rev !== self::RAPPORT_VERIFICATION_TEMPLATE_REV) {
                return null;
            }
        }

        if ($reportKey === self::KEY_FICHE_INTERVENTION_VP) {
            $rev = (int) ($entry['template_rev'] ?? 0);
            if ($rev !== self::FICHE_INTERVENTION_VP_TEMPLATE_REV) {
                return null;
            }
        }

        if ($reportKey === self::KEY_FICHE_INTERVENTION_VAI) {
            $rev = (int) ($entry['template_rev'] ?? 0);
            if ($rev !== self::FICHE_INTERVENTION_VAI_TEMPLATE_REV) {
                return null;
            }
        }

        return $entry['payload'];
    }

    /**
     * @param  array<string, mixed>  $jsonPayload
     */
    public function storeRapportVerificationPdf(
        Demande $demande,
        Intervention $intervention,
        array $jsonPayload,
        string $pdfBinary,
    ): void {
        $this->persistReportEntry(
            $demande,
            $intervention,
            self::KEY_RAPPORT_VERIFICATION,
            $jsonPayload,
            $pdfBinary,
            'rapport-verification.pdf',
        );
    }

    /**
     * @param  array<string, mixed>  $jsonPayload
     */
    public function storeFicheInstallationPdf(
        Demande $demande,
        Intervention $intervention,
        array $jsonPayload,
        string $pdfBinary,
    ): void {
        $this->persistReportEntry(
            $demande,
            $intervention,
            self::KEY_FICHE_INSTALLATION,
            $jsonPayload,
            $pdfBinary,
            'fiche-installation.pdf',
        );
    }

    /**
     * @param  array<string, mixed>  $jsonPayload
     */
    public function storeFicheInterventionVpPdf(
        Demande $demande,
        Intervention $intervention,
        array $jsonPayload,
        string $pdfBinary,
    ): void {
        $this->persistReportEntry(
            $demande,
            $intervention,
            self::KEY_FICHE_INTERVENTION_VP,
            $jsonPayload,
            $pdfBinary,
            'fiche-intervention-vp.pdf',
        );
    }

    /**
     * @param  array<string, mixed>  $jsonPayload
     */
    public function storeFicheInterventionVaiPdf(
        Demande $demande,
        Intervention $intervention,
        array $jsonPayload,
        string $pdfBinary,
    ): void {
        $this->persistReportEntry(
            $demande,
            $intervention,
            self::KEY_FICHE_INTERVENTION_VAI,
            $jsonPayload,
            $pdfBinary,
            'fiche-intervention-vai.pdf',
        );
    }

    /**
     * @return string|null Binaire PDF
     */
    public function getValidCachedPdfBinary(Demande $demande, Intervention $intervention, string $reportKey): ?string
    {
        $intervention->refresh();
        $demande->refresh();
        $demande->loadMissing('vehicule');

        $cache = $intervention->reports_cache;
        if (! is_array($cache)) {
            return null;
        }

        $entry = $cache[$reportKey] ?? null;
        if (! is_array($entry)) {
            return null;
        }

        $dTs = $entry['demande_ts'] ?? null;
        $iTs = $entry['intervention_ts'] ?? null;
        $vTs = $entry['vehicule_ts'] ?? null;
        $currentVehiculeTs = $demande->vehicule?->updated_at?->getTimestamp();
        if (
            $dTs !== ($demande->updated_at?->getTimestamp())
            || $iTs !== ($intervention->updated_at?->getTimestamp())
            || $vTs !== $currentVehiculeTs
        ) {
            return null;
        }

        if ($reportKey === self::KEY_RAPPORT_VERIFICATION) {
            $rev = (int) ($entry['template_rev'] ?? 0);
            if ($rev !== self::RAPPORT_VERIFICATION_TEMPLATE_REV) {
                return null;
            }
        }

        if ($reportKey === self::KEY_FICHE_INTERVENTION_VP) {
            $rev = (int) ($entry['template_rev'] ?? 0);
            if ($rev !== self::FICHE_INTERVENTION_VP_TEMPLATE_REV) {
                return null;
            }
        }

        if ($reportKey === self::KEY_FICHE_INTERVENTION_VAI) {
            $rev = (int) ($entry['template_rev'] ?? 0);
            if ($rev !== self::FICHE_INTERVENTION_VAI_TEMPLATE_REV) {
                return null;
            }
        }

        $rel = $entry['pdf_relative'] ?? null;
        if (! is_string($rel) || $rel === '') {
            return null;
        }

        $disk = Storage::disk('local');
        if (! $disk->exists($rel)) {
            return null;
        }

        try {
            return $disk->get($rel);
        } catch (\Throwable) {
            return null;
        }
    }

    public function warmFicheInstallation(Demande $demande, Intervention $intervention): void
    {
        try {
            $json = $this->payloadInvoker->ficheInstallationJson($demande, null);
            $pdfPayload = $this->payloadInvoker->ficheInstallationForPdf($demande, null);
            $binary = $this->runHeavy(fn () => $this->payloadInvoker->renderFicheInstallationPdfBinary($pdfPayload));
            $this->persistReportEntry($demande, $intervention, self::KEY_FICHE_INSTALLATION, $json, $binary, 'fiche-installation.pdf');
        } catch (\Throwable $e) {
            Log::warning('Warm fiche installation cache failed', [
                'demande_id' => $demande->id,
                'intervention_id' => $intervention->id,
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function warmFicheInterventionVp(Demande $demande, Intervention $intervention): void
    {
        try {
            $json = $this->payloadInvoker->ficheInterventionVpJson($demande, null);
            $pdfPayload = $this->payloadInvoker->ficheInterventionVpForPdf($demande, null);
            $binary = $this->runHeavy(fn () => $this->payloadInvoker->renderFicheInterventionVpPdfBinary($pdfPayload));
            $this->persistReportEntry($demande, $intervention, self::KEY_FICHE_INTERVENTION_VP, $json, $binary, 'fiche-intervention-vp.pdf');
        } catch (\Throwable $e) {
            Log::warning('Warm fiche intervention VP cache failed', [
                'demande_id' => $demande->id,
                'intervention_id' => $intervention->id,
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function warmFicheInterventionVai(Demande $demande, Intervention $intervention): void
    {
        try {
            $json = $this->payloadInvoker->ficheInterventionVaiJson($demande, null);
            $pdfPayload = $this->payloadInvoker->ficheInterventionVaiForPdf($demande, null);
            $binary = $this->runHeavy(fn () => $this->payloadInvoker->renderFicheInterventionVaiPdfBinary($pdfPayload));
            $this->persistReportEntry($demande, $intervention, self::KEY_FICHE_INTERVENTION_VAI, $json, $binary, 'fiche-intervention-vai.pdf');
        } catch (\Throwable $e) {
            Log::warning('Warm fiche intervention VAI cache failed', [
                'demande_id' => $demande->id,
                'intervention_id' => $intervention->id,
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function warmRapportVerification(Demande $demande, Intervention $intervention): void
    {
        try {
            $json = $this->payloadInvoker->rapportVerificationForDisplay($demande, null);
            $binary = $this->runHeavy(fn () => $this->payloadInvoker->renderRapportVerificationPdfBinary($json));
            $this->persistReportEntry($demande, $intervention, self::KEY_RAPPORT_VERIFICATION, $json, $binary, 'rapport-verification.pdf');
        } catch (\Throwable $e) {
            Log::warning('Warm rapport vérification cache failed', [
                'demande_id' => $demande->id,
                'intervention_id' => $intervention->id,
                'message' => $e->getMessage(),
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $jsonPayload
     */
    private function persistReportEntry(
        Demande $demande,
        Intervention $intervention,
        string $reportKey,
        array $jsonPayload,
        string $pdfBinary,
        string $pdfFilename,
    ): void {
        $intervention->refresh();
        $demande->refresh();
        $demande->loadMissing('vehicule');

        $dir = 'intervention-reports/'.$intervention->id;
        $relative = $dir.'/'.$pdfFilename;

        Storage::disk('local')->makeDirectory($dir);
        Storage::disk('local')->put($relative, $pdfBinary);

        $cache = is_array($intervention->reports_cache) ? $intervention->reports_cache : [];
        $entry = [
            'payload' => $jsonPayload,
            'pdf_relative' => $relative,
            'demande_ts' => $demande->updated_at?->getTimestamp(),
            'intervention_ts' => $intervention->updated_at?->getTimestamp(),
            'vehicule_ts' => $demande->vehicule?->updated_at?->getTimestamp(),
            'cached_at' => now()->toIso8601String(),
        ];
        if ($reportKey === self::KEY_RAPPORT_VERIFICATION) {
            $entry['template_rev'] = self::RAPPORT_VERIFICATION_TEMPLATE_REV;
        }
        if ($reportKey === self::KEY_FICHE_INTERVENTION_VP) {
            $entry['template_rev'] = self::FICHE_INTERVENTION_VP_TEMPLATE_REV;
        }
        if ($reportKey === self::KEY_FICHE_INTERVENTION_VAI) {
            $entry['template_rev'] = self::FICHE_INTERVENTION_VAI_TEMPLATE_REV;
        }
        $cache[$reportKey] = $entry;

        $intervention->timestamps = false;
        try {
            $intervention->reports_cache = $cache;
            $intervention->saveQuietly();
        } finally {
            $intervention->timestamps = true;
        }
    }

    /**
     * @template T
     *
     * @param  callable(): T  $fn
     * @return T
     */
    private function runHeavy(callable $fn): mixed
    {
        $cfg = config('reports.pdf', []);
        if (! empty($cfg['memory_limit'])) {
            @ini_set('memory_limit', (string) $cfg['memory_limit']);
        }
        if (isset($cfg['time_limit'])) {
            @set_time_limit((int) $cfg['time_limit']);
        }

        return $fn();
    }
}
