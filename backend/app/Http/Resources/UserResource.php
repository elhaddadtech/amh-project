<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /** Libellé métier (clé API `role` inchangée : rts, sous_rts, …). */
    public static function roleLabelFr(?string $role): string
    {
        if ($role === null || $role === '') {
            return '';
        }

        return match (strtolower(trim($role))) {
            'super_admin' => 'Super administrateur',
            'admin' => 'Administrateur',
            'dv' => 'ADV',
            'adv' => 'ADV',
            'verificateur' => 'Vérificateur',
            'installateur' => 'Installateur',
            'rts' => 'RTC',
            'sous_rts' => 'S-RTC',
            'rc' => 'RC',
            'dr' => 'DR',
            'rq' => 'RQ',
            'signature_client' => 'Signature client',
            default => $role,
        };
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $routeName = optional($request->route())->getName();
        $viewer = $request->user();

        $withSignature = $routeName !== null && in_array($routeName, [
            'utilisateurs.show',
            'utilisateurs.store',
            'utilisateurs.update',
        ], true);

        /* Admin / ADV : voir les signatures sur les fiches demande, rapports, affectations (pas la liste paginée utilisateurs). */
        if (! $withSignature && $viewer && $viewer->hasRole(['admin', 'dv']) && $routeName !== 'utilisateurs.index') {
            $withSignature = true;
        }

        return [
            'id' => $this->id,
            'nom' => $this->nom,
            'email' => $this->email,
            'role' => $this->role,
            'role_label' => self::roleLabelFr((string) $this->role),
            'telephone' => $this->telephone,
            'active' => $this->active,
            'created_by' => $this->created_by,
            'signature_data' => $this->when($withSignature, $this->signature_data),
            'signature_image_path' => $this->signature_image_path,
            'signature_active' => $this->when($withSignature, $this->signature_active),
        ];
    }
}
