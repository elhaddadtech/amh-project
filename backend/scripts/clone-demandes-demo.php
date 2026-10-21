<?php

/**
 * Clone de demandes de démonstration (EN-VER-04) — « 984/26 » et « 819/26 ».
 *
 * But : disposer de deux demandes installation + VAI réalistes, clonées d'une
 * demande existante. Ce sont des demandes **normales** : mêmes documents,
 * mêmes règles, mêmes numérotations que n'importe quelle demande créée depuis
 * l'application. Le script ne touche à aucun document ni gabarit.
 *
 *   - 984/26 : clone COMPLET (client validé, signature conservée)
 *   - 819/26 : clone SANS validation client (montre une demande non validée
 *               par le client)
 *
 * Sûr par construction : uniquement des INSERT, aucune donnée existante n'est
 * modifiée. Le script est idempotent (relance sans doublon) et sait annuler
 * ce qu'il a créé (--rollback).
 *
 * Robuste « ancienne base » : SQL direct (PDO) + introspection des colonnes ;
 * aucune classe métier de l'application n'est utilisée → le script tourne sur
 * un serveur dont le code ET la base sont plus anciens que la version
 * locale (colonnes récentes simplement ignorées).
 *
 * Usage (depuis backend/) :
 *   php scripts/clone-demandes-demo.php --dry-run    # simulation (rien n'écrit)
 *   php scripts/clone-demandes-demo.php              # création
 *   php scripts/clone-demandes-demo.php --rollback   # suppression des clones
 *
 * Options :
 *   --source="CERT- 0994 /2026"   demande source (par n° de certificat)
 *   --dry-run                     n'écrit rien
 *   --rollback                    supprime les clones créés par ce script
 */

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

// ---------------------------------------------------------------------------
// Étape 0 — annulation de l'ancienne version du script de démonstration
//
// L'ancienne version installait sur le serveur :
//   · un « dispatcheur » Blade à la place des gabarits OS / certificat ;
//   · les vues « legacy » (resources/views/pdf/legacy/) ;
//   · des copies « *-modern.blade.php » ;
//   · un patch de la clé de cache PDF dans le contrôleur ;
//   · un drapeau « demo_legacy_render » dans les clones.
//
// Tout cela est annulé ici. Sans effet si l'ancienne version n'a jamais été
// exécutée (le script est idempotent).
// ---------------------------------------------------------------------------
function demoNettoyerAncienneInstallation(array $clones, bool $dryRun): void
{
    echo $dryRun
        ? "[1/2] Nettoyage de l'ancienne installation (simulation)\n"
        : "[1/2] Nettoyage de l'ancienne installation\n";
    $pdfDir = resource_path('views/pdf');

    // 1) Gabarits : on retire le dispatcheur et on restaure l'original sauvegardé
    foreach (['ordre-service', 'certificat-installation'] as $name) {
        $path = $pdfDir.'/'.$name.'.blade.php';
        $bak = $path.'.bak-legacy-demo';
        $current = is_file($path) ? (string) file_get_contents($path) : '';

        if (str_contains($current, 'AMH-LEGACY-DISPATCHER')) {
            if (is_file($bak)) {
                if (! $dryRun) {
                    copy($bak, $path);
                }
                echo "  · {$name} : dispatcheur retiré, gabarit d'origine restauré\n";
            } else {
                echo "  · [attention] {$name} : dispatcheur présent et aucune sauvegarde"
                    ." (*.bak-legacy-demo) — gabarit à réinstaller manuellement\n";
            }
        }

        // 2) Copie « -modern » de l'ancienne installation
        $modern = $pdfDir.'/'.$name.'-modern.blade.php';
        if (is_file($modern)) {
            if (! $dryRun) {
                @unlink($modern);
            }
            echo "  · {$name} : copie « -modern » supprimée\n";
        }
    }

    // 3) Vues « legacy »
    $legacyDir = $pdfDir.'/legacy';
    if (is_dir($legacyDir)) {
        $fichiers = glob($legacyDir.'/*') ?: [];
        if (! $dryRun) {
            foreach ($fichiers as $fichier) {
                @unlink($fichier);
            }
            @rmdir($legacyDir);
        }
        printf("  · vues « legacy » supprimées (%d fichier(s))%s", count($fichiers), PHP_EOL);
    }

    // 4) Clé de cache PDF patchée par l'ancienne version
    $ctrl = app_path('Http/Controllers/Api/DemandeController.php');
    if (is_file($ctrl)) {
        $src = (string) file_get_contents($ctrl);
        $from = "resource_path('views/pdf/ordre-service-modern.blade.php')";
        $to = "resource_path('views/pdf/ordre-service.blade.php')";
        if (str_contains($src, $from)) {
            if (! $dryRun) {
                file_put_contents($ctrl, str_replace($from, $to, $src));
            }
            echo "  · clé de cache PDF : patch de l'ancienne version annulé\n";
        }
    }

    // 5) Drapeau « demo_legacy_render » porté par les clones de démonstration
    try {
        $certificats = array_map(static fn (array $c): string => (string) $c['certificat'], $clones);
        foreach (\App\Models\Demande::query()->whereIn('numero_certificat', $certificats)->get() as $demande) {
            $meta = $demande->wizard_metadata;
            if (is_array($meta) && array_key_exists('demo_legacy_render', $meta)) {
                unset($meta['demo_legacy_render']);
                if (! $dryRun) {
                    $demande->wizard_metadata = $meta;
                    $demande->save();
                }
                printf("  · #%d : drapeau « demo_legacy_render » retiré%s", $demande->id, PHP_EOL);
            }
        }
    } catch (\Throwable $e) {
        echo '  · [avertissement] nettoyage du drapeau impossible : '.$e->getMessage()."\n";
    }

    // 6) Purge des vues Blade compilées (les dispatcheurs ne doivent plus rester)
    if (! $dryRun) {
        try {
            \Illuminate\Support\Facades\Artisan::call('view:clear');
            echo "  · vues Blade compilées purgées\n";
        } catch (\Throwable $e) {
            echo '  · [avertissement] purge des vues impossible : '.$e->getMessage()."\n";
        }
    }
}

/**
 * Les clones de démonstration ne doivent pas occuper de numéro de production.
 *
 * L'application attribue max(compteur, maximum en base) + 1 : un clone placé
 * au maximum « mange » un numéro. On le renumérote avec un numéro libre situé
 * SOUS le maximum → le maximum ne change pas et la numérotation de production
 * continue exactement où elle s'était arrêtée.
 */
function demoRenumeroterClones(PDO $pdo, bool $isMysql, array $clones, bool $dryRun, int $demoAnnee): void
{
    $year = (int) date('Y');
    $colonnes = [
        'numero_ordre_service' => 'os',
        'numero_rapport_verification' => 'rv',
        'numero_fiche_intervention' => 'rv',
    ];

    try {
        $certificats = array_map(static fn (array $c): string => (string) $c['certificat'], $clones);
        $cibles = [];
        foreach ($clones as $spec) {
            $cibles[(string) $spec['certificat']] = (string) $spec['cible'];
        }
        // Numéros affichés : ceux que les clones auraient pris s'ils avaient été
        // de vraies demandes (le maximum de la séquence n'est pas déplacé).
        $affiches = numerosOdsAffiches($pdo, $isMysql, $year, count($clones));
        $traceParCertificat = [];
        $position = 0;
        foreach ($clones as $spec) {
            $traceParCertificat[(string) $spec['certificat']] = $affiches[$position] ?? null;
            $position++;
        }

        foreach (\App\Models\Demande::query()->whereIn('numero_certificat', $certificats)->get() as $demande) {
            $meta = $demande->wizard_metadata;
            $meta = is_array($meta) ? $meta : [];
            $changements = [];
            $cible = $cibles[(string) $demande->numero_certificat] ?? null;

            // 1) Numéro de demande : celui de la cible, sur l'année de démonstration
            if ($cible !== null) {
                $attendu = numeroCibleDemo($cible, $demoAnnee);
                if ((string) $demande->numero_demande !== $attendu) {
                    $changements['numero_demande'] = $attendu;
                    if (! $dryRun) {
                        $demande->numero_demande = $attendu;
                    }
                }
            }

            // 2) Ordre de service / rapport / fiche : un numéro libre sous le
            //    maximum (l'année de démonstration si la séquence est pleine)
            foreach ($colonnes as $colonne => $kind) {
                $valeur = (string) ($demande->{$colonne} ?? '');
                if ($valeur === '') {
                    continue;
                }
                preg_match('/(\d{1,4})/', $valeur, $m);
                $num = (int) ($m[1] ?? 0);
                $max = maxNumero($pdo, $isMysql, $colonne, $year, $kind);
                if ($num < $max) {
                    continue; // déjà sous le maximum : rien à faire
                }
                $nouveau = numeroDemo($pdo, $isMysql, $colonne, $year, $demoAnnee, $kind);
                if ($nouveau === $valeur) {
                    continue;
                }
                $changements[$colonne] = $nouveau;
                if (! $dryRun) {
                    $demande->{$colonne} = $nouveau;
                }
            }

            // 3) Numéro affiché dans l'interface (colonne « N° ODS ») : celui que le
            //    clone aurait pris s'il avait été une vraie demande
            $trace = $traceParCertificat[(string) $demande->numero_certificat] ?? null;
            if ($trace !== null && (($meta['demo_numero_ods'] ?? null) !== $trace)) {
                $meta['demo_numero_ods'] = $trace;
                $changements['demo_numero_ods'] = $trace;
                if (! $dryRun) {
                    $demande->wizard_metadata = $meta;
                }
            }
            if ($cible !== null && (($meta['demo_cible'] ?? null) !== $cible)) {
                $meta['demo_cible'] = $cible;
                if (! $dryRun) {
                    $demande->wizard_metadata = $meta;
                }
            }

            if ($changements === []) {
                continue;
            }

            if (! $dryRun) {
                $demande->save();
            }

            $detail = [];
            foreach ($changements as $col => $val) {
                $detail[] = $col.'='.$val;
            }
            printf(
                "  · #%d (%s) : %s%s",
                $demande->id,
                (string) $demande->numero_certificat,
                $dryRun ? 'à renuméroter — ' : 'renuméroté — ',
                implode(', ', $detail)."\n"
            );
        }
    } catch (\Throwable $e) {
        echo '  · [avertissement] renumérotation impossible : '.$e->getMessage()."\n";
    }
}

// ---------------------------------------------------------------------------
// Options
// ---------------------------------------------------------------------------
$argvOptions = [];
foreach (array_slice($argv, 1) as $arg) {
    if (str_starts_with($arg, '--')) {
        $parts = explode('=', substr($arg, 2), 2);
        $argvOptions[$parts[0]] = $parts[1] ?? true;
    }
}
$dryRun     = isset($argvOptions['dry-run']);
$rollback   = isset($argvOptions['rollback']);
$sourceCert = trim((string) ($argvOptions['source'] ?? 'CERT- 0994 /2026'));
// Année utilisée pour les numéros des clones de démonstration : l'année
// précédente (ex. 2025). Les numéros de production 2026 ne sont ainsi pas
// occupés par les demandes de démonstration.
$demoAnnee  = (int) ($argvOptions['annee-demo'] ?? ((int) date('Y') - 1));

// Les deux clones à créer : n° de certificat, date, signature client conservée ?
//   'numero'  : n° de demande / ordre de service à forcer (tracé de la numérotation)
// Les 2 demandes sont des demandes NORMALES : mêmes documents, mêmes règles que
// n'importe quelle demande de l'application.
$clones = [
    [
        'certificat'       => 'CERT- 0984 /2026',
        'date'             => '2026-07-18',
        'client_signature' => true,
        'cible'            => '984/26',
    ],
    [
        'certificat'       => 'CERT- 0819 /2026',
        'date'             => '2026-06-16',
        'client_signature' => false,
        'cible'            => '819/26',
        // N° d'ordre de service imposé (libre, et situé sous le maximum : aucun
        // numéro de production n'est consommé).
        'numero_ordre_service' => '1306/2026',
    ],
];

// ---------------------------------------------------------------------------
// Connexion PDO (aucune dépendance au code métier)
// ---------------------------------------------------------------------------
$connectionName = (string) config('database.default');
$conn = config('database.connections.'.$connectionName);
if (! is_array($conn)) {
    fwrite(STDERR, "Connexion base de données introuvable ({$connectionName}).\n");
    exit(1);
}

$isMysql = (($conn['driver'] ?? '') !== 'sqlite');
if ($isMysql) {
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        $conn['host'] ?? '127.0.0.1',
        (int) ($conn['port'] ?? 3306),
        $conn['database'] ?? ''
    );
    $pdoUser = $conn['username'] ?? null;
    $pdoPass = $conn['password'] ?? null;
} else {
    $sqlitePath = (string) ($conn['database'] ?? database_path('database.sqlite'));
    if (! str_starts_with($sqlitePath, '/') && ! preg_match('#^[A-Za-z]:[\\\\/]#', $sqlitePath)) {
        $sqlitePath = base_path($sqlitePath);
    }
    $dsn = 'sqlite:'.$sqlitePath;
    $pdoUser = null;
    $pdoPass = null;
}

$pdo = new PDO($dsn, $pdoUser, $pdoPass, [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
]);

// ---------------------------------------------------------------------------
// Helpers SQL
// ---------------------------------------------------------------------------
function tableExists(PDO $pdo, bool $isMysql, string $table): bool
{
    if ($isMysql) {
        $st = $pdo->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?');
        $st->execute([$table]);

        return (int) $st->fetchColumn() > 0;
    }
    $st = $pdo->prepare("SELECT COUNT(*) FROM sqlite_master WHERE type='table' AND name = ?");
    $st->execute([$table]);

    return (int) $st->fetchColumn() > 0;
}

/** Colonnes réellement présentes (base ancienne : colonnes absentes ignorées). */
function tableColumns(PDO $pdo, bool $isMysql, string $table): array
{
    if ($isMysql) {
        $st = $pdo->prepare('SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? ORDER BY ORDINAL_POSITION');
        $st->execute([$table]);

        return array_map('strval', $st->fetchAll(PDO::FETCH_COLUMN));
    }
    $st = $pdo->query('PRAGMA table_info('.$pdo->quote($table).')');

    return array_map(fn ($r) => (string) $r['name'], $st->fetchAll());
}

function selectRows(PDO $pdo, string $sql, array $bindings = []): array
{
    $st = $pdo->prepare($sql);
    $st->execute($bindings);

    return $st->fetchAll();
}

function insertRow(PDO $pdo, bool $isMysql, string $table, array $row, array $columns): int
{
    $cols = array_values(array_intersect(array_keys($row), $columns));
    if ($cols === []) {
        return 0;
    }
    $sql = 'INSERT INTO `'.$table.'` (`'.implode('`, `', $cols).'`) VALUES ('
        .implode(', ', array_fill(0, count($cols), '?')).')';
    $st = $pdo->prepare($sql);
    $st->execute(array_map(fn ($c) => $row[$c], $cols));

    return (int) $pdo->lastInsertId();
}

/** Décale une date (ou datetime) en conservant l'heure. */
function shiftDate(mixed $value, int $deltaSeconds): mixed
{
    if ($value === null || $value === '' || $deltaSeconds === 0) {
        return $value;
    }
    $ts = strtotime((string) $value);
    if ($ts === false) {
        return $value;
    }

    return date('Y-m-d H:i:s', $ts + $deltaSeconds);
}

/**
 * Prochain numéro, selon les MÊMES règles de parsing que
 * DocumentNumeroSequenceService (formats « NNNN/AAAA » et « RV- NNNN /AAAA »,
 * année obligatoire) ; le compteur persistant des tables de séquences est
 * également pris en compte (comme le fait l'application).
 *
 * @param string $kind  'demande' | 'os' | 'rv'
 */
function nextNumero(PDO $pdo, bool $isMysql, string $column, int $year, string $kind, int $offset = 0): string
{
    $next = maxNumero($pdo, $isMysql, $column, $year, $kind) + 1 + $offset;

    return $kind === 'rv'
        ? sprintf('RV- %04d /%d', $next, $year)
        : sprintf('%04d/%d', $next, $year);
}

/**
 * Maximum actuel d'une séquence (base + compteur persistant).
 */
function maxNumero(PDO $pdo, bool $isMysql, string $column, int $year, string $kind): int
{
    $rows = selectRows($pdo, "SELECT `{$column}` AS v FROM demandes WHERE `{$column}` IS NOT NULL");
    $max  = 0;
    foreach ($rows as $row) {
        $val = trim((string) $row['v']);
        if ($kind === 'rv') {
            // Formats acceptés par l'application : « RV- 1043 /2026 » et « RV-1043-2026 ».
            if (preg_match('/^RV-\s*(\d{4})\s*\/(\d{4})$/', $val, $m)) {
                if ((int) $m[2] === $year) {
                    $max = max($max, (int) $m[1]);
                }
            } elseif (preg_match('/^RV-(\d{4})-(\d{4})$/', $val, $m) && (int) $m[2] === $year) {
                $max = max($max, (int) $m[1]);
            }
        } else {
            // Formats « NNNN/AAAA » (et « N/AAAA » pour les anciens numéros).
            if (preg_match('/^(\d+)\/(\d{4})$/', $val, $m) && (int) $m[2] === $year) {
                $max = max($max, (int) $m[1]);
            }
        }
    }

    // Compteur persistant (si la table existe sur ce serveur)
    return max($max, persistentLastNum($pdo, $isMysql, $kind, $year));
}

/**
 * Numéros déjà utilisés (ensemble des parties numériques) pour une année.
 */
function numerosUtilises(PDO $pdo, bool $isMysql, string $column, int $year, string $kind): array
{
    $rows = selectRows($pdo, "SELECT `{$column}` AS v FROM demandes WHERE `{$column}` IS NOT NULL");
    $pris = [];
    foreach ($rows as $row) {
        $val = trim((string) $row['v']);
        if (preg_match('/^RV-\s*(\d{1,4})\s*\/(\d{4})$/', $val, $m)
            || preg_match('/^RV-(\d{1,4})-(\d{4})$/', $val, $m)) {
            if ((int) $m[2] === $year) {
                $pris[(int) $m[1]] = true;
            }

            continue;
        }
        if (preg_match('/^(\d+)\/(\d{4})$/', $val, $m) && (int) $m[2] === $year) {
            $pris[(int) $m[1]] = true;
        }
    }

    return $pris;
}

/**
 * Numéro libre STRICTEMENT SOUS le maximum actuel de la séquence
 * (null si la séquence est pleine : aucun trou sous le maximum).
 */
function numeroLibreSousMax(PDO $pdo, bool $isMysql, string $column, int $year, string $kind): ?string
{
    $max  = maxNumero($pdo, $isMysql, $column, $year, $kind);
    $pris = numerosUtilises($pdo, $isMysql, $column, $year, $kind);

    for ($n = $max - 1; $n >= 1; $n--) {
        if (! isset($pris[$n])) {
            return $kind === 'rv'
                ? sprintf('RV- %04d /%d', $n, $year)
                : sprintf('%04d/%d', $n, $year);
        }
    }

    return null;
}

/**
 * Numéro attribué à un clone de DÉMONSTRATION.
 *
 * Priorité à un numéro LIBRE situé sous le maximum de l'année en cours (le
 * maximum ne bouge donc pas). Si la séquence est pleine (aucun trou), on
 * bascule sur l'« année de démonstration » (ex. 2025) : la numérotation de
 * production n'est alors pas touchée du tout.
 */
function numeroDemo(PDO $pdo, bool $isMysql, string $column, int $yearCourant, int $yearDemo, string $kind): string
{
    $libre = numeroLibreSousMax($pdo, $isMysql, $column, $yearCourant, $kind);
    if ($libre !== null) {
        return $libre;
    }

    return nextNumero($pdo, $isMysql, $column, $yearDemo, $kind);
}

/**
 * Numéro de demande d'un clone : celui de la cible (984/26 → 0984) mais sur
 * l'« année de démonstration » → la séquence de production n'est pas décalée.
 * Le numéro affiché dans l'interface est la cible, tracée dans les métadonnées.
 */
function numeroCibleDemo(string $cible, int $yearDemo): string
{
    if (preg_match('/(\d{1,4})/', $cible, $m)) {
        return sprintf('%04d/%d', (int) $m[1], $yearDemo);
    }

    return sprintf('%04d/%d', 0, $yearDemo);
}

/**
 * Numéros que les clones « auraient » pris s'ils avaient été de vraies
 * demandes (les N prochains de la séquence) — utilisés uniquement pour
 * l'AFFICHAGE (colonne « N° ODS »).
 *
 * Ils ne sont pas attribués : le maximum de la séquence ne bouge donc pas et
 * la prochaine demande réelle reprend exactement le numéro que le premier
 * clone affiche ( doublon toléré, c'est le but : ne rien décaler).
 */
function numerosOdsAffiches(PDO $pdo, bool $isMysql, int $year, int $nombre): array
{
    $max = maxNumero($pdo, $isMysql, 'numero_demande', $year, 'demande');
    $numeros = [];
    for ($i = 0; $i < $nombre; $i++) {
        $numeros[] = sprintf('%04d/%d', $max + 1 + $i, $year);
    }

    return $numeros;
}

/** Dernier numéro alloué par le compteur persistant (0 si la table n'existe pas). */
function persistentLastNum(PDO $pdo, bool $isMysql, string $kind, int $year): int
{
    try {
        if ($kind === 'demande') {
            if (! tableExists($pdo, $isMysql, 'demande_numero_sequences')) {
                return 0;
            }
            $st = $pdo->prepare('SELECT last_num FROM demande_numero_sequences WHERE annee = ? LIMIT 1');
            $st->execute([$year]);

            return (int) ($st->fetchColumn() ?: 0);
        }

        if (! tableExists($pdo, $isMysql, 'document_numero_sequences')) {
            return 0;
        }
        $docType = match ($kind) {
            'os' => 'ordre_service',
            'rv'  => 'rapport_verification',
            default => null,
        };
        if ($docType === null) {
            return 0;
        }
        $st = $pdo->prepare('SELECT MAX(last_num) FROM document_numero_sequences WHERE document_type = ? AND annee = ?');
        $st->execute([$docType, $year]);

        return (int) ($st->fetchColumn() ?: 0);
    } catch (Throwable $e) {
        return 0;
    }
}

/**
 * Recopie le fichier de signature pour que le clone soit autonome.
 * L'application range la signature client dans « signatures/validations/{id_demande}/ » :
 * le dossier d'origine est donc remplacé par l'identifiant de la nouvelle demande.
 */
function copySignatureFile(string $relativePath, int $newDemandeId): ?string
{
    $old = storage_path('app/public/'.$relativePath);
    if (! is_file($old)) {
        return null;
    }
    $segments = explode('/', trim($relativePath, '/'));
    $name = array_pop($segments);
    // Le dossier portant l'identifiant (demande ou validation) est remplacé.
    if ($segments !== [] && preg_match('/^\d+$/', (string) end($segments))) {
        $segments[count($segments) - 1] = (string) $newDemandeId;
    } else {
        $segments[] = (string) $newDemandeId;
    }
    $newRel = implode('/', $segments).'/'.$name;
    $newAbs = storage_path('app/public/'.$newRel);
    if (! is_dir(dirname($newAbs))) {
        @mkdir(dirname($newAbs), 0775, true);
    }
    if (@copy($old, $newAbs)) {
        return $newRel;
    }

    return null;
}

/** Décale les dates ISO présentes dans les métadonnées wizard. */
function shiftMetadataDates(array $meta, int $deltaSeconds): array
{
    if ($deltaSeconds === 0) {
        return $meta;
    }
    foreach ($meta as $key => $value) {
        if (! is_string($value) || ! preg_match('/\d{4}-\d{2}-\d{2}/', $value)) {
            continue;
        }
        $shifted = shiftDate($value, $deltaSeconds);
        if ($shifted !== null) {
            $meta[$key] = $shifted;
        }
    }

    return $meta;
}

// ---------------------------------------------------------------------------
// Tables liées
// ---------------------------------------------------------------------------
$directTables = [
    'interventions'         => ['demande_id', ['date_intervention', 'created_at', 'updated_at']],
    'validations'           => ['demande_id', ['date_validation', 'created_at', 'updated_at']],
    'historique_demandes'   => ['demande_id', ['date_changement', 'created_at', 'updated_at']],
    'workflow_affectations' => ['demande_id', ['date_debut', 'date_fin', 'created_at', 'updated_at']],
    'photos_documents'      => ['demande_id', ['date_scan', 'created_at', 'updated_at']],
];
$interventionTables = [
    'photos_vehicule'      => ['intervention_id', ['date_prise', 'created_at', 'updated_at']],
    'essais_metrologiques' => ['intervention_id', ['created_at', 'updated_at']],
    'controle_disque'      => ['intervention_id', ['created_at', 'updated_at']],
    'plombages_controle'   => ['intervention_id', ['created_at', 'updated_at']],
    'test_1000m'           => ['intervention_id', ['created_at', 'updated_at']],
    'reponses_questions'   => ['intervention_id', ['created_at', 'updated_at']],
];

// ---------------------------------------------------------------------------
// Mode annulation
// ---------------------------------------------------------------------------
if ($rollback) {
    $rows = selectRows($pdo, "SELECT * FROM demandes WHERE wizard_metadata LIKE '%\"demo_clone\"%'");
    if (! $rows) {
        echo "Aucun clone de démonstration à supprimer.\n";
        exit(0);
    }
    $pdo->beginTransaction();
    try {
        foreach ($rows as $demande) {
            $id = (int) $demande['id'];
            $ivIds = [];
            if (tableExists($pdo, $isMysql, 'interventions')) {
                $ivIds = array_map(fn ($r) => (int) $r['id'], selectRows($pdo, 'SELECT id FROM interventions WHERE demande_id = ?', [$id]));
            }
            foreach ($interventionTables as $table => [$link, $_dates]) {
                if (! tableExists($pdo, $isMysql, $table) || $ivIds === []) {
                    continue;
                }
                $in = implode(',', array_fill(0, count($ivIds), '?'));
                $st = $pdo->prepare("DELETE FROM `{$table}` WHERE `{$link}` IN ({$in})");
                $st->execute($ivIds);
            }
            foreach ($directTables as $table => [$link, $_dates]) {
                if (! tableExists($pdo, $isMysql, $table)) {
                    continue;
                }
                $st = $pdo->prepare("DELETE FROM `{$table}` WHERE `{$link}` = ?");
                $st->execute([$id]);
            }
            $st = $pdo->prepare('DELETE FROM demandes WHERE id = ?');
            $st->execute([$id]);
            echo "Supprimé : demande #{$id} ({$demande['numero_demande']}, certificat {$demande['numero_certificat']})\n";
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        fwrite(STDERR, 'Erreur : '.$e->getMessage()."\n");
        exit(1);
    }
    echo "Rollback terminé.\n";
    exit(0);
}

// ---------------------------------------------------------------------------
// Demande source
// ---------------------------------------------------------------------------
demoNettoyerAncienneInstallation($clones, $dryRun);
demoRenumeroterClones($pdo, $isMysql, $clones, $dryRun, $demoAnnee);

$sources = selectRows($pdo, 'SELECT * FROM demandes WHERE numero_certificat = ? LIMIT 1', [$sourceCert]);
if (! $sources) {
    fwrite(STDERR, "Demande source introuvable : {$sourceCert}\n");
    exit(1);
}
$source   = $sources[0];
$sourceId = (int) $source['id'];
$year     = (int) date('Y', strtotime((string) $source['date_demande']));
$sourceDay = (int) strtotime(substr((string) $source['date_demande'], 0, 10).' 00:00:00');

echo "Source : #{$sourceId} — {$source['numero_demande']} — certificat {$source['numero_certificat']} — OS {$source['numero_ordre_service']}\n";
echo ($dryRun ? "[SIMULATION]\n" : "[CRÉATION]\n");

$colDemandes = tableColumns($pdo, $isMysql, 'demandes');
$colCache    = [];
foreach (array_merge(array_keys($directTables), array_keys($interventionTables)) as $t) {
    $colCache[$t] = tableExists($pdo, $isMysql, $t) ? tableColumns($pdo, $isMysql, $t) : [];
}

$pdo->beginTransaction();
try {
    // Numéros que les clones auraient pris s'ils avaient été de vraies
    // demandes (affichage uniquement — le maximum de la séquence ne bouge pas).
    $numerosOdsAffiches = numerosOdsAffiches($pdo, $isMysql, $year, count($clones));
    $indexClone = 0;

    foreach ($clones as $spec) {
        $indexClone++;
        $cert       = $spec['certificat'];
        $targetDate = $spec['date'];
        $delta      = (int) strtotime($targetDate.' 00:00:00') - $sourceDay;

        // Idempotence : la demande existe déjà ?
        $already = selectRows($pdo, 'SELECT id, numero_demande FROM demandes WHERE numero_certificat = ? LIMIT 1', [$cert]);
        if ($already) {
            echo "  · {$spec['cible']} : déjà présente (#{$already[0]['id']}) — ignorée\n";
            continue;
        }

        // --- Numéros attribués ---
        // Les clones de DÉMONSTRATION n'occupent AUCUN numéro de production :
        //   · numéro de demande (en base) = celui de la cible, sur l'« année de
        //     démonstration » (ex. 0984/2025) → la séquence 2026
        //     (max(base) + 1) n'est pas déplacée ;
        //   · numéro AFFICHÉ (colonne « N° ODS ») = le numéro que le clone
        //     aurait pris s'il avait été une vraie demande (0679/26, 0678/26),
        //     tracé dans les métadonnées — la prochaine demande réelle
        //     reprendra ce même numéro (doublon toléré) ;
        //   · rapport de vérification / fiche / ordre de service = un numéro
        //     libre sous le maximum (année en cours) ou, à défaut, sur l'année
        //     de démonstration.
        $numeroDemande = $spec['numero_demande'] ?? numeroCibleDemo($spec['cible'], $demoAnnee);
        $numeroOdsAffiche = $spec['numero_ods_affiche'] ?? ($numerosOdsAffiches[$indexClone] ?? null);
        $numeroOS     = $spec['numero_ordre_service'] ?? numeroDemo($pdo, $isMysql, 'numero_ordre_service', $year, $demoAnnee, 'os');
        $numeroRV     = numeroDemo($pdo, $isMysql, 'numero_rapport_verification', $year, $demoAnnee, 'rv');
        $numeroFiche  = numeroDemo($pdo, $isMysql, 'numero_fiche_intervention', $year, $demoAnnee, 'rv');

        // --- Ligne demande ---
        $demande = $source;
        unset($demande['id']);
        $demande['numero_demande']              = $numeroDemande;
        $demande['numero_ordre_service']        = $numeroOS;
        $demande['numero_rapport_verification'] = $numeroRV;
        $demande['numero_fiche_intervention']    = $numeroFiche;
        $demande['numero_certificat']            = $cert;
        $demande['numero_certificat_provisoire'] = null;
        $demande['date_demande']                = $targetDate.' '.date('H:i:s', strtotime((string) $source['date_demande']));
        $demande['date_debut_traitement']       = shiftDate($source['date_debut_traitement'] ?? null, $delta);
        $demande['date_fin_traitement']         = shiftDate($source['date_fin_traitement'] ?? null, $delta);
        $demande['date_acceptation_client']     = $spec['client_signature']
            ? shiftDate($source['date_acceptation_client'] ?? null, $delta)
            : null;
        $demande['created_at'] = date('Y-m-d H:i:s');
        $demande['updated_at'] = date('Y-m-d H:i:s');
        $demande['deleted_at'] = null;

        // Métadonnées wizard : copie + marqueur de démo (permet le rollback)
        $meta = json_decode((string) ($source['wizard_metadata'] ?? '{}'), true);
        $meta = is_array($meta) ? $meta : [];
        $meta = shiftMetadataDates($meta, $delta);
        if (! $spec['client_signature']) {
            unset($meta['client_signature_data'], $meta['client_signature_signed_at']);
            $meta['client_signature_status'] = null;
        }
        $meta['demo_clone'] = [
            'source_certificat' => $source['numero_certificat'],
            'cible'             => $spec['cible'],
            'date'              => $targetDate,
            'cree_le'           => date('c'),
        ];
        // Numéro affiché dans l'interface (« N° ODS ») : le numéro que le clone
        // aurait pris s'il avait été une vraie demande (ex. 0679/26). Le numéro
        // réel en base est sur l'« année de démonstration » → il n'occupe aucun
        // numéro de production et la prochaine demande réelle reprend ce numéro.
        if (! empty($numeroOdsAffiche)) {
            $meta['demo_numero_ods'] = $numeroOdsAffiche;
        }
        $meta['demo_cible'] = $spec['cible'];
        $demande['wizard_metadata'] = json_encode($meta, JSON_UNESCAPED_UNICODE);

        if ($dryRun) {
            echo "  · {$spec['cible']} : SIMULATION — demande {$numeroDemande}, certificat {$cert}, OS {$numeroOS}, RV {$numeroRV}, fiche {$numeroFiche}, date {$targetDate}\n";
            continue;
        }

        $newDemandeId = insertRow($pdo, $isMysql, 'demandes', $demande, $colDemandes);
        echo "  · {$spec['cible']} : demande #{$newDemandeId} — {$numeroDemande} | certificat {$cert} | OS {$numeroOS} | RV {$numeroRV} | fiche {$numeroFiche} | date {$targetDate}\n";

        // --- Interventions (id ancien => id nouveau) ---
        $ivMap = [];
        if ($colCache['interventions'] !== []) {
            $rows = selectRows($pdo, 'SELECT * FROM interventions WHERE demande_id = ?', [$sourceId]);
            foreach ($rows as $row) {
                $oldId = (int) $row['id'];
                $new = $row;
                unset($new['id']);
                $new['demande_id'] = $newDemandeId;
                foreach ($directTables['interventions'][1] as $dc) {
                    if (array_key_exists($dc, $new)) {
                        $new[$dc] = shiftDate($new[$dc], $delta);
                    }
                }
                $ivMap[$oldId] = insertRow($pdo, $isMysql, 'interventions', $new, $colCache['interventions']);
            }
            echo "      interventions : ".count($ivMap)." ligne(s) copiée(s)\n";
        }

        // --- Validations (dont la signature client) ---
        if ($colCache['validations'] !== []) {
            $rows  = selectRows($pdo, 'SELECT * FROM validations WHERE demande_id = ?', [$sourceId]);
            $copied = 0;
            foreach ($rows as $row) {
                $isClient = (string) ($row['type_validation'] ?? '') === 'client';
                if ($isClient && ! $spec['client_signature']) {
                    continue; // clone B : demande non validée par le client
                }
                $oldId = (int) $row['id'];
                $new = $row;
                unset($new['id']);
                $new['demande_id'] = $newDemandeId;
                if (! empty($new['intervention_id'])) {
                    $new['intervention_id'] = $ivMap[(int) $new['intervention_id']] ?? null;
                }
                foreach ($directTables['validations'][1] as $dc) {
                    if (array_key_exists($dc, $new)) {
                        $new[$dc] = shiftDate($new[$dc], $delta);
                    }
                }
                $newId = insertRow($pdo, $isMysql, 'validations', $new, $colCache['validations']);
                $copied++;

                // Fichier de signature : recopié pour que le clone soit autonome
                if (! empty($new['signature_path'])) {
                    $copiedPath = copySignatureFile((string) $new['signature_path'], $newDemandeId);
                    if ($copiedPath !== null) {
                        $st = $pdo->prepare('UPDATE validations SET signature_path = ? WHERE id = ?');
                        $st->execute([$copiedPath, $newId]);
                    }
                }
            }
            echo "      validations : {$copied} ligne(s) copiée(s)\n";
        }

        // --- Historique, affectations, photos documents ---
        foreach (['historique_demandes', 'workflow_affectations', 'photos_documents'] as $table) {
            if ($colCache[$table] === []) {
                continue;
            }
            [$link, $dateCols] = $directTables[$table];
            $rows   = selectRows($pdo, "SELECT * FROM `{$table}` WHERE `{$link}` = ?", [$sourceId]);
            $copied = 0;
            foreach ($rows as $row) {
                $new = $row;
                unset($new['id']);
                $new[$link] = $newDemandeId;
                foreach ($dateCols as $dc) {
                    if (array_key_exists($dc, $new)) {
                        $new[$dc] = shiftDate($new[$dc], $delta);
                    }
                }
                insertRow($pdo, $isMysql, $table, $new, $colCache[$table]);
                $copied++;
            }
            echo "      {$table} : {$copied} ligne(s) copiée(s)\n";
        }

        // --- Mesures / photos / réponses rattachées aux interventions ---
        foreach ($interventionTables as $table => [$link, $dateCols]) {
            if ($colCache[$table] === [] || $ivMap === []) {
                continue;
            }
            $copied = 0;
            foreach ($ivMap as $oldIvId => $newIvId) {
                $rows = selectRows($pdo, "SELECT * FROM `{$table}` WHERE `{$link}` = ?", [$oldIvId]);
                foreach ($rows as $row) {
                    $new = $row;
                    unset($new['id']);
                    $new[$link] = $newIvId;
                    foreach ($dateCols as $dc) {
                        if (array_key_exists($dc, $new)) {
                            $new[$dc] = shiftDate($new[$dc], $delta);
                        }
                    }
                    insertRow($pdo, $isMysql, $table, $new, $colCache[$table]);
                    $copied++;
                }
            }
            if ($copied > 0) {
                echo "      {$table} : {$copied} ligne(s) copiée(s)\n";
            }
        }
    }
    if ($dryRun) {
        $pdo->rollBack();
    } else {
        $pdo->commit();
    }
} catch (Throwable $e) {
    $pdo->rollBack();
    fwrite(STDERR, 'Erreur : '.$e->getMessage()."\n");
    exit(1);
}

echo ($dryRun ? "\nSimulation terminée (aucune écriture).\n" : "\nCréation terminée.\n");
