<?php

namespace App\Console\Commands;

use App\Models\Demande;
use App\Models\HistoriqueDemande;
use App\Models\User;
use App\Models\Validation;
use App\Models\WorkflowAffectation;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class ChangerValidateurDemandeCommand extends Command
{
    protected $signature = 'demandes:changer-validateur
                            {ods : N° ODS de la demande (ex: 2430/26 ou 2430/2026)}
                            {--user= : Email du nouvel utilisateur (sinon déduit du rôle : rts → s-rtc@amh.ma, sous_rts → rtc1@amh.ma)}
                            {--execute : Appliquer le changement (sinon simulation uniquement)}';

    protected $description = "Remplace l'utilisateur ayant validé la demande (décision RTC) par l'autre compte RTC : RTC (rts) ↔ S-RTC (sous_rts). Met à jour le nom (validations, historique, affectation, workflow, notifications) et la signature du nouveau validateur.";

    /** Rôle suivant : rts (RTC) → sous_rts (S-RTC), sous_rts (S-RTC) → rts (RTC). */
    private const NEXT_ROLE = [
        'rts' => 'sous_rts',
        'sous_rts' => 'rts',
    ];

    /** Email par défaut du compte du rôle suivant. */
    private const NEXT_ROLE_EMAIL = [
        'sous_rts' => 's-rtc@amh.ma',
        'rts' => 'rtc1@amh.ma',
    ];

    public function handle(): int
    {
        $rawOds = preg_replace('/^\s*(?:N\s*°?\s*)?ODS\s*[:=]?\s*/iu', '', (string) $this->argument('ods')) ?? '';
        $canonical = $this->normalizeNumero(trim($rawOds));

        if ($canonical === null) {
            $this->error("N° ODS invalide : {$this->argument('ods')}. Utilisez 2430/26 ou 2430/2026.");

            return self::FAILURE;
        }

        $execute = (bool) $this->option('execute');

        try {
            $result = DB::transaction(function () use ($canonical, $execute): array {
                $matches = $this->findDemandes($canonical)->lockForUpdate()->get();

                if ($matches->count() !== 1) {
                    throw new RuntimeException(sprintf(
                        'N° ODS %s : %d demande(s) trouvée(s), exactement une est nécessaire.',
                        $canonical,
                        $matches->count(),
                    ));
                }

                /** @var Demande $demande */
                $demande = $matches->first();

                $historique = HistoriqueDemande::query()
                    ->where('demande_id', $demande->id)
                    ->where('nouveau_statut', 'validee')
                    ->orderByDesc('id')
                    ->first();

                $validations = Validation::query()
                    ->where('demande_id', $demande->id)
                    ->where('type_validation', 'like', 'rts_step_%')
                    ->orderByDesc('id')
                    ->get();

                $affectations = WorkflowAffectation::query()
                    ->where('demande_id', $demande->id)
                    ->whereIn('role_cible', ['rts', 'sous_rts'])
                    ->orderByDesc('id')
                    ->get();

                /* RTC/S-RTC déjà présents dans les différentes sources (certaines peuvent
                   avoir été mises à jour par un passage antérieur de la commande). */
                $candidates = [];
                if ($historique !== null && $historique->utilisateur_id !== null) {
                    $candidates[] = (int) $historique->utilisateur_id;
                }
                foreach ($validations as $validation) {
                    if ($validation->utilisateur_id !== null) {
                        $candidates[] = (int) $validation->utilisateur_id;
                    }
                }
                if ($demande->assigned_to !== null) {
                    $candidates[] = (int) $demande->assigned_to;
                }
                foreach ($affectations as $affectation) {
                    if ($affectation->assigne_a !== null) {
                        $candidates[] = (int) $affectation->assigne_a;
                    }
                }

                $rtcUserIds = User::query()
                    ->whereIn('id', array_values(array_unique($candidates)))
                    ->whereIn('role', ['rts', 'sous_rts'])
                    ->pluck('id')
                    ->map(fn ($id) => (int) $id)
                    ->all();

                $counts = [];
                foreach ($candidates as $candidateId) {
                    if (! in_array($candidateId, $rtcUserIds, true)) {
                        continue;
                    }
                    $counts[$candidateId] = ($counts[$candidateId] ?? 0) + 1;
                }

                if ($counts === []) {
                    throw new RuntimeException(sprintf(
                        'Demande id=%d (%s) : aucune validation RTC / S-RTC trouvée.',
                        $demande->id,
                        $canonical,
                    ));
                }

                arsort($counts);
                $currentValidatorId = (int) array_key_first($counts);
                $currentValidator = User::query()->find($currentValidatorId);

                if ($currentValidator === null) {
                    throw new RuntimeException(sprintf(
                        'Demande id=%d (%s) : utilisateur validateur id=%s introuvable.',
                        $demande->id,
                        $canonical,
                        (string) $currentValidatorId,
                    ));
                }

                $newValidator = $this->resolveNewValidator($currentValidator, $currentValidatorId);
                $signature = $this->resolveSignaturePayload($newValidator);

                $validationsToUpdate = $validations->filter(
                    fn (Validation $v) => (int) $v->utilisateur_id !== (int) $newValidator->id
                        || (string) $v->signature_path !== (string) $signature['signature_path']
                        || (string) $v->signature_data !== (string) $signature['signature_data']
                );
                $historiqueToUpdate = $historique !== null
                    && (int) $historique->utilisateur_id !== (int) $newValidator->id ? $historique : null;
                $assignedToUpdate = $demande->assigned_to !== null
                    && (int) $demande->assigned_to !== (int) $newValidator->id;
                $affectationsToUpdate = $affectations->filter(
                    fn (WorkflowAffectation $a) => (int) $a->assigne_a !== (int) $newValidator->id
                );
                $notificationsToUpdate = DB::table('user_notifications')
                    ->where('demande_id', $demande->id)
                    ->whereIn('user_id', $rtcUserIds)
                    ->where('user_id', '!=', $newValidator->id)
                    ->whereIn('type', ['assignment', 'submitted_to_rts'])
                    ->orderBy('id')
                    ->pluck('id');

                if ($execute) {
                    foreach ($validationsToUpdate as $validation) {
                        $validation->utilisateur_id = $newValidator->id;
                        $validation->signature_path = $signature['signature_path'];
                        $validation->signature_data = $signature['signature_data'];
                        $validation->save();
                    }

                    if ($historiqueToUpdate !== null) {
                        $historiqueToUpdate->utilisateur_id = $newValidator->id;
                        $historiqueToUpdate->save();
                    }

                    if ($assignedToUpdate) {
                        $demande->assigned_to = $newValidator->id;
                        $demande->save();
                    }

                    foreach ($affectationsToUpdate as $affectation) {
                        $affectation->assigne_a = $newValidator->id;
                        $affectation->save();
                    }

                    if ($notificationsToUpdate->isNotEmpty()) {
                        DB::table('user_notifications')
                            ->whereIn('id', $notificationsToUpdate->all())
                            ->update(['user_id' => $newValidator->id]);
                    }
                }

                return [
                    'demande' => $demande,
                    'canonical' => $canonical,
                    'current' => $currentValidator,
                    'new' => $newValidator,
                    'validations' => $validations->count(),
                    'updatedValidations' => $validationsToUpdate->count(),
                    'updatedHistorique' => $historiqueToUpdate !== null ? 1 : 0,
                    'updatedAssignedTo' => $assignedToUpdate ? 1 : 0,
                    'affectations' => $affectations->count(),
                    'updatedAffectations' => $affectationsToUpdate->count(),
                    'updatedNotifications' => $notificationsToUpdate->count(),
                    'signatureMissing' => $signature['missing'],
                    'execute' => $execute,
                ];
            });
        } catch (Throwable $e) {
            $this->error('Changement annulé : '.$e->getMessage());

            return self::FAILURE;
        }

        /** @var Demande $demande */
        $demande = $result['demande'];
        /** @var User $current */
        $current = $result['current'];
        /** @var User $new */
        $new = $result['new'];
        $suffix = $result['execute'] ? 'modifiée(s)' : 'à modifier';

        $this->table(
            ['ODS', 'ID', 'N° demande', 'Statut', 'Ancien validateur', 'Nouveau validateur', 'Validations RTC', 'Historique', 'Affectation demande', 'Affectations workflow', 'Notifications RTC'],
            [[
                $result['canonical'],
                $demande->id,
                $demande->numero_demande,
                $demande->statut,
                "{$current->email} ({$current->role})",
                "{$new->email} ({$new->role})",
                "{$result['updatedValidations']}/{$result['validations']} {$suffix}",
                $result['updatedHistorique'] ? $suffix : 'inchangé',
                $result['updatedAssignedTo'] ? $suffix : 'inchangé',
                "{$result['updatedAffectations']}/{$result['affectations']} {$suffix}",
                $result['updatedNotifications'] ? "{$result['updatedNotifications']} {$suffix}" : 'inchangé',
            ]],
        );

        if ($result['signatureMissing']) {
            $this->warn("Attention : le compte {$new->email} n'a aucune signature enregistrée. Les anciennes signatures RTC seront retirées.");
        }

        if (! $result['execute']) {
            $this->info('Simulation terminée — aucune modification. Ajoutez --execute pour appliquer.');
        } else {
            $this->info('Validateur de la demande mis à jour.');
        }

        return self::SUCCESS;
    }

    private function resolveNewValidator(User $current, int $currentValidatorId): User
    {
        $currentRole = strtolower((string) $current->role);
        $targetRole = self::NEXT_ROLE[$currentRole] ?? null;

        if ($targetRole === null) {
            throw new RuntimeException(sprintf(
                "Le validateur %s a le rôle « %s » (ni rts ni sous_rts).",
                $current->email,
                (string) $current->role,
            ));
        }

        $explicitEmail = trim((string) ($this->option('user') ?? ''));

        if ($explicitEmail !== '') {
            $user = User::query()->where('email', $explicitEmail)->first();
            if ($user === null) {
                throw new RuntimeException("Compte introuvable : {$explicitEmail}.");
            }

            $userRole = strtolower((string) $user->role);
            /* Bascule uniquement entre RTC et S-RTC. Même utilisateur autorisé pour
               réparer une demande dont les champs n'étaient pas tous synchronisés. */
            if ((int) $user->id !== $currentValidatorId && $userRole !== $targetRole) {
                throw new RuntimeException(sprintf(
                    "La commande bascule uniquement entre RTC (rts) et S-RTC (sous_rts) : %s (%s) → rôle attendu %s.",
                    $current->email,
                    $currentRole,
                    $targetRole,
                ));
            }
        } else {
            $preferredEmail = self::NEXT_ROLE_EMAIL[$targetRole];
            $user = User::query()->where('email', $preferredEmail)->where('role', $targetRole)->first()
                ?? User::query()->where('role', $targetRole)->where('active', true)->orderBy('id')->first();

            if ($user === null) {
                throw new RuntimeException("Aucun compte actif avec le rôle {$targetRole}.");
            }
        }

        if (! $user->active) {
            throw new RuntimeException("Le compte {$user->email} est inactif.");
        }

        if (! in_array(strtolower((string) $user->role), ['rts', 'sous_rts'], true)) {
            throw new RuntimeException("Le compte {$user->email} n'a pas le rôle RTC ou S-RTC (rts / sous_rts).");
        }

        return $user;
    }

    /**
     * Signature du nouveau validateur (profil utilisateur), appliquée à ses validations RTC.
     *
     * @return array{signature_path: string|null, signature_data: string|null, missing: bool}
     */
    private function resolveSignaturePayload(User $user): array
    {
        if (filled($user->signature_image_path)) {
            $path = (string) $user->signature_image_path;
            if (Storage::disk('public')->exists($path)) {
                return ['signature_path' => $path, 'signature_data' => null, 'missing' => false];
            }
        }

        if (filled($user->signature_data)) {
            return ['signature_path' => null, 'signature_data' => (string) $user->signature_data, 'missing' => false];
        }

        return ['signature_path' => null, 'signature_data' => null, 'missing' => true];
    }

    /**
     * Le tableau Demandes affiche numero_demande sous le libellé « N° ODS »,
     * tandis que l'historique/export utilise numero_ordre_service. On accepte les deux.
     */
    private function findDemandes(string $canonical): \Illuminate\Database\Eloquent\Builder
    {
        $variants = array_values(array_unique([
            $canonical,
            substr($canonical, 0, -4).substr($canonical, -2),
        ]));

        return Demande::query()
            ->where(function ($query) use ($variants) {
                foreach (['numero_demande', 'numero_ordre_service'] as $column) {
                    $query->orWhereIn(DB::raw("REPLACE({$column}, ' ', '')"), $variants);
                }
            });
    }

    private function normalizeNumero(string $input): ?string
    {
        if (! preg_match('#^\s*(\d{1,4})\s*/\s*(\d{2}|\d{4})\s*$#', $input, $matches)) {
            return null;
        }

        $year = strlen($matches[2]) === 2 ? 2000 + (int) $matches[2] : (int) $matches[2];

        return sprintf('%04d/%04d', (int) $matches[1], $year);
    }
}
