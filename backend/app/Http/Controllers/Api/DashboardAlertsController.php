<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BackupRun;
use App\Models\Demande;
use App\Support\LicenseExpiryNotifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Alertes du tableau de bord : demandes bloquees, ODS en attente,
 * signatures client manquantes, etat de la derniere sauvegarde.
 */
class DashboardAlertsController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user || ! $user->hasRole(['admin', 'dv', 'rts', 'sous_rts', 'super_admin'])) {
            abort(403);
        }

        $seuil = now()->subDays(3);

        $bloqueesQuery = Demande::query()
            ->with(['client:id,nom', 'vehicule:id,immatriculation'])
            ->whereIn('statut', ['en_attente_affectation', 'en_cours', 'en_attente_validation_rts'])
            ->where('updated_at', '<', $seuil);

        $demandesBloquees = $bloqueesQuery->count();
        $bloqueesListe = (clone $bloqueesQuery)->orderBy('updated_at')->limit(5)->get()->map(fn (Demande $d) => [
            'id' => $d->id,
            'numero_demande' => $d->numero_demande,
            'statut' => $d->statut,
            'client_nom' => $d->client?->nom,
            'immatriculation' => $d->vehicule?->immatriculation,
            'updated_at' => $d->updated_at?->toIso8601String(),
        ])->values()->all();

        $odsEnAttente = Demande::query()->where('statut', 'en_attente_affectation')->count();

        $signaturesQuery = Demande::query()
            ->with(['client:id,nom', 'vehicule:id,immatriculation'])
            ->where('wizard_metadata', 'like', '%"client_signature_status":"a_signer"%')
            ->whereNotIn('statut', ['validee', 'rejetee', 'annulee']);

        $signaturesManquantes = $signaturesQuery->count();
        $signaturesListe = (clone $signaturesQuery)->orderBy('created_at')->limit(5)->get()->map(fn (Demande $d) => [
            'id' => $d->id,
            'numero_demande' => $d->numero_demande,
            'client_nom' => $d->client?->nom,
            'immatriculation' => $d->vehicule?->immatriculation,
            'created_at' => $d->created_at?->toIso8601String(),
        ])->values()->all();

        $sauvegarde = null;
        if ($user->hasRole(['admin', 'super_admin'])) {
            $derniere = BackupRun::query()->latest('started_at')->latest('id')->first();
            $dernierSucces = BackupRun::query()->where('status', 'success')->latest('started_at')->latest('id')->first();
            $alerte = ($derniere && $derniere->status === 'failed')
                || ! $dernierSucces
                || ($dernierSucces->started_at !== null && $dernierSucces->started_at->lt(now()->subHours(48)));
            $sauvegarde = [
                'alerte' => (bool) $alerte,
                'derniere_sauvegarde' => $derniere?->toApiPayload(),
                'dernier_succes_at' => $dernierSucces?->started_at?->toIso8601String(),
                'jamais_sauvegarde' => $dernierSucces === null,
            ];
        }

        return response()->json([
            'demandes_bloquees' => $demandesBloquees,
            'demandes_bloquees_liste' => $bloqueesListe,
            'ods_en_attente' => $odsEnAttente,
            'signatures_manquantes' => $signaturesManquantes,
            'signatures_manquantes_liste' => $signaturesListe,
            'sauvegarde' => $sauvegarde,
            'licence' => LicenseExpiryNotifier::buildStatus(),
            'seuil_jours' => 3,
        ]);
    }
}
