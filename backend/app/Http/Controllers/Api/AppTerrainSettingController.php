<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AppTerrainSettingController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        return response()->json([
            'reverification_fiche_terrain' => AppSetting::reverificationFicheTerrainRequired(),
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user?->hasRole('admin') && ! $user?->hasRole('super_admin')) {
            abort(403, 'Seul un administrateur peut modifier ce paramètre.');
        }

        $data = $request->validate([
            'reverification_fiche_terrain' => ['required', 'boolean'],
        ]);

        AppSetting::setValue(
            AppSetting::KEY_REVERIFICATION_FICHE_TERRAIN,
            (bool) $data['reverification_fiche_terrain'],
        );

        return $this->show($request);
    }
}
