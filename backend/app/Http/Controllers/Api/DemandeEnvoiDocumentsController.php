<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\ClientDocumentsMail;
use App\Models\Demande;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;

/**
 * Envoi des documents de la demande au client : e-mail (liens signes
 * temporaires) ou WhatsApp (lien wa.me pret a envoyer).
 */
class DemandeEnvoiDocumentsController extends Controller
{
    private const TYPES = ['ods', 'rapport_verification', 'certificat'];

    public function send(Request $request, Demande $demande): JsonResponse
    {
        $user = $request->user();
        if (! $user || ! $user->hasRole(['admin', 'dv', 'rts', 'sous_rts'])) {
            abort(403);
        }

        $data = $request->validate([
            'channel' => ['required', Rule::in(['email', 'whatsapp'])],
            'documents' => ['required', 'array', 'min:1'],
            'documents.*' => [Rule::in(self::TYPES)],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);

        $demande->loadMissing(['client', 'vehicule']);
        $documents = array_values(array_unique($data['documents']));

        $links = [];
        foreach ($documents as $type) {
            $links[$type] = URL::temporarySignedRoute('public.documents.show', now()->addDays(7), [
                'demande' => $demande->id,
                'type' => $type,
            ]);
        }

        $labels = [
            'ods' => 'Ordre de service',
            'rapport_verification' => 'Rapport de verification',
            'certificat' => 'Certificat',
        ];
        $lines = [];
        foreach ($links as $type => $url) {
            $lines[] = ($labels[$type] ?? $type).' : '.$url;
        }
        $clientNom = $demande->client?->nom ?: 'client';
        $text = "Bonjour {$clientNom}, voici vos documents pour la demande n°".($demande->numero_ordre_service ?: $demande->numero_demande ?: $demande->id)." :\n".implode("\n", $lines);

        if ($data['channel'] === 'email') {
            $email = trim((string) ($data['email'] ?? $demande->client?->email ?? ''));
            if ($email === '') {
                return response()->json(['message' => 'Aucune adresse e-mail renseignee pour ce client.'], 422);
            }
            Mail::to($email)->send(new ClientDocumentsMail($demande, $links, $labels, $text));

            return response()->json([
                'message' => "Documents envoyes par e-mail a {$email}.",
                'channel' => 'email',
                'email' => $email,
                'links' => $links,
            ]);
        }

        $phone = trim((string) ($data['phone'] ?? $demande->client?->telephone ?? ''));
        if ($phone === '') {
            return response()->json(['message' => 'Aucun numero de telephone renseigne pour ce client.'], 422);
        }
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if ($digits === '') {
            return response()->json(['message' => 'Numero de telephone invalide.'], 422);
        }
        if (str_starts_with($digits, '0')) {
            $digits = '212'.substr($digits, 1);
        }

        return response()->json([
            'message' => 'Lien WhatsApp pret.',
            'channel' => 'whatsapp',
            'phone' => $phone,
            'whatsapp_url' => 'https://web.whatsapp.com/send?phone='.$digits.'&text='.rawurlencode($text),
            'links' => $links,
        ]);
    }
}
