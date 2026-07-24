<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IpWhitelistEntry extends Model
{
    protected $table = 'ip_whitelist_entries';

    protected $fillable = [
        'ip_address',
        'label',
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
