<?php

namespace App\Console\Commands;

use App\Http\Controllers\Api\DemandeController;
use App\Models\Demande;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class ValiderOdsDemandesCommand extends Command
{
    protected $signature = 'demandes:valider-ods
                            {ods* : N° ODS à valider (ex: 0019/26 0682/26 ; séparateurs , ; ou espace)}
                            {--user=rtc1@amh.ma : Email du compte RTC qui effectue la validation}
                            {--execute : Appliquer la validation (sinon simulation uniquement)}';

    protected $description = 'Valide par le RTC les demandes identifiées par leur N° ODS, en reproduisant exactement le endpoint POST /demandes/{demande}/valider.';

    public function handle(): int
    {
        $rawInput = implode(' ', array_map('strval', (array) $this->argument('ods')));
        $rawNumbers = preg_split('/[,;\s]+/u', trim($rawInput), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        $numbers = [];
        foreach ($rawNumbers as $raw) {
            $canonical = $this->normalizeNumero($raw);
            if ($canonical === null) {
                $this->error("N° ODS invalide : {$raw}. Utilisez 0019/26 ou 0019/2026.");

                return self::FAILURE;
            }
            $numbers[$canonical] = $canonical;
        }

        if ($numbers === []) {
            $this->error('Aucun N° ODS fourni.');

            return self::FAILURE;
        }

        $validatorEmail = trim((string) ($this->option('user') ?? 'rtc1@amh.ma'));
        $validator = User::query()->where('email', $validatorEmail)->first();

        if ($validator === null) {
            $this->error("Compte validateur introuvable : {$validatorEmail}.");

            return self::FAILURE;
        }

        if (! $validator->active) {
            $this->error("Le compte {$validatorEmail} est inactif.");

            return self::FAILURE;
        }

        if (! $validator->hasRole(['admin', 'rts', 'sous_rts'])) {
            $this->error("Le compte {$validatorEmail} n'a pas le rôle RTC requis (admin, rts ou sous_rts).");

            return self::FAILURE;
        }

        try {
            $rows = DB::transaction(function () use ($numbers, $validator): array {
                $rows = [];
                $seenIds = [];

                foreach ($numbers as $canonical) {
                    $matches = $this->findDemandes($canonical)->lockForUpdate()->get();

                    if ($matches->count() !== 1) {
                        throw new RuntimeException(sprintf(
                            'N° ODS %s : %d demande(s) trouvée(s), exactement une est nécessaire. Aucune validation appliquée.',
                            $canonical,
                            $matches->count(),
                        ));
                    }

                    /** @var Demande $demande */
                    $demande = $matches->first();

                    if (isset($seenIds[$demande->id])) {
                        throw new RuntimeException('Deux N° ODS fournis pointent sur la même demande. Aucune validation appliquée.');
                    }
                    $seenIds[$demande->id] = true;

                    $before = (string) $demande->statut;

                    if ($before === 'validee') {
                        $result = 'Déjà validée — inchangée';
                    } elseif ($before !== 'en_attente_validation_rts') {
                        throw new RuntimeException(sprintf(
                            'Demande id=%d (%s) : statut « %s » inattendu. Elle doit être « en_attente_validation_rts ». Aucune validation appliquée.',
                            $demande->id,
                            $canonical,
                            $before,
                        ));
                    } elseif ($this->option('execute')) {
                        // Reproduit le endpoint manuel : policy, historique, numéros de
                        // documents, notifications, conversation d'équipe et observer.
                        $request = request();
                        $request->setUserResolver(static fn () => $validator);
                        Auth::setUser($validator);

                        app(DemandeController::class)->valider($request, $demande);
                        $result = 'Validée';
                    } else {
                        $result = 'À valider (simulation)';
                    }

                    $rows[] = [
                        'ODS' => $canonical,
                        'ID' => $demande->id,
                        'N° demande' => $demande->numero_demande,
                        'ODS (ordre de service)' => $demande->numero_ordre_service ?? '—',
                        'Statut avant' => $before,
                        'Statut après' => $before === 'validee' ? 'validee' : ($this->option('execute') ? 'validee' : 'en_attente_validation_rts'),
                        'Résultat' => $result,
                    ];
                }

                return $rows;
            });
        } catch (Throwable $e) {
            $this->error('Validation annulée : '.$e->getMessage());

            return self::FAILURE;
        }

        $this->table(
            ['ODS', 'ID', 'N° demande', 'ODS (ordre de service)', 'Statut avant', 'Statut après', 'Résultat'],
            $rows,
        );

        $this->line('Validateur : '.$validatorEmail.' ('.($validator->nom ?: 'sans nom').' / '.$validator->role.')');

        if (! $this->option('execute')) {
            $this->info('Simulation terminée — aucune modification. Ajoutez --execute pour appliquer.');
        } else {
            $this->info('Validation terminée.');
        }

        return self::SUCCESS;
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
