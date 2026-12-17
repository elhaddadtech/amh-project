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

    /**
     * Garde les 2 photos les plus récentes par type (client-scoped) ; les anciennes restent en base pour l'historique.
     * Tri de sortie : type puis id croissant (recto / verso dans l'ordre d'envoi).
     *
     * @param  iterable<int, PhotoDocument>  $docs
     * @return \Illuminate\Support\Collection<int, PhotoDocument>
     */
    public static function latestClientScopedPair(iterable $docs)
    {
        $byType = [];
        foreach ($docs as $doc) {
            $type = (string) $doc->type_document;
            if (! self::isClientScopedType($type)) {
                continue;
            }
            $byType[$type][] = $doc;
        }
        $out = [];
        foreach ($byType as $list) {
            usort($list, static function (self $a, self $b): int {
                $ta = $a->date_scan?->getTimestamp() ?? 0;
                $tb = $b->date_scan?->getTimestamp() ?? 0;
                if ($ta !== $tb) {
                    return $tb <=> $ta;
                }

                return ((int) $b->id) <=> ((int) $a->id);
            });
            $latest = array_slice($list, 0, 2);
            usort($latest, static fn (self $a, self $b): int => ((int) $a->id) <=> ((int) $b->id));
            foreach ($latest as $doc) {
                $out[] = $doc;
            }
        }
        usort($out, static function (self $a, self $b): int {
            $cmp = strcmp((string) $a->type_document, (string) $b->type_document);

            return $cmp !== 0 ? $cmp : ((int) $a->id <=> (int) $b->id);
        });

        return collect($out);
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
