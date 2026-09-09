<?php

/**
 * Déplacer la date de saisie (date_demande / created_at) d'une plage de demandes.
 * ==============================================================================
 *
 * Change UNIQUEMENT la date de saisie / création d'une demande, sans toucher au
 * statut, aux affectations, aux documents ni aux autres données.
 *
 * Les numéros acceptés sont cherchés dans DEUX colonnes :
 *   - numero_demande  (format 0216/2026)
 *   - numero_certificat (format CERT- 0216 /2026)
 *
 * Accepte :
 *   - une seule demande   : "0216/26"
 *   - une liste           : "0216/26,0218/26"
 *   - une plage           : "0216/26-0217/26"  (toutes les demandes entre les deux bornes)
 *
 * Date cible : "31/08/2026" (jj/mm/aaaa) ou "2026-08-31" (aaaa-mm-jj).
 * L'heure d'origine de chaque demande est préservée (seule la date change).
 *
 * USAGE (depuis le dossier backend/) :
 *   php scripts/set-date-demandes.php "<range>" "<date>"            # SIMULATION
 *   php scripts/set-date-demandes.php "<range>" "<date>" --apply    # APPLICATION RÉELLE
 *
 * Exemples :
 *   php scripts/set-date-demandes.php "0216/26-0217/26" "31/08/2026"
 *   php scripts/set-date-demandes.php "0216/26-0217/26" "31/08/2026" --apply
 *   php scripts/set-date-demandes.php "0217/26" "2026-08-31" --apply
 *   php scripts/set-date-demandes.php "1146/26-1153/26" "01/09/2026" --apply
 */

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Demande;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

$dryRun = ! in_array('--apply', $argv, true);

$positional = array_values(array_filter($argv, fn ($a) => $a !== '--apply'));
$range = trim((string) ($positional[1] ?? ''));
$date  = trim((string) ($positional[2] ?? ''));

echo "==============================================================\n";
echo $dryRun
    ? " MODE SIMULATION (aucune ecriture) — ajouter --apply pour appliquer\n"
    : " MODE APPLICATION REELLE\n";
echo "==============================================================\n\n";

if ($range === '' || $date === '') {
    fwrite(STDERR, "Usage: php scripts/set-date-demandes.php \"<range>\" \"<date>\" [--apply]\n");
    fwrite(STDERR, "Ex.  : php scripts/set-date-demandes.php \"0216/26-0217/26\" \"31/08/2026\" --apply\n");
    exit(1);
}

$target = parseDate($date);
if ($target === null) {
    fwrite(STDERR, "Date cible invalide : \"{$date}\" (utilisez jj/mm/aaaa ou aaaa-mm-jj).\n");
    exit(1);
}

$pairs = expandPairs($range);
if ($pairs === null) {
    exit(1);
}

$numerosDemande    = [];
$numerosCertificat = [];
foreach ($pairs as [$seq, $year]) {
    $numerosDemande[]    = sprintf('%04d/%d', $seq, $year);
    $numerosCertificat[] = sprintf('CERT- %04d /%d', $seq, $year);
}

$demandes = Demande::query()
    ->where(function ($q) use ($numerosDemande, $numerosCertificat) {
        $q->whereIn('numero_demande', $numerosDemande)
            ->orWhereIn('numero_certificat', $numerosCertificat);
    })
    ->orderBy('numero_demande')
    ->get();

if ($demandes->isEmpty()) {
    echo "Aucune demande trouvee pour : ".implode(', ', $numerosDemande).".\n";
    exit(1);
}

// Vérifier les séquences non trouvées par aucun des deux champs.
$foundSeqs = [];
foreach ($demandes as $d) {
    if (preg_match('/^(\d{4})\/(\d{4})$/', (string) ($d->numero_demande ?? ''), $m)) {
        $foundSeqs[] = $m[1];
    }
    if (preg_match('/CERT-\s*(\d{4})\s*\/(\d{4})$/', (string) ($d->numero_certificat ?? ''), $m)) {
        $foundSeqs[] = $m[1];
    }
}
$missingPairs = array_values(array_filter($pairs, fn ($p) => ! in_array(sprintf('%04d', $p[0]), $foundSeqs, true)));

foreach ($demandes as $d) {
    $old = $d->date_demande ?? $d->created_at;
    $time = $old ? $old->format('H:i:s') : '00:00:00';
    $nouvelle = $target->copy()->setTimeFromTimeString($time);
    echo sprintf(
        "  %s | %s : %s -> %s\n",
        $d->numero_demande,
        $d->numero_certificat ?? '—',
        $old ? $old->format('d/m/Y H:i:s') : '—',
        $nouvelle->format('d/m/Y H:i:s'),
    );
}

if ($missingPairs !== []) {
    $missed = array_map(fn ($p) => sprintf('%04d/%d', $p[0], $p[1]), $missingPairs);
    echo "\nNon trouves en base : ".implode(', ', $missed).".\n";
}

if ($dryRun) {
    echo "\nSimulation terminee — ".$demandes->count()." demande(s) seraient modifiee(s).\n";
    exit(0);
}

DB::transaction(function () use ($demandes, $target): void {
    foreach ($demandes as $d) {
        $time = ($d->date_demande ?? $d->created_at)?->format('H:i:s') ?? '00:00:00';
        $nouvelle = $target->copy()->setTimeFromTimeString($time);

        $d->date_demande = $nouvelle;
        $d->created_at = $nouvelle;
        $d->save();
    }
});

echo "\nTermine — ".$demandes->count()." mise(s) a jour effectuee(s).\n";
exit(0);

/**
 * Transforme l'argument en liste de paires [seq, année].
 * Gère : 0216/26 (seul), 0216/26,0218/26 (liste), 0216/26-0218/26 (plage).
 *
 * @return list<array{int, int}>|null  null si mal formé
 */
function expandPairs(string $input): ?array
{
    $result = [];

    foreach (explode(',', $input) as $token) {
        $token = trim($token);
        if ($token === '') {
            continue;
        }

        if (str_contains($token, '-')) {
            [$start, $end] = array_map('trim', explode('-', $token, 2));
            $fStart = parseSeqYear($start);
            $fEnd = parseSeqYear($end);

            if ($fStart === null || $fEnd === null) {
                fwrite(STDERR, "Plage invalide : \"{$token}\".\n");

                return null;
            }

            [$seqStart, $yearStart] = $fStart;
            [$seqEnd, $yearEnd] = $fEnd;

            if ($yearStart !== $yearEnd) {
                fwrite(STDERR, "Les deux bornes de la plage doivent etre sur la meme annee : \"{$token}\".\n");

                return null;
            }

            $lo = min($seqStart, $seqEnd);
            $hi = max($seqStart, $seqEnd);

            for ($seq = $lo; $seq <= $hi; $seq++) {
                $result[] = [$seq, $yearStart];
            }

            continue;
        }

        $parsed = parseSeqYear($token);
        if ($parsed === null) {
            fwrite(STDERR, "Numero invalide : \"{$token}\".\n");

            return null;
        }

        $result[] = $parsed;
    }

    return $result;
}

/**
 * Lit la séquence et l'année d'un numéro (0216/26 ou 0216/2026).
 *
 * @return array{int, int}|null [seq, année]
 */
function parseSeqYear(string $token): ?array
{
    if (! preg_match('#^(\d{1,4})/(\d{2}|\d{4})$#', $token, $m)) {
        return null;
    }

    $seq = (int) $m[1];
    $year = (int) $m[2];

    if ($year < 100) {
        $year += 2000;
    }

    return [$seq, $year];
}

function parseDate(string $input): ?Carbon
{
    $input = trim($input);
    foreach (['d/m/Y', 'Y-m-d'] as $format) {
        try {
            $date = Carbon::createFromFormat($format, $input);
            if ($date && $date->format($format) === $input) {
                return $date->startOfDay();
            }
        } catch (\Throwable $e) {
            // Essai du format suivant.
        }
    }

    return null;
}
