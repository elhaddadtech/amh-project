<!DOCTYPE html>
<html lang="fr">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <style>
        @font-face {
            font-family: "Calibri";
            src: url("{{ str_replace('\\', '/', public_path('fonts/calibri.ttf')) }}") format("truetype");
            font-weight: normal;
            font-style: normal;
        }
        @font-face {
            font-family: "Calibri";
            src: url("{{ str_replace('\\', '/', public_path('fonts/calibrib.ttf')) }}") format("truetype");
            font-weight: bold;
            font-style: normal;
        }
        @page { size: A4 portrait; margin: 0; }
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; }
        body {
            font-family: Calibri, "Segoe UI", DejaVu Sans, Arial, sans-serif;
            font-size: 8.2pt;
            line-height: 1.06;
            color: #000;
        }
        .sheet {
            padding: 2mm 4mm;
            box-sizing: border-box;
            overflow: hidden;
        }
        .sheet-page1 { page-break-after: always; break-after: page; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; margin-top: 1px; }
        th, td {
            border: 1px solid #222;
            padding: 0.4px 1.4px;
            vertical-align: middle;
            font-size: 8.2pt;
            word-wrap: break-word;
            line-height: 1.0;
        }
        .sec { background: #d9d9d9; font-weight: bold; text-align: center; text-transform: uppercase; padding: 1px 3px; }
        .sub { background: #ececec; font-weight: bold; text-align: center; }
        .thl { background: #ececec; font-weight: bold; text-align: left; }
        .alt { background: #f7f7f7; }
        .mono { font-family: Calibri, "Segoe UI", DejaVu Sans, Arial, sans-serif; font-size: 8.2pt; }
        .ul { display: inline-block; min-width: 36px; vertical-align: baseline; padding: 0 2px; }
        .ul-md { min-width: 52px; }
        .ul-lg { min-width: 96px; }
        .ul-fill { min-width: 140px; }
        .chk { text-align: center; width: 8%; }
        .tdc { text-align: center; }
        .th-row { font-weight: bold; text-align: left; background: #f7f7f7; }
        .foot {
            font-family: "Trebuchet MS", DejaVu Sans, Arial, sans-serif;
            font-size: 8.2pt;
            font-weight: bold;
            text-align: center;
        }
        .hdr-left { width: 34%; vertical-align: middle; text-align: center; padding: 1mm 3mm; }
        .hdr-center { width: 46%; padding: 0; vertical-align: top; }
        .hdr-right { width: 20%; padding: 0; vertical-align: top; }
        .logo {
            display: block;
            width: 48mm;
            max-width: 94%;
            height: auto;
            max-height: 22mm;
            object-fit: contain;
            margin: 0 auto;
        }
        .hdr-smq,
        .hdr-meta-ref {
            font-size: 8.4pt;
            font-weight: bold;
            text-transform: uppercase;
            text-align: center;
            padding: 1px 3px;
            line-height: 1.0;
            letter-spacing: 0.025em;
            border-bottom: 0.5pt solid #000;
        }
        .hdr-title {
            font-family: Calibri, "Segoe UI", DejaVu Sans, Arial, sans-serif;
            font-size: 12pt;
            font-weight: bold;
            text-transform: uppercase;
            text-align: center;
            padding: 2px 3px;
            line-height: 1.0;
        }
        .hdr-meta-ver,
        .hdr-meta-page {
            font-size: 8.2pt;
            font-weight: bold;
            text-align: center;
            padding: 1px 3px;
        }
        .hdr-meta-ver { border-bottom: 0.5pt solid #000; }
        .pneu-usure-label { vertical-align: middle; line-height: 1.2; }
        .pneu-side-label { vertical-align: middle; text-align: center; background: #ececec; font-weight: bold; }
        .visa { min-height: 30mm; padding: 8px 6px; }
        .validation-label { white-space: nowrap; width: 22%; }
        .validation-col-label { width: 22%; }
        .sig-cell { min-height: 8mm; vertical-align: middle; }
        .sig-wrap { width: 100%; text-align: center; margin-top: 1px; min-height: 7mm; }
        .sig { max-height: 44px; max-width: 190px; display: inline-block; margin: 0 auto; }
        .ul,
        .tdc {
            text-transform: uppercase;
        }
        .compat-col-label { width: 84%; }
        .compat-col-check { width: 8%; }
        .crit-col-point { width: 48%; white-space: nowrap; }
        .crit-col-check { width: 10%; }
        .crit-point { font-size: 8.2pt; }
        .page1-chrono td, .page1-chrono th { padding-top: 2px; padding-bottom: 2px; }
        .page2-disk td, .page2-disk th { padding-top: 2px; padding-bottom: 2px; }
        .page2-validation td, .page2-validation th { padding-top: 2px; padding-bottom: 2px; }
        .chrono-etat-head { text-align: center; }
        .chrono-col { width: 33.33%; }
        .chrono-label { white-space: nowrap; }
        .accred-label {
            white-space: nowrap;
            font-family: "Trebuchet MS", DejaVu Sans, Arial, sans-serif;
            font-size: 9.4pt;
            font-weight: bold;
        }
        .disk-title { background: #bdd7ee; }
        .disk-table col.disk-col-ctrl { width: 11%; }
        .disk-table col.disk-col-valeur,
        .disk-table col.disk-col-ecart { width: 12%; }
        .disk-table col.disk-col-mid,
        .disk-table col.disk-col-last { width: 10%; }
        .disk-table .th-row { white-space: nowrap; }
        .disk-grey { background: #bfbfbf; }
        .disk-ecart-black { background: #000; color: #000; }
        .speed-treated { color: #008000; font-weight: bold; }
        body {
            font-family: Calibri, "Calibri (Corps)", DejaVu Sans, Arial, sans-serif !important;
            font-size: 13px !important;
        }
        table, th, td, p, div, span {
            font-family: Calibri, "Calibri (Corps)", DejaVu Sans, Arial, sans-serif !important;
            font-size: 13px !important;
            line-height: 1.0 !important;
        }
        .hdr-title,
        h1, h2 {
            font-size: 13.5px !important;
            font-weight: bold !important;
        }
    </style>
</head>
<body>
@php
    $doc = $p['document'] ?? [];
    $ent = $p['entete'] ?? [];
    $veh = $p['vehicule'] ?? [];
    $ch = is_array($p['chronotachygraphe'] ?? null) ? $p['chronotachygraphe'] : [];
    $cd = $p['controle_disque'] ?? [];
    $circ = $p['circonference'] ?? [];
    $anc = $p['anciens_parametres'] ?? [];
    $t1 = $p['test_1000m'] ?? [];
    $val = $p['validation'] ?? [];
    $pn = $p['pneus'] ?? [];
    $pr = $pn['pression'] ?? [];
    $us = $pn['usure'] ?? [];
    $crit = is_array($p['criteres_vp'] ?? null) ? $p['criteres_vp'] : [];
    $cond = is_array($p['conditions_essai'] ?? null) ? $p['conditions_essai'] : [];
    $eqMatrix = is_array($p['equipements_matrix'] ?? null) ? $p['equipements_matrix'] : [];
    $acts = is_array($cd['tests_activite'] ?? null) ? $cd['tests_activite'] : [];
    $h = $cd['horloge'] ?? [];
    $dist = $cd['distance'] ?? [];
    $v12 = ($ch['voltage'] ?? '') === '12V';
    $v24 = ($ch['voltage'] ?? '') === '24V';
    $ul = function ($v) {
        if ($v === null || $v === '' || $v === '—') return '&nbsp;';
        return e((string) $v);
    };
    $ulUnit = function ($v, $unit) {
        if ($v === null || $v === '' || $v === '—') return '&nbsp;';
        return e((string) $v).' '.e($unit);
    };
    $ulSignedUnit = function ($v, $unit) {
        if ($v === null || $v === '' || $v === '—') return '&nbsp;';
        $n = is_numeric($v) ? (float) $v : null;
        if ($n === null) return e((string) $v).' '.e($unit);
        $body = str_replace('.', ',', (string) abs($n));
        $signed = $n > 0 ? '+'.$body : ($n < 0 ? '-'.$body : $body);

        return e($signed).' '.e($unit);
    };
    $mark = fn ($v, $on) => $v === $on ? '☒' : '☐';
    $fmtDate = function ($v) {
        if (! $v) return '';
        try { return \Carbon\Carbon::parse($v)->format('d/m/Y'); } catch (\Throwable $e) { return (string) $v; }
    };
    $logo = is_array($p['logo_centre'] ?? null) ? $p['logo_centre'] : [];
    $logoPath = $logo['path'] ?? public_path('images/amh-logo.png');
    $logoSrc = str_replace('\\', '/', $logoPath);
    $logoOk = is_string($logoPath) && is_readable($logoPath);
    $ref = trim((string) ($doc['reference'] ?? 'EN-VER-12')) ?: 'EN-VER-12';
    $ver = trim((string) ($doc['version'] ?? '01')) ?: '01';
    $pageHtml = fn (int $n, int $total = 2) => preg_replace('/(\d+)/', '<strong>$1</strong>', "Page {$n} sur {$total}");
    $horlogeValeur = $h['valeur'] ?? null;
    if ($horlogeValeur === null || $horlogeValeur === '') $horlogeValeur = '2min/jr';
    $horlogeEcartEmpty = ($h['ecart'] ?? null) === null || ($h['ecart'] ?? '') === '';
@endphp

<div class="sheet sheet-page1">
    <table>
        <tr>
            <td class="hdr-left">
                @if($logoOk)
                    <img src="{{ $logoSrc }}" alt="AMH" class="logo">
                @else
                    <strong>AMH</strong>
                @endif
            </td>
            <td class="hdr-center">
                <div class="hdr-smq">SYSTEME DE MANAGEMENT DE LA QUALITE</div>
                <div class="hdr-title">FICHE D'INTERVENTION VERIFICATION PERIODIQUE</div>
            </td>
            <td class="hdr-right">
                <div class="hdr-meta-ref">{{ $ref }}</div>
                <div class="hdr-meta-ver">Version : {{ $ver }}</div>
                <div class="hdr-meta-page">{!! $pageHtml(1) !!}</div>
            </td>
        </tr>
    </table>

    <table>
        <tr>
            <td style="width:33%"><strong>N° :</strong> <span class="ul">{!! $ul($ent['numero'] ?? null) !!}</span></td>
            <td style="width:33%"><strong>Ordre de service N° :</strong> <span class="ul">{!! $ul($ent['numero_ordre_service'] ?? null) !!}</span></td>
            <td style="width:34%"><strong>Intervenant :</strong> <span class="ul">{!! $ul($ent['intervenant'] ?? null) !!}</span></td>
        </tr>
        <tr>
            <td colspan="3">
                <strong>Présence de conflit d'intérêt :</strong>
                <span class="mono">{{ $mark($ent['conflit_interet'] ?? null, true) }} OUI*</span>
                <span class="mono">{{ $mark($ent['conflit_interet'] ?? null, false) }} NON</span>
                <div class="foot">*Remplir le formulaire de déclaration de conflit d'intérêt</div>
            </td>
        </tr>
    </table>

    <table class="page1-criteres">
        <colgroup>
            <col class="crit-col-point" />
            <col class="crit-col-check" />
            <col class="crit-col-check" />
            <col />
        </colgroup>
        <tr><th colspan="4" class="sec">CRITERES A VERIFIER POUR VERIFICATION PERIODIQUE</th></tr>
        <tr class="sub">
            <th rowspan="2" class="thl crit-col-point">Points de Contrôle</th>
            <th colspan="2" class="chrono-etat-head">Conforme</th>
            <th rowspan="2" class="thl">Observations</th>
        </tr>
        <tr class="sub">
            <th>Oui</th>
            <th>Non</th>
        </tr>
        @foreach($crit as $i => $row)
        <tr @if($i % 2 === 1) class="alt" @endif>
            <td class="crit-point">{{ $row['point_controle'] ?? '' }}</td>
            <td class="chk">@if(!empty($row['refus_row'])){{ !empty($row['refus_checked']) ? '☒' : '☐' }}@else{{ ($row['conforme'] ?? null) === true ? '☒' : '☐' }}@endif</td>
            <td class="chk">@if(empty($row['refus_row'])){{ ($row['conforme'] ?? null) === false ? '☒' : '☐' }}@endif</td>
            <td>{!! $ul($row['observations'] ?? null) !!}</td>
        </tr>
        @endforeach
    </table>

    <table>
        <tr><th colspan="4" class="sec">EQUIPEMENTS UTILISES</th></tr>
        @foreach($eqMatrix as $eqRow)
        <tr>
            @foreach($eqRow as $eqCell)
            <td class="tdc">@if($eqCell){{ $eqCell['code'] ?? '' }} <span class="mono">{{ !empty($eqCell['utilise']) ? '☒' : '☐' }}</span>@endif</td>
            @endforeach
        </tr>
        @endforeach
    </table>

    <table>
        <tr><th colspan="4" class="sec">IDENTIFICATION VEHICULE</th></tr>
        <tr>
            <th class="thl">MARQUE</th>
            <td><span class="ul">{!! $ul($veh['marque'] ?? null) !!}</span></td>
            <th class="thl">N° CHASSIS</th>
            <td><span class="ul">{!! $ul($veh['numero_chassis'] ?? null) !!}</span></td>
        </tr>
        <tr>
            <th class="thl">TYPE</th>
            <td><span class="ul">{!! $ul($veh['type'] ?? null) !!}</span></td>
            <th class="thl">KILOMETRAGE</th>
            <td><span class="ul">{!! $ul($veh['kilometrage'] ?? null) !!}</span></td>
        </tr>
        <tr>
            <th class="thl">IMMATRICULATION</th>
            <td><span class="ul">{!! $ul($veh['immatriculation'] ?? null) !!}</span></td>
            <th class="thl">DATE DE MEC</th>
            <td><span class="ul">{!! $ul($fmtDate($veh['date_mec'] ?? null)) !!}</span></td>
        </tr>
    </table>

    <table>
        <tr><th colspan="4" class="sec">CONDITIONS D'ESSAI</th></tr>
        <tr class="sub"><th class="thl">Critère</th><th>Conforme</th><th>Non Conforme</th><th class="thl">Observation</th></tr>
        @foreach($cond as $i => $row)
        <tr @if($i % 2 === 1) class="alt" @endif>
            <td>{{ $row['libelle'] ?? '' }}</td>
            <td class="chk">{{ !empty($row['conforme_oui']) ? '☒' : '☐' }}</td>
            <td class="chk">{{ !empty($row['conforme_non']) ? '☒' : '☐' }}</td>
            <td><span class="ul ul-fill">{!! $ul($row['observations'] ?? null) !!}</span></td>
        </tr>
        @endforeach
    </table>

    <table>
        <tr>
            <th class="th-row pneu-usure-label">PRESSION DES<br>PNEUS</th>
            <td class="tdc"><span class="ul">{!! $ulUnit($pr['ag'] ?? null, 'Bar') !!}</span></td>
            <td class="tdc"><span class="ul">{!! $ulUnit($pr['ad'] ?? null, 'Bar') !!}</span></td>
            <th class="th-row pneu-side-label">G</th>
            <td class="tdc"><span class="ul">{!! $ulUnit($pr['arg'] ?? null, 'Bar') !!}</span></td>
            <td class="tdc"><span class="ul">{!! $ulUnit($pr['ard'] ?? null, 'Bar') !!}</span></td>
            <th class="th-row pneu-side-label">D</th>
        </tr>
        @for($ui = 0; $ui < 4; $ui++)
        <tr @if($ui % 2 === 1) class="alt" @endif>
            @if($ui === 0)<th rowspan="4" class="th-row pneu-usure-label">USURE DES PNEUS</th>@endif
            <td class="tdc"><span class="ul">{!! $ulUnit($us['g'][$ui] ?? ($ui === 0 ? ($us['ag'] ?? null) : null), 'mm') !!}</span></td>
            <td class="tdc"><span class="ul">{!! $ulUnit($us['d'][$ui] ?? ($ui === 0 ? ($us['ad'] ?? null) : null), 'mm') !!}</span></td>
            @if($ui === 0)<th rowspan="4" class="th-row pneu-side-label">G</th>@endif
            <td class="tdc"><span class="ul">{!! $ulUnit($us['g'][$ui + 4] ?? ($ui === 0 ? ($us['arg'] ?? null) : null), 'mm') !!}</span></td>
            <td class="tdc"><span class="ul">{!! $ulUnit($us['d'][$ui + 4] ?? ($ui === 0 ? ($us['ard'] ?? null) : null), 'mm') !!}</span></td>
            @if($ui === 0)<th rowspan="4" class="th-row pneu-side-label">D</th>@endif
        </tr>
        @endfor
        <tr>
            <td colspan="7"><strong>MARQUE PNEU :</strong> <span class="ul ul-lg">{!! $ul($pn['marque'] ?? null) !!}</span> | <strong>REF :</strong> <span class="ul ul-lg">{!! $ul($pn['reference'] ?? null) !!}</span></td>
        </tr>
    </table>

    <table class="page1-chrono">
        <tr>
            <td><strong>MARQUE :</strong> <span class="ul">{!! $ul($ch['marque'] ?? null) !!}</span></td>
            <td><strong>TYPE/MODÈLE :</strong> <span class="ul">{!! $ul($ch['type'] ?? null) !!}</span></td>
            <td><strong>V.MAX :</strong> <span class="ul">{!! $ul(isset($ch['v_max']) ? (string) $ch['v_max'] : null) !!}</span> km/h</td>
        </tr>
        <tr>
            <td><strong>N° SERIE :</strong> <span class="ul">{!! $ul($ch['numero_serie'] ?? null) !!}</span></td>
            <td colspan="2"><strong>ANNEE de fabrication :</strong> <span class="ul">{!! $ul($ch['annee_fabrication'] ?? null) !!}</span></td>
        </tr>
        <tr>
            <td><strong>VOLTAGE :</strong> <span class="mono">{{ $v12 ? '☒' : '☐' }} 12V</span> <span class="mono">{{ $v24 ? '☒' : '☐' }} 24V</span></td>
            <th class="thl chrono-label">N° HOMO/MA</th>
            <td><span class="ul ul-lg">{!! $ul($ch['numero_homologation'] ?? null) !!}</span></td>
        </tr>
        <tr>
            <th class="thl chrono-label">MESURE TEMPERATURE (°C)</th>
            <td colspan="2"><span class="ul ul-md">{!! $ul($p['temperature_controle'] ?? null) !!}</span></td>
        </tr>
    </table>
</div>

<div class="sheet">
    <table>
        <tr>
            <td class="hdr-left">
                @if($logoOk)
                    <img src="{{ $logoSrc }}" alt="AMH" class="logo">
                @else
                    <strong>AMH</strong>
                @endif
            </td>
            <td class="hdr-center">
                <div class="hdr-smq">SYSTEME DE MANAGEMENT DE LA QUALITE</div>
                <div class="hdr-title">FICHE D'INTERVENTION VERIFICATION PERIODIQUE</div>
            </td>
            <td class="hdr-right">
                <div class="hdr-meta-ref">{{ $ref }}</div>
                <div class="hdr-meta-ver">Version : {{ $ver }}</div>
                <div class="hdr-meta-page">{!! $pageHtml(2) !!}</div>
            </td>
        </tr>
    </table>

    <table>
        <colgroup><col class="compat-col-label" /><col class="compat-col-check" /><col class="compat-col-check" /></colgroup>
        <tr>
            <td class="accred-label">Inspection sous accréditation</td>
            <td class="chk"><span class="mono">{{ $mark($p['inspection_sous_accreditation'] ?? null, true) }}</span> Oui</td>
            <td class="chk"><span class="mono">{{ $mark($p['inspection_sous_accreditation'] ?? null, false) }}</span> Non</td>
        </tr>
    </table>

    <table class="disk-table page2-disk">
        <colgroup>
            <col class="disk-col-ctrl" span="5" />
            <col class="disk-col-valeur" />
            <col class="disk-col-ecart" />
            <col class="disk-col-mid" />
            <col class="disk-col-last" />
        </colgroup>
        <tr><th colspan="9" class="sec disk-title">CONTROLE DE DISQUE</th></tr>
        <tr>
            <td colspan="3"><strong>Kilométrage avant le cycle (km)</strong></td>
            <td class="tdc"><span class="ul ul-md">{!! $ul($cd['kilometrage_avant'] ?? null) !!}</span></td>
            <td colspan="3"><strong>Kilométrage après le cycle (km)</strong></td>
            <td colspan="2" class="tdc"><span class="ul ul-md">{!! $ul($cd['kilometrage_apres'] ?? null) !!}</span></td>
        </tr>
        <tr class="sub"><th colspan="5" rowspan="2" class="thl">CONTROLE</th><th rowspan="2">VALEUR (s/jr)</th><th rowspan="2">ECART</th><th colspan="2" class="chrono-etat-head">CONFORMITE</th></tr>
        <tr class="sub"><th>OUI</th><th>NON</th></tr>
        <tr>
            <th colspan="5" class="th-row">Dérive d'horloge (s)</th>
            <td class="tdc"><span class="ul">{!! $ul($horlogeValeur ?? '2min/jr') !!}</span></td>
            <td class="tdc {{ $horlogeEcartEmpty ? 'disk-ecart-black' : '' }}"><span class="ul">{!! $ul($h['ecart'] ?? null) !!}</span></td>
            <td class="chk">{{ ($h['conforme'] ?? null) === true ? '☒' : '☐' }}</td>
            <td class="chk">{{ ($h['conforme'] ?? null) === false ? '☒' : '☐' }}</td>
        </tr>
        <tr>
            <th colspan="5" class="th-row">Distance (km)</th>
            <td class="tdc"><span class="ul">{!! $ul($dist['valeur'] ?? null) !!}</span></td>
            <td class="tdc"><span class="ul">{!! $ul($dist['ecart'] ?? null) !!}</span></td>
            <td class="chk">{{ ($dist['conforme'] ?? null) === true ? '☒' : '☐' }}</td>
            <td class="chk">{{ ($dist['conforme'] ?? null) === false ? '☒' : '☐' }}</td>
        </tr>
        <tr class="sub"><th colspan="3" class="chrono-etat-head">Vitesse (Km/h)</th><th>Durée (min)</th><th>Activité</th><th colspan="4" class="disk-grey">&nbsp;</th></tr>
        @foreach($acts as $i => $row)
        @php
            $vc = $row['vitesse_cols'] ?? [];
            $simple = $row['vitesse_simple'] ?? null;
            $tripleBySimple = ['70' => ['70', '80', '100'], '100' => ['100', '120', '160']];
            $hasSimple = $simple !== null && $simple !== '';
            if ($hasSimple && isset($tripleBySimple[(string) $simple])) {
                $c0 = $tripleBySimple[(string) $simple][0];
                $c1 = $tripleBySimple[(string) $simple][1];
                $c2 = $tripleBySimple[(string) $simple][2];
                $hasSimple = false;
            } else {
                $c0 = $hasSimple ? $simple : ($vc['0'] ?? $vc[0] ?? '');
                $c1 = $hasSimple ? '' : ($vc['1'] ?? $vc[1] ?? '');
                $c2 = $hasSimple ? '' : ($vc['2'] ?? $vc[2] ?? '');
                if ($c0 !== '' && $c1 === '' && $c2 === '' && ! $hasSimple) {
                    $c1 = '140';
                    $c2 = '180';
                }
            }
            $actRaw = trim((string) ($row['activite'] ?? ''));
            $actLabel = ($actRaw === '' || $actRaw === '—') ? '' : (preg_match('/^repos$/i', $actRaw) || str_starts_with($actRaw, 'Repos') ? 'Repos' : 'Conduite');
            $traitee = isset($row['vitesse_traitee']) && $row['vitesse_traitee'] !== '' && $row['vitesse_traitee'] !== null
                ? (string) $row['vitesse_traitee']
                : '';
            $speedClass = static fn ($v) => $traitee !== '' && (string) $v === $traitee ? 'speed-treated' : '';
        @endphp
        <tr @if($i % 2 === 1) class="alt" @endif>
            @if($hasSimple)
                <td colspan="3" class="tdc"><span class="{{ $speedClass($simple) }}">{{ $simple }}</span></td>
            @else
                <td class="tdc">@if($c0 !== '')<span class="{{ $speedClass($c0) }}">{{ $c0 }}</span>@endif</td>
                <td class="tdc">@if($c1 !== '')<span class="{{ $speedClass($c1) }}">{{ $c1 }}</span>@else&nbsp;@endif</td>
                <td class="tdc">@if($c2 !== '')<span class="{{ $speedClass($c2) }}">{{ $c2 }}</span>@else&nbsp;@endif</td>
            @endif
            <td class="tdc">{{ $row['duree_min'] ?? '3' }}</td>
            <td class="tdc">{!! $actLabel !== '' ? e($actLabel) : '&nbsp;' !!}</td>
            <td class="tdc"><span class="ul">{!! $ulUnit($row['valeur_mesuree'] ?? null, 'km/h') !!}</span></td>
            <td class="tdc"><span class="ul">{!! $ulSignedUnit($row['ecart'] ?? null, 'km/h') !!}</span></td>
            <td class="chk">{{ ($row['conforme'] ?? null) === true ? '☒' : '☐' }}</td>
            <td class="chk">{{ ($row['conforme'] ?? null) === false ? '☒' : '☐' }}</td>
        </tr>
        @endforeach
    </table>

    <table>
        <tr><th colspan="4" class="sec">MESURE DE LA CIRCONFERENCE EFFECTIVE</th></tr>
        <tr><td>Si L ≥ 2400</td><td colspan="2">La mesure se fait sur Banc à rouleau</td><td><strong>L (mm) :</strong> <span class="ul">{!! $ul($circ['l'] ?? null) !!}</span></td></tr>
        <tr><td>Si L &lt; 2400</td><td colspan="3">Mesurer L sur piste : (Ld + Lg) / 2</td></tr>
        <tr>
            <td><strong>Ld :</strong> <span class="ul">{!! $ul($circ['ld'] ?? null) !!}</span></td>
            <td><strong>Lg :</strong> <span class="ul">{!! $ul($circ['lg'] ?? null) !!}</span></td>
            <td colspan="2"><strong>Lm (mm) :</strong> <span class="ul">{!! $ul($circ['lm'] ?? null) !!}</span></td>
        </tr>
    </table>

    <table>
        <tr><th colspan="3" class="sec">ANCIENNES PARAMETRES D'INSTALLATION</th></tr>
        <tr>
            <td><strong>W (imp/km) :</strong> <span class="ul">{!! $ul($anc['w'] ?? null) !!}</span></td>
            <td><strong>k (imp/km) :</strong> <span class="ul">{!! $ul($anc['k'] ?? null) !!}</span></td>
            <td><strong>L (mm) :</strong> <span class="ul">{!! $ul($anc['l'] ?? null) !!}</span></td>
        </tr>
    </table>

    <table>
        <tr><th colspan="5" class="sec">TEST 1000 m (Sur banc à rouleaux à une vitesse de 50 km/h (±5 km/h))</th></tr>
        <tr class="sub"><th rowspan="2">Vitesse Banc</th><th rowspan="2">Vitesse Chrono</th><th rowspan="2">Ecart</th><th colspan="2">Conformité</th></tr>
        <tr class="sub"><th>Oui</th><th>Non</th></tr>
        <tr>
            <td class="tdc"><span class="ul">{!! $ulUnit($t1['vitesse_banc_kmh'] ?? null, 'km/h') !!}</span></td>
            <td class="tdc"><span class="ul">{!! $ulUnit($t1['vitesse_chrono_kmh'] ?? null, 'km/h') !!}</span></td>
            <td class="tdc"><span class="ul">{!! $ulUnit($t1['ecart_vitesse_kmh'] ?? null, 'km/h') !!}</span></td>
            <td class="chk">{{ ($t1['conforme_vitesse'] ?? null) === true ? '☒' : '☐' }}</td>
            <td class="chk">{{ ($t1['conforme_vitesse'] ?? null) === false ? '☒' : '☐' }}</td>
        </tr>
        <tr class="sub"><th>Distance Banc</th><th>Distance Chrono</th><th>Ecart</th><th>Oui</th><th>Non</th></tr>
        <tr>
            <td class="tdc"><span class="ul">{!! $ulUnit($t1['distance_banc_m'] ?? null, 'm') !!}</span></td>
            <td class="tdc"><span class="ul">{!! $ulUnit($t1['distance_chrono_m'] ?? null, 'm') !!}</span></td>
            <td class="tdc"><span class="ul">{!! $ulUnit($t1['ecart_pct'] ?? null, '%') !!}</span></td>
            <td class="chk">{{ ($t1['conforme_distance'] ?? null) === true ? '☒' : '☐' }}</td>
            <td class="chk">{{ ($t1['conforme_distance'] ?? null) === false ? '☒' : '☐' }}</td>
        </tr>
    </table>

    <table class="page2-validation">
        <colgroup>
            <col class="validation-col-label" />
            <col />
        </colgroup>
        <tr><th colspan="2" class="sec">VALIDATION</th></tr>
        <tr>
            <th class="thl validation-label">Vérificateur</th>
            <td><span class="ul ul-lg">{!! $ul($val['visa_verificateur_nom'] ?? null) !!}</span></td>
        </tr>
        <tr>
            <th class="thl validation-label">DATE</th>
            <td><span class="ul ul-md">{!! $ul($fmtDate($val['visa_verificateur_date'] ?? null)) !!}</span></td>
        </tr>
        <tr>
            <th class="thl validation-label">SIGNATURE</th>
            <td class="sig-cell">
                @if(!empty($val['visa_verificateur_signature']))
                    <div class="sig-wrap"><img src="{{ $val['visa_verificateur_signature'] }}" class="sig" alt=""></div>
                @endif
            </td>
        </tr>
    </table>
</div>
</body>
</html>
