<!DOCTYPE html>
<html lang="fr">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    @php
        /* =========================================================================
         * CONFIGURATION DU PDF — ne modifier que les valeurs ci-dessous
         * Regroupée par zone : page / font / header / section / body / blocks / visa / foot
         * → police, tailles et couleurs adaptables en un seul endroit
         *   (les couleurs « section » sont alignées sur le logo AMH)
         * ========================================================================= */
        $cfg = [
            // --- PAGE (format + feuille) ---
            'page' => [
                'size' => 'A4 portrait',
                'sheet_width' => '210mm', // largeur de la feuille
                'sheet_padding' => '3mm 5mm', // marges internes de la feuille
            ],

            // --- POLICE GÉNÉRALE (adaptable) ---
            'font' => [
                'family' => 'Calibri, "Calibri (Corps)", "Segoe UI", Arial, Helvetica, sans-serif',
                'size' => '13px', // corps de texte
                'line' => '1.05', // interligne
            ],

            // --- ENTÊTE (logo / SMQ / titre / métadonnées) ---
            'header' => [
                'title' => '13pt', // titre principal
                'smq' => '9pt', // bandeau SMQ
                'meta' => '9pt', // référence / version / page
                'logo_width' => '58mm', // largeur du logo
                'logo_max_width' => '94%',
                'logo_max_height' => '28mm',
                'cell_padding' => '2mm 4mm', // cellule du logo
                'title_padding' => '5px 4px 6px', // bandeau du titre
            ],

            // --- TITRES DE SECTION (couleurs alignées sur le logo) ---
            'section' => [
                'bg' => '#dbeafe', // fond des titres de section (bleu très clair)
                'text' => '#1e3a8a', // texte des titres
                'sub_bg' => '#eff6ff', // fond des sous-titres
                'sub_text' => '#1e3a8a',
                'size' => '13.5px',
            ],

            // --- CORPS DES TABLEAUX ---
            'body' => [
                'size' => '13px', // texte des cellules
                'cell_padding' => '1.4px 3px', // espacement des cellules (dense : 2 pages)
                'chrono_row_height' => '6.2mm', // hauteur des lignes du tableau chrono
                'label_bg' => '#f1f5f9', // fond des libellés
                'label_text' => '#0f172a',
                'alt_bg' => '#f8fafc', // lignes alternées
                'value_bg' => '#ffffff',
                'value_text' => '#000000',
                'border' => '#222222',
            ],

            // --- BLOCS SPÉCIAUX (disque, écarts, vitesse) ---
            'blocks' => [
                'disk_bg' => '#bdd7ee',
                'disk_grey' => '#bfbfbf',
                'disk_black' => '#000000',
                'speed_ok' => '#008000',
            ],

            // --- CASES À COCHER / PETITS TEXTES ---
            'check' => [
                'size' => '13px',
            ],

            // --- VISAS & SIGNATURES ---
            'visa' => [
                'box_height' => '16mm', // hauteur du bloc visa (2 pages garanties)
                'cell_padding' => '4px 8px',
                'title_family' => '"Trebuchet MS", Arial, Helvetica, sans-serif',
                'title_size' => '13px',
                'sig_max_height' => '58px', // hauteur max de la signature (2 pages garanties)
                'sig_max_width' => '220px',
            ],

            // --- PIED DE PAGE ---
            'foot' => [
                'family' => '"Trebuchet MS", Arial, Helvetica, sans-serif',
                'size' => '13px',
            ],
        ];
    @endphp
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
        @page { size: {{ $cfg['page']['size'] }}; margin: 0; }
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; }
        body {
            font-family: {{ $cfg['font']['family'] }};
            font-size: {{ $cfg['font']['size'] }};
            line-height: {{ $cfg['font']['line'] }};
            color: {{ $cfg['body']['value_text'] }};
        }
        .sheet {
            width: {{ $cfg['page']['sheet_width'] }};
            padding: {{ $cfg['page']['sheet_padding'] }};
            box-sizing: border-box;
            overflow: hidden;
        }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; margin-top: 3px; }
        th, td {
            border: 1px solid {{ $cfg['body']['border'] }};
            padding: {{ $cfg['body']['cell_padding'] }};
            vertical-align: middle;
            font-size: {{ $cfg['body']['size'] }};
            word-wrap: break-word;
        }
        .sec {
            background: {{ $cfg['section']['bg'] }};
            color: {{ $cfg['section']['text'] }};
            font-weight: bold;
            text-align: center;
            text-transform: uppercase;
            font-size: {{ $cfg['section']['size'] }};
        }
        .sub { background: {{ $cfg['section']['sub_bg'] }}; color: {{ $cfg['section']['sub_text'] }}; font-weight: bold; text-align: center; }
        .thl { background: {{ $cfg['body']['label_bg'] }}; color: {{ $cfg['body']['label_text'] }}; font-weight: bold; text-align: left; }
        .alt { background: {{ $cfg['body']['alt_bg'] }}; }
        .gap { width: 2%; border-left: 0; border-right: 0; background: #fff; }
        .mono { font-family: {{ $cfg['font']['family'] }}; font-size: {{ $cfg['body']['size'] }}; }
        .ul { display: inline-block; min-width: 32px; vertical-align: baseline; }
        .ul-md { min-width: 48px; }
        .ul-lg { min-width: 90px; }
        .ul-xl { min-width: 180px; }
        .ul-fill { min-width: 120px; }
        .compat-label { white-space: nowrap; font-size: {{ $cfg['check']['size'] }}; }
        .compat-col-label { width: 84%; }
        .compat-col-check { width: 8%; }
        .chk { text-align: center; width: 8%; }
        .tdc { text-align: center; }
        .tdl { font-weight: bold; text-align: center; background: {{ $cfg['body']['label_bg'] }}; }
        .th-row { font-weight: bold; text-align: left; background: {{ $cfg['body']['alt_bg'] }}; }
        .foot {
            font-family: {{ $cfg['foot']['family'] }};
            font-size: {{ $cfg['foot']['size'] }};
            font-weight: bold;
            font-style: normal;
            text-align: center;
        }
        .sig-wrap { width: 100%; text-align: center; margin-top: 4px; }
        .sig { max-height: {{ $cfg['visa']['sig_max_height'] }}; max-width: {{ $cfg['visa']['sig_max_width'] }}; display: inline-block; margin: 0 auto; }
        .ul,
        .tdc {
            text-transform: uppercase;
        }
        .sheet-page1 { page-break-after: auto; }
        .sheet-page2 {
            page-break-before: always;
            page-break-after: avoid;
        }
        .page-break {
            display: none;
            height: 0;
            margin: 0;
            padding: 0;
            line-height: 0;
            font-size: 0;
        }
        .hdr-left { width: 34%; vertical-align: middle; text-align: center; padding: {{ $cfg['header']['cell_padding'] }}; }
        .hdr-center { width: 46%; padding: 0; vertical-align: top; }
        .hdr-right { width: 20%; padding: 0; vertical-align: top; }
        .logo {
            display: block;
            width: {{ $cfg['header']['logo_width'] }};
            max-width: {{ $cfg['header']['logo_max_width'] }};
            height: auto;
            max-height: {{ $cfg['header']['logo_max_height'] }};
            object-fit: contain;
            margin: 0 auto;
        }
        .hdr-smq,
        .hdr-meta-ref {
            font-size: {{ $cfg['header']['smq'] }};
            font-weight: bold;
            text-transform: uppercase;
            text-align: center;
            padding: 3px 4px;
            line-height: 1.05;
            letter-spacing: 0.03em;
            border-bottom: 0.5pt solid #000;
        }
        .hdr-title {
            font-family: {{ $cfg['font']['family'] }};
            font-size: {{ $cfg['header']['title'] }};
            font-weight: bold;
            text-transform: uppercase;
            text-align: center;
            padding: {{ $cfg['header']['title_padding'] }};
            line-height: 1.1;
        }
        .hdr-meta-ver,
        .hdr-meta-page {
            font-size: {{ $cfg['header']['meta'] }};
            font-weight: bold;
            text-align: center;
            padding: 3px 3px;
        }
        .hdr-meta-ver {
            border-bottom: 0.5pt solid #000;
        }
        .chrono-etat-head { text-align: center; }
        .eq-title { width: 28%; text-align: left; background: {{ $cfg['body']['value_bg'] }}; font-weight: bold; vertical-align: middle; }
        .eq { text-align: center; font-size: {{ $cfg['body']['size'] }}; }
        .visa {
            height: {{ $cfg['visa']['box_height'] }};
            padding: {{ $cfg['visa']['cell_padding'] }};
            page-break-inside: avoid;
        }
        .visa-title {
            text-align: center;
            font-family: {{ $cfg['visa']['title_family'] }};
            font-size: {{ $cfg['visa']['title_size'] }};
            font-weight: bold;
        }
        .pneu-usure-label { vertical-align: middle; text-align: left; line-height: 1.2; }
        .pneu-side-label { vertical-align: middle; text-align: center; background: {{ $cfg['body']['label_bg'] }}; font-weight: bold; }
        .chrono-element { width: 82%; white-space: nowrap; font-size: {{ $cfg['check']['size'] }}; }
        .controle-chrono-table th,
        .controle-chrono-table td { min-height: {{ $cfg['body']['chrono_row_height'] }}; height: {{ $cfg['body']['chrono_row_height'] }}; }
        .chrono-check { width: 9%; min-width: 10mm; }
        .disk-title { background: {{ $cfg['blocks']['disk_bg'] }}; }
        .disk-table col.disk-col-ctrl { width: 11%; }
        .disk-table col.disk-col-valeur,
        .disk-table col.disk-col-ecart { width: 12%; }
        .disk-table col.disk-col-mid { width: 10%; }
        .disk-table col.disk-col-last { width: 10%; }
        .disk-table .th-row { white-space: nowrap; }
        .disk-grey { background: {{ $cfg['blocks']['disk_grey'] }}; }
        .disk-ecart-black { background: {{ $cfg['blocks']['disk_black'] }}; color: #000; }
        .speed-treated { color: {{ $cfg['blocks']['speed_ok'] }}; font-weight: bold; }
        .accred-label {
            white-space: nowrap;
            font-family: {{ $cfg['visa']['title_family'] }};
            font-size: {{ $cfg['visa']['title_size'] }};
            font-weight: bold;
        }
        /* Typographie uniforme (identique à l’impression front) */
        body {
            font-family: {{ $cfg['font']['family'] }} !important;
            font-size: {{ $cfg['font']['size'] }} !important;
        }
        table, th, td, p, div, span {
            font-family: {{ $cfg['font']['family'] }} !important;
            font-size: {{ $cfg['body']['size'] }} !important;
            line-height: {{ $cfg['font']['line'] }} !important;
        }
        .hdr-smq,
        .hdr-meta-ref,
        .hdr-meta-ver,
        .hdr-meta-page {
            font-size: {{ $cfg['header']['smq'] }} !important;
        }
        .hdr-title,
        h1, h2 {
            font-size: {{ $cfg['header']['title'] }} !important;
            font-weight: 800 !important;
        }
        .sec,
        .sub {
            font-size: {{ $cfg['section']['size'] }} !important;
        }
        .foot {
            font-size: {{ $cfg['foot']['size'] }} !important;
        }
        .visa-title,
        .accred-label {
            font-size: {{ $cfg['visa']['title_size'] }} !important;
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
    $em = $p['essais_metrologiques'] ?? [];
    $t1 = $p['test_1000m'] ?? [];
    $val = $p['validation'] ?? [];
    $pn = $p['pneus'] ?? [];
    $pr = $pn['pression'] ?? [];
    $us = $pn['usure'] ?? [];
    $cond = is_array($p['conditions_essai'] ?? null) ? $p['conditions_essai'] : [];
    $controleChrono = is_array($p['controle_chronotachygraphe'] ?? null) ? $p['controle_chronotachygraphe'] : [];
    $testsActivite = is_array($p['tests_activite'] ?? null) ? $p['tests_activite'] : [];
    $eqMatrix = is_array($p['equipements_matrix'] ?? null) ? $p['equipements_matrix'] : [];
    if ($eqMatrix === []) {
        $byCode = [];
        foreach (is_array($p['equipements'] ?? null) ? $p['equipements'] : [] as $eq) {
            $byCode[$eq['code'] ?? ''] = $eq;
        }
        $layout = [[1, 5, 8, 12], [2, 6, 9, 13], [3, 7, 10, 14], [4, null, 11, 15]];
        foreach ($layout as $rowNums) {
            $row = [];
            foreach ($rowNums as $n) {
                if ($n === null) { $row[] = null; continue; }
                $code = sprintf('AMH:%03d', $n);
                $row[] = $byCode[$code] ?? ['code' => $code, 'utilise' => false];
            }
            $eqMatrix[] = $row;
        }
    }
    $ul = function ($v) {
        if ($v === null || $v === '' || $v === '—') return '&nbsp;';
        return e((string) $v);
    };
    $ulUnit = function ($v, $unit) {
        if ($v === null || $v === '' || $v === '—') return '&nbsp;';
        return e((string) $v).' '.e($unit);
    };
    $mark = fn ($v, $on) => $v === $on ? '☒' : '☐';
    $ulSignedUnit = function ($v, $unit) {
        $blankDash = html_entity_decode('&mdash;', ENT_QUOTES, 'UTF-8');
        if ($v === null || $v === '' || trim((string) $v) === $blankDash) return '&nbsp;';
        $n = is_numeric($v) ? (float) $v : null;
        if ($n === null) return e((string) $v).' '.e($unit);
        $body = str_replace('.', ',', (string) abs($n));
        $signed = $n > 0 ? '+'.$body : ($n < 0 ? '-'.$body : $body);

        return e($signed).' '.e($unit);
    };
    $markOkNok = function ($ok) {
        if ($ok === true) return ['ok' => '☒', 'nok' => '☐'];
        if ($ok === false) return ['ok' => '☐', 'nok' => '☒'];
        return ['ok' => '☐', 'nok' => '☐'];
    };
    $fmtDate = function ($v) {
        if (! $v) return '';
        try { return \Carbon\Carbon::parse($v)->format('d/m/Y'); } catch (\Throwable $e) { return (string) $v; }
    };
    $conflit = $ent['conflit_interet'] ?? null;
    $depose = $p['depose_echange_standard'] ?? null;
    $compat = $p['compatibilite_etalonnage'] ?? null;
    $accred = $p['inspection_sous_accreditation'] ?? null;
    $refusChecked = ! empty($p['refus_checked']);
    $refusMotif = $p['refus_incompatibilite'] ?? null;
    $__ref = trim((string) ($doc['reference'] ?? 'EN-VER -03')) ?: 'EN-VER -03';
    $__ver = trim((string) ($doc['version'] ?? '05')) ?: '05';
    $pageHtml = fn (int $n, int $total = 2) => preg_replace('/(\d+)/', '<strong>$1</strong>', "Page {$n} sur {$total}");
    $logo = is_array($p['logo_centre'] ?? null) ? $p['logo_centre'] : [];
    $logoPath = $logo['path'] ?? public_path('images/amh-logo.png');
    $logoSrc = str_replace('\\', '/', $logoPath);
    $logoOk = is_string($logoPath) && is_readable($logoPath);
    $h = $cd['horloge'] ?? [];
    $dist = $cd['distance'] ?? [];
    $v12 = ($ch['voltage'] ?? '') === '12V';
    $v24 = ($ch['voltage'] ?? '') === '24V';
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
<div class="hdr-title">FICHE D'INTERVENTION VERIFICATION APRES INSTALLATION</div>
</td>
<td class="hdr-right">
<div class="hdr-meta-ref">{{ $__ref }}</div>
<div class="hdr-meta-ver">Version : {{ $__ver }}</div>
<div class="hdr-meta-page">{!! $pageHtml(1) !!}</div>
</td>
</tr>
</table>

<table>
<tr>
<td style="width:33%"><strong>N° :</strong> <span class="ul">{!! $ul($ent['numero'] ?? null) !!}</span></td>
<td style="width:33%"><strong>Ordre de servie N° :</strong> <span class="ul">{!! $ul($ent['numero_ordre_service'] ?? null) !!}</span></td>
<td style="width:34%"><strong>Intervenant :</strong> <span class="ul">{!! $ul($ent['intervenant'] ?? null) !!}</span></td>
</tr>
<tr>
<td colspan="3">
<strong>Présence de conflit d'intérêt :</strong>
<span class="mono">{{ $mark($conflit, true) }} OUI*</span>
<span class="mono">{{ $mark($conflit, false) }} NON</span>
<div class="foot">*Remplir le formulaire de déclaration de conflit d'intérêt</div>
</td>
</tr>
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
<td class="chk">{{ ! empty($row['conforme_oui']) ? '☒' : '☐' }}</td>
<td class="chk">{{ ! empty($row['conforme_non']) ? '☒' : '☐' }}</td>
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
@if($ui === 0)
<th rowspan="4" class="th-row pneu-usure-label">USURE DES PNEUS</th>
@endif
<td class="tdc"><span class="ul">{!! $ulUnit($us['g'][$ui] ?? ($ui === 0 ? ($us['ag'] ?? null) : null), 'mm') !!}</span></td>
<td class="tdc"><span class="ul">{!! $ulUnit($us['d'][$ui] ?? ($ui === 0 ? ($us['ad'] ?? null) : null), 'mm') !!}</span></td>
@if($ui === 0)
<th rowspan="4" class="th-row pneu-side-label">G</th>
@endif
<td class="tdc"><span class="ul">{!! $ulUnit($us['g'][$ui + 4] ?? ($ui === 0 ? ($us['arg'] ?? null) : null), 'mm') !!}</span></td>
<td class="tdc"><span class="ul">{!! $ulUnit($us['d'][$ui + 4] ?? ($ui === 0 ? ($us['ard'] ?? null) : null), 'mm') !!}</span></td>
@if($ui === 0)
<th rowspan="4" class="th-row pneu-side-label">D</th>
@endif
</tr>
@endfor
<tr>
<td colspan="7"><strong>MARQUE PNEU :</strong> <span class="ul ul-lg">{!! $ul($pn['marque'] ?? null) !!}</span> | <strong>REF :</strong> <span class="ul ul-lg">{!! $ul($pn['reference'] ?? null) !!}</span></td>
</tr>
</table>

<table>
<tr><th colspan="3" class="sec">IDENTIFICATION DU CHRONOTACHYGRAPHE</th></tr>
<tr>
<td><strong>MARQUE :</strong> <span class="ul">{!! $ul($ch['marque'] ?? null) !!}</span></td>
<td><strong>TYPE :</strong> <span class="ul">{!! $ul($ch['type'] ?? null) !!}</span></td>
<td><strong>V.MAX :</strong> <span class="ul">{!! $ul(isset($ch['v_max']) ? (string) $ch['v_max'] : null) !!}</span> KM/H</td>
</tr>
<tr>
<td><strong>N° SERIE :</strong> <span class="ul">{!! $ul($ch['numero_serie'] ?? null) !!}</span></td>
<td><strong>ANNEE :</strong> <span class="ul">{!! $ul($ch['annee_fabrication'] ?? null) !!}</span></td>
<td></td>
</tr>
<tr>
<td><strong>VOLTAGE :</strong> <span class="mono">{{ $v12 ? '☒' : '☐' }} 12V</span> <span class="mono">{{ $v24 ? '☒' : '☐' }} 24V</span></td>
<td colspan="2"><strong>N° HOMO/MA :</strong> <span class="ul">{!! $ul($ch['numero_homologation'] ?? null) !!}</span></td>
</tr>
</table>

<table class="controle-chrono-table">
<colgroup>
<col class="chrono-element" />
<col class="chrono-check" />
<col class="chrono-check" />
</colgroup>
<tr><th colspan="3" class="sec">CONTROLE DU CHRONOTACHYGRAPHE</th></tr>
<tr class="sub"><th rowspan="2" class="thl chrono-element">ÉLÉMENT</th><th colspan="2" class="chrono-check chrono-etat-head">ETAT</th></tr>
<tr class="sub"><th class="chrono-check">OK</th><th class="chrono-check">NOK</th></tr>
@foreach($controleChrono as $i => $row)
@php $mn = $markOkNok($row['conforme_ok'] ?? null); @endphp
<tr @if($i % 2 === 1) class="alt" @endif>
<td class="chrono-element">{{ $row['element'] ?? '' }}</td>
<td class="chk">{{ $mn['ok'] }}</td>
<td class="chk">{{ $mn['nok'] }}</td>
</tr>
@endforeach
<tr><td class="chrono-element"><strong>MESURE TEMPERATURE (°C) :</strong></td><td class="chk" colspan="2"><span class="ul ul-md">{!! $ul($p['temperature_controle'] ?? null) !!}</span></td></tr>
<tr><td class="chrono-element"><strong>DEPOSE POUR ECHANGE STANDARD</strong></td><td class="chk">{{ $mark($depose, true) }}</td><td class="chk">{{ $mark($depose, false) }}</td></tr>
</table>

</div>

<div class="page-break"></div>

<div class="sheet sheet-page2">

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
<div class="hdr-title">FICHE D'INTERVENTION VERIFICATION APRES INSTALLATION</div>
</td>
<td class="hdr-right">
<div class="hdr-meta-ref">{{ $__ref }}</div>
<div class="hdr-meta-ver">Version : {{ $__ver }}</div>
<div class="hdr-meta-page">{!! $pageHtml(2) !!}</div>
</td>
</tr>
</table>

@php $eqRowsRest = $eqMatrix; $eqFirstRow = array_shift($eqRowsRest) ?? []; $eqRowCount = count($eqMatrix); @endphp
<table>
@if($eqRowCount > 0)
<tr>
<th rowspan="{{ $eqRowCount }}" class="eq-title">EQUIPEMENTS UTILISES</th>
@foreach($eqFirstRow as $eqCell)
<td class="eq">@if($eqCell){{ $eqCell['code'] ?? '' }} <span class="mono">{{ ! empty($eqCell['utilise']) ? '☒' : '☐' }}</span>@endif</td>
@endforeach
</tr>
@foreach($eqRowsRest as $eqRow)
<tr>@foreach($eqRow as $eqCell)<td class="eq">@if($eqCell){{ $eqCell['code'] ?? '' }} <span class="mono">{{ ! empty($eqCell['utilise']) ? '☒' : '☐' }}</span>@endif</td>@endforeach</tr>
@endforeach
@endif
</table>

<table>
<colgroup>
<col class="compat-col-label" />
<col class="compat-col-check" />
<col class="compat-col-check" />
</colgroup>
<tr class="sub"><th class="thl">Libellé</th><th>Oui</th><th>Non</th></tr>
<tr>
<td class="compat-label">Compatibilité 2400 imp/km &lt; k et/ou W &lt; 35000 imp/km</td>
<td class="chk">{{ $mark($compat, true) }}</td>
<td class="chk">{{ $mark($compat, false) }}</td>
</tr>
</table>

<table><tr><td><span class="mono">{{ $refusChecked ? '☒' : '☐' }}</span> <strong>Refus pour incompatibilité métrologique (Motif) :*</strong> <span class="ul ul-xl">{!! $ul($refusMotif) !!}</span></td></tr></table>

<table>
<colgroup>
<col class="compat-col-label" />
<col class="compat-col-check" />
<col class="compat-col-check" />
</colgroup>
<tr><td class="accred-label">Inspection sous accréditation</td><td class="chk"><span class="mono">{{ $mark($accred, true) }}</span> Oui</td><td class="chk"><span class="mono">{{ $mark($accred, false) }}</span> Non</td></tr>
</table>

<table class="disk-table">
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
@php
    $horlogeEcartEmpty = ($h['ecart'] ?? null) === null || ($h['ecart'] ?? '') === '';
@endphp
<tr>
<th colspan="5" class="th-row">Dérive d'horloge (s)</th>
<td class="tdc"><span class="ul">-</span></td>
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
@foreach($testsActivite as $i => $row)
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
@php
    $actRaw = trim((string) ($row['activite'] ?? ''));
    $actLabel = ($actRaw === '' || $actRaw === '—') ? '' : (preg_match('/^repos$/i', $actRaw) || str_starts_with($actRaw, 'Repos') ? 'Repos' : 'Conduite');
@endphp
<td class="tdc">{!! $actLabel !== '' ? e($actLabel) : '&nbsp;' !!}</td>
@php $activityMarks = $markOkNok($row['conforme'] ?? null); @endphp
<td class="tdc"><span class="ul">{!! $ulUnit($row['valeur_mesuree'] ?? null, 'km/h') !!}</span></td>
<td class="tdc"><span class="ul">{!! $ulSignedUnit($row['ecart'] ?? null, 'km/h') !!}</span></td>
<td class="chk">{{ $activityMarks['ok'] }}</td>
<td class="chk">{{ $activityMarks['nok'] }}</td>
</tr>
@endforeach
</table>

<table>
<tr><th colspan="4" class="sec">ESSAIS METROLOGIQUES</th></tr>
<tr><td>Si L ≥ 2400</td><td colspan="2">La mesure se fait sur Banc à rouleaux</td><td><strong>L =</strong> <span class="ul">{!! $ul($em['l'] ?? null) !!}</span></td></tr>
<tr><td>Si L &lt; 2400</td><td colspan="3">Mesurer L sur piste : (Ld + Lg) / 2</td></tr>
<tr>
<td><strong>Ld :</strong> <span class="ul">{!! $ul($em['ld'] ?? null) !!}</span></td>
<td><strong>Lg :</strong> <span class="ul">{!! $ul($em['lg'] ?? null) !!}</span></td>
<td colspan="2"><strong>Lm (mm) :</strong> <span class="ul">{!! $ul($em['lm'] ?? null) !!}</span></td>
</tr>
<tr>
<td><strong>W1 :</strong> <span class="ul">{!! $ul($em['w1'] ?? null) !!}</span></td>
<td><strong>W2 :</strong> <span class="ul">{!! $ul($em['w2'] ?? null) !!}</span></td>
<td><strong>W3 :</strong> <span class="ul">{!! $ul($em['w3'] ?? null) !!}</span></td>
<td><strong>W :</strong> <span class="ul">{!! $ul($em['w'] ?? null) !!}</span></td>
</tr>
<tr><td colspan="4"><strong>k :</strong> <span class="ul ul-md">{!! $ul($em['k'] ?? null) !!}</span></td></tr>
</table>

<table>
<tr><th colspan="5" class="sec">TEST 1000 m — Sur banc à rouleaux à 50 km/h (±5 km/h)</th></tr>
<tr class="sub"><th rowspan="2">Vitesse Banc</th><th rowspan="2">Vitesse Chrono</th><th rowspan="2">Ecart</th><th colspan="2" class="chrono-etat-head">Conformité</th></tr>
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

<table>
<tr><td class="visa visa-title"><strong>Visa Vérificateur :</strong> <span class="ul ul-lg">{!! $ul($val['visa_verificateur_nom'] ?? null) !!}</span></td></tr>
<tr><td class="visa"><strong>Date :</strong> <span class="ul ul-md">{!! $ul($fmtDate($val['visa_verificateur_date'] ?? null)) !!}</span>
@if(!empty($val['visa_verificateur_signature']))<div class="sig-wrap"><img src="{{ $val['visa_verificateur_signature'] }}" class="sig" alt=""></div>@endif
</td></tr>
</table>

</div>

</body>
</html>
