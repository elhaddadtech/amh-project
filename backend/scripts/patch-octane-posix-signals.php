<?php

/**
 * Correctifs laravel/octane pour Windows : constantes POSIX (pcntl), binaire RoadRunner rr.exe.
 * Exécuté après composer install/update (voir composer.json).
 *
 * @see https://github.com/laravel/octane/pull/1108
 */
declare(strict_types=1);

$base = dirname(__DIR__).'/vendor/laravel/octane/src';

if (! is_dir($base)) {
    fwrite(STDERR, "[patch-octane] vendor/laravel/octane absent, skip.\n");

    exit(0);
}

$patches = [
    'Commands/Concerns/InteractsWithServers.php' => [
        <<<'OLD'
    public function getSubscribedSignals(): array
    {
        return [SIGINT, SIGTERM, SIGHUP];
    }
OLD
        ,
        <<<'NEW'
    public function getSubscribedSignals(): array
    {
        if (! extension_loaded('pcntl') || ! defined('SIGINT') || ! defined('SIGTERM') || ! defined('SIGHUP')) {
            return [];
        }

        return [\SIGINT, \SIGTERM, \SIGHUP];
    }
NEW
    ],
    'RoadRunner/ServerProcessInspector.php' => [
        'return (bool) $this->posix->kill($masterProcessId, SIGTERM);',
        'return (bool) $this->posix->kill($masterProcessId, defined(\'SIGTERM\') ? \\SIGTERM : 15);',
    ],
    // Windows n'a pas l'extension posix : la vérification « process running »
    // (signal 0) plante. On teste réellement le PID avec tasklist afin qu'un
    // fichier d'état périmé ne bloque pas le prochain démarrage.
    'RoadRunner/ServerProcessInspector.php#alive' => [
        <<<'OLD'
        return $masterProcessId && $this->posix->kill($masterProcessId, 0);
OLD
        ,
        <<<'NEW'
        if (! extension_loaded('posix')) {
            if (! $masterProcessId) {
                return false;
            }
            if (DIRECTORY_SEPARATOR !== '\\') {
                return true;
            }

            $output = [];
            @exec('tasklist /FI "PID eq '.(int) $masterProcessId.'" /NH 2>NUL', $output);

            return ! empty($output) && str_contains(implode("\n", $output), (string) $masterProcessId);
        }

        return (bool) ($masterProcessId && $this->posix->kill($masterProcessId, 0));
NEW
    ],
    // L'arrêt du serveur utilise aussi posix_kill() : sur Windows, taskkill.
    'RoadRunner/ServerProcessInspector.php#stop' => [
        <<<'OLD'
        return (bool) $this->posix->kill($masterProcessId, defined('SIGTERM') ? \SIGTERM : 15);
OLD
        ,
        <<<'NEW'
        if (! extension_loaded('posix') && DIRECTORY_SEPARATOR === '\\') {
            $output = [];
            @exec('taskkill /PID '.(int) $masterProcessId.' /T /F 2>NUL', $output, $code);

            return $code === 0;
        }

        return $this->posix->kill($masterProcessId, defined('SIGTERM') ? \SIGTERM : 15);
NEW
    ],
    'Swoole/ServerProcessInspector.php' => [
        '$this->dispatcher->signal((int) $masterProcessId, SIGUSR1);',
        '$this->dispatcher->signal((int) $masterProcessId, defined(\'SIGUSR1\') ? \\SIGUSR1 : 10);',
    ],
    'Swoole/ServerProcessInspector.php#2' => [
        '$this->dispatcher->signal((int) $processId, SIGKILL);',
        '$this->dispatcher->signal((int) $processId, defined(\'SIGKILL\') ? \\SIGKILL : 9);',
    ],
    'Swoole/SignalDispatcher.php' => [
        '$this->extension->dispatchProcessSignal($processId, SIGTERM);',
        '$this->extension->dispatchProcessSignal($processId, defined(\'SIGTERM\') ? \\SIGTERM : 15);',
    ],
    'Swoole/Actions/EnsureRequestsDontExceedMaxExecutionTime.php' => [
        '$this->extension->dispatchProcessSignal($row[\'worker_pid\'], SIGKILL);',
        '$this->extension->dispatchProcessSignal($row[\'worker_pid\'], defined(\'SIGKILL\') ? \\SIGKILL : 9);',
    ],
    'RoadRunner/Concerns/FindsRoadRunnerBinary.php' => [
        <<<'OLD'
        if (file_exists(base_path('rr'))) {
            return base_path('rr');
        }

        if (! is_null($roadRunnerBinary = (new ExecutableFinder)->find('rr', null, [base_path()]))) {
OLD
        ,
        <<<'NEW'
        if (file_exists(base_path('rr'))) {
            return base_path('rr');
        }

        if (DIRECTORY_SEPARATOR === '\\' && file_exists(base_path('rr.exe'))) {
            return base_path('rr.exe');
        }

        if (! is_null($roadRunnerBinary = (new ExecutableFinder)->find('rr', null, [base_path()]))) {
NEW
    ],
    'Commands/Concerns/InstallsRoadRunnerDependencies.php#chmod' => [
        <<<'OLD'
        chmod(base_path('rr'), 0755);

        $this->line('');
OLD
        ,
        <<<'NEW'
        $rrPath = is_file(base_path('rr.exe')) ? base_path('rr.exe') : base_path('rr');

        if (is_file($rrPath)) {
            @chmod($rrPath, 0755);
        }

        $this->line('');
NEW
    ],
    'Commands/Concerns/InstallsRoadRunnerDependencies.php#return' => [
        <<<'OLD'
            copy(__DIR__.'/../stubs/rr.yaml', base_path('.rr.yaml'));
        }

        return base_path('rr');
    }

    /**
     * Ensure the RoadRunner binary installed in your project meets Octane requirements.
OLD
        ,
        <<<'NEW'
            copy(__DIR__.'/../stubs/rr.yaml', base_path('.rr.yaml'));
        }

        return $this->findRoadRunnerBinary() ?? base_path('rr');
    }

    /**
     * Ensure the RoadRunner binary installed in your project meets Octane requirements.
NEW
    ],
];

$count = 0;
foreach ($patches as $rel => [$old, $new]) {
    $path = $base.'/'.preg_replace('/#.*$/', '', $rel);
    if (! is_file($path)) {
        continue;
    }
    $contents = file_get_contents($path);
    if ($contents === false || ! str_contains($contents, $old)) {
        continue;
    }
    $updated = str_replace($old, $new, $contents, $replaced);
    if ($replaced > 0) {
        file_put_contents($path, $updated);
        $count += $replaced;
    }
}

if ($count > 0) {
    fwrite(STDOUT, "[patch-octane] {$count} remplacement(s) appliqué(s) dans vendor/laravel/octane.\n");
}

exit(0);
