<?php

/**
 * Déplacer la date d'une plage de demandes + toutes les dates affichées sur les documents.
 * =======================================================================================
 *
 * Met à jour TOUTES les dates liées à une demande pour qu'elles correspondent à la date
 * cible. Cela garantit que les dates affichées sur les certificats, rapports, fiches et
 * plaquettes sont cohérentes avec la nouvelle date de la demande.
 *
 * Tables modifiées :
 *   - demandes            : date_demande, created_at, date_acceptation_client,
 *                           date_fin_traitement, wizard_metadata.date_demande
 *   - interventions       : date_intervention  (date_inspection, visa_*_date, plaquette)
 *   - validations         : date_validation    (certificat date_emission)
 *   - historique_demandes : date_changement    (fallback certificat date_emission)
 *
 * Les numéros acceptés sont cherchés dans DEUX colonnes :
 *   - numero_demande    (format 0216/2026)
 *   - numero_certificat (format CERT- 0216 /2026)
 *
 * Accepte :
 *   - une seule demande   : "0216/26"
 *   - une liste           : "0216/26,0218/26"
 *   - une plage           : "0216/26-0217/26"  (toutes les demandes entre les deux bornes)
 *
 * Date cible : "31/08/2026" (jj/mm/aaaa) ou "2026-08-31" (aaaa-mm-jj).
 * L'heure d'origine de chaque timestamp est préservée (seule la date change).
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
use App\Models\HistoriqueDemande;
use App\Models\Intervention;
use App\Models\Validation;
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
    $d->loadMissing(['interventions', 'validations', 'historique']);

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

    // Interventions
    foreach ($d->interventions as $iv) {
        $oldIv = $iv->date_intervention ? Carbon::instance($iv->date_intervention) : null;
        $newIv = $target->toDateString();
        if ($oldIv && $oldIv->format('Y-m-d') !== $newIv) {
            echo sprintf("    └─ intervention #%d : %s -> %s\n", $iv->id, $oldIv->format('d/m/Y'), $newIv);
        }
    }

    // Validations
    foreach ($d->validations as $v) {
        $oldV = $v->date_validation ? Carbon::instance($v->date_validation) : null;
        $newV = $target->copy()->setTimeFromTimeString($oldV ? $oldV->format('H:i:s') : '00:00:00');
        if ($oldV && $oldV->format('Y-m-d') !== $target->format('Y-m-d')) {
            echo sprintf("    └─ validation #%d (%s) : %s -> %s\n", $v->id, $v->role ?? '?', $oldV->format('d/m/Y H:i:s'), $newV->format('d/m/Y H:i:s'));
        }
    }

    // Historique
    foreach ($d->historique as $h) {
        $oldH = $h->date_changement ? Carbon::instance($h->date_changement) : null;
        $newH = $target->copy()->setTimeFromTimeString($oldH ? $oldH->format('H:i:s') : '00:00:00');
        if ($oldH && $oldH->format('Y-m-d') !== $target->format('Y-m-d')) {
            echo sprintf("    └─ historique #%d (%s) : %s -> %s\n", $h->id, $h->nouveau_statut ?? '?', $oldH->format('d/m/Y H:i:s'), $newH->format('d/m/Y H:i:s'));
        }
    }

    // date_acceptation_client
    if ($d->date_acceptation_client) {
        $oldAc = Carbon::instance($d->date_acceptation_client);
        if ($oldAc->format('Y-m-d') !== $target->format('Y-m-d')) {
            echo sprintf("    └─ date_acceptation_client : %s -> %s\n", $oldAc->format('d/m/Y H:i:s'), $target->copy()->setTimeFromTimeString($oldAc->format('H:i:s'))->format('d/m/Y H:i:s'));
        }
    }

    // date_fin_traitement
    if ($d->date_fin_traitement) {
        $oldFt = Carbon::instance($d->date_fin_traitement);
        if ($oldFt->format('Y-m-d') !== $target->format('Y-m-d')) {
            echo sprintf("    └─ date_fin_traitement : %s -> %s\n", $oldFt->format('d/m/Y H:i:s'), $target->copy()->setTimeFromTimeString($oldFt->format('H:i:s'))->format('d/m/Y H:i:s'));
        }
    }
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

        // ── demandes ──────────────────────────────────────────────
        $d->date_demande = $nouvelle;
        $d->created_at   = $nouvelle;

        if ($d->date_acceptation_client !== null) {
            $d->date_acceptation_client = $nouvelle->copy()
                ->setTimeFromTimeString(Carbon::instance($d->date_acceptation_client)->format('H:i:s'));
        }
        if ($d->date_fin_traitement !== null) {
            $d->date_fin_traitement = $nouvelle->copy()
                ->setTimeFromTimeString(Carbon::instance($d->date_fin_traitement)->format('H:i:s'));
        }

        // wizard_metadata.date_demande
        $meta = $d->wizard_metadata;
        if (is_array($meta)) {
            $meta['date_demande'] = $nouvelle->format('Y-m-d');
            $d->wizard_metadata = $meta;
        }

        $d->save();

        // ── interventions (date_intervention → rapports, fiches, plaquettes) ──
        foreach ($d->interventions as $iv) {
            $iv->date_intervention = $target->toDateString();
            $iv->save();
        }

        // ── validations (date_validation → certificat date_emission) ──
        foreach ($d->validations as $v) {
            $oldV = $v->date_validation ? Carbon::instance($v->date_validation) : null;
            $v->date_validation = $nouvelle->copy()
                ->setTimeFromTimeString($oldV ? $oldV->format('H:i:s') : '00:00:00');
            $v->save();
        }

        // ── historique_demandes (date_changement → fallback certificat) ──
        foreach ($d->historique as $h) {
            $oldH = $h->date_changement ? Carbon::instance($h->date_changement) : null;
            $h->date_changement = $nouvelle->copy()
                ->setTimeFromTimeString($oldH ? $oldH->format('H:i:s') : '00:00:00');
            $h->save();
        }
    }
});

echo "\nTermine — ".$demandes->count()." demande(s) mise(s) a jour (demandes + interventions + validations + historique).\n";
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
