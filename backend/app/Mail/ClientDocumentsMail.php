<?php

namespace App\Mail;

use App\Models\Demande;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ClientDocumentsMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array<string, string>  $links
     * @param  array<string, string>  $labels
     */
    public function __construct(
        public Demande $demande,
        public array $links,
        public array $labels = [],
        public string $bodyText = '',
    ) {
    }

    public function envelope(): Envelope
    {
        $numero = $this->demande->numero_ordre_service ?: $this->demande->numero_demande ?: $this->demande->id;

        return new Envelope(
            subject: 'Vos documents — demande n°'.$numero,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.client-documents',
        );
    }
}
