<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PhotoDocument extends Model
{
    /** @use HasFactory<\Database\Factories\PhotoDocumentFactory> */
    use HasFactory;

    /** Types stockés au niveau client (partagés entre toutes les demandes du client). */
    public const CLIENT_SCOPED_TYPES = [
        'carte_grise_vehicule',
        'carnet_metrologique',
    ];

    /** @var string Table réelle en base (schéma AMH) */
    protected $table = 'photos_documents';

    public $timestamps = false;

    protected $fillable = [
        'client_id',
        'demande_id',
        'type_document',
        'chemin_fichier',
        'description',
        'date_scan',
        'scan_par',
    ];

    public static function isClientScopedType(string $type): bool
    {
        return in_array($type, self::CLIENT_SCOPED_TYPES, true);
    }

    protected function casts(): array
    {
        return [
            'date_scan' => 'datetime',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function demande(): BelongsTo
    {
        return $this->belongsTo(Demande::class);
    }

    public function scanPar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'scan_par');
    }
}
