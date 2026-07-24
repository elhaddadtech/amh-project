<!DOCTYPE html>
<html lang="fr">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <meta charset="UTF-8">
    <style>
        @page { size: A4 portrait; margin: 12mm; }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            color: #000;
            font-family: "Trebuchet MS", DejaVu Sans, Arial, sans-serif;
            font-size: 10.2pt;
            line-height: 1.22;
        }
        .sheet {
            position: relative;
            height: 273mm;
            overflow: hidden;
        }
        .logo {
            position: absolute;
            top: 4mm;
            left: 6mm;
            width: 32mm;
            height: auto;
        }
        .ref-vertical {
            position: absolute;
            top: 4mm;
            right: -6mm;
            font-size: 9pt;
            font-weight: bold;
            white-space: nowrap;
            writing-mode: tb-rl;
            transform: rotate(180deg);
        }
        .head {
            height: 53mm;
            padding: 0;
            text-align: center;
        }
        .head-lines {
            position: absolute;
            top: 23mm;
            left: 63mm;
            display: block;
            margin: 0;
            text-align: left;
            font-size: 9.2pt;
            line-height: 1.14;
        }
        .inline-dots,
        .cert-dots,
        .place-dots {
            display: inline-block;
            min-height: 10px;
            border-bottom: 1px dotted #000;
            padding: 0 3px;
            vertical-align: baseline;
            font-weight: normal;
        }
        .inline-agrement { width: 28mm; }
        .inline-date { width: 32mm; }
        .inline-mark { width: 77mm; }
        h1 {
            position: absolute;
            top: 39.5mm;
            left: 0;
            width: 100%;
            margin: 0;
            font-size: 13.2pt;
            line-height: 1.15;
            font-weight: bold;
        }
        .cert-num {
            position: absolute;
            top: 45.3mm;
            left: 0;
            width: 100%;
            margin: 0;
            font-size: 12pt;
            line-height: 1.1;
            font-weight: bold;
        }
        .cert-dots {
            width: 28mm;
            text-align: center;
        }
        .block { margin: 0 0 2.5mm; }
        .block-vehicle { margin-bottom: 9mm; }
        .block-instrument { margin-bottom: 14mm; }
        .section-bar {
            height: 4.4mm;
            margin-bottom: 4.2mm;
            background: #dedede;
            text-align: center;
            font-size: 9.2pt;
            line-height: 4.4mm;
            font-weight: normal;
        }
        .field-table {
            width: 100%;
            border-collapse: collapse;
        }
        .field-table td {
            border: none;
            padding: 0 0 1.25mm;
            vertical-align: baseline;
            white-space: nowrap;
        }
        .label-cell {
            width: 1%;
            padding-right: 4px !important;
        }
        .dots-cell {
            width: 100%;
        }
        .field-dots {
            display: block;
            min-height: 11px;
            border-bottom: 1px dotted #000;
            padding: 0 3px;
            font-weight: normal;
            overflow: hidden;
        }
        .legal {
            margin: 0 0 17mm;
            font-family: "Times New Roman", DejaVu Serif, serif;
            font-size: 11pt;
            line-height: 1.05;
            text-align: justify;
        }
        .legal p {
            margin: 0 0 11mm;
        }
        .place {
            margin-bottom: 11mm;
            text-align: center;
            font-size: 10.2pt;
        }
        .place-gap {
            display: inline-block;
            width: 36mm;
        }
        .place-dots {
            width: 31mm;
        }
        .sigs {
            width: 100%;
            border-collapse: collapse;
            font-size: 10.2pt;
        }
        .sigs td {
            width: 50%;
            border: none;
            padding: 0;
            vertical-align: top;
        }
        .sigs .right {
            padding-left: 18mm;
        }
        .sig-label {
            margin-bottom: 8mm;
        }
        .sig-img {
            max-width: 42mm;
            max-height: 14mm;
            display: block;
        }
        .sig-img.sig-pen-blue {
            -webkit-filter: brightness(0) saturate(100%) invert(22%) sepia(92%) saturate(3800%) hue-rotate(207deg) brightness(1.06);
            filter: brightness(0) saturate(100%) invert(22%) sepia(92%) saturate(3800%) hue-rotate(207deg) brightness(1.06);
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
    $logo = $cert['logo_centre'] ?? [];
    $fmt = fn ($v) => ($v === null || $v === '') ? '' : (string) $v;
    $ref = trim((string) ($doc['reference'] ?? 'EN-VER-04')) ?: 'EN-VER-04';
    $verCompact = strtoupper(preg_replace('/\s+/', '', (string) ($doc['version'] ?? 'V01')) ?: 'V01');
    $ver = preg_match('/^V(\d+)$/', $verCompact, $vm) ? 'V'.str_pad($vm[1], 2, '0', STR_PAD_LEFT) : $verCompact;
    $agrementRaw = (string) ($doc['agrement'] ?? '');
    preg_match('/N[°ºo]?\s*([A-Z0-9.]+)/i', $agrementRaw, $agNumMatch);
    preg_match('/\bdu\s+(.+)$/i', $agrementRaw, $agDateMatch);
    $agrementNumero = $agNumMatch[1] ?? '';
    $agrementDate = isset($agDateMatch[1]) ? trim($agDateMatch[1]) : '';
    $marque = trim((string) ($doc['marque_installateur'] ?? ''));
    $marque = preg_replace('/^Marque d.identification de l.installateur\s*/iu', '', $marque) ?: '';
    $texteArrete = $cert['texte_arrete'] ?? "Les essais de cette installation ont été effectués conformément aux dispositions de l’arrêté du Ministre de l’Industrie, du commerce, de l’Economie Verte et Numérique n 2399-20 du 6 safar 1442(24 septembre 2020) relatif aux chronotachygraphes.";
@endphp

@php
    $field = function (string $label, mixed $value) use ($fmt) {
        return '<table class="field-table"><tr>'
            .'<td class="label-cell">-'.e($label).'</td>'
            .'<td class="dots-cell"><span class="field-dots">'.e($fmt($value)).'</span></td>'
            .'</tr></table>';
    };
@endphp

<div class="sheet">
    @if(!empty($logo['ok']) && !empty($logo['path']))
        <img src="{{ $logo['path'] }}" alt="" class="logo">
    @else
        <img src="{{ public_path('images/amh-logo.png') }}" alt="" class="logo">
    @endif

    <div class="ref-vertical">{{ $ref }} {{ $ver }}</div>

    <header class="head">
        <div class="head-lines">
            <div>
                <span>Agrément d’installation N°</span>
                <span class="inline-dots inline-agrement">{{ $agrementNumero }}</span>
                <span>du</span>
                <span class="inline-dots inline-date">{{ $agrementDate }}</span>
            </div>
            <div>
                <span>Marque d’identification de l’installateur</span>
                <span class="inline-dots inline-mark">{{ $marque }}</span>
            </div>
        </div>

        <h1>CERTIFICAT D’INSTALLATION DU CHRONOTACHYGRAPHE</h1>
        <div class="cert-num">N° <span class="cert-dots">{{ $fmt($ent['numero_certificat'] ?? null) }}</span></div>
    </header>

    <div class="block">
        <div class="section-bar">Informations sur le Propriétaire du Véhicule</div>
        {!! $field('Nom ou raison sociale du propriétaire du véhicule', $cl['nom'] ?? null) !!}
    </div>

    <div class="block block-vehicle">
        <div class="section-bar">Informations sur le véhicule</div>
        {!! $field("Numéro d’immatriculation du véhicule", $veh['immatriculation'] ?? null) !!}
        {!! $field('Numéro de châssis du véhicule', $veh['numero_chassis'] ?? null) !!}
        {!! $field('Coefficient caractéristique du véhicule w (tr/km ou imp/km)', $veh['coefficient_w'] ?? null) !!}
        {!! $field('Circonférence effective des pneumatiques des roues motrices du véhicule, “ l ” (mm)', $veh['circonference_l_mm'] ?? null) !!}
        {!! $field('Dimensions des roues motrices', $veh['pneus_dimensions'] ?? null) !!}
    </div>

    <div class="block block-instrument">
        <div class="section-bar">Informations sur l’Instrument</div>
        {!! $field('Numéro de la décision d’approbation de modèle', $instr['numero_homologation'] ?? null) !!}
        {!! $field('Modèle / Type', $instr['type_modele'] ?? null) !!}
        {!! $field('Marque de l’instrument', $instr['marque'] ?? null) !!}
        {!! $field('N° de série de l’instrument', $instr['numero_serie'] ?? null) !!}
        {!! $field('La constante « K » de l’instrument (tr/Km, imp/Km)', $instr['constante_k'] ?? null) !!}
        {!! $field('La vitesse maximale de l’instrument (km/h)', $instr['v_max_kmh'] ?? null) !!}
    </div>

    <div class="legal">
        <p>{{ $texteArrete }}</p>
        <p>{{ $cert['validite'] ?? '' }}</p>
    </div>

    <div class="place">
        A <span class="place-dots">{{ $cert['lieu_emission'] ?? '' }}</span>
        <span class="place-gap"></span>
        Le : <span class="place-dots">{{ $fmt($cert['date_emission'] ?? null) }}</span>
    </div>

    <table class="sigs">
        <tr>
            <td>
                <div class="sig-label">Signature de l’installateur agréé :</div>
                @if(!empty($sig['installateur']))
                    <img src="{{ $sig['installateur'] }}" alt="" class="sig-img sig-pen-blue">
                @endif
            </td>
            <td class="right">
                <div class="sig-label">Signature du service concerné :</div>
                @if(!empty($sig['service']))
                    <img src="{{ $sig['service'] }}" alt="" class="sig-img sig-pen-blue">
                @endif
            </td>
        </tr>
    </table>
</div>
</body>
</html>