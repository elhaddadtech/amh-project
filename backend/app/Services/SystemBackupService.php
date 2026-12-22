<?php

namespace App\Services;

use App\Models\BackupRun;
use App\Models\BackupSetting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use ZipArchive;

class SystemBackupService
{
    /**
     * @return array{zip_path: string, zip_size: int, manifest: array<string, mixed>}
     */
    public function run(?string $destinationOverride = null, bool $pruneOld = true): array
    {
        if (! class_exists(ZipArchive::class)) {
            throw new \RuntimeException('Extension PHP zip (ZipArchive) requise pour la sauvegarde.');
        }

        $destination = $this->resolveDestination($destinationOverride);
        File::ensureDirectoryExists($destination);

        $timestamp = now()->format('Y-m-d_His');
        $prefix = (string) config('backup.prefix', 'amh-backup');
        $zipName = $prefix.'-'.$timestamp.'.zip';
        $zipPath = $destination.DIRECTORY_SEPARATOR.$zipName;
        $password = $this->resolveArchivePassword();

        $workRoot = storage_path('app/backup-temp/'.$timestamp);
        File::ensureDirectoryExists($workRoot);

        try {
            $dbFile = $this->dumpDatabase($workRoot);
            $copiedDirs = $this->copyMediaDirectories($workRoot);

            $manifest = [
                'app' => (string) config('app.name', 'AMH'),
                'created_at' => now()->toIso8601String(),
                'php_version' => PHP_VERSION,
                'db_connection' => (string) config('database.default'),
                'database_file' => basename($dbFile),
                'included_directories' => $copiedDirs,
                'zip_name' => $zipName,
                'encrypted' => true,
                'encryption' => 'AES-256',
            ];

            File::put(
                $workRoot.DIRECTORY_SEPARATOR.'manifest.json',
                json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)."\n",
            );

            self::createEncryptedZip($workRoot, $zipPath, $password);
        } finally {
            File::deleteDirectory($workRoot);
        }

        if ($pruneOld) {
            $this->pruneOldBackups($destination, $prefix);
        }

        return [
            'zip_path' => $zipPath,
            'zip_size' => (int) (@filesize($zipPath) ?: 0),
            'manifest' => $manifest,
        ];
    }

    /**
     * Sauvegarde de la base de données uniquement (fichier .sql), rapide,
     * sans copie des médias ni archive zip. Utilisé pour la sauvegarde
     * automatique à la création/validation d'une demande.
     *
     * @return array{path: string, filename: string, size: int}
     */
    public function runDatabaseOnly(?string $destinationOverride = null, ?string $numeroOds = null, ?bool $compress = null): array
    {
        try {
            $setting = \App\Models\BackupSetting::current();
        } catch (\Throwable $e) {
            $setting = null;
        }

        if ($destinationOverride === null) {
            $destinationOverride = $setting?->resolvedAutoDbBackupPath()
                ?: storage_path('app/backups/db-auto');
        }
        if ($compress === null) {
            $compress = $setting ? (bool) $setting->auto_db_backup_compress : false;
        }
        $retentionDays = $setting ? (int) ($setting->auto_db_backup_retention_days ?: 30) : 30;

        $destination = $this->resolveDestination($destinationOverride);
        \Illuminate\Support\Facades\File::ensureDirectoryExists($destination);

        $timestamp = now()->format('Y-m-d_His');
        $suffix = '';
        if ($numeroOds !== null && trim($numeroOds) !== '') {
            $safeOds = preg_replace('/[^A-Za-z0-9._-]+/', '-', trim($numeroOds));
            $safeOds = trim((string) $safeOds, '-');
            if ($safeOds !== '') {
                $suffix = '-'.$safeOds;
            }
        }

        $password = $this->resolveArchivePassword();

        $workRoot = storage_path('app/backup-temp/db-only-'.$timestamp.'-'.uniqid());
        File::ensureDirectoryExists($workRoot);

        try {
            $dbFile = $this->dumpDatabase($workRoot);
            $ext = pathinfo($dbFile, PATHINFO_EXTENSION) ?: 'sql';
            $plainName = 'amh-db-'.$timestamp.$suffix.'.'.$ext.($compress ? '.gz' : '');
            $plainPath = $workRoot.DIRECTORY_SEPARATOR.$plainName;

            if ($compress) {
                $in = fopen($dbFile, 'rb');
                $out = gzopen($plainPath, 'wb9');
                if ($in === false || $out === false) {
                    throw new \RuntimeException('Impossible de compresser le dump SQL.');
                }
                while (! feof($in)) {
                    gzwrite($out, (string) fread($in, 1048576));
                }
                fclose($in);
                gzclose($out);
                @unlink($dbFile);
            } else {
                File::move($dbFile, $plainPath);
            }

            $fileName = $plainName.'.zip';
            $target = $destination.DIRECTORY_SEPARATOR.$fileName;
            self::createEncryptedZipFile($plainPath, $target, $password, $plainName);
        } finally {
            File::deleteDirectory($workRoot);
        }

        try {
            $this->pruneAutoDbBackups($destination, $retentionDays, $timestamp);
        } catch (\Throwable) {
            // La rotation ne doit jamais faire échouer la sauvegarde.
        }

        return [
            'path' => $target,
            'filename' => $fileName,
            'size' => (int) (@filesize($target) ?: 0),
        ];
    }

    private function pruneAutoDbBackups(string $destination, int $retentionDays, string $currentTimestamp): void
    {
        $cutoff = now()->subDays(max(1, $retentionDays))->getTimestamp();
        foreach (glob($destination.DIRECTORY_SEPARATOR.'amh-db-*') ?: [] as $path) {
            if (! is_file($path)) {
                continue;
            }
            if (str_contains(basename($path), $currentTimestamp)) {
                continue;
            }
            if ((int) filemtime($path) < $cutoff) {
                @unlink($path);
            }
        }
    }

    /**
     * @return list<array{path: string, size: int, modified_at: string}>
     */
    public function listBackups(?string $destinationOverride = null): array
    {
        $destination = $this->resolveDestination($destinationOverride);
        if (! is_dir($destination)) {
            return [];
        }

        $prefix = (string) config('backup.prefix', 'amh-backup');
        $items = [];

        foreach (glob($destination.DIRECTORY_SEPARATOR.$prefix.'-*.zip') ?: [] as $path) {
            if (! is_file($path)) {
                continue;
            }
            $items[] = [
                'path' => $path,
                'size' => (int) filesize($path),
                'modified_at' => date('c', (int) filemtime($path)),
            ];
        }

        usort($items, fn (array $a, array $b) => strcmp($b['modified_at'], $a['modified_at']));

        return $items;
    }

    private function resolveDestination(?string $override): string
    {
        $path = trim((string) ($override ?: config('backup.destination_path')));
        if ($path === '') {
            throw new \RuntimeException('Chemin de sauvegarde vide. Définissez BACKUP_PATH dans .env ou --chemin=...');
        }

        return rtrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path), DIRECTORY_SEPARATOR);
    }

    private function dumpDatabase(string $workRoot): string
    {
        $dbDir = $workRoot.DIRECTORY_SEPARATOR.'database';
        File::ensureDirectoryExists($dbDir);

        $connection = (string) config('database.default');
        $config = config('database.connections.'.$connection);
        if (! is_array($config)) {
            throw new \RuntimeException("Configuration base introuvable : {$connection}");
        }

        $driver = (string) ($config['driver'] ?? '');

        if ($driver === 'sqlite') {
            $source = (string) ($config['database'] ?? '');
            if ($source === '' || ! is_file($source)) {
                throw new \RuntimeException("Fichier SQLite introuvable : {$source}");
            }
            $target = $dbDir.DIRECTORY_SEPARATOR.'database.sqlite';
            if (! @copy($source, $target)) {
                throw new \RuntimeException('Impossible de copier la base SQLite.');
            }

            return $target;
        }

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $target = $dbDir.DIRECTORY_SEPARATOR.'dump.sql';
            try {
                $this->runMysqlDump($config, $target);
            } catch (\Throwable $e) {
                $this->runMysqlDumpViaPdo($config, $target, $e->getMessage());
            }

            return $target;
        }

        throw new \RuntimeException("Type de base non supporté pour la sauvegarde : {$driver}");
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private function runMysqlDump(array $config, string $targetFile): void
    {
        $mysqldump = $this->findMysqlDumpBinary();
        if ($mysqldump === null) {
            throw new \RuntimeException(
                'mysqldump introuvable. Installez MySQL/MariaDB client ou ajoutez mysqldump au PATH.',
            );
        }

        $host = (string) ($config['host'] ?? '127.0.0.1');
        $port = (string) ($config['port'] ?? '3306');
        $database = (string) ($config['database'] ?? '');
        $username = (string) ($config['username'] ?? '');
        $password = (string) ($config['password'] ?? '');

        if ($database === '') {
            throw new \RuntimeException('DB_DATABASE non défini.');
        }

        $args = [
            escapeshellarg($mysqldump),
            '--host='.escapeshellarg($host),
            '--port='.escapeshellarg($port),
            '--user='.escapeshellarg($username),
            '--default-character-set=utf8mb4',
            '--single-transaction',
            '--routines',
            '--triggers',
            '--result-file='.escapeshellarg($targetFile),
            escapeshellarg($database),
        ];

        $command = implode(' ', $args);
        if ($password !== '') {
            $command = $this->wrapCommandWithMysqlPassword($command, $password);
        }

        $output = [];
        $exitCode = 1;
        exec($command.' 2>&1', $output, $exitCode);

        if ($exitCode !== 0 || ! is_file($targetFile) || filesize($targetFile) === 0) {
            throw new \RuntimeException(
                'Échec mysqldump : '.implode("\n", $output),
            );
        }
    }

    private function wrapCommandWithMysqlPassword(string $command, string $password): string
    {
        if (DIRECTORY_SEPARATOR === '\\') {
            return 'set MYSQL_PWD='.escapeshellarg($password).' && '.$command;
        }

        return 'MYSQL_PWD='.escapeshellarg($password).' '.$command;
    }

    private function findMysqlDumpBinary(): ?string
    {
        $candidates = ['mysqldump'];
        if (DIRECTORY_SEPARATOR === '\\') {
            $candidates = array_merge($candidates, [
                'C:\\xampp\\mysql\\bin\\mysqldump.exe',
                'C:\\laragon\\bin\\mysql\\mysql-8.0.30-winx64\\bin\\mysqldump.exe',
                'C:\\Program Files\\MySQL\\MySQL Server 8.0\\bin\\mysqldump.exe',
                'C:\\Program Files\\MariaDB 10.11\\bin\\mysqldump.exe',
            ]);
        }

        foreach ($candidates as $bin) {
            if ($bin === 'mysqldump') {
                $out = [];
                $code = 1;
                exec('where mysqldump 2>nul', $out, $code);
                if ($code === 0 && isset($out[0]) && is_file(trim($out[0]))) {
                    return trim($out[0]);
                }
                exec('which mysqldump 2>/dev/null', $out, $code);
                if ($code === 0 && isset($out[0]) && is_file(trim($out[0]))) {
                    return trim($out[0]);
                }
                continue;
            }
            if (is_file($bin)) {
                return $bin;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private function runMysqlDumpViaPdo(array $config, string $targetFile, string $previousError): void
    {
        $connection = (string) config('database.default');
        $handle = fopen($targetFile, 'wb');
        if ($handle === false) {
            throw new \RuntimeException('Impossible de créer dump.sql : '.$previousError);
        }

        try {
            fwrite($handle, "-- AMH backup PDO fallback\n");
            fwrite($handle, '-- '.now()->toIso8601String()."\n\n");
            fwrite($handle, "SET FOREIGN_KEY_CHECKS=0;\n\n");

            $tables = DB::connection($connection)->select('SHOW TABLES');
            $tableKey = 'Tables_in_'.($config['database'] ?? '');

            foreach ($tables as $row) {
                $table = (string) ($row->{$tableKey} ?? array_values((array) $row)[0] ?? '');
                if ($table === '') {
                    continue;
                }

                $create = DB::connection($connection)->select('SHOW CREATE TABLE `'.$table.'`');
                $createSql = (string) ($create[0]->{'Create Table'} ?? '');
                if ($createSql !== '') {
                    fwrite($handle, "DROP TABLE IF EXISTS `{$table}`;\n{$createSql};\n\n");
                }

                DB::connection($connection)->table($table)->orderByRaw('1')->chunk(500, function ($rows) use ($handle, $table, $connection) {
                    foreach ($rows as $row) {
                        $data = (array) $row;
                        $columns = array_map(fn ($c) => '`'.$c.'`', array_keys($data));
                        $values = array_map(function ($v) use ($connection) {
                            if ($v === null) {
                                return 'NULL';
                            }

                            return DB::connection($connection)->getPdo()->quote((string) $v);
                        }, array_values($data));

                        fwrite(
                            $handle,
                            'INSERT INTO `'.$table.'` ('.implode(', ', $columns).') VALUES ('.implode(', ', $values).");\n",
                        );
                    }
                });

                fwrite($handle, "\n");
            }

            fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n");
        } catch (\Throwable $e) {
            fclose($handle);
            @unlink($targetFile);
            throw new \RuntimeException(
                'Échec sauvegarde MySQL (mysqldump et repli PDO) : '.$previousError.' | '.$e->getMessage(),
            );
        }

        fclose($handle);

        if (! is_file($targetFile) || filesize($targetFile) === 0) {
            throw new \RuntimeException('Dump SQL vide : '.$previousError);
        }
    }

    /**
     * @return list<string>
     */
    private function copyMediaDirectories(string $workRoot): array
    {
        $filesRoot = $workRoot.DIRECTORY_SEPARATOR.'files';
        File::ensureDirectoryExists($filesRoot);

        $copied = [];
        $paths = config('backup.include_paths', []);
        if (! is_array($paths)) {
            return $copied;
        }

        foreach ($paths as $label => $source) {
            $source = (string) $source;
            if ($source === '' || ! is_dir($source)) {
                continue;
            }
            $target = $filesRoot.DIRECTORY_SEPARATOR.$label;
            File::copyDirectory($source, $target);
            $copied[] = $label;
        }

        return $copied;
    }

    /**
     * Mot de passe de chiffrement des archives : champ super admin (chiffré
     * en base) puis repli sur BACKUP_ARCHIVE_PASSWORD (.env / config).
     */
    public function resolveArchivePassword(?BackupSetting $setting = null): string
    {
        try {
            $setting ??= BackupSetting::current();
            $fromSetting = trim((string) ($setting->archive_password ?? ''));
        } catch (\Throwable) {
            $fromSetting = '';
        }
        if ($fromSetting !== '') {
            return $fromSetting;
        }

        $fromConfig = trim((string) config('backup.archive_password', ''));
        if ($fromConfig !== '') {
            return $fromConfig;
        }

        throw new \RuntimeException(
            'Mot de passe de chiffrement des sauvegardes non configuré. Renseignez « Mot de passe des archives » dans Backup Admin ou BACKUP_ARCHIVE_PASSWORD dans .env.',
        );
    }

    private static bool $sevenZipResolved = false;

    private static ?string $sevenZipBinary = null;

    public static function sevenZipBinary(): ?string
    {
        if (self::$sevenZipResolved) {
            return self::$sevenZipBinary;
        }
        self::$sevenZipResolved = true;

        if (DIRECTORY_SEPARATOR === '\\') {
            foreach ([
                'C:\\Program Files\\7-Zip\\7z.exe',
                'C:\\Program Files (x86)\\7-Zip\\7z.exe',
                'C:\\7-Zip\\7z.exe',
            ] as $bin) {
                if (is_file($bin)) {
                    return self::$sevenZipBinary = $bin;
                }
            }
            foreach (['where 7z', 'where 7za'] as $cmd) {
                $out = [];
                $code = 1;
                exec($cmd.' 2>NUL', $out, $code);
                if ($code === 0 && isset($out[0]) && is_file(trim($out[0]))) {
                    return self::$sevenZipBinary = trim($out[0]);
                }
            }
        } else {
            foreach (['7z', '7za', '7zz'] as $cmd) {
                $out = [];
                $code = 1;
                exec('which '.$cmd.' 2>/dev/null', $out, $code);
                if ($code === 0 && isset($out[0]) && is_file(trim($out[0]))) {
                    return self::$sevenZipBinary = trim($out[0]);
                }
            }
        }

        return self::$sevenZipBinary = null;
    }

    private static function runSevenZip(array $args, ?string $cwd = null, int $timeout = 1800): Process
    {
        $bin = self::sevenZipBinary();
        if ($bin === null) {
            throw new \RuntimeException('7-Zip (7z.exe) introuvable. Installez 7-Zip sur le serveur.');
        }

        $process = new Process(array_merge([$bin], $args), $cwd);
        $process->setTimeout($timeout);
        $process->run();

        return $process;
    }

    /** Archive un dossier complet en ZIP chiffré AES-256. */
    public static function createEncryptedZip(string $sourceDir, string $zipPath, string $password): void
    {
        if (is_file($zipPath)) {
            @unlink($zipPath);
        }

        if (self::sevenZipBinary() !== null) {
            $process = self::runSevenZip([
                'a', '-tzip', '-mem=AES256', '-p'.$password, '-y', $zipPath, '*',
            ], rtrim($sourceDir, DIRECTORY_SEPARATOR));

            if (! $process->isSuccessful() || ! is_file($zipPath)) {
                throw new \RuntimeException('Échec chiffrement 7-Zip (AES-256) : '.trim($process->getErrorOutput().' '.$process->getOutput()));
            }

            return;
        }

        if (! class_exists(ZipArchive::class)) {
            throw new \RuntimeException('7-Zip ou l\'extension PHP zip (ZipArchive) est requis pour la sauvegarde.');
        }

        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException("Impossible de créer l'archive : {$zipPath}");
        }

        $sourceDir = rtrim($sourceDir, DIRECTORY_SEPARATOR);
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($sourceDir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST,
        );

        foreach ($iterator as $item) {
            /** @var \SplFileInfo $item */
            $fullPath = $item->getPathname();
            $relative = str_replace('\\', '/', Str::after($fullPath, $sourceDir.DIRECTORY_SEPARATOR));
            if ($item->isDir()) {
                $zip->addEmptyDir($relative);
            } elseif ($zip->addFile($fullPath, $relative) && $zip->setEncryptionName($relative, ZipArchive::EM_AES_256, $password) !== true) {
                $zip->close();
                @unlink($zipPath);
                throw new \RuntimeException("Impossible de chiffrer l'entrée : {$relative}");
            }
        }

        $zip->close();
    }

    /** Archive un fichier unique en ZIP chiffré AES-256. */
    public static function createEncryptedZipFile(string $sourceFile, string $zipPath, string $password, ?string $entryName = null): void
    {
        $entryName = $entryName ?: basename($sourceFile);
        if (is_file($zipPath)) {
            @unlink($zipPath);
        }

        if (self::sevenZipBinary() !== null) {
            $process = self::runSevenZip([
                'a', '-tzip', '-mem=AES256', '-p'.$password, '-y', $zipPath, $entryName,
            ], dirname($sourceFile));

            if (! $process->isSuccessful() || ! is_file($zipPath)) {
                throw new \RuntimeException('Échec chiffrement 7-Zip (AES-256) : '.trim($process->getErrorOutput().' '.$process->getOutput()));
            }

            return;
        }

        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException("Impossible de créer l'archive : {$zipPath}");
        }
        $entry = str_replace('\\', '/', $entryName);
        $zip->addFile($sourceFile, $entry);
        if ($zip->setEncryptionName($entry, ZipArchive::EM_AES_256, $password) !== true) {
            $zip->close();
            @unlink($zipPath);
            throw new \RuntimeException("Impossible de chiffrer l'entrée : {$entry}");
        }
        $zip->close();
    }

    /**
     * Teste et liste une archive (chiffrée ou non) avec 7-Zip.
     *
     * @return array{ok: bool, error: string, entries: list<array{name: string, size: int, is_dir: bool}>}
     */
    public static function testArchiveWith7Zip(string $zipPath, string $password): array
    {
        $test = self::runSevenZip(['t', '-p'.$password, $zipPath], null, 600);
        if (! $test->isSuccessful()) {
            return [
                'ok' => false,
                'error' => trim($test->getErrorOutput().' '.$test->getOutput()),
                'entries' => [],
            ];
        }

        $list = self::runSevenZip(['l', '-slt', '-p'.$password, $zipPath], null, 600);
        $output = str_replace(["\r\n", "\r"], "\n", $list->getOutput());
        $parts = explode("\n----------\n", $output, 2);
        $entryPart = $parts[1] ?? '';
        $entries = [];

        foreach (preg_split("/\n\s*\n/", trim($entryPart)) ?: [] as $block) {
            $data = [];
            foreach (explode("\n", $block) as $line) {
                $pos = strpos($line, ' = ');
                if ($pos !== false) {
                    $data[substr($line, 0, $pos)] = trim(substr($line, $pos + 3));
                }
            }
            $name = isset($data['Path']) ? str_replace('\\', '/', $data['Path']) : '';
            if ($name === '') {
                continue;
            }
            $entries[] = [
                'name' => $name,
                'size' => (int) ($data['Size'] ?? 0),
                'is_dir' => ($data['Folder'] ?? '-') === '+',
            ];
        }

        return ['ok' => true, 'error' => '', 'entries' => $entries];
    }

    /** Extrait un fichier d'une archive et retourne son contenu brut (ou null). */
    public static function extractFileWith7Zip(string $zipPath, string $password, string $entryName): ?string
    {
        $process = self::runSevenZip(['e', '-so', '-p'.$password, $zipPath, $entryName], null, 300);
        if (! $process->isSuccessful()) {
            return null;
        }
        $output = $process->getOutput();

        return $output === '' ? null : $output;
    }

    /**
     * Rotation mensuelle des fichiers ZIP du moteur « system » (et du fallback).
     *
     * Conserve les 2 plus récents du mois courant (écrasement intra-mois) et ne
     * supprime JAMAIS un fichier d'un autre mois : le passage au 01-11-2026
     * n'écrase pas les archives de 10-2026, gardées pour toujours. Les dossiers
     * du site ne servent qu'à regrouper les fichiers par mois (mtime).
     */
    private function pruneOldBackups(string $destination, string $prefix): void
    {
        $keep = BackupRun::RETENTION_PAR_MOIS;
        $moisCourant = (int) date('Ym');
        $fichiers = [];

        foreach (glob($destination.DIRECTORY_SEPARATOR.$prefix.'-*.zip') ?: [] as $path) {
            if (! is_file($path)) {
                continue;
            }

            if ((int) date('Ym', (int) filemtime($path)) !== $moisCourant) {
                continue; // mois clôturé : intouchable
            }

            $fichiers[$path] = (int) filemtime($path);
        }

        if (count($fichiers) <= $keep) {
            return;
        }

        arsort($fichiers); // les plus récents d'abord

        foreach (array_slice(array_keys($fichiers), $keep) as $path) {
            @unlink($path);
        }
    }

    public static function formatBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes.' o';
        }
        if ($bytes < 1024 * 1024) {
            return round($bytes / 1024, 1).' Ko';
        }
        if ($bytes < 1024 * 1024 * 1024) {
            return round($bytes / (1024 * 1024), 1).' Mo';
        }

        return round($bytes / (1024 * 1024 * 1024), 2).' Go';
    }
}
