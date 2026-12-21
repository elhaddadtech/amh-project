<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use App\Services\AuditLogService;
use App\Support\LicenseExpiryNotifier;
use App\Support\SuperAdminIdentity;
use App\Support\SystemAccessGate;
use Illuminate\Support\Facades\RateLimiter;

class AuthController extends Controller
{
    public function login(LoginRequest $request): JsonResponse
    {
        // La vraie adresse du super admin n'est pas stockée dans `users` :
        // on la traduit vers l'adresse technique avant l'authentification.
        // L'adresse technique est refusée (elle ne doit jamais servir à se connecter).
        $throttleKey = 'login:'.sha1(mb_strtolower(trim((string) $request->input('email'))).'|'.$request->ip());
        if (RateLimiter::tooManyAttempts($throttleKey, 3)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return response()->json([
                'message' => "Trop de tentatives de connexion. Reessayez dans {$seconds} secondes.",
            ], 429);
        }

        $loginEmail = SuperAdminIdentity::loginEmail((string) $request->input('email'));
        if ($loginEmail === null) {
            RateLimiter::hit($throttleKey, 60);

            return response()->json(['message' => 'Identifiants invalides.'], 422);
        }
        $request->merge(['email' => $loginEmail]);

        if (! Auth::attempt($request->only('email', 'password'))) {
            RateLimiter::hit($throttleKey, 60);

            return response()->json(['message' => 'Identifiants invalides.'], 422);
        }
        RateLimiter::clear($throttleKey);

        /** @var \App\Models\User $user */
        $user = Auth::user();
        if (! $user->active) {
            Auth::logout();

            return response()->json([
                'message' => 'Ce compte est désactivé. Contactez un administrateur pour le réactiver.',
            ], 403);
        }

        $isSuperAdmin = SuperAdminIdentity::is($user);

        if (! $isSuperAdmin && ! SystemAccessGate::isConfigured()) {
            Auth::logout();

            return response()->json([
                'message' => 'Système verrouillé',
            ], 503);
        }

        if (! $isSuperAdmin && ! SystemAccessGate::isIpAllowed($request)) {
            Auth::logout();

            return response()->json([
                'message' => 'Système verrouillé',
            ], 403);
        }

        // Licence : notification admin / ADV à chaque connexion s'il reste 7 jours ou moins.
        try {
            LicenseExpiryNotifier::notifyOnConnection();
        } catch (\Throwable) {
            // Ne bloque jamais la connexion.
        }

        // Single active session per account: new login invalidates all previous devices.
        $user->tokens()->delete();
        $token = $user->createToken('api-token')->plainTextToken;

        AuditLogService::log('login', $user, 'Connexion de '.$user->email, null, $user);

        return response()->json([
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'nom' => $user->nom,
                'email' => $user->email,
                'role' => $user->role,
                'role_label' => UserResource::roleLabelFr((string) $user->role),
            ],
        ]);
    }

    public function logout(): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        AuditLogService::log('logout', $user, 'Deconnexion de '.$user->email, null, $user);
        $user->currentAccessToken()?->delete();

        return response()->json(['message' => 'Déconnexion réussie.']);
    }

    public function user(): JsonResponse
    {
        /** @var \App\Models\User $u */
        $u = Auth::user();
        $data = $u->toArray();
        $data['role_label'] = UserResource::roleLabelFr((string) ($data['role'] ?? ''));

        return response()->json($data);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        $data = $request->validate([
            'nom' => ['sometimes', 'string', 'max:100'],
            'email' => ['sometimes', 'email', 'max:100', 'unique:users,email,'.$user->id],
            'telephone' => ['nullable', 'string', 'max:20'],
        ]);

        if (SuperAdminIdentity::is($user)
            && array_key_exists('email', $data)
            && strcasecmp((string) $data['email'], SuperAdminIdentity::localEmail()) !== 0
        ) {
            return response()->json([
                'message' => 'L’adresse email du super administrateur ne peut pas être modifiée.',
            ], 403);
        }

        if (array_key_exists('email', $data) && (string) $data['email'] !== (string) $user->email) {
            if (! $user->hasRole('admin')) {
                return response()->json([
                    'message' => 'Seuls les administrateurs peuvent modifier l’adresse email.',
                ], 403);
            }
        }

        $user->update($data);

        return response()->json($user->fresh());
    }

    public function updatePassword(Request $request): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if (! Hash::check($request->input('current_password'), $user->password)) {
            return response()->json(['message' => 'Mot de passe actuel incorrect.'], 422);
        }

        $user->update(['password' => $request->input('password')]);

        return response()->json(['message' => 'Mot de passe mis à jour.']);
    }

    public function updateSignature(Request $request): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        $request->validate([
            'signature_data' => ['nullable', 'string'],
            'signature_image' => ['nullable', 'image', 'max:8192'],
            'signature_active' => ['sometimes', 'boolean'],
        ]);

        if ($request->hasFile('signature_image')) {
            if ($user->signature_image_path) {
                Storage::disk('public')->delete($user->signature_image_path);
            }
            $user->signature_image_path = $request->file('signature_image')->store('signatures/users/'.$user->id, 'public');
            $user->signature_data = null;
            $user->date_creation_signature = now();
        }

        if (! $request->hasFile('signature_image') && $request->filled('signature_data')) {
            $path = $this->storeInlineSignatureData((string) $request->input('signature_data'), 'signatures/users/'.$user->id);
            if ($path === null) {
                return response()->json(['message' => 'Format de signature invalide.'], 422);
            }
            if ($user->signature_image_path && $user->signature_image_path !== $path) {
                Storage::disk('public')->delete($user->signature_image_path);
            }
            $user->signature_image_path = $path;
            $user->signature_data = null;
            $user->date_creation_signature = now();
        }

        if ($request->has('signature_active')) {
            $user->signature_active = $request->boolean('signature_active');
        }

        $user->save();

        return response()->json($user->fresh());
    }

    public function clearSignature(Request $request): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        if ($user->signature_image_path) {
            Storage::disk('public')->delete($user->signature_image_path);
            $user->signature_image_path = null;
        }

        $user->signature_data = null;
        $user->signature_active = false;
        $user->date_creation_signature = null;
        $user->save();

        return response()->json(['message' => 'Signature supprimée.']);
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
