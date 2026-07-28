<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

class DbImportCommand extends Command
{
    protected $signature = 'db:import
                            {dump : Chemin absolu ou relatif vers le fichier .sql}
                            {--mysql-bin= : Chemin vers mysql.exe (auto-détecté si omis)}
                            {--no-migrate : Ne pas lancer les migrations après import}
                            {--force : Exécuter sans confirmation}';

    protected $description = 'Importe un dump SQL dans une base fraîche, puis applique les migrations en attente';

    public function handle(): int
    {
        $dumpPath = $this->argument('dump');
        $realPath = realpath($dumpPath);

        if (! $realPath || ! is_file($realPath)) {
            $this->components->error("Fichier introuvable : {$dumpPath}");

            return self::FAILURE;
        }

        if (! str_ends_with($realPath, '.sql')) {
            $this->components->warn('Le fichier ne termine pas par .sql — tentative quand même.');
        }

        $mysqlBin = $this->option('mysql-bin') ?? $this->findMySqlBinary();
        if (! $mysqlBin || ! is_file($mysqlBin)) {
            $this->components->error(
                'mysql.exe introuvable. Spécifiez le chemin avec --mysql-bin= (ex: --mysql-bin="C:\\laragon\\bin\\mysql\\mysql-8.4.3-winx64\\bin\\mysql.exe")'
            );

            return self::FAILURE;
        }

        $host = config('database.connections.mysql.host');
        $port = config('database.connections.mysql.port');
        $database = config('database.connections.mysql.database');
        $username = config('database.connections.mysql.username');
        $password = config('database.connections.mysql.password');

        $this->components->twoColumnDetail('<fg=yellow>Fichier source</>', $realPath);
        $this->components->twoColumnDetail('<fg=yellow>Base cible</>', "{$database}@{$host}:{$port}");
        $this->components->twoColumnDetail('<fg=yellow>mysql.exe</>', $mysqlBin);
        $this->newLine();

        if (! $this->option('force') && ! $this->confirm("Créer une base « {$database} » fraîche et importer ? Les données actuelles seront détruites.", false)) {
            $this->comment('Annulé.');

            return self::SUCCESS;
        }

        // 1. Drop & create database via mysql CLI (évite les soucis de connexion Laravel après DROP)
        $this->components->task('Suppression et création de la base', function () use ($mysqlBin, $host, $port, $username, $password, $database) {
            $pass = $this->passwordFlag($password);
            $dropCreate = "DROP DATABASE IF EXISTS `{$database}`; CREATE DATABASE `{$database}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;";
            $cmd = "\"{$mysqlBin}\" -h{$host} -P{$port} -u{$username} {$pass} -e \"{$dropCreate}\"";
            exec($cmd, $output, $exitCode);

            if ($exitCode !== 0) {
                $this->newLine();
                $this->line(implode(PHP_EOL, $output ?: ['(aucun message)']));

                return false;
            }

            return true;
        });

        // 2. Import the dump
        $this->components->task('Import du dump SQL', function () use ($mysqlBin, $host, $port, $database, $username, $password, $realPath) {
            $pass = $this->passwordFlag($password);
            $cmd = "cmd /c \"\"{$mysqlBin}\" -h{$host} -P{$port} -u{$username} {$pass} {$database} < \"{$realPath}\"\"";
            exec($cmd, $output, $exitCode);

            if ($exitCode !== 0) {
                $this->newLine();
                $this->line(implode(PHP_EOL, $output ?: ['(aucun message)']));

                return false;
            }

            return true;
        });

        // Reconnexion Laravel vers la nouvelle base
        DB::purge('mysql');
        DB::reconnect('mysql');

        // 3. Run pending migrations
        if (! $this->option('no-migrate')) {
            $this->newLine();
            $this->components->task('Migrations en attente', function () {
                $exitCode = Artisan::call('migrate', ['--force' => true, '--no-interaction' => true]);
                $this->newLine();
                $this->line(Artisan::output());

                return $exitCode === 0;
            });
        }

        // 4. Clear caches
        $this->newLine();
        $this->components->task('Optimisation des caches', function () {
            Artisan::call('optimize:clear', ['--no-interaction' => true]);

            return true;
        });

        // 5. Summary
        $this->newLine();
        $this->components->info('Base de données prête.');

        try {
            $tableCount = DB::select('SELECT COUNT(*) AS c FROM information_schema.tables WHERE table_schema = ?', [$database])[0]->c ?? '?';
            $this->line("Tables dans « {$database} » : {$tableCount}");
        } catch (\Throwable) {
            $this->line('(impossible de compter les tables)');
        }

        try {
            $userCount = DB::table('users')->count();
            $this->line("Utilisateurs : {$userCount}");
        } catch (\Throwable) {
            $this->line('(table « users » absente ou inaccessible)');
        }

        return self::SUCCESS;
    }

    private function passwordFlag(?string $password): string
    {
        if ($password === '' || $password === null) {
            return '--skip-password';
        }

        return "-p\"{$password}\"";
    }

    private function findMySqlBinary(): ?string
    {
        $candidates = [
            'C:\\laragon\\bin\\mysql\\mysql-8.4.3-winx64\\bin\\mysql.exe',
            'C:\\laragon\\bin\\mysql\\mysql-8.0.30-winx64\\bin\\mysql.exe',
            'C:\\laragon\\bin\\mysql\\mysql-8.0-winx64\\bin\\mysql.exe',
            'C:\\xampp\\mysql\\bin\\mysql.exe',
            'C:\\wamp64\\bin\\mysql\\mysql8.4.3\\bin\\mysql.exe',
            'C:\\wamp64\\bin\\mysql\\mysql8.0\\bin\\mysql.exe',
            'C:\\wamp64\\bin\\mysql\\mysql5.7\\bin\\mysql.exe',
            'C:\\Program Files\\MySQL\\MySQL Server 8.4\\bin\\mysql.exe',
            'C:\\Program Files\\MySQL\\MySQL Server 8.0\\bin\\mysql.exe',
            'C:\\Program Files\\MySQL\\MySQL Server 5.7\\bin\\mysql.exe',
        ];

        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        $which = trim(shell_exec('where mysql.exe 2>NUL') ?? '');
        if ($which !== '' && is_file($which)) {
            return $which;
        }

        return null;
    }
}
