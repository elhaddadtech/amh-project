<?php

namespace App\Console\Commands;

use App\Services\ResetOperationalDataService;
use Illuminate\Console\Command;

class ResetOperationalDataCommand extends Command
{
    protected $signature = 'reset:operationnel
                            {--force : Exécuter sans confirmation}
                            {--sans-fichiers : Ne pas supprimer les fichiers storage}
                            {--sans-cache : Ne pas vider les caches Laravel}';

    protected $description = 'Remet à zéro demandes, clients, véhicules et tout le traitement associé (conserve users, questions, matériels, chrono ref.)';

    public function handle(ResetOperationalDataService $service): int
    {
        $this->components->warn('Cette opération est IRRÉVERSIBLE.');
        $this->line('Conservé : users, questions_controle, materiels_controle, chrono_marques, chrono_marque_options, chrono_v_max_options, rôles, types demande, workflow, causes rejet…');
        $this->line('Supprimé  : demandes, clients, véhicules, chronotachygraphes, interventions, réponses, validations, messagerie liée aux demandes, fichiers photos/documents.');
        $this->newLine();

        if (! $this->option('force') && ! $this->confirm('Confirmer le reset des données opérationnelles ?', false)) {
            $this->comment('Annulé.');

            return self::SUCCESS;
        }

        $cleanFiles = ! $this->option('sans-fichiers');
        $clearCaches = ! $this->option('sans-cache');

        try {
            $result = $service->run($cleanFiles, $clearCaches);
        } catch (\Throwable $e) {
            $this->error('Échec : '.$e->getMessage());

            return self::FAILURE;
        }

        $this->newLine();
        $this->components->info('Reset terminé.');

        $totalRows = array_sum($result['tables']);
        $this->line("Lignes supprimées (avant truncate) : {$totalRows}");

        if ($result['tables'] !== []) {
            $this->newLine();
            $this->line('Détail par table :');
            foreach ($result['tables'] as $table => $count) {
                $this->line("  • {$table} : {$count}");
            }
        }

        if ($cleanFiles && $result['files'] !== []) {
            $this->newLine();
            $this->line('Fichiers supprimés :');
            foreach ($result['files'] as $label => $count) {
                $this->line("  • {$label} : {$count}");
            }
        }

        if ($result['sequences'] !== []) {
            $this->newLine();
            $this->comment('Numérotation réinitialisée depuis config/document_sequences.php');
        }

        if ($clearCaches) {
            $this->newLine();
            $this->comment('Caches Laravel vidés.');
        }

        $this->newLine();
        $this->line('Navigateur : supprimez les brouillons localStorage (voir scripts/GUIDE-reset-operationnel.txt).');

        return self::SUCCESS;
    }
}
