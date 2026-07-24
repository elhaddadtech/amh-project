<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Facades\Crypt;

class LicenseKey extends Model
{
    protected $table = 'license_keys';

    protected $fillable = [
        'mac_address',
        'notes',
        'created_by',
        'updated_by',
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
}
