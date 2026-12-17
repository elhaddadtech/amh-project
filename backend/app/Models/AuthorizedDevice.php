<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuthorizedDevice extends Model
{
    protected $fillable = [
        'device_uuid',
        'device_name',
        'platform',
        'app_version',
        'ip_address',
        'status',
        'authorized_at',
        'authorized_by',
    ];

    protected function casts(): array
    {
        return [
            'authorized_at' => 'datetime',
            'last_seen_at' => 'datetime',
        ];
    }

    public function authorizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'authorized_by');
    }

    public function isAuthorized(): bool
    {
        return $this->status === 'authorized';
    }

    /** Libellé lisible de la plateforme (APK / Windows / Web). */
    public function platformLabel(): string
    {
        return match ($this->platform) {
            'android' => 'Android (APK)',
            'windows' => 'Windows (.exe)',
            'web' => 'Navigateur web',
            default => $this->platform ?: 'Inconnue',
        };
    }
}
