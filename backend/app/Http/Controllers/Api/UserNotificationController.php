<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\UserNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserNotificationController extends Controller
{
    public function pending(Request $request): JsonResponse
    {
        return response()->json($this->buildPayload($request->user()));
    }

    /**
     * Endpoint utilisé par le polling natif Android (app en arrière-plan).
     * Même charge utile que `pending()`, mais sans middleware `presence` :
     * interroger l'API depuis le téléphone ne doit pas marquer l'utilisateur en ligne.
     */
    public function background(Request $request): JsonResponse
    {
        return response()->json($this->buildPayload($request->user()));
    }

    private function buildPayload($user): array
    {
        $notifications = UserNotification::query()
            ->forUser($user->id)
            ->unread()
            ->with([
                'demande:id,numero_demande,statut,type_demande_id',
                'demande.demandeType:id,libelle',
            ])
            ->orderByDesc('created_at')
            ->limit(50)
            ->get()
            ->map(fn ($n) => [
                'id' => $n->id,
                'type' => $n->type,
                'message' => $n->message,
                'demande_id' => $n->demande_id,
                'numero_demande' => $n->demande?->numero_demande,
                'statut' => $n->demande?->statut,
                'demande_type' => $n->demande?->demandeType?->libelle,
                'created_at' => $n->created_at?->toISOString(),
            ])
            ->values();

        return [
            'notifications' => $notifications,
            'unread_count' => $notifications->count(),
            'sounds_enabled' => AppSetting::notificationSoundsEnabled(),
        ];
    }

    public function unreadCount(Request $request): JsonResponse
    {
        $count = UserNotification::query()
            ->forUser($request->user()->id)
            ->unread()
            ->count();

        return response()->json(['unread_count' => $count]);
    }

    public function markRead(Request $request, UserNotification $notification): JsonResponse
    {
        if ($notification->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Non autorisé.'], 403);
        }

        $notification->delete();

        return response()->json(['message' => 'Notification supprimée.']);
    }

    public function markAllRead(Request $request): JsonResponse
    {
        UserNotification::query()
            ->forUser($request->user()->id)
            ->unread()
            ->delete();

        return response()->json(['message' => 'Toutes les notifications ont été supprimées.']);
    }
}
