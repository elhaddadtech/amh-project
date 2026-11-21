<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IpWhitelistEntry extends Model
{
    protected $table = 'ip_whitelist_entries';

    protected $hidden = ['integrity_hash'];

    protected $fillable = [
        'ip_address',
        'label',
        'is_active',
        'integrity_hash',
        'created_by',
        'updated_by',
    ];

    /** Génère le hash d'intégrité pour une entrée */
    public static function generateHash(string $ipAddress): string
    {
        $secret = config('app.key');
        return hash('sha256', $ipAddress . $secret);
    }


    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
