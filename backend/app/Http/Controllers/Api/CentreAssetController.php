<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CentreAsset;
use App\Services\InterventionReportCacheService;
use App\Support\SuperAdminIdentity;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CentreAssetController extends Controller
{

    public function file(string $assetKey): BinaryFileResponse
    {
        $asset = CentreAsset::currentForKey($assetKey);
        $path = $asset->resolvedLocalPath();
        abort_unless($path !== null && is_readable($path), 404, 'Fichier introuvable.');

        return response()->file($path, [
            'Content-Type' => $asset->mime_type ?: mime_content_type($path) ?: 'application/octet-stream',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $this->authorizeOwner($request);

        return response()->json([
            'data' => array_map(
                fn (CentreAsset $asset) => $asset->toApiPayload(),
                CentreAsset::allConfigured(),
            ),
        ]);
    }

    public function update(Request $request, string $assetKey, InterventionReportCacheService $cacheService): JsonResponse
    {
        $this->authorizeOwner($request);

        $asset = CentreAsset::currentForKey($assetKey);
        $maxFileKb = $assetKey === CentreAsset::KEY_LOGIN_BACKGROUND ? 10240 : 5120;
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'display_context' => ['nullable', 'string', 'max:2000'],
            'file' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,svg', 'max:'.$maxFileKb],
        ]);

        $asset->title = trim((string) $data['title']);
        $asset->description = isset($data['description']) ? trim((string) $data['description']) : null;
        $asset->display_context = isset($data['display_context']) ? trim((string) $data['display_context']) : null;

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            if (filled($asset->file_path)) {
                Storage::disk('public')->delete($asset->file_path);
            }

            $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'png');
            $path = $file->storeAs('centre-assets', $asset->asset_key.'.'.$extension, 'public');
            $asset->file_path = $path;
            $asset->original_filename = $file->getClientOriginalName();
            $asset->mime_type = $file->getMimeType();
            $asset->size_bytes = $file->getSize();
            $asset->uploaded_by = $request->user()?->id;
        }

        $asset->save();
        $cacheService->clearAllCached();

        return response()->json([
            'message' => 'Logo/photo enregistré.',
            'data' => $asset->fresh()->toApiPayload(),
        ]);
    }

    public function download(Request $request, string $assetKey): BinaryFileResponse
    {
        $this->authorizeOwner($request);

        $asset = CentreAsset::currentForKey($assetKey);
        $path = $asset->resolvedLocalPath();
        abort_unless($path !== null && is_readable($path), 404, 'Fichier introuvable.');

        $filename = $asset->original_filename;
        if (! filled($filename)) {
            $ext = pathinfo($path, PATHINFO_EXTENSION) ?: 'png';
            $filename = $asset->asset_key.'.'.$ext;
        }

        return response()->download($path, $filename);
    }

    private function authorizeOwner(Request $request): void
    {
        if (! SuperAdminIdentity::is($request->user())) {
            abort(403, 'Seul le compte autorisé peut modifier les logos/photos du centre.');
        }
    }
}
