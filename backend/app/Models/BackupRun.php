<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BackupRun extends Model
{
    /**
     * Nombre de sauvegardes réussies conservées par mois-année courant
     * (rotation mensuelle : la suivante écrase la plus vieille du même mois).
     */
    public const RETENTION_PAR_MOIS = 2;

    protected $fillable = [
        'backup_setting_id',
        'requested_by',
        'trigger',
        'status',
        'target_disks',
        'filename',
        'size_bytes',
        'started_at',
        'finished_at',
        'duration_seconds',
        'message',
        'output',
        'metadata',
    ];

    protected $casts = [
        'target_disks' => 'array',
        'metadata' => 'array',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
        'duration_seconds' => 'integer',
        'size_bytes' => 'integer',
    ];

    public function setting(): BelongsTo
    {
        return $this->belongsTo(BackupSetting::class, 'backup_setting_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /**
     * Rotation mensuelle des sauvegardes.
     *
     * Conserve les $keep sauvegardes réussies les plus récentes du MOIS-ANNÉE
     * courant (bucket = started_at, ex. « 2026-10 ») et supprime les autres
     * lignes et fichiers ZIP du même mois : c'est l'écrasement intra-mois.
     *
     * Les mois antérieurs ne sont JAMAIS touchés : une fois le mois clôturé,
     * ses 2 dernières archives restent (ex. les sauvegardes de 10-2026 ne sont
     * pas écrasées par la rotation de 11-2026) et sont gardées pour toujours.
     */
    public static function pruneToLatestSuccessful(int $keep = self::RETENTION_PAR_MOIS): void
    {
        // Bornes du mois courant, calculées avec Carbon : portable MySQL/SQLite
        // et exploitable par un index sur started_at.
        $debutMois = now()->startOfMonth();
        $finMois = (clone $debutMois)->addMonth();

        $latestSuccessIds = static::query()
            ->where('status', 'success')
            ->where('started_at', '>=', $debutMois)
            ->where('started_at', '<', $finMois)
            ->latest('started_at')
            ->latest('id')
            ->limit($keep)
            ->pluck('id')
            ->all();

        $toDelete = static::query()
            ->where('status', '!=', 'running')
            ->where('started_at', '>=', $debutMois)
            ->where('started_at', '<', $finMois)
            ->when($latestSuccessIds !== [], fn ($q) => $q->whereNotIn('id', $latestSuccessIds))
            ->get();

        foreach ($toDelete as $run) {
            $run->deleteStoredFile();
            $run->delete();
        }
    }

    public function deleteStoredFile(): void
    {
        $filename = $this->filename;
        if ($filename === null || $filename === '') {
            return;
        }

        if (is_array($this->metadata) && isset($this->metadata['local_path']) && is_file((string) $this->metadata['local_path'])) {
            @unlink((string) $this->metadata['local_path']);

            return;
        }

        foreach ([config('backup.destination_path'), storage_path('app/backups'), storage_path('app/backup-temp/configured-backups')] as $dir) {
            $dir = (string) $dir;
            if ($dir === '') {
                continue;
            }
            $full = rtrim($dir, '\\/').DIRECTORY_SEPARATOR.$filename;
            if (is_file($full)) {
                @unlink($full);

                return;
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function toApiPayload(): array
    {
        return [
            'id' => $this->id,
            'trigger' => $this->trigger,
            'status' => $this->status,
            'target_disks' => $this->target_disks ?? [],
            'filename' => $this->filename,
            'size_bytes' => $this->size_bytes,
            'started_at' => $this->started_at?->toIso8601String(),
            'finished_at' => $this->finished_at?->toIso8601String(),
            'duration_seconds' => $this->duration_seconds,
            'message' => $this->message,
            'output' => $this->output,
            'metadata' => $this->metadata ?? [],
            'requested_by' => $this->requester?->only(['id', 'nom', 'email', 'role']),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
