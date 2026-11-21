<?php

use App\Services\DocumentNumeroSequenceService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Adapte un dump SQL « ancienne version » à la version actuelle de l'application.
 * ==============================================================================
 *
 * Prend en paramètre le fichier de sauvegarde de l'ancien système — un dump SQL
 * (sauvegarde « AMH backup », repli PDO ou mysqldump) ou directement l'archive
 * `.zip` de sauvegarde dans laquelle il se trouve. Ce fichier est importé dans
 * une base **neuve** à laquelle on applique tout ce qui manque pour que le code
 * actuel tourne dessus :
 *
 *   1. analyse du dump (tables, migrations déjà enregistrées, volumétrie) ;
 *   2. comparaison avec database/migrations → liste des migrations manquantes ;
 *   3. import fidèle (aucune donnée réécrite, aucune perte) ;
 *   4. exécution des migrations manquantes (colonnes / tables récentes) ;
 *   5. adaptations de données propres à un changement de machine :
 *        · purge du cache applicatif (clés PDF / render de l'ancienne version) ;
 *        · purge des files d'attente (jobs de l'ancienne installation) ;
 *        · resynchronisation des compteurs de numéros (jamais de baisse) ;
 *        · calcul du hash d'intégrité des IP de la whitelist (nouvelle colonne
 *          integrity_hash : sans lui, SystemAccessGate ignore les IP importées) ;
 *   6. rapport final : volumétrie, compteurs, anomalies détectées, suite à faire.
 *
 * La base source n'est jamais touchée : l'import se fait dans une autre base
 * (par défaut `amh_controle_v2.0`).
 *
 * Usage (depuis backend/) :
 *   php scripts/adapter-dump-nouveau-systeme.php --dry-run
 *   php scripts/adapter-dump-nouveau-systeme.php /chemin/vers/dump.sql
 *   php scripts/adapter-dump-nouveau-systeme.php /chemin/vers/amh-backup-….zip
 *   php scripts/adapter-dump-nouveau-systeme.php dump.sql --base=amh_controle_v3
 *   php scripts/adapter-dump-nouveau-systeme.php sauvegarde.zip --base=amh_controle_v3 --force --ecrire-env
 *
 * Paramètre :
 *   <fichier>           fichier de sauvegarde de l'ancien système : dump .sql ou
 *                       archive .zip de sauvegarde (facultatif :
 *                       backend/database/dump.sql, puis dump.sql à la racine)
 *
 * Options :
 *   --base=nom          base cible (défaut : amh_controle_v2.0) — doit être vide
 *   --host= --port= --user= --password=
 *                       connexion MySQL (défaut : celle de l'application)
 *   --force             recrée la base cible si elle existe déjà (DESTRUCTIF)
 *   --sans-migration    import seulement, sans jouer les migrations
 *   --sans-adaptation   import + migrations, sans purge ni resynchronisation
 *   --ecrire-env        met à jour backend/.env pour pointer sur la base adaptée
 *                       (sauvegarde automatique .env.avant-adaptation-<date>)
 *   --ecrire-secrets    met à jour le fichier de secrets hors projet
 *                       (config/database.php : DB_SECRETS_PATH) — il est
 *                       PRIORITAIRE sur .env, sinon la bascule ne sert à rien
 *   --dry-run           analyse seulement, n'écrit rien
 *   --aide              affiche cette aide
 */

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

// ---------------------------------------------------------------------------
// Options
// ---------------------------------------------------------------------------
$options = [];
$positionnels = [];
foreach (array_slice($argv, 1) as $argument) {
    if (str_starts_with($argument, '--')) {
        $argument = substr($argument, 2);
        $parts = explode('=', $argument, 2);
        $options[$parts[0]] = $parts[1] ?? true;
    } else {
        $positionnels[] = $argument;
    }
}

if (isset($options['aide']) || isset($options['help'])) {
    $source = (string) file_get_contents(__FILE__);
    if (preg_match('#/\*\*(.*?)\*/#s', $source, $m)) {
        echo preg_replace('/^\s*\* ?/m', '', trim($m[1])).PHP_EOL;
    }

    return 0;
}

// Le dump de référence demandé est backend/database/dump.sql ; on garde
// l'ancien emplacement à la racine du projet comme repli.
$dumpParDefaut = is_file(__DIR__.'/../database/dump.sql')
    ? __DIR__.'/../database/dump.sql'
    : __DIR__.'/../../dump.sql';
$dumpPath = $positionnels[0] ?? (is_file($dumpParDefaut) ? $dumpParDefaut : null);

$mysqlConfig = (array) config('database.connections.mysql', []);
$hote      = (string) ($options['host'] ?? $mysqlConfig['host'] ?? '127.0.0.1');
$port      = (int) ($options['port'] ?? $mysqlConfig['port'] ?? 3306);
$utilisateur = (string) ($options['user'] ?? $mysqlConfig['username'] ?? 'root');
$motDePasse  = (string) ($options['password'] ?? $mysqlConfig['password'] ?? '');
$base      = (string) ($options['base'] ?? 'amh_controle_v2.0');

$force          = isset($options['force']);
$dryRun         = isset($options['dry-run']);
$sansMigration  = isset($options['sans-migration']);
$sansAdaptation = isset($options['sans-adaptation']);
$ecrireEnv      = isset($options['ecrire-env']);
$ecrireSecrets  = isset($options['ecrire-secrets']);

$baseActuelle = (string) config('database.connections.mysql.database', '');

// ---------------------------------------------------------------------------
// Helpers
// ---------------------------------------------------------------------------
function echec(string $message): int
{
    fwrite(STDERR, "Erreur : {$message}".PHP_EOL);

    return 1;
}

function octets(float|int $n): string
{
    $n = (float) $n;
    if ($n >= 1024 * 1024) {
        return number_format($n / (1024 * 1024), 1, ',', ' ').' Mo';
    }
    if ($n >= 1024) {
        return number_format($n / 1024, 0, ',', ' ').' Ko';
    }

    return number_format($n, 0, ',', ' ').' octets';
}

/**
 * Extrait l'archive de sauvegarde (« amh-backup-*.zip ») fournie en paramètre et
 * renvoie le chemin du dump SQL qu'elle contient (database/dump.sql ou
 * database/database.sqlite dans un fichier voisin).
 *
 * @return string chemin du dump à utiliser
 */
function extraireArchive(string $archive, bool $dryRun): string
{
    if (! class_exists(ZipArchive::class)) {
        throw new RuntimeException(
            "« {$archive} » est une archive ZIP : l'extension PHP zip est requise pour l'ouvrir.\n"
            .'  Décompressez-la manuellement et passez le fichier dump.sql en paramètre.',
        );
    }

    $zip = new ZipArchive();
    if ($zip->open($archive) !== true) {
        throw new RuntimeException("archive illisible : {$archive}");
    }

    try {
        $noms = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $nom = (string) $zip->getNameIndex($i);
            if ($nom !== '' && ! str_ends_with($nom, '/')) {
                $noms[] = $nom;
            }
        }

        // 1) le dump MySQL attendu
        $candidats = array_values(array_filter($noms, static fn (string $n): bool => strtolower(basename($n)) === 'dump.sql'));

        // 2) sinon la base SQLite de la sauvegarde
        if ($candidats === []) {
            foreach ($noms as $nom) {
                if (preg_match('/\.sqlite3?$/', strtolower($nom))) {
                    $sqlite = $nom;
                    break;
                }
            }

            if (isset($sqlite)) {
                throw new RuntimeException(
                    "l'archive contient une base SQLite (« {$sqlite} »), pas un dump MySQL.\n"
                    ."  Cette base est en SQLite : copiez-la à la place de backend/database/database.sqlite,\n"
                    .'  puis jouez « php artisan migrate --force » (aucune migration à convertir).',
                );
            }

            throw new RuntimeException(
                "aucun « dump.sql » dans l'archive : {$archive}\n"
                .'  Contenu : '.implode(', ', array_slice($noms, 0, 10)),
            );
        }

        $cible = sys_get_temp_dir().DIRECTORY_SEPARATOR.'amh-dump-'.substr(sha1($archive.filemtime($archive)), 0, 10).'.sql';

        if (is_file($cible) && filesize($cible) > 0) {
            echo 'Archive  : '.basename($archive)." (dump déjà extrait : {$cible})\n";

            return $cible;
        }

        if ($dryRun) {
            echo 'Archive  : '.basename($archive).' → dump.sql ('.count($candidats)." candidat(s), extraction nécessaire)\n";
        }

        $entree = $zip->getStream($candidats[0]);
        if ($entree === false) {
            throw new RuntimeException("entrée illisible dans l'archive : {$candidats[0]}");
        }

        $sortie = fopen($cible, 'wb');
        if ($sortie === false) {
            throw new RuntimeException("impossible d'écrire dans {$cible}");
        }

        stream_copy_to_stream($entree, $sortie);
        fclose($sortie);
        fclose($entree);

        echo 'Archive  : '.basename($archive).' → dump extrait ('.octets((float) filesize($cible)).")\n";

        return $cible;
    } finally {
        $zip->close();
    }
}

/**
 * Analyse du dump par lecture de lignes : tables, migrations déjà enregistrées,
 * volumétrie par table. Ne modifie rien.
 *
 * @return array{tables: list<string>, migrations: list<string>, lignes: array<string, int>, statements: int}
 */
function analyserDump(string $path): array
{
    $handle = fopen($path, 'rb');
    if ($handle === false) {
        throw new RuntimeException("Impossible d'ouvrir {$path}");
    }

    $tables = [];
    $migrations = [];
    $lignes = [];
    $statements = 0;

    while (($ligne = fgets($handle)) !== false) {
        $ligne = ltrim($ligne);

        if (preg_match('/^CREATE TABLE `([^`]+)`/i', $ligne, $m)) {
            $tables[] = $m[1];
            $statements++;

            continue;
        }

        if (preg_match('/^INSERT INTO `([^`]+)`/i', $ligne, $m)) {
            $lignes[$m[1]] = ($lignes[$m[1]] ?? 0) + 1;
            $statements++;

            if ($m[1] === 'migrations' && preg_match_all("/'(\d{4}_\d{2}_\d{2}_\d{6}_[A-Za-z0-9_]+)'/", $ligne, $mm)) {
                foreach ($mm[1] as $nom) {
                    $migrations[] = $nom;
                }
            }

            continue;
        }

        if (str_starts_with($ligne, 'DROP TABLE') || str_starts_with($ligne, 'SET ')) {
            $statements++;
        }
    }

    fclose($handle);

    return [
        'tables' => $tables,
        'migrations' => $migrations,
        'lignes' => $lignes,
        'statements' => $statements,
    ];
}

/** @return list<string> */
function migrationsFichiers(): array
{
    $fichiers = glob(database_path('migrations/*.php')) ?: [];

    return array_map(static fn (string $f): string => basename($f, '.php'), $fichiers);
}

/**
 * Découpe un dump en instructions SQL complètes, en respectant les chaînes
 * ('…', "…", `…`) et les échappements par barre oblique inverse.
 *
 * @return Generator<int, string>
 */
function instructions(string $path): Generator
{
    $handle = fopen($path, 'rb');
    if ($handle === false) {
        throw new RuntimeException("Impossible d'ouvrir {$path}");
    }

    $tampon = '';
    $guillemet = null;

    while (($ligne = fgets($handle)) !== false) {
        $nu = trim($ligne);

        // Commentaires et lignes vides : seulement hors d'une instruction.
        if ($tampon === '' && ($nu === '' || str_starts_with($nu, '--') || str_starts_with($nu, '#'))) {
            continue;
        }

        $longueur = strlen($ligne);
        for ($i = 0; $i < $longueur; $i++) {
            $caractere = $ligne[$i];

            if ($guillemet !== null) {
                if ($caractere === '\\' && $guillemet !== '`') {
                    $tampon .= $caractere;
                    if ($i + 1 < $longueur) {
                        $tampon .= $ligne[$i + 1];
                        $i++;
                    }

                    continue;
                }
                if ($caractere === $guillemet) {
                    $guillemet = null;
                }
                $tampon .= $caractere;

                continue;
            }

            if ($caractere === "'" || $caractere === '"' || $caractere === '`') {
                $guillemet = $caractere;
                $tampon .= $caractere;

                continue;
            }

            if ($caractere === ';') {
                $instruction = trim($tampon);
                $tampon = '';
                if ($instruction !== '') {
                    yield $instruction;
                }

                continue;
            }

            $tampon .= $caractere;
        }

        $tampon .= ' ';
    }

    fclose($handle);

    $reste = trim($tampon);
    if ($reste !== '') {
        yield $reste;
    }
}

function pdoMysql(string $hote, int $port, ?string $base, string $utilisateur, string $motDePasse): PDO
{
    $dsn = "mysql:host={$hote};port={$port}";
    if ($base !== null && $base !== '') {
        $dsn .= ";dbname={$base}";
    }

    return new PDO($dsn.';charset=utf8mb4', $utilisateur, $motDePasse, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT => 10,
    ]);
}

/**
 * Met à jour le fichier de secrets hors projet (config/database.php) — il est
 * prioritaire sur .env, donc l'oublier laisse l'application sur l'ancienne base.
 *
 * @return array{sauvegarde: string|null, erreur: string|null}
 */
function ecrireSecrets(string $chemin, string $base, string $hote, int $port, string $utilisateur, string $motDePasse): array
{
    $sauvegarde = null;

    // is_writable() est mis en cache par PHP (résultats obsolètes après une
    // modification de droits) : on teste réellement l'écriture.
    $essai = @fopen($chemin, 'ab');
    if ($essai === false) {
        return [
            'sauvegarde' => null,
            'erreur' => "« {$chemin} » n'est pas modifiable par l'utilisateur courant "
                .'(droits insuffisants : relancez la commande en administrateur, ou modifiez ce fichier à la main).',
        ];
    }
    fclose($essai);

    if (is_file($chemin)) {
        $sauvegarde = $chemin.'.avant-adaptation-'.date('Ymd_His');
        if (! @copy($chemin, $sauvegarde)) {
            return ['sauvegarde' => null, 'erreur' => "impossible de sauvegarder « {$chemin} »."];
        }
    }

    $actuels = is_file($chemin) ? (array) require $chemin : [];

    $contenu = "<?php\n\nreturn [\n";
    foreach ([
        'host' => $hote,
        'port' => $port,
        'database' => $base,
        'username' => $utilisateur,
        'password' => $motDePasse,
    ] as $cle => $valeur) {
        $contenu .= sprintf(
            "    '%s' => %s,\n",
            $cle,
            is_int($valeur) ? (string) $valeur : var_export((string) $valeur, true),
        );
    }

    // Conserve d'éventuelles clés supplémentaires du fichier d'origine.
    foreach ($actuels as $cle => $valeur) {
        if (in_array($cle, ['host', 'port', 'database', 'username', 'password'], true)) {
            continue;
        }
        $contenu .= sprintf("    '%s' => %s,\n", $cle, var_export($valeur, true));
    }

    $contenu .= "];\n";

    // file_put_contents() (temporaire + rename) et le mode « wb » (troncature)
    // sont refusés sur certains dossiers verrouillés (C:\vlc\data) : on ouvre en
    // « cb » (écriture sans troncature) puis on tronque après écriture.
    $flux = @fopen($chemin, 'cb');
    if ($flux === false) {
        return [
            'sauvegarde' => $sauvegarde,
            'erreur' => "écriture refusée dans « {$chemin} » (permissions ou fichier verrouillé).",
        ];
    }

    $octets = @fwrite($flux, $contenu);
    $tronque = @ftruncate($flux, (int) $octets);
    $ferme = @fclose($flux);

    if ($octets === false || $octets < strlen($contenu) || ! $tronque || ! $ferme) {
        return [
            'sauvegarde' => $sauvegarde,
            'erreur' => "écriture incomplète dans « {$chemin} » (permissions ou fichier verrouillé).",
        ];
    }

    return ['sauvegarde' => $sauvegarde, 'erreur' => null];
}

/**
 * Écrit le bloc de connexion dans backend/.env (sauvegarde préalable).
 *
 * @return string chemin de la sauvegarde
 */
function ecrireEnv(string $chemin, string $base, string $hote, int $port, string $utilisateur, string $motDePasse): string
{
    $sauvegarde = $chemin.'.avant-adaptation-'.date('Ymd_His');
    if (is_file($chemin)) {
        copy($chemin, $sauvegarde);
    }

    $contenu = is_file($chemin) ? (string) file_get_contents($chemin) : '';
    $lignes = preg_split('/\R/', $contenu) ?: [];

    $cles = ['DB_CONNECTION_', 'DB_CONNECTION', 'DB_HOST', 'DB_PORT', 'DB_DATABASE', 'DB_USERNAME', 'DB_PASSWORD'];
    $gardees = [];
    foreach ($lignes as $ligne) {
        $estCleConnexion = false;
        foreach ($cles as $cle) {
            // Les lignes commentées sont retirées aussi : elles évitent les doublons.
            if (preg_match('/^\s*#?\s*'.preg_quote($cle, '/').'\s*=/', $ligne)) {
                $estCleConnexion = true;
                break;
            }
        }
        if (! $estCleConnexion) {
            $gardees[] = $ligne;
        }
    }

    while ($gardees !== [] && trim((string) end($gardees)) === '') {
        array_pop($gardees);
    }

    $gardees[] = '';
    $gardees[] = '# Base adaptée depuis un dump SQL le '.date('d/m/Y H:i');
    $gardees[] = 'DB_CONNECTION=mysql';
    $gardees[] = 'DB_HOST='.$hote;
    $gardees[] = 'DB_PORT='.$port;
    $gardees[] = 'DB_DATABASE='.$base;
    $gardees[] = 'DB_USERNAME='.$utilisateur;
    $gardees[] = 'DB_PASSWORD='.$motDePasse;
    $gardees[] = '';

    file_put_contents($chemin, implode(PHP_EOL, $gardees));

    return $sauvegarde;
}

// ---------------------------------------------------------------------------
// Contrôles d'entrée
// ---------------------------------------------------------------------------
if ($dumpPath === null || ! is_file($dumpPath)) {
    return echec(
        "fichier de sauvegarde introuvable.\n"
        ."  Indiquez le chemin du fichier : php scripts/adapter-dump-nouveau-systeme.php database/dump.sql\n"
        ."  Accepté : un dump SQL (.sql), ou l'archive de sauvegarde (.zip) dans laquelle il se trouve.\n"
        .'  (sans paramètre, le script cherche backend/database/dump.sql puis dump.sql à la racine)',
    );
}

if (! preg_match('/^[A-Za-z0-9_.\-]{1,64}$/', $base)) {
    return echec("nom de base invalide « {$base} » (lettres, chiffres, point, tiret et _ uniquement).");
}

// Archive de sauvegarde (.zip) fournie en paramètre : on en extrait le dump.
$archiveFournie = strtolower(pathinfo($dumpPath, PATHINFO_EXTENSION)) === 'zip' || str_starts_with((string) file_get_contents($dumpPath, false, null, 0, 4), "PK\x03\x04");

if ($archiveFournie) {
    try {
        $dumpPath = extraireArchive($dumpPath, $dryRun);
    } catch (Throwable $e) {
        return echec($e->getMessage());
    }
}

try {
    $analyse = analyserDump($dumpPath);
} catch (Throwable $e) {
    return echec($e->getMessage());
}

if ($analyse['tables'] === []) {
    return echec(
        "aucune table CREATE TABLE trouvée dans {$dumpPath} — ce fichier n'est pas un dump MySQL exploitable.\n"
        .'  Attendu : un export .sql (mysqldump ou sauvegarde « AMH backup ») ou son archive .zip.',
    );
}

$fichiers = migrationsFichiers();
$dejaEnBase = $analyse['migrations'];
$manquantes = array_values(array_diff($fichiers, $dejaEnBase));
$orphelines = array_values(array_diff($dejaEnBase, $fichiers));

echo "Dump     : {$dumpPath}\n";
echo 'Taille   : '.octets((float) filesize($dumpPath))."\n";
echo 'Contenu  : '.count($analyse['tables']).' tables, '.number_format($analyse['statements'], 0, ',', ' ')." instructions\n";
echo 'Base     : '.$base.' (MySQL '.$hote.':'.$port.', utilisateur '.$utilisateur.")\n";
echo 'Migrations enregistrées dans le dump : '.count($dejaEnBase)."\n";

if ($analyse['lignes']['demandes'] ?? 0) {
    echo 'Demandes : '.number_format((int) $analyse['lignes']['demandes'], 0, ',', ' ')."\n";
}

if ($manquantes !== []) {
    echo 'Migrations à appliquer : '.count($manquantes)."\n";
    foreach ($manquantes as $nom) {
        echo '  + '.$nom."\n";
    }
} else {
    echo "Migrations à appliquer : aucune (base déjà à jour)\n";
}

if ($orphelines !== []) {
    echo 'Migrations sans fichier (ignorées par Laravel) : '.implode(', ', $orphelines)."\n";
}

// Le fichier de secrets hors projet (prioritaire sur .env) doit pointer sur la
// même base, sinon la bascule de l'application ne servirait à rien.
$fichierSecretsInfo = (string) env('DB_SECRETS_PATH');
if ($fichierSecretsInfo === '') {
    $fichierSecretsInfo = PHP_OS_FAMILY === 'Windows'
        ? (string) (env('DB_SECRETS_PATH_WINDOWS') ?: 'C:\\vlc\\data\\.database-secrets.php')
        : (string) (env('DB_SECRETS_PATH_LINUX') ?: '/etc/amh-secrets/.database-secrets.php');
}

if (is_file($fichierSecretsInfo) && is_readable($fichierSecretsInfo)) {
    $baseSecretsInfo = (string) (((array) require $fichierSecretsInfo)['database'] ?? '');
    if ($baseSecretsInfo !== '' && ! hash_equals($baseSecretsInfo, $base)) {
        echo 'Fichier de secrets : '.$fichierSecretsInfo."\n";
        echo "  [attention] il désigne la base « {$baseSecretsInfo} » — prioritaire sur .env.\n";
        echo "  La bascule exigera --ecrire-secrets (ou --base={$baseSecretsInfo}).\n";
    }
}

if ($dryRun) {
    echo "\n[--dry-run] Analyse terminée — aucune écriture effectuée.\n";

    return 0;
}

echo "\n";

// ---------------------------------------------------------------------------
// [1/5] Connexion au serveur MySQL et préparation de la base cible
// ---------------------------------------------------------------------------
echo "[1/5] Préparation de la base cible\n";

// Fichier de secrets hors projet (config/database.php) : il est PRIORITAIRE sur
// backend/.env. S'il désigne une autre base, l'application n'utilisera jamais la
// base adaptée — on le signale explicitement au lieu de laisser un piège.
$fichierSecrets = (string) env('DB_SECRETS_PATH');
if ($fichierSecrets === '') {
    $fichierSecrets = PHP_OS_FAMILY === 'Windows'
        ? (string) (env('DB_SECRETS_PATH_WINDOWS') ?: 'C:\\vlc\\data\\.database-secrets.php')
        : (string) (env('DB_SECRETS_PATH_LINUX') ?: '/etc/amh-secrets/.database-secrets.php');
}

if (is_file($fichierSecrets) && is_readable($fichierSecrets)) {
    $secrets = (array) require $fichierSecrets;
    $baseSecrets = (string) ($secrets['database'] ?? '');

    if ($baseSecrets !== '' && ! hash_equals($baseSecrets, $base)) {
        if (strcasecmp($baseSecrets, $base) === 0) {
            // Sur un hôte Windows, MySQL ne distingue pas la casse : ce n'est
            // qu'un risque d'incohérence d'affichage.
            echo "  · [attention] fichier de secrets : « {$baseSecrets} » au lieu de « {$base} »"
                ." (MySQL Windows ne distingue pas la casse)\n";
        } elseif ($ecrireSecrets) {
            echo "  · fichier de secrets : « {$baseSecrets} » → « {$base} » (mis à jour en fin d'exécution)\n";
        } else {
            return echec(
                "le fichier de secrets « {$fichierSecrets} » désigne la base « {$baseSecrets} ».\n"
                ."  Il est prioritaire sur backend/.env : c'est « {$baseSecrets} » qui serait utilisée, pas « {$base} ».\n"
                .'  Deux solutions :'."\n"
                ."    1) relancer avec --ecrire-secrets (le script met à jour ce fichier, sauvegarde préalable) ;\n"
                ."    2) adapter avec le nom réellement configuré : --base={$baseSecrets}",
            );
        }
    }

    if (! is_array($secrets) || $secrets === []) {
        echo "  · [attention] fichier de secrets illisible (le .env sera utilisé)\n";
    }
}
try {
    $admin = pdoMysql($hote, $port, null, $utilisateur, $motDePasse);
} catch (Throwable $e) {
    return echec(
        "connexion MySQL impossible ({$hote}:{$port}, utilisateur {$utilisateur}) : "
        .$e->getMessage()."\n  Vérifiez --host / --port / --user / --password.",
    );
}

$existe = (bool) $admin->query('SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = '.$admin->quote($base))->fetchColumn();

if ($existe) {
    $nbTables = (int) $admin->query(
        'SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = '.$admin->quote($base),
    )->fetchColumn();

    if ($base === $baseActuelle) {
        echo "  · [attention] « {$base} » est la base utilisée actuellement par l'application\n";
    }

    if (! $force) {
        return echec(
            "la base « {$base} » existe déjà ({$nbTables} table(s)).\n"
            ."  Choisissez un autre nom (--base=...) ou relancez avec --force pour la recréer (perte de son contenu).",
        );
    }

    $admin->exec('DROP DATABASE `'.$base.'`');
    echo "  · base existante supprimée (--force)\n";
}

$admin->exec('CREATE DATABASE `'.$base.'` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
echo "  · base « {$base} » créée (utf8mb4 / utf8mb4_unicode_ci)\n";

try {
    $pdo = pdoMysql($hote, $port, $base, $utilisateur, $motDePasse);
} catch (Throwable $e) {
    return echec('connexion à la base cible impossible : '.$e->getMessage());
}

// ---------------------------------------------------------------------------
// [2/5] Import
// ---------------------------------------------------------------------------
echo "\n[2/5] Import du dump (fidèle : aucune valeur réécrite)\n";

$pdo->exec('SET FOREIGN_KEY_CHECKS=0');

$total = 0;
$debut = microtime(true);
$dernierAffichage = 0;

try {
    foreach (instructions($dumpPath) as $sql) {
        // LOCK/UNLOCK TABLES d'un dump mysqldump : inutile ici (import mono-client).
        if (preg_match('/^(LOCK|UNLOCK)\s+TABLES\b/i', $sql)) {
            continue;
        }

        // MySQL impose un COMMIT implicite sur les DDL : on les exécute hors
        // transaction, et on regroupe les écritures de données par paquets.
        if (! preg_match('/^(INSERT|REPLACE|UPDATE)\s/i', $sql)) {
            if ($pdo->inTransaction()) {
                $pdo->commit();
            }
            $pdo->exec($sql);
            $total++;

            continue;
        }

        if (! $pdo->inTransaction()) {
            $pdo->beginTransaction();
        }

        $pdo->exec($sql);
        $total++;

        if ($total % 500 === 0) {
            $pdo->commit();

            if ($total - $dernierAffichage >= 5000) {
                $dernierAffichage = $total;
                printf("\r  · %s instructions…", number_format($total, 0, ',', ' '));
            }
        }
    }

    if ($pdo->inTransaction()) {
        $pdo->commit();
    }
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    $pdo->exec('SET FOREIGN_KEY_CHECKS=1');

    return echec(
        'import interrompu à l\'instruction '.($total + 1).' : '.$e->getMessage()."\n"
        .'  La base « '.$base.' » est incomplète : relancez avec --force pour la recréer.',
    );
}

$pdo->exec('SET FOREIGN_KEY_CHECKS=1');

printf(
    "\r  · %s instructions importées en %.1f s%s",
    number_format($total, 0, ',', ' '),
    microtime(true) - $debut,
    PHP_EOL,
);

$tablesImportees = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
echo '  · '.count($tablesImportees).' tables présentes'.PHP_EOL;

// ---------------------------------------------------------------------------
// [3/5] Migrations manquantes
// ---------------------------------------------------------------------------
echo "\n[3/5] Mise à niveau du schéma (migrations)\n";

// Connexion dédiée : le reste de l'application (modèles, services, migrations)
// travaille sur la base adaptée sans toucher à la base courante.
config([
    'database.connections.dump_import' => [
        'driver' => 'mysql',
        'host' => $hote,
        'port' => $port,
        'database' => $base,
        'username' => $utilisateur,
        'password' => $motDePasse,
        'charset' => 'utf8mb4',
        'collation' => 'utf8mb4_unicode_ci',
        'prefix' => '',
        'strict' => true,
        'engine' => null,
    ],
    'database.default' => 'dump_import',
]);
DB::purge('dump_import');

if ($sansMigration) {
    echo "  · ignoré (--sans-migration)\n";
} else {
    try {
        $code = Artisan::call('migrate', ['--force' => true, '--database' => 'dump_import']);
        $sortie = trim(Artisan::output());
        foreach (preg_split('/\R/', $sortie) ?: [] as $ligne) {
            if (trim($ligne) !== '') {
                echo '  · '.trim($ligne).PHP_EOL;
            }
        }
        if ($code !== 0) {
            return echec('les migrations ont échoué (code '.$code.').');
        }
    } catch (Throwable $e) {
        return echec(
            'les migrations ont échoué : '.$e->getMessage()."\n"
            .'  La base « '.$base.' » contient les données mais son schéma est incomplet.',
        );
    }

    // Vérification : plus aucune migration en attente ?
    $appliquees = DB::connection('dump_import')->table('migrations')->pluck('migration')->all();
    $restantes = array_values(array_diff(migrationsFichiers(), $appliquees));
    if ($restantes !== []) {
        echo '  · [attention] migrations encore en attente : '.implode(', ', $restantes).PHP_EOL;
    } else {
        echo "  · schéma à jour (aucune migration en attente)\n";
    }
}

// ---------------------------------------------------------------------------
// [4/5] Adaptations de données (cache, files d'attente, compteurs)
// ---------------------------------------------------------------------------
echo "\n[4/5] Adaptations de données\n";

if ($sansAdaptation) {
    echo "  · ignoré (--sans-adaptation)\n";
} else {
    $connexion = DB::connection('dump_import');

    // 1) Cache applicatif : les clés de l'ancienne installation ne doivent pas
    //    resservir (notamment le cache des PDF, dont les gabarits ont changé).
    foreach (['cache', 'cache_locks'] as $tableCache) {
        try {
            $n = $connexion->table($tableCache)->count();
            if ($n > 0) {
                $connexion->table($tableCache)->truncate();
                printf("  · cache « %s » purgé (%d entrée(s) de l'ancienne version)%s", $tableCache, $n, PHP_EOL);
            }
        } catch (Throwable $e) {
            echo '  · [avertissement] purge de « '.$tableCache.' » impossible : '.$e->getMessage().PHP_EOL;
        }
    }

    // 2) Files d'attente : les jobs en attente appartiennent à l'ancienne
    //    installation (classes et payloads qui peuvent ne plus exister).
    foreach (['jobs', 'job_batches'] as $tableFile) {
        try {
            $n = $connexion->table($tableFile)->count();
            if ($n > 0) {
                $connexion->table($tableFile)->truncate();
                printf("  · file d'attente « %s » purgée (%d élément(s))%s", $tableFile, $n, PHP_EOL);
            }
        } catch (Throwable $e) {
            echo '  · [avertissement] purge de « '.$tableFile.' » impossible : '.$e->getMessage().PHP_EOL;
        }
    }

    // 3) Compteurs de numéros : ils sont toujours calculés avec
    //    max(compteur, maximum réel en base) + 1 par l'application, donc un
    //    compteur trop bas ne peut pas produire de doublon. On le remonte
    //    simplement au maximum réel pour que les aperçus (« prochain numéro »)
    //    soient justes. La valeur n'est jamais abaissée.
    try {
        $annees = $connexion->table('demandes')
            ->selectRaw('DISTINCT YEAR(date_demande) AS annee')
            ->orderBy('annee')
            ->pluck('annee')
            ->filter()
            ->map(static fn ($a): int => (int) $a)
            ->all();

        $remontes = 0;

        foreach ($annees as $annee) {
            foreach (DocumentNumeroSequenceService::managedDocumentTypes() as $type) {
                try {
                    $avant = DocumentNumeroSequenceService::lastAllocated($type, $annee);
                    $reel = DocumentNumeroSequenceService::maxFromExistingDemandes($type, $annee);
                    if ($reel > $avant) {
                        DocumentNumeroSequenceService::setLastNum($type, $annee, $reel);
                        printf(
                            "  · compteur %s/%d : %d → %d (aligné sur le maximum réel)%s",
                            $type,
                            $annee,
                            $avant,
                            $reel,
                            PHP_EOL,
                        );
                        $remontes++;
                    }
                } catch (Throwable $e) {
                    echo '  · [avertissement] compteur '.$type.'/'.$annee.' : '.$e->getMessage().PHP_EOL;
                }
            }

            try {
                $avant = DocumentNumeroSequenceService::lastAllocatedDemande($annee);
                $reel = DocumentNumeroSequenceService::maxDemandeSequenceFromDb($annee);
                if ($reel > $avant) {
                    DocumentNumeroSequenceService::setLastNumDemande($annee, $reel);
                    printf("  · compteur demande/%d : %d → %d (aligné sur le maximum réel)%s", $annee, $avant, $reel, PHP_EOL);
                    $remontes++;
                }
            } catch (Throwable $e) {
                echo '  · [avertissement] compteur demande/'.$annee.' : '.$e->getMessage().PHP_EOL;
            }
        }

        if ($remontes === 0) {
            echo "  · compteurs de numéros déjà cohérents\n";
        }
    } catch (Throwable $e) {
        echo '  · [avertissement] resynchronisation des compteurs impossible : '.$e->getMessage().PHP_EOL;
    }

    // 4) Hash d'intégrité des IP : la nouvelle colonne integrity_hash est ajoutée
    //    par une migration, mais les lignes importées d'un ancien dump n'ont pas
    //    de hash. SystemAccessGate ignore toute IP dont le hash est absent ou
    //    invalide — sans ce backfill, la whitelist importée serait inopérante.
    try {
        if (! Schema::connection('dump_import')->hasTable('ip_whitelist_entries')
            || ! Schema::connection('dump_import')->hasColumn('ip_whitelist_entries', 'integrity_hash')) {
            echo "  · hash d'intégrité IP : table/colonne absente (rien à faire)\n";
        } else {
            $sansHash = $connexion->table('ip_whitelist_entries')
                ->whereNull('integrity_hash')
                ->get(['id', 'ip_address']);

            $nbHashes = 0;
            foreach ($sansHash as $entree) {
                try {
                    $connexion->table('ip_whitelist_entries')
                        ->where('id', $entree->id)
                        ->update([
                            'integrity_hash' => \App\Models\IpWhitelistEntry::generateHash((string) $entree->ip_address),
                        ]);
                    $nbHashes++;
                } catch (Throwable $e) {
                    echo '  · [avertissement] hash IP '.$entree->ip_address.' : '.$e->getMessage().PHP_EOL;
                }
            }

            printf("  · hash d'intégrité IP : %d entrée(s) calculée(s) sur %d ligne(s) sans hash%s", $nbHashes, $sansHash->count(), PHP_EOL);
        }
    } catch (Throwable $e) {
        echo '  · [avertissement] backfill du hash IP impossible : '.$e->getMessage().PHP_EOL;
    }
}

// ---------------------------------------------------------------------------
// [5/5] Rapport final
// ---------------------------------------------------------------------------
echo "\n[5/5] Vérification\n";

$connexion = DB::connection('dump_import');

$compte = static function (string $table) use ($connexion): int {
    try {
        return (int) $connexion->table($table)->count();
    } catch (Throwable $e) {
        return -1;
    }
};

$importants = ['users', 'clients', 'vehicules', 'chronotachygraphes', 'demandes', 'interventions', 'validations', 'photos_documents', 'historique_demandes'];
foreach ($importants as $table) {
    $n = $compte($table);
    printf("  · %-22s %s%s", $table, $n < 0 ? 'absente' : number_format($n, 0, ',', ' '), PHP_EOL);
}

// Compteurs de numéros (aperçu).
echo "\n  Numéros — dernier alloué / prochain :\n";
$annee = (int) date('Y');
foreach (DocumentNumeroSequenceService::managedDocumentTypes() as $type) {
    try {
        $dernier = DocumentNumeroSequenceService::lastAllocated($type, $annee);
        printf("    %-32s %5d → %d%s", $type, $dernier, $dernier + 1, PHP_EOL);
    } catch (Throwable $e) {
        // ignore
    }
}
$dernierDemande = DocumentNumeroSequenceService::lastAllocatedDemande($annee);
printf("    %-32s %5d → %d%s", 'demande', $dernierDemande, $dernierDemande + 1, PHP_EOL);

// Anomalies à connaître avant de basculer l'application.
$anomalies = [];

$incoherentes = (int) $connexion->table('demandes')
    ->whereRaw("CAST(SUBSTRING_INDEX(numero_demande, '/', -1) AS UNSIGNED) <> YEAR(date_demande)")
    ->count();
if ($incoherentes > 0) {
    $anomalies[] = $incoherentes.' demande(s) dont le millésime du N° diffère de l\'année de date_demande'
        .' (normal pour des demandes de démonstration ; gêne la commande demandes:regroup-ods)';
}

$clones = (int) $connexion->table('demandes')->where('wizard_metadata', 'like', '%"demo_clone"%')->count();
if ($clones > 0) {
    $anomalies[] = $clones.' demande(s) de démonstration détectée(s) → php scripts/clone-demandes-demo.php'
        .' (renumérotation + nettoyage de l\'ancienne installation)';
}

$legacy = (int) $connexion->table('demandes')->where('wizard_metadata', 'like', '%"demo_legacy_render"%')->count();
if ($legacy > 0) {
    $anomalies[] = $legacy.' demande(s) portant le drapeau « demo_legacy_render » de l\'ancien script';
}

$echecs = $compte('failed_jobs');
if ($echecs > 0) {
    $anomalies[] = $echecs.' job(s) en échec conservé(s) depuis l\'ancienne installation (tableau de bord admin)';
}

$photos = $compte('photos_documents');
if ($photos > 0) {
    $anomalies[] = $photos.' document(s) photo : les fichiers ne sont PAS dans le dump .sql'
        .' → copier backend/storage/app/public/ (photos, signatures, centre-assets)';
}

if ($anomalies === []) {
    echo "\n  Anomalies : aucune\n";
} else {
    echo "\n  Anomalies / points d'attention :\n";
    foreach ($anomalies as $anomalie) {
        echo '   - '.$anomalie.PHP_EOL;
    }
}

// Bascule éventuelle des identifiants (fichier de secrets puis .env).
$secretsEcrits = false;

if ($ecrireSecrets && is_file($fichierSecrets)) {
    $resultat = ecrireSecrets($fichierSecrets, $base, $hote, $port, $utilisateur, $motDePasse);
    $secretsEcrits = $resultat['erreur'] === null;

    if ($secretsEcrits) {
        echo "\n  fichier de secrets mis à jour → database={$base}\n";
        if ($resultat['sauvegarde'] !== null) {
            echo '  sauvegarde : '.$resultat['sauvegarde'].PHP_EOL;
        }
    } else {
        echo "\n  [attention] fichier de secrets non mis à jour : ".$resultat['erreur'].PHP_EOL;
        echo "  l'application restera connectée à l'ancienne base tant que ce fichier n'est pas modifié :\n";
        echo "    'database' => '{$base}',\n";
    }
} elseif ($ecrireSecrets) {
    echo "\n  [information] aucun fichier de secrets détecté — la configuration vient de backend/.env\n";
}

if ($ecrireEnv) {
    $envPath = base_path('.env');
    $sauvegarde = ecrireEnv($envPath, $base, $hote, $port, $utilisateur, $motDePasse);
    echo "\n  .env mis à jour → DB_DATABASE={$base}\n";
    echo '  sauvegarde : '.$sauvegarde.PHP_EOL;
}

if ($ecrireEnv || $secretsEcrits) {
    try {
        Artisan::call('optimize:clear');
        echo "  caches applicatifs vidés (config comprise)\n";
    } catch (Throwable $e) {
        echo '  [avertissement] optimize:clear : '.$e->getMessage().PHP_EOL;
    }
} else {
    echo "\n  Pour basculer l'application sur cette base, les DEUX sources doivent pointer dessus :\n";
    echo '    1) fichier de secrets '.($fichierSecrets !== '' ? $fichierSecrets : '(config/database.php)').' :'."\n";
    echo "         'database' => '{$base}',\n";
    echo '    2) backend/.env :'."\n";
    echo "         DB_CONNECTION=mysql\n";
    echo '         DB_HOST='.$hote."\n";
    echo '         DB_PORT='.$port."\n";
    echo '         DB_DATABASE='.$base."\n";
    echo '         DB_USERNAME='.$utilisateur."\n";
    echo "         DB_PASSWORD=(votre mot de passe)\n";
    echo "    puis : php artisan optimize:clear\n";
    echo "    (ou relancez le script avec --ecrire-secrets --ecrire-env)\n";
}

echo "\nBase adaptée prête : {$base}\n";

return 0;
