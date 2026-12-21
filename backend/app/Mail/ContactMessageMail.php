<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ContactMessageMail extends Mailable
{
    use Queueable, SerializesModels;

    public const TYPE_LABELS = [
        'idee' => 'Idée',
        'proposition' => 'Proposition',
        'reclamation' => 'Réclamation',
    ];

    /**
     * @param  array{userNom:string,userEmail:string,userRole:string,type:string,sujet:string,message:string,telephone:string}  $data
     */
    public function __construct(
        public array $data,
    ) {}

    public function envelope(): Envelope
    {
        $type = self::TYPE_LABELS[$this->data['type']] ?? $this->data['type'];

        return new Envelope(
            subject: "[AMH Contact] {$type} — {$this->data['sujet']}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.contact-message',
            with: [
                'data' => $this->data,
                'typeLabel' => self::TYPE_LABELS[$this->data['type']] ?? $this->data['type'],
            ],
        );
    }
}
