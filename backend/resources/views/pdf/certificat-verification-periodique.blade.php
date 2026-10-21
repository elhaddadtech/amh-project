<!DOCTYPE html>
<html lang="fr">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <meta charset="UTF-8">
    <style>
        /* A4 en points (DomPDF) — 210 mm = 595,276 pt ; 185 mm = 524,409 pt ; 4 mm = 11,339 pt */
        @page { size: 595.276pt 841.890pt; margin: 0; }
        * { box-sizing: border-box; margin: 0; padding: 0; page-break-inside: avoid; }
        html, body {
            width: 595.276pt;
            height: 841.890pt;
            margin: 0;
            padding: 0;
            overflow: hidden;
            color: #000;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 9pt;
            line-height: 1.2;
        }
        .cvp-sheet {
            position: relative;
            width: 595.276pt;
            height: 841.890pt;
            margin: 0;
            padding: 0;
            overflow: hidden;
            background: #fff;
        }
        .cvp-logo {
            position: absolute;
            top: 28.346pt;
            left: 41.102pt;
            width: 164.409pt;
            max-height: 65.197pt;
            height: auto;
        }
        .cvp-ref-vertical {
            position: absolute;
            top: 25.512pt;
            right: 28.346pt;
            transform: rotate(-90deg);
            transform-origin: right top;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 9pt;
            font-weight: bold;
            line-height: 1;
            white-space: nowrap;
        }
        .cvp-head {
            position: absolute;
            top: 0;
            left: 0;
            width: 595.276pt;
            height: 204.095pt;
        }
        .cvp-doc-subtitle {
            position: absolute;
            top: 93.543pt;
            left: 41.102pt;
            width: 164.409pt;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 9pt;
            line-height: 1.2;
            text-align: center;
            white-space: nowrap;
        }
        .cvp-head-meta-wrap {
            position: absolute;
            top: 119.055pt;
            left: 306.142pt;
            right: 34.016pt;
        }
        .cvp-head-meta td {
            border: none;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 9pt;
            font-weight: bold;
            line-height: 1.3;
            text-align: left;
            white-space: nowrap;
            text-transform: uppercase;
        }
        .cvp-title {
            position: absolute;
            top: 165.827pt;
            left: 0;
            width: 595.276pt;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 10.5pt;
            font-weight: bold;
            font-style: italic;
            line-height: 1.1;
            text-align: center;
            white-space: nowrap;
        }
        .cvp-cert-num {
            position: absolute;
            top: 181.984pt;
            left: 0;
            width: 595.276pt;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 10.5pt;
            font-weight: bold;
            font-style: italic;
            line-height: 1.1;
            text-align: center;
        }
        .cvp-cert-dots,
        .cvp-place-dots {
            display: inline-block;
            min-height: 9pt;
            padding: 0 2pt;
            vertical-align: baseline;
            font-weight: bold;
            text-transform: uppercase;
        }
        .cvp-place-dots { font-weight: bold; }
        .cvp-cert-dots {
            min-width: 62.362pt;
            text-align: center;
        }
        /*
         * Zone contenu : largeur FIXE 18,5 cm (524,409 pt), sans marge interne.
         * Centrage sur A4 : (595,276 − 524,409) / 2 = 35,433 pt de chaque côté.
         */
        .cvp-body {
            position: absolute;
            top: 204.095pt;
            left: 35.433pt;
            width: 524.409pt;
            margin: 0;
            padding: 0;
        }
        .cvp-block { margin: 0 0 3.402pt; }
        .cvp-section-bar {
            width: 524.409pt;
            height: 11.339pt;
            margin: 0 0 5.953pt;
            padding: 0;
            background-color: #e8e8e8;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 9pt;
            font-weight: bold;
            line-height: 11.339pt;
            text-align: center;
        }
        .cvp-field-table {
            width: 524.409pt;
            border-collapse: collapse;
            margin: 0;
            padding: 0;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 9pt;
        }
        .cvp-field-table td {
            border: none;
            padding: 0;
            margin: 0;
            vertical-align: baseline;
            line-height: 1.1;
            height: 23.244pt;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 9pt;
        }
        .cvp-field-label-cell {
            width: 385.512pt;
            padding: 0 22.677pt 0 0 !important;
            white-space: nowrap;
        }
        .cvp-field-dots-cell { width: 138.897pt; }
        .cvp-field-dots {
            display: block;
            width: 138.897pt;
            min-height: 10pt;
            padding: 0;
            margin: 0;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 9pt;
            font-weight: normal;
            text-align: left;
            text-transform: uppercase;
        }
        .cvp-ctrl-table {
            width: 524.409pt;
            border-collapse: collapse;
            margin: 12.472pt 0 11.339pt;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 9pt;
            line-height: 1.15;
        }
        .cvp-ctrl-table tr {
            height: 19.843pt; /* 7 mm */
        }
        .cvp-ctrl-table th,
        .cvp-ctrl-table td {
            border: 1px solid #000;
            padding: 0 3pt;
            height: 19.843pt; /* 7 mm */
            vertical-align: middle;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 9pt;
        }
        .cvp-ctrl-table th {
            width: 28%;
            font-weight: bold;
            text-align: left;
            white-space: nowrap;
        }
        .cvp-ctrl-table td {
            width: 22%;
            text-align: center;
            text-transform: uppercase;
        }
        .cvp-legal {
            width: 524.409pt;
            margin: 0 0 28.346pt;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 9pt;
            line-height: 1.12;
            text-align: justify;
        }
        .cvp-legal p {
            margin: 0 0 22.677pt;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 9pt;
        }
        .cvp-legal p:last-child { margin-bottom: 0; }
        .cvp-place {
            width: 524.409pt;
            margin: 0 0 24.095pt;
            text-align: center;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 9pt;
            font-weight: bold;
            line-height: 1.15;
        }
        .cvp-place-gap {
            display: none;
            width: 0;
        }
        .cvp-place-dots { min-width: 0; }
        .cvp-sigs {
            width: 524.409pt;
            border-collapse: collapse;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 9pt;
        }
        .cvp-sigs td {
            width: 50%;
            border: none;
            padding: 0;
            vertical-align: top;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 9pt;
        }
        .cvp-sigs .cvp-sig-right { padding-left: 48.189pt; }
        .cvp-sig-label {
            margin: 0 0 5.669pt;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 9pt;
        }
        .cvp-sig-img {
            width: auto;
            max-width: 164.409pt;
            max-height: 51.024pt;
            display: block;
            margin: 0 auto;
        }
    </style>
</head>
<body>
@php
    $doc = $cvp['document'] ?? [];
    $ent = $cvp['entete'] ?? [];
    $cl = $cvp['client'] ?? [];
    $veh = $cvp['vehicule'] ?? [];
    $ch = is_array($cvp['chronotachygraphe'] ?? null) ? $cvp['chronotachygraphe'] : [];
    $ctrl = $cvp['controles'] ?? [];
    $sig = $cvp['signatures'] ?? [];
    $logo = is_array($cvp['logo_centre'] ?? null) ? $cvp['logo_centre'] : [];
    $logoPath = isset($logo['path']) && is_string($logo['path']) && is_readable($logo['path'])
        ? $logo['path']
        : public_path('images/en-ver-10-logo.png');
    $fmt = fn ($v) => ($v === null || $v === '' || $v === '-') ? '' : (string) $v;
    // Valeurs numériques décimales : séparateur décimal français (virgule),
    // 2 décimales, sans séparateur de milliers (ex. 13201,00 / 3089,00).
    $fmtNum = function ($v) {
        if ($v === null || $v === '' || $v === '-') {
            return '';
        }
        $text = trim((string) $v);
        $normalized = str_replace(["\u{00A0}", ' '], '', $text);
        $normalized = str_replace(',', '.', $normalized);
        if (! is_numeric($normalized)) {
            return $text;
        }
        return number_format((float) $normalized, 2, ',', '');
    };
    $ref = trim((string) ($doc['reference'] ?? 'EN-VER-10')) ?: 'EN-VER-10';
    $verCompact = strtoupper(preg_replace('/\s+/', '', (string) ($doc['version'] ?? 'V01')) ?: 'V01');
    $ver = ctype_digit($verCompact)
        ? 'V '.str_pad($verCompact, 2, '0', STR_PAD_LEFT)
        : (preg_match('/^V(\d+)$/', $verCompact, $vm) ? 'V '.str_pad($vm[1], 2, '0', STR_PAD_LEFT) : preg_replace('/^V/', 'V ', $verCompact));
    $agrementRaw = (string) ($doc['agrement'] ?? '');
    preg_match('/(?:^|\s)N[^A-Z0-9]*([A-Z0-9.]+)/i', $agrementRaw, $agNumMatch);
    preg_match('/\bdu\s+(.+)$/i', $agrementRaw, $agDateMatch);
    $agrementNumero = $agNumMatch[1] ?? 'M.01.36.34.22';
    $agrementDate = isset($agDateMatch[1]) ? trim($agDateMatch[1]) : '24/11/2025';
    $marque = trim((string) ($doc['marque_identification'] ?? ''));
    $marque = preg_replace('/^Marque d.identification\s*:?\s*/iu', '', $marque) ?: 'A.M.H.C';
    $agrementLine = "Agrément d'installation N° {$agrementNumero} du {$agrementDate}";
    $marqueLine = "Marque d’identification :              {$marque}";
    $texteArrete = $cvp['texte_arrete'] ?? "Les essais de cette vérification ont été effectués conformément aux dispositions de l'arrêté du Ministre de l'Industrie, du Commerce, de l'Economie Verte et Numérique n°2399-20 du 6 safar 1442(24 septembre 2020) relatif aux chronotachygraphes.";
    $field = function (string $label, mixed $value, ?callable $formatter = null) use ($fmt) {
        $formatter = $formatter ?: $fmt;

        return '<table class="cvp-field-table"><tr>'
            .'<td class="cvp-field-label-cell">-'.e($label).'</td>'
            .'<td class="cvp-field-dots-cell"><span class="cvp-field-dots">'.e($formatter($value)).'</span></td>'
            .'</tr></table>';
    };
    $refVerticalText = trim($ref.' '.$ver);
@endphp

<div class="cvp-sheet">
    <img src="{{ $logoPath }}" alt="" class="cvp-logo">

    <div class="cvp-ref-vertical">{{ $refVerticalText }}</div>

    <header class="cvp-head">
        <p class="cvp-doc-subtitle">{{ $doc['titre'] ?? 'Vérification périodique des chronotachygraphe' }}</p>
        <div class="cvp-head-meta-wrap">
        <table class="cvp-head-meta" aria-hidden="true">
            <tr>
                <td>{{ $agrementLine }}</td>
            </tr>
            <tr>
                <td>{{ $marqueLine }}</td>
            </tr>
        </table>
        </div>
        <div class="cvp-title">CERTIFICAT DE VERIFICATION PERIODIQUE</div>
        <div class="cvp-cert-num">N° <span class="cvp-cert-dots">{{ $fmt($ent['numero_certificat'] ?? null) }}</span></div>
    </header>

    <div class="cvp-body">
        <div class="cvp-block">
            <div class="cvp-section-bar">Informations sur le Propriétaire du Véhicule</div>
            {!! $field('Nom ou raison sociale du propriétaire du véhicule', $cl['nom'] ?? null) !!}
        </div>

        <div class="cvp-block">
            <div class="cvp-section-bar">Informations sur le véhicule</div>
            {!! $field("Numéro d'immatriculation du véhicule", $veh['immatriculation'] ?? null) !!}
            {!! $field('Numéro de chassis du véhicule', $veh['numero_chassis'] ?? null) !!}
            {!! $field('Coefficient caractéristique du véhicule w (tr/km ou imp/km)', $veh['coefficient_w'] ?? null, $fmtNum) !!}
            {!! $field('Circonférence effective des pneumatiques des roues motrices du véhicule, "l"(mm)', $veh['circonference_l_mm'] ?? null, $fmtNum) !!}
            {!! $field('Dimensions des roues motrices', $veh['pneus_dimensions'] ?? null) !!}
        </div>

        <div class="cvp-block">
            <div class="cvp-section-bar">Informations sur l'instrument</div>
            {!! $field("Numéro de la décision d'approbation de modèle", $ch['numero_homologation'] ?? null) !!}
            {!! $field('Modèle / Type', $ch['type_modele'] ?? null) !!}
            {!! $field("Marque de l'instrument", $ch['marque'] ?? null) !!}
            {!! $field("N° de série de l'instrument", $ch['numero_serie'] ?? null) !!}
            {!! $field('La constant "k" de l\'instrument (tr/km, imp/km)', $ch['constante_k'] ?? null, $fmtNum) !!}
            {!! $field("La vitesse maximale de l'instrument (km/h)", $ch['v_max_kmh'] ?? null) !!}
        </div>

        <table class="cvp-ctrl-table">
            <tr>
                <th>La plaquette d'installation ou contrôle</th>
                <td>{{ $fmt($ctrl['plaque_ou_controle'] ?? null) }}</td>
                <th>L'état du chronotachygraphe</th>
                <td>{{ $fmt($ctrl['etat_chronotachygraphe'] ?? null) }}</td>
            </tr>
            <tr>
                <th>L'intégrité des scellements</th>
                <td>{{ $fmt($ctrl['integrite_scellements'] ?? null) }}</td>
                <th>La circonférence des pneus</th>
                <td>{{ $fmt($ctrl['circonference_pneus'] ?? null) }}</td>
            </tr>
        </table>

        <div class="cvp-legal">
            <p>{{ $texteArrete }}</p>
            <p>{{ $cvp['validite'] ?? '' }}</p>
        </div>

        <div class="cvp-place">
            A. <span class="cvp-place-dots">{{ $cvp['lieu_emission'] ?? '' }}</span>
            le : <span class="cvp-place-dots">{{ $fmt($cvp['date_emission'] ?? null) }}</span>
        </div>

        <table class="cvp-sigs">
            <tr>
                <td>
                    <p class="cvp-sig-label">Signature de l'agent vérificateur :</p>
                    @if(!empty($sig['verificateur']))
                        <img src="{{ $sig['verificateur'] }}" alt="" class="cvp-sig-img">
                    @endif
                </td>
                <td class="cvp-sig-right">
                    <p class="cvp-sig-label">Signature du service concerné :</p>
                    @if(!empty($sig['service']))
                        <img src="{{ $sig['service'] }}" alt="" class="cvp-sig-img">
                    @endif
                </td>
            </tr>
        </table>
    </div>
</div>
</body>
</html>
