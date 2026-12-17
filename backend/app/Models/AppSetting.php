<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class AppSetting extends Model
{
    public const KEY_REVERIFICATION_FICHE_TERRAIN = 'reverification_fiche_terrain_required';

    public const KEY_AUTO_ROUTING_ENABLED = 'auto_routing_enabled';

    public const KEY_NOTIFICATION_SOUNDS_ENABLED = 'notification_sounds_enabled';

    public const KEY_REMINDER_INTERVAL_MINUTES = 'reminder_interval_minutes';

    public const KEY_DEVICE_FILTERING_ENABLED = 'device_filtering_enabled';

    public const KEY_LATEST_APP_VERSION = 'latest_app_version';

    public const KEY_IP_WHITELISTING_ENABLED = 'ip_whitelisting_enabled';

    protected $fillable = [
        'key',
        'value',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'array',
        ];
    }

    private static array $runtimeCache = [];

    public static function clearRuntimeCache(): void
    {
        self::$runtimeCache = [];
    }

    public static function getValue(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, self::$runtimeCache)) {
            return self::$runtimeCache[$key];
        }

        $cached = Cache::remember("app_setting:{$key}", 300, function () use ($key, $default) {
            $row = static::query()->where('key', $key)->first();

            return $row?->value ?? $default;
        });

        return self::$runtimeCache[$key] = ($cached ?? $default);
    }

    public static function getBool(string $key, bool $default = true): bool
    {
        $value = self::getValue($key, $default);
        if (is_bool($value)) {
            return $value;
        }
        if ($value === 1 || $value === '1' || $value === 'true') {
            return true;
        }
        if ($value === 0 || $value === '0' || $value === 'false') {
            return false;
        }

        return $default;
    }

    public static function setValue(string $key, mixed $value): void
    {
        unset(self::$runtimeCache[$key]);

        static::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $value],
        );
        Cache::forget("app_setting:{$key}");
    }

    public static function reverificationFicheTerrainRequired(): bool
    {
        return self::getBool(self::KEY_REVERIFICATION_FICHE_TERRAIN, true);
    }

    public static function autoRoutingEnabled(): bool
    {
        return self::getBool(self::KEY_AUTO_ROUTING_ENABLED, false);
    }

    public static function notificationSoundsEnabled(): bool
    {
        return self::getBool(self::KEY_NOTIFICATION_SOUNDS_ENABLED, true);
    }

    public static function reminderIntervalMinutes(): int
    {
        return max(1, (int) self::getValue(self::KEY_REMINDER_INTERVAL_MINUTES, 5));
    }

    public static function ipWhitelistingEnabled(): bool
    {
        return self::getBool(self::KEY_IP_WHITELISTING_ENABLED, false);
    }

    public static function deviceFilteringEnabled(): bool
    {
        return self::getBool(self::KEY_DEVICE_FILTERING_ENABLED, false);
    }

    public static function latestAppVersion(): ?string
    {
        $value = self::getValue(self::KEY_LATEST_APP_VERSION, null);
        if ($value === null) {
            return null;
        }
        $str = trim((string) $value);
        return $str === '' ? null : $str;
    }
}
