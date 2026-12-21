<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class CentreAsset extends Model
{
    public const KEY_APP_LOGO = 'app_logo';
    public const KEY_CERTIFICATE_INSTALLATION_LOGO = 'certificate_installation_logo';
    public const KEY_CERTIFICATE_VP_LOGO = 'certificate_vp_logo';
    public const KEY_SEMAC_LOGO = 'semac_logo';
    public const KEY_LOGIN_BACKGROUND = 'login_background';

    protected $fillable = [
        'asset_key',
        'title',
        'description',
        'display_context',
        'file_path',
        'original_filename',
        'mime_type',
        'size_bytes',
        'uploaded_by',
    ];

    /**
     * @return array<string, array<string, string>>
     */
    public static function definitions(): array
    {
        return [
            self::KEY_APP_LOGO => [
                'title' => 'Logo application et documents',
                'description' => 'Logo principal utilise dans login, menu, ordre de service, fiches et rapports.',
                'display_context' => 'Page login, barre de navigation, ordre de service, rapport de verification, rapport demande rejetee, fiches installation/VP/VAI.',
                'fallback_backend' => 'images/amh-logo.png',
                'fallback_frontend' => '/logo.png',
            ],
            self::KEY_CERTIFICATE_INSTALLATION_LOGO => [
                'title' => 'Logo certificat installation',
                'description' => "Logo grand format affiche dans le certificat d'installation.",
                'display_context' => "Certificat d'installation du chronotachygraphe, aperçu, PDF et impression.",
                'fallback_backend' => 'images/amh-logo-installation.png',
                'fallback_frontend' => '/amh-logo-installation.png',
            ],
            self::KEY_CERTIFICATE_VP_LOGO => [
                'title' => 'Logo certificat VP',
                'description' => 'Logo avec sous-titre verification periodique des chronotachygraphe.',
                'display_context' => 'Certificat de verification periodique, aperçu, PDF et impression.',
                'fallback_backend' => 'images/en-ver-10-logo.png',
                'fallback_frontend' => '/en-ver-10-logo.png',
            ],
            self::KEY_SEMAC_LOGO => [
                'title' => 'Logo SEMAC (rapport de vérification)',
                'description' => 'Logo affiché dans l’en-tête du rapport de vérification si l’affichage SEMAC est activé.',
                'display_context' => 'Rapport de vérification, aperçu, PDF et impression.',
                'fallback_backend' => 'images/semac-logo.png',
                'fallback_frontend' => '/semac-logo.png',
            ],
            self::KEY_LOGIN_BACKGROUND => [
                'title' => 'Image de fond page connexion',
                'description' => 'Image affichée en arrière-plan de la page de connexion sur tablette et mobile.',
                'display_context' => 'Page /connexion (tablette et mobile).',
                'fallback_backend' => null,
                'fallback_frontend' => null,
            ],
        ];
    }

    /** @var array<string, self> */
    private static array $instancesByKey = [];

    protected static function booted(): void
    {
        static::saved(static fn() => self::clearStaticCache());
        static::deleted(static fn() => self::clearStaticCache());
    }

    public static function clearStaticCache(): void
    {
        self::$instancesByKey = [];
    }

    public static function currentForKey(string $key): self
    {
        if (isset(self::$instancesByKey[$key])) {
            return self::$instancesByKey[$key];
        }

        $definition = self::definitions()[$key] ?? null;
        if ($definition === null) {
            abort(404, 'Asset centre introuvable.');
        }

        return self::$instancesByKey[$key] = self::query()->firstOrCreate(
            ['asset_key' => $key],
            [
                'title' => $definition['title'],
                'description' => $definition['description'],
                'display_context' => $definition['display_context'],
            ],
        );
    }

    /**
     * @return list<self>
     */
    public static function allConfigured(): array
    {
        $rows = [];
        foreach (array_keys(self::definitions()) as $key) {
            $rows[] = self::currentForKey($key);
        }

        return $rows;
    }

    public function resolvedLocalPath(): ?string
    {
        if (filled($this->file_path) && Storage::disk('public')->exists($this->file_path)) {
            return Storage::disk('public')->path($this->file_path);
        }

        $fallback = self::definitions()[$this->asset_key]['fallback_backend'] ?? null;
        if (is_string($fallback) && $fallback !== '') {
            $path = public_path($fallback);
            if (is_readable($path)) {
                return $path;
            }
        }

        return null;
    }

    public function publicUrl(): string
    {
        $base = url('/api/centre-assets/'.rawurlencode($this->asset_key).'/file');
        $version = $this->updated_at?->getTimestamp() ?? time();

        return $base.'?v='.$version;
    }

    /**
     * @return array<string, mixed>
     */
    public function toApiPayload(): array
    {
        $definition = self::definitions()[$this->asset_key] ?? [];

        return [
            'asset_key' => $this->asset_key,
            'title' => $this->title ?: ($definition['title'] ?? $this->asset_key),
            'description' => $this->description ?: ($definition['description'] ?? null),
            'display_context' => $this->display_context ?: ($definition['display_context'] ?? null),
            'url' => $this->publicUrl(),
            'has_custom_file' => filled($this->file_path) && Storage::disk('public')->exists($this->file_path),
            'original_filename' => $this->original_filename,
            'mime_type' => $this->mime_type,
            'size_bytes' => $this->size_bytes,
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
