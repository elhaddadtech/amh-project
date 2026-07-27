<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BackupRun extends Model
{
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
