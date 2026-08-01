<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CentreConfiguration;
use App\Services\InterventionReportCacheService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CentreConfigurationController extends Controller
{
    private const OWNER_EMAIL = 'a.elhaddad@uca.ac.ma';

    public function show(Request $request): JsonResponse
    {
        $this->authorizeOwner($request);

        return response()->json([
            'data' => CentreConfiguration::current()->fresh(),
        ]);
    }

    public function update(Request $request, InterventionReportCacheService $cacheService): JsonResponse
    {
        $this->authorizeOwner($request);

        $data = $request->validate($this->rules());
        $payload = [];
        foreach ($data as $key => $value) {
            $payload[$key] = is_string($value) ? trim($value) : $value;
            if ($key === 'rapport_verification_semac_text') {
                $payload[$key] = CentreConfiguration::normalizeRapportSemacText(is_string($payload[$key]) ? $payload[$key] : null);
            }
            if ($key === 'rapport_verification_semac_text_color') {
                $payload[$key] = CentreConfiguration::normalizeRapportSemacColor(is_string($payload[$key]) ? $payload[$key] : null);
            }
            if ($payload[$key] === '') {
                $payload[$key] = in_array($key, $this->nullableFields(), true) ? null : '';
            }
        }

        $config = CentreConfiguration::current();
        $config->fill($payload);
        $config->save();

        $cacheService->clearAllCached();

        return response()->json([
            'message' => 'Configuration centre enregistrée.',
            'data' => $config->fresh(),
        ]);
    }

    private function authorizeOwner(Request $request): void
    {
        $email = (string) ($request->user()?->email ?? '');
        if (strcasecmp($email, self::OWNER_EMAIL) !== 0) {
            abort(403, 'Seul le compte autorisé peut modifier la configuration centre.');
        }
    }

    /**
     * @return array<string, list<string>>
     */
    private function rules(): array
    {
        $string = ['nullable', 'string', 'max:255'];

        return [
            'centre_nom' => ['required', 'string', 'max:255'],
            'agrement_numero' => ['required', 'string', 'max:80'],
            'agrement_date' => ['required', 'string', 'max:50'],
            'marque_identification' => ['required', 'string', 'max:120'],
            'ville' => ['required', 'string', 'max:120'],
            'adresse' => $string,
            'telephone' => $string,
            'email' => ['nullable', 'email', 'max:255'],
            'ice' => $string,
            'rc' => $string,
            'patente' => $string,
            'if_fiscal' => $string,
            'cnss' => $string,
            'doc_ordre_service_reference' => ['required', 'string', 'max:80'],
            'doc_ordre_service_version' => ['required', 'string', 'max:80'],
            'doc_rapport_verification_reference' => ['required', 'string', 'max:80'],
            'doc_rapport_verification_version' => ['required', 'string', 'max:80'],
            'doc_rapport_rejet_reference' => ['required', 'string', 'max:80'],
            'doc_rapport_rejet_version' => ['required', 'string', 'max:80'],
            'doc_fiche_installation_reference' => ['required', 'string', 'max:80'],
            'doc_fiche_installation_version' => ['required', 'string', 'max:80'],
            'doc_fiche_intervention_vai_reference' => ['required', 'string', 'max:80'],
            'doc_fiche_intervention_vai_version' => ['required', 'string', 'max:80'],
            'doc_fiche_intervention_vp_reference' => ['required', 'string', 'max:80'],
            'doc_fiche_intervention_vp_version' => ['required', 'string', 'max:80'],
            'doc_certificat_installation_reference' => ['required', 'string', 'max:80'],
            'doc_certificat_installation_version' => ['required', 'string', 'max:80'],
            'doc_certificat_installation_titre' => ['required', 'string', 'max:255'],
            'doc_certificat_vp_reference' => ['required', 'string', 'max:80'],
            'doc_certificat_vp_version' => ['required', 'string', 'max:80'],
            'doc_certificat_vp_titre' => ['required', 'string', 'max:255'],
            'rapport_verification_semac_enabled' => ['nullable', 'boolean'],
            'rapport_verification_semac_text' => ['nullable', 'string', 'max:120'],
            'rapport_verification_semac_text_color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ];
    }

    /**
     * @return list<string>
     */
    private function nullableFields(): array
    {
        return ['adresse', 'telephone', 'email', 'ice', 'rc', 'patente', 'if_fiscal', 'cnss'];
    }
}
