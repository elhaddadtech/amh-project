<!DOCTYPE html>
<html lang="fr">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <meta charset="UTF-8">
    <style>
        @page { margin: 8mm 10mm; }
        * { box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 8.5pt; line-height: 1.35; color: #000; margin: 0; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #000; padding: 5px 7px; vertical-align: top; }
        .no-border, .no-border td, .no-border th { border: none; }
        .th-section {
            background: #1e3a5f;
            color: #fff;
            font-weight: bold;
            text-align: center;
            text-transform: uppercase;
            font-size: 8pt;
            letter-spacing: 0.03em;
        }
        .th-block { background: #e8eef5; font-weight: bold; text-align: left; font-size: 8pt; }
        .title-main {
            text-align: center;
            font-weight: bold;
            font-size: 11pt;
            padding: 10px 6px;
            border: 2px solid #000;
        }
        .title-num {
            text-align: center;
            font-weight: bold;
            font-size: 10pt;
            padding: 6px;
            border-left: 2px solid #000;
            border-right: 2px solid #000;
            border-bottom: 2px solid #000;
        }
        .header-meta { font-size: 7.5pt; text-align: center; line-height: 1.3; }
        .header-meta strong { display: block; margin-top: 2px; }
        .header-meta,
        .footer-place,
        .cip-table td {
            text-transform: uppercase;
        }
        .legal { font-size: 8pt; text-align: justify; padding: 8px 6px; border: 1px solid #000; margin-top: 8px; }
        .footer-place { margin-top: 14px; font-size: 9pt; }
        .sig-row td { border: 1px solid #000; height: 90px; vertical-align: bottom; }
        .sig-label { font-size: 8.5pt; font-weight: 900; padding-bottom: 2px; }
        .sig-img { max-height: 62px; max-width: 240px; display: block; margin: 4px auto 0; }
        .sig-img.sig-pen-blue {
            -webkit-filter: brightness(0) saturate(100%) invert(22%) sepia(92%) saturate(3800%) hue-rotate(207deg)
                brightness(1.06);
            filter: brightness(0) saturate(100%) invert(22%) sepia(92%) saturate(3800%) hue-rotate(207deg)
                brightness(1.06);
        }
        .mono { font-family: DejaVu Sans Mono, monospace; }
    </style>
</head>
<body>
@php
    $doc = $c['document'] ?? [];
    $ent = $c['entete'] ?? [];
    $cl = $c['client'] ?? [];
    $veh = $c['vehicule'] ?? [];
    $ch = $c['chronotachygraphe'] ?? null;
    $sig = $c['signatures'] ?? [];
    $logo = $c['logo_centre'] ?? [];
    $fmt = fn ($v) => ($v === null || $v === '') ? '-' : (string) $v;
    // Valeurs numériques décimales : séparateur décimal français (virgule),
    // 2 décimales, sans séparateur de milliers (ex. 13201,00 / 3089,00).
    $fmtNum = function ($v) {
        if ($v === null || $v === '') {
            return '-';
        }
        $text = trim((string) $v);
        $normalized = str_replace(["\u{00A0}", ' '], '', $text);
        $normalized = str_replace(',', '.', $normalized);
        if (! is_numeric($normalized)) {
            return $text;
        }
        return number_format((float) $normalized, 2, ',', '');
    };
@endphp

<table class="no-border" style="margin-bottom:6px;">
    <tr>
        <td class="no-border header-meta" style="width:100%;">
            {{ $doc['agrement'] ?? '' }}<br>
            <strong>{{ $doc['marque_installateur'] ?? '' }}</strong>
        </td>
    </tr>
</table>

<div class="title-main">ATTESTATION PROVISOIRE D'INSTALLATION<br>DU CHRONOTACHYGRAPHE</div>
<div class="title-num mono">N° {{ $fmt($ent['numero_certificat'] ?? null) }}</div>

<table style="margin-top:8px;">
    <tr><th class="th-section" colspan="2">Informations sur le propriétaire du véhicule</th></tr>
    <tr>
        <th class="th-block" style="width:38%;">Nom ou raison sociale du propriétaire du véhicule</th>
        <td>{{ $fmt($cl['nom'] ?? null) }}</td>
    </tr>
</table>

<table style="margin-top:6px;">
    <tr><th class="th-section" colspan="2">Informations sur le véhicule</th></tr>
    <tr>
        <th class="th-block" style="width:38%;">Numéro d'immatriculation du véhicule</th>
        <td class="mono">{{ $fmt($veh['immatriculation'] ?? null) }}</td>
    </tr>
    <tr>
        <th class="th-block">Numéro de châssis du véhicule</th>
        <td class="mono">{{ $fmt($veh['numero_chassis'] ?? null) }}</td>
    </tr>
    <tr>
        <th class="th-block">Coefficient caractéristique du véhicule w (tr/km ou imp./km)</th>
        <td>{{ $fmtNum($veh['coefficient_w'] ?? null) }}</td>
    </tr>
    <tr>
        <th class="th-block">Circonférence effective des pneumatiques des roues motrices, &laquo; l &raquo; (mm)</th>
        <td>{{ $fmtNum($veh['circonference_l_mm'] ?? null) }}</td>
    </tr>
    <tr>
        <th class="th-block">Dimensions des roues motrices</th>
        <td>{{ $fmt($veh['pneus_dimensions'] ?? null) }}</td>
    </tr>
</table>

<table style="margin-top:6px;">
    <tr><th class="th-section" colspan="2">Informations sur l'instrument</th></tr>
    @if($ch)
        <tr>
            <th class="th-block" style="width:38%;">Numéro de la décision d'approbation de modèle</th>
            <td>{{ $fmt($ch['numero_homologation'] ?? null) }}</td>
        </tr>
        <tr>
            <th class="th-block">Modèle / Type</th>
            <td>{{ $fmt($ch['type_modele'] ?? null) }}</td>
        </tr>
        <tr>
            <th class="th-block">Marque de l'instrument</th>
            <td>{{ $fmt($ch['marque'] ?? null) }}</td>
        </tr>
        <tr>
            <th class="th-block">N° de série de l'instrument</th>
            <td class="mono">{{ $fmt($ch['numero_serie'] ?? null) }}</td>
        </tr>
    @else
        <tr><td colspan="2">—</td></tr>
    @endif
</table>

<div class="legal">
    {{ $c['texte_arrete'] ?? '' }}<br><br>
    <strong>{{ $c['validite'] ?? '' }}</strong>
</div>

<div class="footer-place">
    <strong>{{ $c['lieu_emission'] ?? 'TANGER' }}</strong> le : {{ $fmt($c['date_emission'] ?? null) }}
</div>

<table class="sig-row" style="margin-top:16px;">
    <tr>
        <td style="width:50%; text-align:center;">
            <div class="sig-label">Signature de l'installateur agréé</div>
            @if(!empty($sig['installateur']))
                <img src="{{ $sig['installateur'] }}" alt="" class="sig-img sig-pen-blue">
            @else
                <div style="height:40px;"></div>
            @endif
        </td>
        <td style="width:50%; text-align:center;">
            <div class="sig-label">Signature du service concerné</div>
            @if(!empty($sig['service']))
                <img src="{{ $sig['service'] }}" alt="" class="sig-img sig-pen-blue">
            @elseif(!empty($logo['ok']) && !empty($logo['path']))
                <img src="{{ $logo['path'] }}" alt="" class="sig-img" style="max-height:40px;">
            @else
                <div style="height:40px;"></div>
            @endif
        </td>
    </tr>
</table>
</body>
</html>
