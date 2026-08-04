<?php

namespace App\Models;

use App\Support\LicenseSerial;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Facades\Crypt;

class LicenseKey extends Model
{
    protected $table = 'license_keys';

    protected $fillable = [
        'mac_address',
        'serial',
        'is_activated',
        'activated_at',
        'deactivated_at',
        'notes',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'is_activated' => 'boolean',
        'activated_at' => 'datetime',
        'deactivated_at' => 'datetime',
    ];

    protected function macAddress(): Attribute
    {
        return Attribute::make(
            get: function ($value) {
                $raw = trim((string) ($value ?? ''));
                if ($raw === '') {
                    return '';
                }
                try {
                    return Crypt::decryptString($raw);
                } catch (\Throwable) {
                    return $raw;
                }
            },
            set: fn ($value) => Crypt::encryptString(strtoupper(trim((string) ($value ?? '')))),
        );
    }

    protected function serial(): Attribute
    {
        return Attribute::make(
            get: function ($value) {
                $raw = trim((string) ($value ?? ''));
                if ($raw === '') {
                    return '';
                }
                try {
                    return Crypt::decryptString($raw);
                } catch (\Throwable) {
                    return $raw;
                }
            },
            set: fn ($value) => Crypt::encryptString(strtoupper(trim((string) ($value ?? '')))),
        );
    }

    public function hasValidSerial(): bool
    {
        $mac = $this->mac_address;
        $serial = $this->serial;

        return $mac !== '' && $serial !== '' && LicenseSerial::verify($serial, $mac);
    }

    /**
     * @return array<string, mixed>
     */
    public function toApiPayload(): array
    {
        return [
            'id' => $this->id,
            'mac_address' => $this->mac_address,
            'serial' => $this->serial,
            'serial_valid' => $this->hasValidSerial(),
            'is_activated' => (bool) $this->is_activated,
            'activated_at' => $this->activated_at?->toIso8601String(),
            'deactivated_at' => $this->deactivated_at?->toIso8601String(),
            'notes' => $this->notes,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
