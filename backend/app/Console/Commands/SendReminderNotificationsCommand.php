<?php

namespace App\Console\Commands;

use App\Models\AppSetting;
use App\Models\Demande;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Console\Command;

class SendReminderNotificationsCommand extends Command
{
    protected $signature = 'notifications:send-reminders';
    protected $description = 'Envoie les rappels de notification pour les demandes en attente';

    public function handle(): int
    {
        $cooldown = AppSetting::reminderIntervalMinutes();
        $since = now()->subMinutes($cooldown);
        $maxAge = now()->subHours(24);

        $sent = 0;
        $sent += $this->sendAffectationReminders($since, $maxAge);
        $sent += $this->sendRtsReminders($since, $maxAge);
        $sent += $this->sendSignatureReminders($since, $maxAge);

        $this->info("Rappels envoyés : {$sent}");

        return self::SUCCESS;
    }

    private function sendAffectationReminders(\Carbon\Carbon $since, \Carbon\Carbon $maxAge): int
    {
        $demandes = Demande::query()
            ->where('statut', 'en_attente_affectation')
            ->where('updated_at', '>=', $maxAge)
            ->pluck('id');

        if ($demandes->isEmpty()) {
            return 0;
        }

        $roleUsers = User::query()
            ->whereIn('role', ['admin', 'adv'])
            ->where('active', true)
            ->pluck('id');

        if ($roleUsers->isEmpty()) {
            return 0;
        }

        $recentlyNotified = UserNotification::query()
            ->where('type', 'reminder')
            ->whereIn('demande_id', $demandes)
            ->whereIn('user_id', $roleUsers)
            ->where('created_at', '>=', $since)
            ->pluck('user_id', 'demande_id')
            ->toArray();

        $sent = 0;
        $demandes = Demande::query()
            ->whereIn('id', $demandes)
            ->with(['demandeType', 'vehicule'])
            ->get();

        foreach ($demandes as $demande) {
            $label = $this->formatDemandeLabel($demande);
            $temps = $this->formatDuration($demande->updated_at);
            $proprietaire = $demande->vehicule?->proprietaire ?? 'inconnu';

            foreach ($roleUsers as $userId) {
                if (isset($recentlyNotified[$demande->id][$userId])) {
                    continue;
                }

                UserNotification::create([
                    'user_id' => $userId,
                    'type' => 'reminder',
                    'demande_id' => $demande->id,
                    'message' => "Rappel : {$label} — Propriétaire {$proprietaire} attend une affectation depuis {$temps}",
                    'created_at' => now(),
                ]);
                $sent++;
            }
        }

        return $sent;
    }

    private function sendRtsReminders(\Carbon\Carbon $since, \Carbon\Carbon $maxAge): int
    {
        $demandes = Demande::query()
            ->where('statut', 'en_attente_validation_rts')
            ->where('updated_at', '>=', $maxAge)
            ->pluck('id');

        if ($demandes->isEmpty()) {
            return 0;
        }

        $roleUsers = User::query()
            ->whereIn('role', ['rts', 'sous_rts'])
            ->where('active', true)
            ->pluck('id');

        if ($roleUsers->isEmpty()) {
            return 0;
        }

        $recentlyNotified = UserNotification::query()
            ->where('type', 'reminder')
            ->whereIn('demande_id', $demandes)
            ->whereIn('user_id', $roleUsers)
            ->where('created_at', '>=', $since)
            ->pluck('user_id', 'demande_id')
            ->toArray();

        $sent = 0;
        $demandes = Demande::query()
            ->whereIn('id', $demandes)
            ->with(['demandeType', 'vehicule'])
            ->get();

        foreach ($demandes as $demande) {
            $label = $this->formatDemandeLabel($demande);
            $temps = $this->formatDuration($demande->updated_at);
            $proprietaire = $demande->vehicule?->proprietaire ?? 'inconnu';

            foreach ($roleUsers as $userId) {
                if (isset($recentlyNotified[$demande->id][$userId])) {
                    continue;
                }

                UserNotification::create([
                    'user_id' => $userId,
                    'type' => 'reminder',
                    'demande_id' => $demande->id,
                    'message' => "Rappel : {$label} — Propriétaire {$proprietaire} attend la validation RTC depuis {$temps}",
                    'created_at' => now(),
                ]);
                $sent++;
            }
        }

        return $sent;
    }

    /**
     * Relance signature client : demandes en attente de signature depuis trop longtemps.
     */
    private function sendSignatureReminders(\Carbon\Carbon $since, \Carbon\Carbon $maxAge): int
    {
        $demandes = Demande::query()
            ->whereNotIn('statut', ['validee', 'rejetee', 'annulee', 'brouillon'])
            ->where('updated_at', '>=', $maxAge)
            ->where(function ($q): void {
                $q->where('wizard_metadata', 'like', '%"client_signature_status":"a_signer"%')
                    ->orWhere('wizard_metadata', 'like', '%"for_signature_only":true%');
            })
            ->pluck('id');

        if ($demandes->isEmpty()) {
            return 0;
        }

        $roleUsers = User::query()
            ->where('role', 'signature_client')
            ->where('active', true)
            ->pluck('id');
        if ($roleUsers->isEmpty()) {
            return 0;
        }

        $recentlyNotified = UserNotification::query()
            ->where('type', 'reminder')
            ->whereIn('demande_id', $demandes)
            ->whereIn('user_id', $roleUsers)
            ->where('created_at', '>=', $since)
            ->pluck('user_id', 'demande_id')
            ->toArray();

        $sent = 0;
        $rows = Demande::query()
            ->whereIn('id', $demandes)
            ->with(['demandeType', 'vehicule', 'client'])
            ->get();

        foreach ($rows as $demande) {
            $label = $this->formatDemandeLabel($demande);
            $temps = $this->formatDuration($demande->updated_at);
            $clientNom = $demande->client?->nom ?? $demande->vehicule?->proprietaire ?? 'client';

            foreach ($roleUsers as $userId) {
                if (isset($recentlyNotified[$demande->id][$userId])) {
                    continue;
                }

                UserNotification::create([
                    'user_id' => $userId,
                    'type' => 'reminder',
                    'demande_id' => $demande->id,
                    'message' => "Rappel : {$label} — La signature du client {$clientNom} est attendue depuis {$temps}",
                    'created_at' => now(),
                ]);
                $sent++;
            }
        }

        return $sent;
    }

    private function formatDemandeLabel(Demande $demande): string
    {
        $type = $demande->demandeType?->libelle ?? 'Demande';
        $numero = $demande->numero_demande ?? '#'.$demande->id;

        return "{$type} n°{$numero}";
    }

    private function formatDuration(\Carbon\Carbon $date): string
    {
        $minutes = (int) $date->diffInMinutes(now());

        if ($minutes < 60) {
            return "{$minutes} min";
        }

        $hours = intdiv($minutes, 60);
        $remaining = $minutes % 60;

        if ($remaining === 0) {
            return "{$hours}h";
        }

        return "{$hours}h{$remaining}";
    }
}
