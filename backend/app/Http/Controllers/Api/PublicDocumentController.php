<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Demande;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Telechargement public (lien signe temporaire) des documents d'une demande.
 */
class PublicDocumentController extends Controller
{
    public function show(Request $request, Demande $demande, string $type)
    {
        $admin = User::query()
            ->whereIn('role', ['super_admin', 'admin'])
            ->where('active', true)
            ->orderByRaw("CASE WHEN role = 'admin' THEN 0 ELSE 1 END")
            ->first();
        if (! $admin) {
            abort(404);
        }
        Auth::setUser($admin);
        $request->setUserResolver(fn () => $admin);

        $controller = app(DemandeController::class);

        if ($type === 'ods') {
            return $controller->ordreServicePdf($request, $demande);
        }
        if ($type === 'rapport_verification') {
            if (! $demande->supportsRapportVerification()) {
                abort(404, 'Rapport de verification indisponible pour cette demande.');
            }

            return $controller->rapportVerificationPdf($request, $demande);
        }
        if ($type === 'certificat') {
            if ($demande->supportsCertificatInstallation()) {
                return $controller->certificatInstallationPdf($request, $demande);
            }
            if ($demande->supportsCertificatVerificationPeriodique()) {
                return $controller->certificatVerificationPeriodiquePdf($request, $demande);
            }
            if ($demande->supportsCertificatInstallationProvisoire()) {
                return $controller->certificatInstallationProvisoirePdf($request, $demande);
            }
            abort(404, 'Certificat indisponible pour cette demande.');
        }

        abort(404);
    }
}
