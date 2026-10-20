<!DOCTYPE html>
<html lang="fr">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <meta charset="UTF-8">
    <style>
        /* EN-VER-01 — design aligné sur l'aperçu front (RapportVerification.vue + style.css)
           A4 portrait ; marges 5 mm ; Calibri 13 px (≈ 9,75 pt) ; titres 13,5 px */
        @page {
            size: A4 portrait;
            margin: 5mm;
        }
        * { box-sizing: border-box; }
        html, body {
            margin: 0;
            padding: 0;
        }
        body {
            font-family: Calibri, "Calibri (Corps)", "Segoe UI", Arial, Helvetica, sans-serif;
            font-size: 13px;
            line-height: 1.05;
            color: #000;
        }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        th, td { border: 0.5pt solid #000; padding: 1px 3px; vertical-align: middle; }
        /* Bandeau de section — identique à .rv-section-title */
        .th-section {
            background: #4472c4; color: #fff; font-weight: 800; text-align: center;
            text-transform: uppercase; font-size: 13.5px;
            padding: 2px 4px;
            letter-spacing: 0.06em;
        }
        /* Sous-titre de section — identique à .rv-section-sub */
        .th-sub {
            background: #5a7fd4; color: #fff; font-weight: 800; text-align: center;
            text-transform: uppercase; font-size: 13.5px;
            padding: 2px 4px;
            letter-spacing: 0.06em;
        }
        /* Cellule libellé — identique à .rv-th-id / .rv-th-cell */
        .th-head {
            background: #e0e0e0;
            font-weight: bold;
            text-align: left;
            font-size: 13px;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        /* Libellé des lignes de contrôle — identique à .rv-th-ctrl-row */
        .th-ctrl-row { background: #f5f5f5; }
        /* Largeurs de colonnes — identiques à .rv-th-id / .rv-td-id / .rv-grid-4 */
        .tbl-meta th { width: 18%; }
        .tbl-meta td { width: 32%; }
        .tbl-grid4 th { width: 16%; }
        .mono { font-family: Calibri, "Calibri (Corps)", "Courier New", monospace; font-size: 13px; }
        .logo {
            display: block;
            margin: 0 auto;
            width: auto;
            max-width: 54mm;
            max-height: 30mm;
            height: auto;
            object-fit: contain;
        }
        .tiny { font-size: 8pt; font-weight: bold; text-transform: uppercase; }
        .muted { color: #999; font-style: italic; }
        .sig-wrap { width: 100%; text-align: center; min-height: 48px; margin-bottom: 2px; }
        .sig { width: 190px; max-width: 55%; max-height: 44px; display: inline-block; margin: 1px auto 1px; }
        /* Teinte stylo bleu DomPDF — uniquement les vraies signatures (voir class sig-pen-blue). */
        .sig.sig-pen-blue,
        .sig-img.sig-pen-blue {
            -webkit-filter: brightness(0) saturate(100%) invert(22%) sepia(92%) saturate(3800%) hue-rotate(207deg)
                brightness(1.06);
            filter: brightness(0) saturate(100%) invert(22%) sepia(92%) saturate(3800%) hue-rotate(207deg)
                brightness(1.06);
        }
        .ul,
        .tdc {
            text-transform: uppercase;
        }
        .foot {
            width: 100%;
            border-collapse: collapse;
            margin-top: 2px;
            text-align: center;
            font-size: 13px;
            line-height: 1.05;
        }
        .foot td {
            border: 0 !important;
            padding: 0;
            vertical-align: middle;
        }
        .foot p {
            margin: 0 0 1px;
            white-space: nowrap;
        }
        .foot-side {
            width: 20%;
        }
        .foot-lines {
            width: 60%;
            text-align: center;
        }
        .foot-semac-cell {
            padding-left: 8pt;
            text-align: left;
        }
        .foot-semac {
            display: inline-block;
            width: 32mm;
            text-align: center;
        }
        .foot-semac .semac-logo {
            max-width: 100%;
        }
        .emt-col-active { background: #9eb4d9; font-weight: bold; text-align: center; color: #000; }
        .emt-col-muted { background: #ececec; color: #777; font-weight: bold; text-align: center; }
        td.emt-col-active,
        td.emt-col-muted {
            font-weight: normal;
            color: #000;
        }
        /* En-tête CONTROLES : comme le front — EMT puis sous-ligne VAI / VP */
        .controls-th-main {
            background: #e0e0e0;
            font-weight: bold;
            text-align: center;
            font-size: 9.2pt;
            vertical-align: middle;
        }
        .controls-row2 th.controls-th-conf {
            background: #e0e0e0;
            font-weight: bold;
            text-align: center;
            font-size: 9pt;
            width: 10.5%;
        }
        .controls-row2 th.controls-th-emt-sub {
            font-weight: bold;
            text-align: center;
            font-size: 9pt;
            width: 10.5%;
        }
        .section-title-pdf { font-size: 14pt; font-weight: 800; text-align: center; text-transform: uppercase; }
        .header-title-smq {
            font-size: 13px;
            font-weight: bold;
            text-transform: uppercase;
            text-align: center;
            padding: 8px 6px;
            border-bottom: 0.5pt solid #000;
        }
        .header-title-main { padding: 3px 3px 4px; text-align: center; }
        .header-meta-ref {
            font-size: 13px;
            font-weight: bold;
            text-align: center;
            padding: 6px 4px;
            border-bottom: 0.5pt solid #000;
        }
        .header-meta-ver {
            font-size: 13px;
            font-weight: bold;
            text-align: center;
            padding: 6px 4px;
            border-bottom: 0.5pt solid #000;
        }
        .header-meta-page {
            font-size: 13px;
            font-weight: bold;
            text-align: center;
            padding: 6px 4px;
        }
        .semac-logo {
            display: block;
            max-height: 9mm;
            max-width: 34mm;
            width: auto;
            height: auto;
            object-fit: contain;
            vertical-align: middle;
            margin: 0 auto;
        }
        .semac-text {
            font-size: 6.8pt;
            font-weight: normal;
            text-align: center;
            line-height: 1.05;
            margin-top: 2pt;
        }
        .validation-cell {
            padding: 5px 8px;
            text-align: center;
            vertical-align: middle;
        }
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
        body {
            font-family: Calibri, "Calibri (Corps)", DejaVu Sans, Arial, sans-serif !important;
            font-size: 13px !important;
        }
        table, th, td, p, div, span {
            font-family: Calibri, "Calibri (Corps)", DejaVu Sans, Arial, sans-serif !important;
            font-size: 13px !important;
            line-height: 1.05 !important;
        }
        .th-section,
        .th-sub {
            font-size: 13.5px !important;
            font-weight: 800 !important;
        }
        .section-title-pdf,
        .header-title-main,
        h1, h2 {
            font-size: 13.5px !important;
            font-weight: 800 !important;
        }
    </style>
</head>
<body>
@php
    $doc = $p['document'] ?? [];
    $ent = $p['entete'] ?? [];
    $veh = $p['vehicule'] ?? [];
    $ch = $p['chronotachygraphe'] ?? null;
    $pn = $p['pneus'] ?? [];
    $c = $p['controles'] ?? [];
    $rtcSlots = $c['rtc_slots'] ?? null;
    if (! is_array($rtcSlots) || $rtcSlots === []) {
        $rtcSlots = [
            ['row_label' => 'Prérequis', 'question_text' => '—', 'conforme' => null],
            ['row_label' => 'Examen administratif', 'question_text' => '—', 'conforme' => null],
            ['row_label' => 'Plombages', 'question_text' => '—', 'conforme' => null],
            ['row_label' => 'Plaque installation', 'question_text' => '—', 'conforme' => null],
        ];
    }
    $val = $p['validation'] ?? [];
    $logo = is_array($p['logo_centre'] ?? null) ? $p['logo_centre'] : [];
    $logoPath = $logo['path'] ?? public_path('images/amh-logo.png');
    $logoSrc = str_replace('\\', '/', $logoPath);
    $logoOk = is_string($logoPath) && is_readable($logoPath);
    $fmtDate = function ($v) {
        if (! $v) return '—';
        try { return \Carbon\Carbon::parse($v)->format('d/m/Y'); } catch (\Throwable $e) { return (string) $v; }
    };
    $mark = function ($v, $on) {
        return $v === $on ? '☒' : '☐';
    };
    $fmt = function ($v, $suffix = '') {
        if ($v === null || $v === '') return '—';
        return (string) $v.$suffix;
    };
    $fmtSigned = function ($v, $unit) {
        if ($v === null || $v === '') {
            return '—';
        }
        if (! is_numeric($v)) {
            return (string) $v;
        }
        $n = (float) $v;
        $s = rtrim(rtrim(number_format($n, 2, ',', ''), '0'), ',');
        if ($n > 0) {
            $s = '+'.$s;
        }

        return $s.' '.$unit;
    };
    $fmtEcartPctSignedOnly = function (?array $block) use ($fmtSigned) {
        if (! is_array($block)) {
            return '—';
        }

        return $fmtSigned($block['ecart_pct'] ?? null, '%');
    };
    $fmtEcartKmhSignedOnly = function (?array $block) use ($fmtSigned) {
        if (! is_array($block)) {
            return '—';
        }

        return $fmtSigned($block['ecart_kmh'] ?? null, 'km/h');
    };
    $voltageBox = function ($v, $target) {
        return (string) $v === (string) $target ? '☒' : '☐';
    };
    $cropSignatureForPdf = function ($src) {
        if (! is_string($src) || trim($src) === '' || ! extension_loaded('gd')) {
            return $src;
        }

        $raw = null;
        $source = trim($src);
        if (preg_match('/^data:image\/[a-zA-Z0-9.+-]+;base64,(.+)$/', $source, $m)) {
            $raw = base64_decode($m[1], true) ?: null;
        } else {
            $path = $source;
            $urlPath = parse_url($source, PHP_URL_PATH);
            if (is_string($urlPath) && $urlPath !== '') {
                $path = $urlPath;
            }
            $path = str_replace('\\', '/', $path);

            $candidates = [];
            if (str_contains($path, '/storage/')) {
                $relative = ltrim(substr($path, strpos($path, '/storage/') + 9), '/');
                $candidates[] = storage_path('app/public/'.$relative);
                $candidates[] = public_path('storage/'.$relative);
            }
            $candidates[] = $path;
            $candidates[] = public_path(ltrim($path, '/'));

            foreach ($candidates as $candidate) {
                if (is_string($candidate) && is_file($candidate) && is_readable($candidate)) {
                    $raw = file_get_contents($candidate);
                    break;
                }
            }
        }

        if (! is_string($raw) || $raw === '') {
            return $src;
        }

        $img = @imagecreatefromstring($raw);
        if (! $img) {
            return $src;
        }

        $w = imagesx($img);
        $h = imagesy($img);
        $minX = $w;
        $minY = $h;
        $maxX = -1;
        $maxY = -1;

        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $rgba = imagecolorat($img, $x, $y);
                $a = ($rgba >> 24) & 0x7F;
                $r = ($rgba >> 16) & 0xFF;
                $g = ($rgba >> 8) & 0xFF;
                $b = $rgba & 0xFF;
                $hasInk = $a < 120 && ($a > 4 || $r < 245 || $g < 245 || $b < 245);
                if (! $hasInk) {
                    continue;
                }
                $minX = min($minX, $x);
                $minY = min($minY, $y);
                $maxX = max($maxX, $x);
                $maxY = max($maxY, $y);
            }
        }

        if ($maxX < $minX || $maxY < $minY) {
            imagedestroy($img);
            return $src;
        }

        $pad = max(8, (int) round(min($w, $h) * 0.04));
        $sx = max(0, $minX - $pad);
        $sy = max(0, $minY - $pad);
        $sw = min($w - $sx, ($maxX - $minX + 1) + ($pad * 2));
        $sh = min($h - $sy, ($maxY - $minY + 1) + ($pad * 2));
        if ($sw <= 0 || $sh <= 0) {
            imagedestroy($img);
            return $src;
        }

        $out = imagecreatetruecolor($sw, $sh);
        imagealphablending($out, false);
        imagesavealpha($out, true);
        $transparent = imagecolorallocatealpha($out, 255, 255, 255, 127);
        imagefilledrectangle($out, 0, 0, $sw, $sh, $transparent);
        imagecopy($out, $img, 0, 0, $sx, $sy, $sw, $sh);

        ob_start();
        imagepng($out);
        $png = ob_get_clean();
        imagedestroy($img);
        imagedestroy($out);

        return is_string($png) && $png !== '' ? 'data:image/png;base64,'.base64_encode($png) : $src;
    };
    $rtcSignatureSrc = !empty($val['visa_rtc_signature']) ? $cropSignatureForPdf($val['visa_rtc_signature']) : null;
    $emtActive = strtolower((string) ($p['prestation_emt_active'] ?? ''));
    if ($emtActive !== 'vp' && $emtActive !== 'vai') {
        $typeCode = strtolower((string) ($p['demande_type_code'] ?? $p['prestation_code'] ?? ''));
        $ivType = strtolower((string) ($p['intervention_type'] ?? ''));
        if ($typeCode === 'vp' || $ivType === 'vp') {
            $emtActive = 'vp';
        } else {
            $emtActive = 'vai';
        }
    }
    $emtClass = fn (string $kind): string => $emtActive === $kind ? 'emt-col-active' : 'emt-col-muted';
    $lieuLabel = (string) ($ent['lieu_controle_label'] ?? 'Piste/Banc');
    $lieuValeur = (string) ($ent['lieu_controle'] ?? '—');
    $__ref = trim((string) ($doc['reference'] ?? 'EN-VER-01')) ?: 'EN-VER-01';
    $__ver = trim((string) ($doc['version'] ?? '02')) ?: '02';
    $__pg = trim((string) ($doc['page'] ?? 'Page 1 sur 1')) ?: 'Page 1 sur 1';
    $foot = is_array($p['pied_page'] ?? null) ? $p['pied_page'] : [];
    $footLine = fn (string $key, string $fallback): string => trim((string) ($foot[$key] ?? '')) ?: $fallback;
    $semac = is_array($p['semac'] ?? null) ? $p['semac'] : [];
    $semacEnabled = ! empty($semac['enabled']);
    $semacText = \App\Models\CentreConfiguration::normalizeRapportSemacText(is_string($semac['text'] ?? null) ? $semac['text'] : null);
    $semacTextColor = \App\Models\CentreConfiguration::normalizeRapportSemacColor(is_string($semac['text_color'] ?? null) ? $semac['text_color'] : null);
    $semacLogo = is_array($semac['logo'] ?? null) ? $semac['logo'] : [];
    $semacLogoPath = is_string($semacLogo['path'] ?? null) ? $semacLogo['path'] : null;
    $semacLogoOk = is_string($semacLogoPath) && $semacLogoPath !== '' && is_readable($semacLogoPath);
    $semacLogoSrc = $semacLogoOk ? str_replace('\\', '/', $semacLogoPath) : null;
@endphp

<table>
    <tr>
        <td style="width:34%; vertical-align:middle; padding: 1px 3px; text-align:center;">
            @if($logoOk)
                <img src="{{ $logoSrc }}" alt="AMH" class="logo">
            @else
                <strong>AMH</strong>
            @endif
        </td>
        <td style="width:46%; padding:0; vertical-align:top;">
            <div class="header-title-smq">SYSTÈME DE MANAGEMENT DE LA QUALITÉ</div>
            <div class="header-title-main">
                <div class="section-title-pdf">RAPPORT DE VÉRIFICATION</div>
            </div>
        </td>
        <td style="width:20%; padding:0; vertical-align:top;">
            <div class="header-meta-ref">{{ $__ref }}</div>
            <div class="header-meta-ver">Version : {{ $__ver }}</div>
            <div class="header-meta-page">{{ $__pg }}</div>
        </td>
    </tr>
</table>

<table class="tbl-meta" style="margin-top:8px; margin-bottom:10px;">
    <tr><th class="th-head">Fiche d'intervention N°</th><td>{{ $ent['numero_intervention'] ?? '—' }}</td><th class="th-head th-ctrl-row">Date d'émission</th><td>{{ $fmtDate($p['date_emission'] ?? null) }}</td></tr>
    <tr><th class="th-head">Rapport de vérification N°</th><td>{{ $ent['rapport_verification_numero'] ?? '—' }}</td><th class="th-head">Certificat N°</th><td>{{ $ent['certificat_numero'] ?? '—' }}</td></tr>
    <tr><th class="th-head">Date d'inspection</th><td>{{ $fmtDate($ent['date_inspection'] ?? null) }}</td><th class="th-head th-ctrl-row">{{ $lieuLabel }}</th><td>{{ $lieuValeur }}</td></tr>
</table>

<table class="tbl-grid4" style="margin-top:3px;">
    <tr><th colspan="4" class="th-section">IDENTIFICATION VÉHICULE</th></tr>
    <tr><th class="th-head">Marque</th><td>{{ $veh['marque'] ?? '—' }}</td><th class="th-head">Date de MEC</th><td>{{ $fmtDate($veh['date_mec'] ?? null) }}</td></tr>
    <tr><th class="th-head">Type</th><td>{{ $veh['type'] ?? '—' }}</td><th class="th-head">N° Chassis</th><td>{{ $veh['numero_chassis'] ?? '—' }}</td></tr>
    <tr><th class="th-head">Immatriculation</th><td>{{ $veh['immatriculation'] ?? '—' }}</td><th class="th-head">Kilométrage</th><td>{{ $fmt($veh['kilometrage'] ?? null, ' km') }}</td></tr>
</table>

@if($ch)
<table class="tbl-grid4" style="margin-top:3px;">
    <tr><th colspan="4" class="th-section">IDENTIFICATION CHRONOTACHYGRAPHE</th></tr>
    <tr><th class="th-head">Marque</th><td>{{ $ch['marque'] ?? '—' }}</td><th class="th-head">N° Série</th><td>{{ $ch['numero_serie'] ?? '—' }}</td></tr>
    <tr><th class="th-head">Type</th><td>{{ $ch['type'] ?? '—' }}</td><th class="th-head">Année Fab.</th><td>{{ $ch['annee_fabrication'] ?? '—' }}</td></tr>
    <tr><th class="th-head">V max</th><td>{{ isset($ch['v_max']) && $ch['v_max'] !== null && $ch['v_max'] !== '' ? $ch['v_max'].' km/h' : '—' }}</td><th class="th-head">N° Homologation</th><td>{{ $ch['numero_homologation'] ?? '—' }}</td></tr>
    <tr><th class="th-head">Voltage</th><td colspan="3" class="mono">{{ $voltageBox($ch['voltage'] ?? null, '12V') }} 12V / {{ $voltageBox($ch['voltage'] ?? null, '24V') }} 24V</td></tr>
</table>
@endif

<table class="tbl-grid4" style="margin-top:3px;">
    <tr><th colspan="4" class="th-section">IDENTIFICATION DES PNEUS</th></tr>
    <tr><th class="th-head">Marque</th><td>{{ $pn['marque'] ?? '—' }}</td><th class="th-head">Dimension</th><td>{{ $pn['dimension'] ?? '—' }}</td></tr>
</table>

<table style="margin-top:3px;">
    <tr><th colspan="6" class="th-section">CONTROLES &amp; DÉCISIONS</th></tr>
    <tr>
        <th class="controls-th-main" rowspan="2" style="width:32%;">Contrôle</th>
        <th class="controls-th-main" rowspan="2" style="width:26%;">Valeur</th>
        <th class="controls-th-main" colspan="2">EMT</th>
        <th class="controls-th-main" colspan="2">CONFORMITÉ</th>
    </tr>
    <tr class="controls-row2">
        <th class="controls-th-emt-sub {{ $emtClass('vai') }}">VAI</th>
        <th class="controls-th-emt-sub {{ $emtClass('vp') }}">VP</th>
        <th class="controls-th-conf">OUI</th>
        <th class="controls-th-conf">NON</th>
    </tr>
    @foreach ($rtcSlots as $slot)
    <tr>
        <th class="th-head th-ctrl-row">{{ $slot['row_label'] ?? '—' }}</th>
        <td colspan="3">{{ trim((string) ($slot['question_text'] ?? '')) ?: '—' }}</td>
        <td class="mono" style="text-align:center;">{{ $mark($slot['conforme'] ?? null, true) }}</td>
        <td class="mono" style="text-align:center;">{{ $mark($slot['conforme'] ?? null, false) }}</td>
    </tr>
    @endforeach
    <tr>
        <th class="th-head th-ctrl-row">Horloge</th>
        <td>{{ $fmt(data_get($c, 'horloge.ecart_sec'), ' s') }}</td>
        <td class="{{ $emtClass('vai') }}">{{ data_get($c, 'horloge.emt_vai', '') }}</td>
        <td class="{{ $emtClass('vp') }}">{{ data_get($c, 'horloge.emt_vp', '') }}</td>
        <td class="mono" style="text-align:center;">{{ $mark(data_get($c, 'horloge.conforme'), true) }}</td>
        <td class="mono" style="text-align:center;">{{ $mark(data_get($c, 'horloge.conforme'), false) }}</td>
    </tr>
    <tr><th class="th-head th-ctrl-row">KM départ</th><td>{{ $fmt($c['km_depart'] ?? null, ' km') }}</td><td></td><td></td><td></td><td></td></tr>
    <tr><th class="th-head th-ctrl-row">KM arrivée</th><td>{{ $fmt($c['km_arrivee'] ?? null, ' km') }}</td><td></td><td></td><td></td><td></td></tr>
    <tr>
        <th class="th-head th-ctrl-row">Distance parcourue</th>
        <td>{{ $fmt(data_get($c, 'distance_parcourue.km'), ' km') }}</td>
        <td></td>
        <td></td>
        <td class="mono" style="text-align:center;">{{ $mark(data_get($c, 'distance_parcourue.conforme'), true) }}</td>
        <td class="mono" style="text-align:center;">{{ $mark(data_get($c, 'distance_parcourue.conforme'), false) }}</td>
    </tr>
    <tr>
        <th class="th-head th-ctrl-row">Distance (1000m)</th>
        <td>{{ $fmtEcartPctSignedOnly($c['distance_1000m'] ?? null) }}</td>
        <td class="{{ $emtClass('vai') }}">{{ data_get($c, 'distance_1000m.emt_vai', '') }}</td>
        <td class="{{ $emtClass('vp') }}">{{ data_get($c, 'distance_1000m.emt_vp', '') }}</td>
        <td class="mono" style="text-align:center;">{{ $mark(data_get($c, 'distance_1000m.conforme'), true) }}</td>
        <td class="mono" style="text-align:center;">{{ $mark(data_get($c, 'distance_1000m.conforme'), false) }}</td>
    </tr>
    <tr>
        <th class="th-head th-ctrl-row">Tests de vitesse</th>
        <td>{{ $fmtEcartKmhSignedOnly($c['tests_vitesse'] ?? null) }}</td>
        <td class="{{ $emtClass('vai') }}">{{ data_get($c, 'tests_vitesse.emt_vai', '') }}</td>
        <td class="{{ $emtClass('vp') }}">{{ data_get($c, 'tests_vitesse.emt_vp', '') }}</td>
        <td class="mono" style="text-align:center;">{{ $mark(data_get($c, 'tests_vitesse.conforme'), true) }}</td>
        <td class="mono" style="text-align:center;">{{ $mark(data_get($c, 'tests_vitesse.conforme'), false) }}</td>
    </tr>
    <tr><th class="th-head th-ctrl-row">Test d'activité</th><td colspan="5">Contrôle de l'activité sur le disque d'essai</td></tr>
    @if($emtActive === 'vp')
    <tr><th class="th-head th-ctrl-row">Circonférence L (roues)</th><td colspan="5">L={{ $fmt(data_get($c, 'circonference.l_cor')) }} mm</td></tr>
    <tr><th class="th-head th-ctrl-row">Coefficient W</th><td colspan="5">W={{ $fmt(data_get($c, 'coefficient_w.w_cor')) }} imp/km</td></tr>
    <tr><th class="th-head th-ctrl-row">Constante K</th><td colspan="5">K={{ $fmt(data_get($c, 'constante_k.k_cor')) }} imp/km</td></tr>
    @else
    <tr><th class="th-head th-ctrl-row">Circonférence L (roues)</th><td colspan="5">L ins={{ $fmt(data_get($c, 'circonference.l_ins')) }} mm · L cor={{ $fmt(data_get($c, 'circonference.l_cor')) }} mm</td></tr>
    <tr><th class="th-head th-ctrl-row">Coefficient W</th><td colspan="5">W ins={{ $fmt(data_get($c, 'coefficient_w.w_ins')) }} · W cor={{ $fmt(data_get($c, 'coefficient_w.w_cor')) }} imp/km</td></tr>
    <tr><th class="th-head th-ctrl-row">Constante K</th><td colspan="5">K ins={{ $fmt(data_get($c, 'constante_k.k_ins')) }} · K cor={{ $fmt(data_get($c, 'constante_k.k_cor')) }} imp/km</td></tr>
    @endif
</table>

<table style="margin-top:3px;">
    <tr><th class="th-section">VALIDATION</th></tr>
    <tr><th class="th-sub">VISA RTC</th></tr>
    <tr>
        <td class="validation-cell">
            @if($rtcSignatureSrc)
                <div class="sig-wrap">
                    <img src="{{ $rtcSignatureSrc }}" alt="signature" class="sig sig-pen-blue">
                </div>
            @else
                <span class="muted">Signature</span>
            @endif
            <div style="margin-top:4px;"><strong>Date :</strong> {{ $fmtDate($val['visa_rtc_date'] ?? null) }}</div>
        </td>
    </tr>
</table>

<table class="foot">
    <tr>
        <td class="foot-side">&nbsp;</td>
        <td class="foot-lines">
        <p>{{ $footLine('ligne1', 'AMH CONTRÔLE, Z.I GENAYA LOT 435 RDC GZENAYA - Tanger - Maroc') }}</p>
        <p>{{ $footLine('ligne2', 'Tél: 08647402 / Email: amhcontroltanger@gmail.com') }}</p>
        <p>{{ $footLine('ligne3', 'ICE: 002616887000015 - RC: 108613 - Patente: 52901877') }}</p>
        <p>{{ $footLine('ligne4', 'IF: 45993444 - CNSS: 2806237') }}</p>
        </td>
        <td class="foot-side foot-semac-cell">
            @if($semacEnabled)
            <div class="foot-semac">
                @if($semacLogoOk)
                    <img src="{{ $semacLogoSrc }}" alt="SEMAC" class="semac-logo">
                @endif
                <div class="semac-text" style="color: {{ $semacTextColor }};">{!! nl2br(e($semacText)) !!}</div>
            </div>
            @else
                &nbsp;
            @endif
        </td>
    </tr>
</table>

</body>
</html>
