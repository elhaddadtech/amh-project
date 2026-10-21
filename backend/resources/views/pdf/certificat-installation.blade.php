<!DOCTYPE html>
<html lang="fr">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <meta charset="UTF-8">
    <style>
        @page { size: letter portrait; margin: 0; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        html, body {
            width: 612pt;
            margin: 0;
            padding: 0;
            color: #000;
            font-family: Arial, DejaVu Sans, Helvetica, sans-serif;
            font-size: 10pt;
            line-height: 1.28;
        }
        .ci-sheet {
            position: relative;
            width: 612pt;
            height: 741pt;
            padding: 6pt 41pt 28pt;
            background: #fff;
            overflow: hidden;
        }
        .ci-sheet *,
        .ci-sheet *:before,
        .ci-sheet *:after {
            box-sizing: border-box;
        }
        .ci-doc-ref-vertical {
            position: absolute;
            top: 14pt;
            left: 504pt;
            width: 92pt;
            text-align: right;
            transform: rotate(-90deg);
            transform-origin: right top;
            font-family: "Trebuchet MS", Arial, Helvetica, sans-serif;
            font-size: 10pt;
            font-weight: normal;
            line-height: 1;
            white-space: nowrap;
        }
        .ci-watermark {
            width: 530pt;
            text-align: center;
            font-size: 11pt;
            font-style: italic;
            font-weight: normal;
            line-height: 1.2;
            margin: 0 0 32pt;
        }
        .ci-header-table {
            width: 530pt;
            border-collapse: collapse;
            table-layout: fixed;
            margin: 0 0 15pt;
        }
        .ci-header-table td {
            border: none;
            padding: 0;
            vertical-align: top;
        }
        .ci-logo-cell {
            width: 45%;
            vertical-align: top;
        }
        .logo {
            width: 193pt;
            max-width: 100%;
            height: auto;
            display: block;
        }
        .ci-meta-cell {
            width: 55%;
            text-align: left;
            font-size: 9.8pt;
            line-height: 1.35;
            padding-top: 14pt;
            padding-left: 20pt;
            white-space: nowrap;
            text-transform: uppercase;
        }
        .ci-main-title {
            width: 530pt;
            text-align: center;
            font-size: 11.5pt;
            font-weight: bold;
            font-style: italic;
            line-height: 1.15;
            margin: 0 0 10pt;
        }
        .ci-cert-num {
            width: 530pt;
            text-align: center;
            font-size: 11pt;
            font-weight: bold;
            line-height: 1.2;
            margin: 0 0 16pt;
        }
        .ci-section {
            width: 530pt;
            margin: 0 0 6pt;
        }
        .ci-section-bar {
            width: 100%;
            height: 14.2pt;
            margin: 0 0 7pt;
            padding: 2.1pt 0;
            background-color: #d3d3d3;
            text-align: center;
            font-size: 10pt;
            line-height: 10pt;
            vertical-align: middle;
        }
        .ci-row-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin: 0;
        }
        .ci-row-table td {
            border: none;
            padding: 0;
            vertical-align: baseline;
            font-size: 10pt;
            line-height: 1.2;
            height: 19pt;
        }
        .ci-label-cell {
            width: 72%;
            white-space: nowrap;
            overflow-wrap: normal;
        }
        .ci-value-cell {
            width: 28%;
            text-align: left;
            font-weight: normal;
            text-transform: uppercase;
            white-space: nowrap;
            word-wrap: break-word;
        }
        .ci-row-compact .ci-label-cell {
            width: 78%;
            font-size: 9.2pt;
        }
        .ci-row-compact .ci-value-cell {
            width: 22%;
        }
        .ci-legal {
            width: 530pt;
            margin: 12pt 0 8pt;
            font-size: 10pt;
            line-height: 1.25;
        }
        .ci-legal p { margin: 0 0 6pt; }
        .ci-legal-arrete span {
            display: block;
            max-width: 100%;
        }
        .ci-place {
            width: 530pt;
            margin: 0 0 2pt;
            padding-left: 0;
            text-align: center;
            font-size: 10pt;
            font-weight: bold;
        }
        .ci-sigs {
            position: absolute;
            left: 41pt;
            top: 655pt;
            width: 530pt;
            border-collapse: collapse;
            table-layout: fixed;
        }
        .ci-sigs td {
            width: 50%;
            border: none;
            padding: 0;
            vertical-align: top;
            font-size: 10pt;
        }
        .ci-sig-label { margin: 0 0 6pt; }
        .sig-img {
            width: auto;
            height: 56pt;
            max-width: 238pt;
            display: block;
            margin: 1pt auto 0;
        }
    </style>
</head>
<body>
@php
    $doc = $cert['document'] ?? [];
    $ent = $cert['entete'] ?? [];
    $cl = $cert['client'] ?? [];
    $veh = $cert['vehicule'] ?? [];
    $instr = is_array($cert['chronotachygraphe'] ?? null) ? $cert['chronotachygraphe'] : [];
    $sig = $cert['signatures'] ?? [];

    // Repli : si le contrôleur (version antérieure du serveur) ne fournit pas
    // ces valeurs, on prend celles lues dans la demande. Aucune valeur ne doit
    // rester vide.
    $amhFb = json_decode((string) view('pdf.partials.metrologie')->render(), true);
    $amhFb = is_array($amhFb) ? $amhFb : [];
    $amhPick = static function ($value, $fallback) {
        $text = trim((string) ($value ?? ''));
        if ($text !== '' && $text !== '—') {
            return $value;
        }
        $fb = trim((string) ($fallback ?? ''));

        return ($fb !== '' && $fb !== '—') ? $fb : ($value !== null && $value !== '' ? $value : '—');
    };
    $veh['coefficient_w'] = $amhPick($veh['coefficient_w'] ?? null, $amhFb['coefficient_w'] ?? null);
    $veh['circonference_l_mm'] = $amhPick($veh['circonference_l_mm'] ?? null, $amhFb['circonference_l_mm'] ?? null);
    $veh['pneus_dimensions'] = $amhPick($veh['pneus_dimensions'] ?? null, $amhFb['pneus_dimensions'] ?? null);
    $instr['numero_serie'] = $amhPick($instr['numero_serie'] ?? null, $amhFb['numero_serie'] ?? null);
    $instr['constante_k'] = $amhPick($instr['constante_k'] ?? null, $amhFb['constante_k'] ?? null);
    $instr['v_max_kmh'] = $amhPick($instr['v_max_kmh'] ?? null, $amhFb['v_max_kmh'] ?? null);
    $logo = $cert['logo_centre'] ?? [];
    $logoPath = is_array($logo) ? ($logo['path'] ?? null) : null;
    $logoPath = is_string($logoPath) && is_readable($logoPath) ? $logoPath : public_path('images/amh-logo-installation.png');
    $fmt = function ($v) {
        if ($v === null || $v === '' || $v === '—') {
            return '';
        }
        $text = trim((string) $v);
        return preg_replace('/^(-?\d+)[.,]00$/', '$1', $text);
    };
    // Valeurs numériques décimales : séparateur décimal français (virgule),
    // 2 décimales, sans séparateur de milliers (ex. 13201,00 / 3089,00).
    $fmtNum = function ($v) {
        if ($v === null || $v === '') {
            return '—';
        }
        $text = trim((string) $v);
        if ($text === '—') {
            return '—';
        }
        $normalized = str_replace(["\u{00A0}", ' '], '', $text);
        $normalized = str_replace(',', '.', $normalized);
        if (! is_numeric($normalized)) {
            return $text;
        }
        return number_format((float) $normalized, 2, ',', '');
    };
    // Valeur texte : affiche toujours quelque chose (— si non renseignée).
    $fmtDash = function ($v) {
        $text = trim((string) ($v ?? ''));

        return $text === '' ? '—' : $text;
    };
    $agrementRaw = (string) ($doc['agrement'] ?? '');
    preg_match('/(?:^|\s)N[^A-Z0-9]*([A-Z0-9.]+)/i', $agrementRaw, $agNumMatch);
    preg_match('/\bdu\s+(.+)$/i', $agrementRaw, $agDateMatch);
    $agrementNumero = $agNumMatch[1] ?? 'M.01.36.34.22';
    $agrementDate = isset($agDateMatch[1]) ? trim($agDateMatch[1]) : '24/11/2025';
    $marque = trim((string) ($doc['marque_installateur'] ?? ''));
    $marque = trim(preg_replace('/^Marque d.identification de l.installateur[.:]?\s*/iu', '', $marque)) ?: 'A.M.H.C';
    $lieu = trim((string) ($cert['lieu_emission'] ?? 'Tanger')) ?: 'Tanger';
    $ref = trim((string) ($doc['reference'] ?? 'EN-VER-04')) ?: 'EN-VER-04';
    $verCompact = strtoupper(preg_replace('/\s+/', '', (string) ($doc['version'] ?? 'V01')) ?: 'V01');
    $ver = ctype_digit($verCompact)
        ? 'V '.str_pad($verCompact, 2, '0', STR_PAD_LEFT)
        : (preg_match('/^V(\d+)$/', $verCompact, $vm) ? 'V '.str_pad($vm[1], 2, '0', STR_PAD_LEFT) : preg_replace('/^V/', 'V ', $verCompact));
    $refVerticalText = trim($ref.' '.$ver);
    $title = trim((string) ($doc['titre'] ?? "CERTIFICAT D'INSTALLATION DU CHRONOTACHYGRAPHE")) ?: "CERTIFICAT D'INSTALLATION DU CHRONOTACHYGRAPHE";
    $vmaxRaw = $fmt($instr['v_max_kmh'] ?? null);
    $vmaxDisplay = $vmaxRaw === '' ? '' : (preg_match('/km\/h/i', $vmaxRaw) ? $vmaxRaw : $vmaxRaw.' km/h');
    $row = function (string $label, mixed $value, string $class = '', ?callable $formatter = null) use ($fmt) {
        $classes = trim('ci-row-table '.$class);
        $formatter = $formatter ?: $fmt;

        return '<table class="'.e($classes).'"><tr>'
            .'<td class="ci-label-cell">-'.e($label).'</td>'
            .'<td class="ci-value-cell">'.e($formatter($value)).'</td>'
            .'</tr></table>';
    };
    $rows = function (array $items) use ($row) {
        $html = '';
        foreach ($items as $item) {
            $html .= $row($item[0], $item[1], $item[2] ?? '', $item[3] ?? null);
        }
        return $html;
    };
@endphp

<div class="ci-sheet">
    <div class="ci-doc-ref-vertical">{{ $refVerticalText }}</div>

    <div class="ci-watermark">{{ $title }}</div>

    <table class="ci-header-table">
        <tr>
            <td class="ci-logo-cell">
                <img src="{{ $logoPath }}" alt="" class="logo">
            </td>
            <td class="ci-meta-cell">
                <div>Agrément d'installation N° {{ $agrementNumero }} du {{ $agrementDate }}</div>
                <div>Marque d'identification de l'installateur. {{ $marque }}</div>
            </td>
        </tr>
    </table>

    <div class="ci-main-title">{{ $title }}</div>
    <div class="ci-cert-num">N° {{ $fmt($ent['numero_certificat'] ?? null) }}</div>

    <div class="ci-section">
        <div class="ci-section-bar">Informations sur le Propriétaire du Véhicule</div>
        {!! $row('Nom ou raison sociale du propriétaire du véhicule', $cl['nom'] ?? null) !!}
    </div>

    <div class="ci-section">
        <div class="ci-section-bar">Informations sur le véhicule</div>
        {!! $rows([
            ["Numéro d'immatriculation du véhicule", $veh['immatriculation'] ?? null],
            ['Numéro de chassis du véhicule', $veh['numero_chassis'] ?? null],
            ['Coefficient caractéristique du véhicule w (tr/km ou imp/km)', $veh['coefficient_w'] ?? null, '', $fmtNum],
            ['Circonférence effective des pneumatiques des roues motrices du véhicule, "l"(mm)', $veh['circonference_l_mm'] ?? null, 'ci-row-compact', $fmtNum],
            ['Dimensions des roues motrices', $veh['pneus_dimensions'] ?? null, '', $fmtDash],
        ]) !!}
    </div>

    <div class="ci-section">
        <div class="ci-section-bar">Informations sur l'instrument</div>
        {!! $rows([
            ["Numéro de la décision d'approbation de modèle", $instr['numero_homologation'] ?? null],
            ['Modèle / Type', $instr['type_modele'] ?? null],
            ["Marque de l'instrument", $instr['marque'] ?? null],
            ["N° de série de l'instrument", $instr['numero_serie'] ?? null, '', $fmtDash],
            ['La constant "k" de l\'instrument (tr/km , imp/km )', $instr['constante_k'] ?? null, '', $fmtNum],
            ["La vitesse maximale de l'instrument (km/h)", $vmaxDisplay],
        ]) !!}
    </div>

    <div class="ci-legal">
        <p class="ci-legal-arrete">
            <span>Les essais de cette installation ont été effectués conformément aux dispositions de l'arrêté du Ministre</span>
            <span>de l'Industrie, du Commerce , de l'Economie Verte et Numérique n°2399-20 du 6 safar 1442</span>
            <span>(24 septembre 2020) relatif aux chronotachygraphes.</span>
        </p>
        <p>{{ $cert['validite'] ?? '' }}</p>
    </div>

    <div class="ci-place">
        A. {{ $lieu }} le : {{ $fmt($cert['date_emission'] ?? null) }}
    </div>

    <table class="ci-sigs">
        <tr>
            <td>
                <div class="ci-sig-label">Signature de l'installateur agréé :</div>
                @if(!empty($sig['installateur']))
                    <img src="{{ $sig['installateur'] }}" alt="" class="sig-img">
                @endif
            </td>
            <td>
                <div class="ci-sig-label">Signature du service concerné :</div>
                @if(!empty($sig['service']))
                    <img src="{{ $sig['service'] }}" alt="" class="sig-img">
                @endif
            </td>
        </tr>
    </table>
</div>
</body>
</html>
