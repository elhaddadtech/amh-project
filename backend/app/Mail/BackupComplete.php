<?php

namespace App\Mail;

use App\Models\BackupRun;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BackupComplete extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public BackupRun $run,
    ) {}

    public function envelope(): Envelope
    {
        $status = $this->run->status === 'success' ? 'Reussi' : 'Echec';

        return new Envelope(
            subject: "Backup {$this->run->trigger} - {$status} - ".config('app.name'),
        );
    }

    public function content(): Content
    {
        $run = $this->run;

        return new Content(
            htmlString: view('emails.backup-complete', [
                'run' => $run,
                'status' => $run->status === 'success' ? '✅ Reussi' : '❌ Echec',
                'trigger' => $run->trigger === 'auto' ? 'Automatique' : 'Manuel',
                'filename' => $run->filename ?? 'N/A',
                'size' => $run->size_bytes ? number_format($run->size_bytes / 1024 / 1024, 2).' Mo' : 'N/A',
                'duration' => $run->duration_seconds ? gmdate('H:i:s', $run->duration_seconds) : 'N/A',
                'message' => $run->message ?? '',
                'targetDisks' => implode(', ', $run->target_disks ?? []),
                'startedAt' => $run->started_at?->format('d/m/Y H:i:s') ?? 'N/A',
                'metadata' => $run->metadata,
            ])->render(),
        );
    }
}
