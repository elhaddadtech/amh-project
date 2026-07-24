<?php

namespace App\Services;

use App\Http\Controllers\Api\DemandeController;
use App\Models\Demande;
use Closure;
use Illuminate\Http\Request;

/**
 * Accès contrôlé aux générateurs de charge utile des rapports (méthodes privées du contrôleur).
 */
class DemandeReportPayloadInvoker
{
    public function __construct(private readonly DemandeController $demandeController) {}

    /**
     * @return array<string, mixed>
     */
    public function ficheInstallationJson(Demande $demande, ?Request $request = null): array
    {
        $fn = Closure::bind(function (Demande $d, ?Request $r) {
            return $this->loadFicheInstallationPayload($d, $r);
        }, $this->demandeController, DemandeController::class);

        return $fn($demande, $request);
    }

    /**
     * Charge utile fiche installation pour DomPDF (signatures converties).
     *
     * @return array<string, mixed>
     */
    public function ficheInstallationForPdf(Demande $demande, ?Request $request = null): array
    {
        $fn = Closure::bind(function (Demande $d, ?Request $r) {
            $p = $this->loadFicheInstallationPayload($d, $r);
            if (isset($p['validation']) && is_array($p['validation'])) {
                $p['validation']['visa_installateur_signature'] = $this->toPdfSignatureSrc($p['validation']['visa_installateur_signature'] ?? null);
            }

            return $p;
        }, $this->demandeController, DemandeController::class);

        return $fn($demande, $request);
    }

    /**
     * @return array<string, mixed>
     */
    public function rapportVerificationForDisplay(Demande $demande, ?Request $request = null): array
    {
        $fn = Closure::bind(function (Demande $d, ?Request $r) {
            return $this->loadRapportVerificationPayloadForDisplay($d, $r);
        }, $this->demandeController, DemandeController::class);

        return $fn($demande, $request);
    }

    public function renderFicheInstallationPdfBinary(array $payload): string
    {
        $fn = Closure::bind(function (array $p) {
            return $this->renderFicheInstallationPdfBinary($p);
        }, $this->demandeController, DemandeController::class);

        return $fn($payload);
    }

    /**
     * @return array<string, mixed>
     */
    public function ficheInterventionVpJson(Demande $demande, ?Request $request = null): array
    {
        $fn = Closure::bind(function (Demande $d, ?Request $r) {
            return $this->loadFicheInterventionVpPayload($d, $r);
        }, $this->demandeController, DemandeController::class);

        return $fn($demande, $request);
    }

    /**
     * @return array<string, mixed>
     */
    public function ficheInterventionVpForPdf(Demande $demande, ?Request $request = null): array
    {
        $fn = Closure::bind(function (Demande $d, ?Request $r) {
            $p = $this->loadFicheInterventionVpPayload($d, $r);
            if (isset($p['validation']) && is_array($p['validation'])) {
                $p['validation']['visa_verificateur_signature'] = $this->toPdfSignatureSrc($p['validation']['visa_verificateur_signature'] ?? null);
            }

            return $p;
        }, $this->demandeController, DemandeController::class);

        return $fn($demande, $request);
    }

    public function renderFicheInterventionVpPdfBinary(array $payload): string
    {
        $fn = Closure::bind(function (array $p) {
            return $this->renderFicheInterventionVpPdfBinary($p);
        }, $this->demandeController, DemandeController::class);

        return $fn($payload);
    }

    /**
     * @return array<string, mixed>
     */
    public function ficheInterventionVaiJson(Demande $demande, ?Request $request = null): array
    {
        $fn = Closure::bind(function (Demande $d, ?Request $r) {
            return $this->loadFicheInterventionVaiPayload($d, $r);
        }, $this->demandeController, DemandeController::class);

        return $fn($demande, $request);
    }

    /**
     * @return array<string, mixed>
     */
    public function ficheInterventionVaiForPdf(Demande $demande, ?Request $request = null): array
    {
        $fn = Closure::bind(function (Demande $d, ?Request $r) {
            $p = $this->loadFicheInterventionVaiPayload($d, $r);
            if (isset($p['validation']) && is_array($p['validation'])) {
                $p['validation']['visa_verificateur_signature'] = $this->toPdfSignatureSrc($p['validation']['visa_verificateur_signature'] ?? null);
            }

            return $p;
        }, $this->demandeController, DemandeController::class);

        return $fn($demande, $request);
    }

    public function renderFicheInterventionVaiPdfBinary(array $payload): string
    {
        $fn = Closure::bind(function (array $p) {
            return $this->renderFicheInterventionVaiPdfBinary($p);
        }, $this->demandeController, DemandeController::class);

        return $fn($payload);
    }

    public function renderRapportVerificationPdfBinary(array $payload): string
    {
        $fn = Closure::bind(function (array $p) {
            return $this->renderRapportVerificationPdfBinary($p);
        }, $this->demandeController, DemandeController::class);

        return $fn($payload);
    }
}
