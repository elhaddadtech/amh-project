<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Support\SuperAdminIdentity;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', User::class);

        $query = User::query()
            ->where('role', '!=', 'super_admin')
            ->orderBy('nom');

        $active = $request->query('active', 'all');
        if ($active === '1' || $active === 'true' || $active === true) {
            $query->where('active', true);
        } elseif ($active === '0' || $active === 'false' || $active === false) {
            $query->where('active', false);
        }

        if ($role = $request->query('role')) {
            $query->where('role', $role);
        }

        if ($search = $request->query('q')) {
            $query->where(function ($q) use ($search) {
                $q->where('nom', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%');
            });
        }

        $perPage = min((int) $request->query('per_page', 20), 100);

        return UserResource::collection($query->paginate($perPage));
    }

    public function store(Request $request): UserResource
    {
        $this->authorize('create', User::class);

        $data = $request->validate([
            'nom' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:100', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', Rule::in([
                'admin', 'dv', 'verificateur', 'installateur', 'rts', 'sous_rts', 'rc', 'dr', 'rq', 'signature_client',
            ])],
            'telephone' => ['nullable', 'string', 'max:20'],
            'active' => ['sometimes', 'boolean'],
            'signature_data' => ['nullable', 'string', 'max:500000'],
            'signature_image' => ['nullable', 'image', 'max:8192'],
            'signature_active' => ['sometimes', 'boolean'],
        ]);

        $this->assertSignatureClientUniqueness($data['role'], $request);

        $user = User::query()->create([
            'nom' => $data['nom'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => $data['role'],
            'telephone' => $data['telephone'] ?? null,
            'active' => $data['active'] ?? true,
            'created_by' => $request->user()->id,
            'signature_data' => null,
            'signature_active' => $data['signature_active'] ?? false,
            'date_creation_signature' => null,
        ]);

        $signaturePath = null;
        if ($request->hasFile('signature_image')) {
            $signaturePath = $request->file('signature_image')->store('signatures/users/'.$user->id, 'public');
        } elseif (! empty($data['signature_data'])) {
            $signaturePath = $this->storeInlineSignatureData((string) $data['signature_data'], 'signatures/users/'.$user->id);
            if ($signaturePath === null) {
                $user->delete();
                throw ValidationException::withMessages([
                    'signature_data' => ['Format de signature invalide.'],
                ]);
            }
        }

        if ($signaturePath !== null) {
            $user->signature_image_path = $signaturePath;
            $user->signature_data = null;
            $user->date_creation_signature = now();
            $user->signature_active = $data['signature_active'] ?? true;
            $user->save();
        }

        return new UserResource($user);
    }

    public function show(Request $request, User $utilisateur): UserResource
    {
        $this->authorize('view', $utilisateur);

        return new UserResource($utilisateur);
    }

    public function update(Request $request, User $utilisateur): UserResource
    {
        $this->authorize('update', $utilisateur);

        $data = $request->validate([
            'nom' => ['sometimes', 'string', 'max:100'],
            'email' => ['sometimes', 'email', 'max:100', 'unique:users,email,'.$utilisateur->id],
            'role' => ['sometimes', Rule::in([
                'admin', 'dv', 'verificateur', 'installateur', 'rts', 'sous_rts', 'rc', 'dr', 'rq', 'signature_client',
            ])],
            'telephone' => ['nullable', 'string', 'max:20'],
            'active' => ['sometimes', 'boolean'],
            'signature_data' => ['nullable', 'string', 'max:500000'],
            'signature_image' => ['nullable', 'image', 'max:8192'],
            'signature_active' => ['sometimes', 'boolean'],
        ]);

        if (array_key_exists('role', $data)) {
            $this->assertSignatureClientUniqueness($data['role'], $request, $utilisateur);
        }

        if (SuperAdminIdentity::is($utilisateur)
            && array_key_exists('email', $data)
            && strcasecmp((string) $data['email'], SuperAdminIdentity::localEmail()) !== 0
        ) {
            abort(403, 'L’adresse email du super administrateur ne peut pas être modifiée.');
        }

        $payload = collect($data)->except(['signature_data', 'signature_image', 'signature_active'])->all();

        if ($request->hasFile('signature_image')) {
            $path = $request->file('signature_image')->store('signatures/users/'.$utilisateur->id, 'public');
            if ($utilisateur->signature_image_path && $utilisateur->signature_image_path !== $path) {
                Storage::disk('public')->delete($utilisateur->signature_image_path);
            }
            $payload['signature_image_path'] = $path;
            $payload['signature_data'] = null;
            $payload['date_creation_signature'] = now();
        } elseif (array_key_exists('signature_data', $data)) {
            if (filled($data['signature_data'])) {
                $path = $this->storeInlineSignatureData((string) $data['signature_data'], 'signatures/users/'.$utilisateur->id);
                if ($path === null) {
                    throw ValidationException::withMessages([
                        'signature_data' => ['Format de signature invalide.'],
                    ]);
                }
                if ($utilisateur->signature_image_path && $utilisateur->signature_image_path !== $path) {
                    Storage::disk('public')->delete($utilisateur->signature_image_path);
                }
                $payload['signature_image_path'] = $path;
                $payload['signature_data'] = null;
                $payload['date_creation_signature'] = now();
            } else {
                if ($utilisateur->signature_image_path) {
                    Storage::disk('public')->delete($utilisateur->signature_image_path);
                }
                $payload['signature_image_path'] = null;
                $payload['signature_data'] = null;
                $payload['date_creation_signature'] = null;
            }
        }
        if (array_key_exists('signature_active', $data)) {
            $payload['signature_active'] = $data['signature_active'];
        }

        $utilisateur->update($payload);

        return new UserResource($utilisateur->fresh());
    }

    public function destroy(Request $request, User $utilisateur): JsonResponse
    {
        $this->authorize('delete', $utilisateur);

        $utilisateur->delete();

        return response()->json(['message' => 'Utilisateur supprimé.']);
    }

    public function resetPassword(Request $request, User $utilisateur): JsonResponse
    {
        $this->authorize('resetPassword', $utilisateur);

        $data = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $utilisateur->update(['password' => $data['password']]);

        return response()->json(['message' => 'Mot de passe réinitialisé.']);
    }

    private function assertSignatureClientUniqueness(string $role, Request $request, ?User $exclude = null): void
    {
        if ($role !== 'signature_client') {
            return;
        }

        $query = User::query()->where('role', 'signature_client');
        if ($exclude !== null) {
            $query->whereKeyNot($exclude->getKey());
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'role' => ['Un seul compte « signature client » est autorisé. Un compte existe déjà.'],
            ]);
        }
    }

    private function storeInlineSignatureData(string $raw, string $targetDir): ?string
    {
        $decoded = $this->decodeInlineSignatureImage($raw);
        if (! is_array($decoded)) {
            return null;
        }
        $mime = $decoded['mime'];
        $bin = $decoded['bin'];

        $ext = match ($mime) {
            'image/png' => 'png',
            'image/jpeg', 'image/jpg' => 'jpg',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
            'image/svg+xml' => 'svg',
            default => null,
        };
        if ($ext === null) {
            return null;
        }

        $safeDir = trim(str_replace('\\', '/', $targetDir), '/');
        if ($safeDir === '' || str_contains($safeDir, '..')) {
            return null;
        }
        $path = $safeDir.'/'.sha1($bin).'.'.$ext;
        Storage::disk('public')->put($path, $bin);

        return $path;
    }

    /**
     * @return array{mime:string,bin:string}|null
     */
    private function decodeInlineSignatureImage(mixed $raw, int $depth = 0): ?array
    {
        if ($raw === null) {
            return null;
        }
        $s = trim((string) $raw);
        if ($s === '') {
            return null;
        }

        if ($depth < 2 && (str_starts_with($s, '{') || str_starts_with($s, '['))) {
            $decoded = json_decode($s, true);
            if (is_array($decoded)) {
                foreach (['signature_data', 'image', 'data', 'dataUrl', 'url', 'src'] as $k) {
                    if (! empty($decoded[$k])) {
                        $nested = $this->decodeInlineSignatureImage($decoded[$k], $depth + 1);
                        if ($nested !== null) {
                            return $nested;
                        }
                    }
                }
            }
        }

        if (stripos($s, '<svg') !== false && stripos($s, '</svg>') !== false) {
            return ['mime' => 'image/svg+xml', 'bin' => $s];
        }

        if (preg_match('/^data:(image\/[a-z0-9.+-]+);base64,(.+)$/i', $s, $m)) {
            $declaredMime = strtolower((string) ($m[1] ?? ''));
            $b64 = $this->normalizeBase64Chunk((string) ($m[2] ?? ''));
            if ($b64 === null) {
                return null;
            }
            $bin = @base64_decode($b64, true);
            if ($bin === false || $bin === '') {
                return null;
            }
            $mime = $this->detectMimeFromBinary($bin);
            if ($mime === null) {
                return null;
            }

            return ['mime' => $mime ?: $declaredMime, 'bin' => $bin];
        }

        $b64 = $this->normalizeBase64Chunk($s);
        if ($b64 === null) {
            return null;
        }
        $bin = @base64_decode($b64, true);
        if ($bin === false || $bin === '' || strlen($bin) < 8) {
            return null;
        }

        $mime = $this->detectMimeFromBinary($bin);

        if ($mime === null) {
            return null;
        }

        return ['mime' => $mime, 'bin' => $bin];
    }

    private function normalizeBase64Chunk(string $raw): ?string
    {
        $b64 = preg_replace('/\s+/', '', $raw) ?? '';
        if ($b64 === '') {
            return null;
        }
        $b64 = strtr($b64, '-_', '+/');
        $pad = strlen($b64) % 4;
        if ($pad > 0) {
            $b64 .= str_repeat('=', 4 - $pad);
        }

        return $b64;
    }

    private function detectMimeFromBinary(string $bin): ?string
    {
        if (str_starts_with($bin, "\x89PNG\r\n\x1a\n")) {
            return 'image/png';
        }
        if (str_starts_with($bin, "\xFF\xD8\xFF")) {
            return 'image/jpeg';
        }
        if (str_starts_with($bin, 'GIF87a') || str_starts_with($bin, 'GIF89a')) {
            return 'image/gif';
        }
        if (str_starts_with($bin, 'RIFF') && str_contains($bin, 'WEBP')) {
            return 'image/webp';
        }
        if (stripos($bin, '<svg') !== false && stripos($bin, '</svg>') !== false) {
            return 'image/svg+xml';
        }

        return null;
    }
}
