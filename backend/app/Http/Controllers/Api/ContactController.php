<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\ContactMessageMail;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

/**
 * Page Contact : envoie une idée, une proposition ou une réclamation
 * rédigée par un utilisateur connecté vers l'adresse du développeur.
 */
class ContactController extends Controller
{
    public const RECIPIENT = 'elhaddadtech@gmail.com';

    private const TYPES = ['idee', 'proposition', 'reclamation'];

    public function send(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user || $user->hasRole(['installateur', 'verificateur'])) {
            abort(403, 'Accès non autorisé.');
        }

        $data = $request->validate([
            'type' => ['required', Rule::in(self::TYPES)],
            'sujet' => ['required', 'string', 'max:150'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
            'telephone' => ['nullable', 'string', 'max:30'],
        ]);

        $payload = [
            'userNom' => (string) ($user->nom ?? ''),
            'userEmail' => (string) ($user->email ?? ''),
            'userRole' => (string) ($user->role_label ?: $user->role ?: ''),
            'type' => $data['type'],
            'sujet' => trim($data['sujet']),
            'message' => trim($data['message']),
            'telephone' => trim((string) ($data['telephone'] ?? '')),
        ];

        try {
            $mailable = new ContactMessageMail($payload);
            if (! empty($payload['userEmail']) && filter_var($payload['userEmail'], FILTER_VALIDATE_EMAIL)) {
                $mailable->replyTo($payload['userEmail'], $payload['userNom'] ?: $payload['userEmail']);
            }
            Mail::to(self::RECIPIENT)->send($mailable);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => "L'envoi du message a échoué. Réessayez plus tard ou contactez-nous par téléphone.",
            ], 500);
        }

        return response()->json([
            'message' => 'Votre message a bien été envoyé. Merci pour votre contribution.',
        ]);
    }
}
