<!DOCTYPE html>
<html lang="fr">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <meta charset="UTF-8">
@php
    $amiriPath = str_replace('\\', '/', storage_path('fonts/Amiri-Regular.ttf'));
    $amiriOk = is_readable($amiriPath);
    $arabicPdfFontPath = $amiriOk ? $amiriPath : str_replace('\\', '/', public_path('fonts/arialmt-bold.ttf'));
    $arabicPdfFontOk = is_readable($arabicPdfFontPath);
@endphp
    <style>
        /* Une page A4 — typo proche du front (9–9,75 pt), espacements resserrés pour tenir sur 1 page */
        @page {
            margin: 0;
            size: A4 portrait;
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
@if($arabicPdfFontOk)
        @font-face {
            font-family: 'ArabicPdf';
            font-style: normal;
            font-weight: normal;
            src: url('{{ $arabicPdfFontPath }}') format('truetype');
        }
@endif
        * { box-sizing: border-box; }
        html, body {
            margin: 0;
            padding: 0;
            width: 100%;
        }
        .os-pdf-page {
            page-break-after: avoid;
            padding: 5mm 8mm 4mm;
            font-family: Calibri, Arial, Helvetica, DejaVu Sans, sans-serif;
            font-size: 8.25pt;
            line-height: 1.14;
            color: #000;
        }
        .os-pdf-block { margin-top: 0; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; page-break-inside: auto; }
        th, td {
            border: 1px solid #000;
            vertical-align: top;
            padding: 1px 4px;
            font-size: 8.25pt;
            line-height: 1.14;
        }
        .th-section {
            background: #e0e0e0;
            font-weight: bold;
            font-size: 8.25pt;
            text-align: center;
            text-transform: uppercase;
            padding: 2px 4px;
        }
        .th-label {
            background: #f0f0f0;
            font-weight: bold;
            font-size: 8.25pt;
            width: 38%;
            padding: 1px 4px;
        }
        .td-val { font-size: 8.25pt; padding: 1px 4px; }
        .mono { font-family: DejaVu Sans Mono, 'Courier New', monospace; font-size: 8.25pt; }
        .header-logo-img {
            width: 26mm;
            max-width: 26mm;
            height: auto;
            max-height: 16mm;
            display: block;
            margin: 0 auto;
        }
        .os-id {
            margin: 2px 0 3px;
            font-size: 8.25pt;
            line-height: 1.14;
        }
        .footer-legal {
            margin-top: 2px;
            padding: 0;
            font-size: 7pt;
            font-style: italic;
            text-align: center;
            color: #444;
            line-height: 1.12;
        }
        .os-pdf-tail { margin-top: 0; }
        .visa-cell { width: 50%; padding: 2px 4px; vertical-align: top; }
        .visa-title {
            font-weight: bold;
            font-size: 8.25pt;
            margin-bottom: 1px;
            line-height: 1.14;
        }
        .visa-date-inline { font-weight: normal; }
        .sig-box {
            border: 1px dashed #666;
            min-height: 32px;
            text-align: center;
            font-size: 7.5pt;
            font-weight: 800;
            color: #555;
            padding: 1px 2px;
        }
        .sig-box .sig-img {
            width: 72%;
            max-height: 28px;
            height: 28px;
            display: inline-block;
            margin: 0 auto;
            vertical-align: middle;
            line-height: normal;
        }
        .sig-img.sig-pen-blue {
            filter: brightness(0) saturate(100%) invert(22%) sepia(92%) saturate(3800%) hue-rotate(207deg) brightness(1.06);
        }
        .os-pdf-logo-cell {
            text-align: center;
            vertical-align: middle !important;
            padding: 2px 4px !important;
        }
        .os-pdf-smq-cell {
            font-size: 8pt;
            font-weight: normal;
            text-transform: uppercase;
            text-align: center;
            vertical-align: middle !important;
            letter-spacing: 0.02em;
            line-height: 1.12;
            padding: 2px 4px !important;
        }
        .os-pdf-title-cell {
            font-size: 10.5pt;
            font-weight: bold;
            text-transform: uppercase;
            text-align: center;
            vertical-align: middle !important;
            line-height: 1.12;
            padding: 2px 4px !important;
        }
        .os-pdf-meta-cell {
            font-size: 8.25pt;
            font-weight: normal;
            text-align: center;
            vertical-align: middle !important;
            line-height: 1.14;
            padding: 2px 4px !important;
        }
        .os-pdf-meta-cell strong { font-weight: bold; }
        .td-val,
        .os-id,
        .os-pdf-line,
        .os-obs-area-pdf,
        .os-val-fr-pdf,
        .os-val-fr-pdf *,
        .visa-title,
        .visa-date-inline,
        .os-td-val,
        .os-fill,
        .os-fill-inline,
        .os-dotted-block,
        .os-val-name-line,
        .os-obs-area,
        .os-date-fill {
            text-transform: uppercase;
        }
        .os-val-block.os-val-ar,
        .os-val-block.os-val-ar * {
            text-transform: none;
        }
        .os-validation-td { padding: 3px 5px !important; }
        .os-val-block.os-val-ar {
            text-align: right;
            margin-bottom: 2px;
            font-size: 8.25pt;
            line-height: 1.18;
        }
        .os-val-block.os-val-ar .os-val-p,
        .os-val-block.os-val-ar .os-val-checks-ar,
        .os-val-block.os-val-ar .os-val-note-ar {
            font-family: @if($arabicPdfFontOk)'ArabicPdf', @endif DejaVu Sans, sans-serif;
            font-size: 8.25pt;
            direction: ltr;
            unicode-bidi: embed;
            text-align: right;
            line-height: 1.18;
            margin: 0 0 2px;
        }
        .os-val-divider-pdf {
            border-top: 1px solid #000;
            margin: 3px 0 4px;
        }
        .os-obs-title-pdf {
            font-weight: bold;
            font-size: 8.25pt;
            margin-bottom: 1px;
            text-align: center;
        }
        .os-obs-area-pdf {
            min-height: 14px;
            font-size: 8.25pt;
            white-space: pre-wrap;
            border: 1px dashed #999;
            padding: 2px 3px;
            background: #fafafa;
            line-height: 1.14;
        }
        .os-footnote-pdf {
            font-size: 7pt;
            font-style: italic;
            margin-top: 1px;
        }
        .os-pdf-line { margin-top: 0; }
        .os-pdf-ul { margin: 0; padding-left: 0.9em; }
        .os-pdf-ul li { margin-bottom: 0; }
        .os-val-fr-pdf { line-height: 1.16; font-size: 8.25pt; }
        .header-brand { font-size: 12pt; font-weight: 800; color: #1565c0; }
        .header-sub { font-size: 8pt; color: #546e7a; }
    </style>
</head>
<body>
<div class="os-pdf-page">
@php
    $c = $o['client'] ?? [];
    $v = $o['vehicule'] ?? [];
    $ef = $o['etude_faisabilite'] ?? [];
    $cc = $o['conditions_contractuelles'] ?? [];
    $val = $o['validation'] ?? [];
    $sig = $o['signatures'] ?? [];
    $doc = is_array($o['document'] ?? null) ? $o['document'] : [];
    $docRef = trim((string) ($doc['reference'] ?? 'EN-VER -02')) ?: 'EN-VER -02';
    $docVersion = trim((string) ($doc['version'] ?? '06')) ?: '06';
    $chrono = $o['chronotachygraphe'] ?? null;
    $upper = function ($value) {
        if ($value === null || $value === '') {
            return $value;
        }
        $text = (string) $value;
        return function_exists('mb_strtoupper') ? mb_strtoupper($text, 'UTF-8') : strtoupper($text);
    };
    $pc = $o['prestation_code'] ?? '';
    $pcs = $o['prestation_codes'] ?? null;
    if (! is_array($pcs) || $pcs === []) {
        $pcs = $pc !== '' ? [$pc] : [];
    }
    $hasInstallation = in_array('installation', $pcs, true);
    $hasVai = in_array('vai', $pcs, true);
    $hasVp = in_array('vp', $pcs, true);
    $osLogo = is_array($o['logo_centre'] ?? null) ? $o['logo_centre'] : [];
    $osLogoPath = $osLogo['path'] ?? public_path('images/amh-logo.png');
    $osLogoSrc = str_replace('\\', '/', $osLogoPath);
    $osLogoOk = is_string($osLogoPath) && is_readable($osLogoPath);
    $dateFr = '—';
    if (!empty($o['date'])) {
        try { $dateFr = \Carbon\Carbon::parse($o['date'])->format('d/m/Y'); } catch (\Throwable $e) { $dateFr = $o['date']; }
    }
    $mark = fn ($on) => $on ? '☒' : '☐';
    $yn = function ($value, $yesFirst = true) {
        if ($value === true) return $yesFirst ? '☒ OUI   ☐ NON' : '☐ OUI   ☒ NON';
        if ($value === false) return $yesFirst ? '☐ OUI   ☒ NON' : '☒ OUI   ☐ NON';
        return '☐ OUI   ☐ NON';
    };
    $queue = function ($fa) {
        if ($fa === true) return '☐ NON   ☒ OUI';
        if ($fa === false) return '☒ NON   ☐ OUI';
        return '☐ NON   ☐ OUI';
    };
    $fa = $ef['file_attente'] ?? null;
    $nAtt = ($fa === true && ($ef['file_attente_nombre'] ?? 0) >= 1) ? (int) $ef['file_attente_nombre'] : 0;
    $phraseAttente = '';
    if ($nAtt === 1) {
        $phraseAttente = '— 1 client en attente';
    } elseif ($nAtt > 1) {
        $phraseAttente = '— '.$nAtt.' clients en attente';
    }
    $obs = '';
    if ($phraseAttente !== '') {
        $obs .= $phraseAttente."\n";
    }
    $det = trim((string) ($ef['file_attente_detail'] ?? ''));
    if ($det !== '') {
        $obs .= $det."\n";
    }
    if ($obs === '' && $fa === true) {
        $obs = "File d'attente : oui.\n";
    }
    if (trim($obs) === '') {
        $obs = ' ';
    }
    $phraseAttenteDisplay = $upper($phraseAttente);
    $obsDisplay = $upper($obs);
    $sigAdvDateFr = '';
    if (! empty($sig['responsable_adv_date'])) {
        try {
            $sigAdvDateFr = \Carbon\Carbon::parse($sig['responsable_adv_date'])->format('d/m/Y');
        } catch (\Throwable $e) {
            $sigAdvDateFr = (string) $sig['responsable_adv_date'];
        }
    }
    $sigClientDateFr = '';
    if (! empty($sig['client_date'])) {
        try {
            $sigClientDateFr = \Carbon\Carbon::parse($sig['client_date'])->format('d/m/Y');
        } catch (\Throwable $e) {
            $sigClientDateFr = (string) $sig['client_date'];
        }
    }
@endphp

<table>
    <colgroup>
        <col style="width:22%;" />
        <col style="width:48%;" />
        <col style="width:30%;" />
    </colgroup>
    <tr>
        <td class="os-pdf-logo-cell" rowspan="2">
            @if($osLogoOk)
                <img src="{{ $osLogoSrc }}" alt="AMH contrôle" class="header-logo-img">
            @else
                <span class="header-brand">AMH</span><br><span class="header-sub">contrôle</span>
            @endif
        </td>
        <td class="os-pdf-smq-cell">SYSTEME DE MANAGEMENT DE LA QUALITE</td>
        <td class="os-pdf-meta-cell">{{ $docRef }}</td>
    </tr>
    <tr>
        <td class="os-pdf-title-cell">Ordre de service</td>
        <td class="os-pdf-meta-cell">Version : {{ $docVersion }}<br>Page <strong>1</strong> sur <strong>1</strong></td>
    </tr>
</table>

<div class="os-id os-id-line"><strong>ORDRE DE SERVICE N° :</strong> {{ $o['ordre_service'] ?? '—' }} &nbsp;&nbsp; <strong>Date :</strong> {{ $dateFr }}</div>

<table class="os-pdf-block">
    @php
        $clientRows = [
            ['k' => 'Nom du client', 'v' => $c['nom'] ?? '—'],
            ['k' => 'CIN / ICE', 'v' => $c['cin_ice'] ?? '—'],
            ['k' => 'Adresse', 'v' => $c['adresse'] ?? '—'],
            ['k' => 'Personne à contacter', 'v' => $c['contact'] ?? '—'],
            ['k' => 'Tél.', 'v' => $c['telephone'] ?? '—'],
            ['k' => 'E-mail', 'v' => $c['email'] ?? '—'],
        ];
        $vehRows = [
            ['k' => 'Marque / Modèle', 'v' => $v['marque_modele'] ?? '—'],
            ['k' => 'Propriétaire', 'v' => $v['proprietaire'] ?? '—'],
            ['k' => 'Immatriculation', 'v' => $v['immatriculation'] ?? '—'],
            ['k' => 'N° châssis', 'v' => $v['numero_chassis'] ?? '—'],
            ['k' => 'Date de MEC', 'v' => $v['date_mec'] ?? '—'],
            ['k' => 'Kilométrage', 'v' => $v['kilometrage'] ?? 'RAS'],
        ];
        $clientRows = array_map(fn ($row) => ['k' => $row['k'], 'v' => $upper($row['v'] ?? '—')], $clientRows);
        $vehRows = array_map(fn ($row) => ['k' => $row['k'], 'v' => $upper($row['v'] ?? '—')], $vehRows);
        $maxRows = max(count($clientRows), count($vehRows));
    @endphp
    <tr>
        <th colspan="2" class="th-section">INFORMATION CLIENT</th>
        <th colspan="2" class="th-section">INFORMATION VEHICULE</th>
    </tr>
    @for($i = 0; $i < $maxRows; $i++)
        <tr>
            <th class="th-label" style="width:23%;">{{ $clientRows[$i]['k'] ?? '—' }}</th>
            <td class="td-val" style="width:27%;">{{ $clientRows[$i]['v'] ?? '—' }}</td>
            <th class="th-label" style="width:23%;">{{ $vehRows[$i]['k'] ?? '—' }}</th>
            <td class="td-val" style="width:27%;">{{ $vehRows[$i]['v'] ?? '—' }}</td>
        </tr>
    @endfor
</table>

<table class="os-pdf-block">
    <tr><th colspan="2" class="th-section">DEMANDE CLIENT</th></tr>
    <tr>
        <td colspan="2" class="td-val">
            <strong>Prestation demandée :</strong>
            <span class="mono">
                {{ $mark($hasInstallation) }} INSTALLATION
                &nbsp; {{ $mark($hasVai) }} VAI
                &nbsp; {{ $mark($hasVp) }} VP
            </span>
        </td>
    </tr>
    <tr>
        <td colspan="2" class="td-val">
            <strong>Exigences spécifiques du client :</strong> {{ $upper($o['exigences_client'] ?? 'RAS') }}
        </td>
    </tr>
    <tr><th colspan="2" class="th-section">Étude de faisabilité / OBSERVATIONS</th></tr>
    <tr>
        <td class="td-val" style="width:58%;">
            <div class="os-pdf-line"><strong>Ressources disponibles :</strong> {{ $yn($ef['ressources_disponibles'] ?? null, true) }}</div>
            <div class="os-pdf-line"><strong>File d’attente :</strong> {{ $queue($fa) }}</div>
            @if($phraseAttente !== '')
                <div class="os-pdf-line">{{ $phraseAttenteDisplay }}</div>
            @endif
            <div class="os-pdf-line"><strong>Mode de paiement :</strong> {{ $upper($ef['mode_paiement'] ?? '—') }}</div>
            <div class="os-pdf-line"><strong>Modalités de paiement :</strong> {{ $upper($ef['modalites_paiement'] ?? '—') }}</div>
        </td>
        <td class="td-val" style="width:42%;border-left:1px solid #000;">
            <div class="os-obs-title-pdf">OBSERVATIONS</div>
            <div class="os-obs-area-pdf">{{ $obsDisplay }}</div>
        </td>
    </tr>
    <tr><th colspan="2" class="th-section">Conditions contractuelles</th></tr>
    <tr>
        <td colspan="2" class="td-val">
            <ul class="os-pdf-ul">
                <li><strong>Référentiel :</strong> Arrêté 2399-20</li>
                <li><strong>Procédure :</strong>
                    @php
                        $procOs = (string) ($cc['procedure_appliquee'] ?? '');
                        $markInstProc = $procOs === 'Inst' || $procOs === 'Inst+VAI';
                        $markVaiProc = $procOs === 'VAI' || $procOs === 'Inst+VAI';
                        $markVpProc = $procOs === 'VP';
                    @endphp
                    <span class="mono">{{ $mark($markInstProc) }} INST
                    {{ $mark($markVaiProc) }} VAI
                    {{ $mark($markVpProc) }} VP</span>
                </li>
                <li><strong>Transmission rapport :</strong> <span class="mono">{{ $yn($cc['transmission_rapport'] ?? null, true) }}</span></li>
                <li><strong>Impartialité et confidentialité :</strong> traitement selon CGV et politique qualité AMH.</li>
            </ul>
        </td>
    </tr>
    <tr><th colspan="2" class="th-section">Conflit d’intérêt ADV</th></tr>
    <tr>
        <td colspan="2" class="td-val mono">
            <strong>OUI* :</strong> {{ $mark(($o['conflit_interet'] ?? null) === true) }}
            &nbsp;&nbsp; <strong>NON :</strong> {{ $mark(($o['conflit_interet'] ?? null) === false) }}
            <div class="os-footnote-pdf">* formulaire de déclaration si OUI</div>
        </td>
    </tr>
</table>

@if($chrono)
<table class="os-pdf-block">
    <tr><th colspan="4" class="th-section">INFORMATION CHRONOTACHYGRAPHE</th></tr>
    <tr>
        <th class="th-label">Marque</th><td class="td-val">{{ $upper($chrono['marque'] ?? '—') }}</td>
        <th class="th-label">Année fab.</th><td class="td-val">{{ $upper($chrono['annee_fabrication'] ?? '—') }}</td>
    </tr>
    <tr>
        <th class="th-label">Type</th><td class="td-val">{{ $upper($chrono['type'] ?? '—') }}</td>
        <th class="th-label">V max</th><td class="td-val">{{ isset($chrono['v_max']) && $chrono['v_max'] !== null && $chrono['v_max'] !== '' ? $upper($chrono['v_max'].' km/h') : '—' }}</td>
    </tr>
    <tr>
        <th class="th-label">N° série</th><td class="td-val">{{ $upper($chrono['numero_serie'] ?? '—') }}</td>
        <th class="th-label">N° homolog.</th><td class="td-val">{{ $upper($chrono['numero_homologation'] ?? '—') }}</td>
    </tr>
</table>
@endif

<div class="os-pdf-tail">
<table class="os-pdf-block os-pdf-validation">
    <tr><th colspan="2" class="th-section">Validation de la demande</th></tr>
    <tr>
        <td colspan="2" class="td-val os-validation-td">
            <div class="os-val-block os-val-ar" lang="ar">
                <p class="os-val-p" style="margin:0;">{{ $arPdf['validation_intro_line'] }}</p>
                <p class="os-val-checks-ar mono" style="margin:2px 0;">
                    <span>{{ $mark(($val['accord'] ?? null) === true) }} {{ $arPdf['label_accord'] }}</span>
                    &nbsp;&nbsp;
                    <span>{{ $mark(($val['accord'] ?? null) === false) }} {{ $arPdf['label_refus'] }}</span>
                </p>
                <p class="os-val-p os-val-note-ar" style="margin:0;">
                    {{ $arPdf['label_note'] }} {{ $val['commentaire'] ?? '—' }}
                </p>
            </div>
            <div class="os-val-divider-pdf"></div>
            <div class="os-val-fr-pdf" dir="ltr" lang="fr">
                Je soussigné(e) <strong>{{ $upper($c['nom'] ?? '…………') }}</strong>, déclare avoir pris connaissance des résultats du contrôle et
                @if(($val['accord'] ?? null) === true)<strong>accepte</strong>@elseif(($val['accord'] ?? null) === false)<strong>refuse</strong>@else(accepte / refuse)@endif la prestation proposée.
                <span class="mono">{{ $mark(($val['accord'] ?? null) === true) }} Accord pour la réalisation de la demande</span>
                <span class="mono">{{ $mark(($val['accord'] ?? null) === false) }} Refus de la réalisation de la demande</span>
                <strong>Commentaire :</strong> {{ $upper($val['commentaire'] ?? '—') }}
            </div>
        </td>
    </tr>
</table>

<table class="os-pdf-block os-pdf-visa">
    <tr>
        <td class="visa-cell td-val">
            <div class="visa-title">Visa du Responsable ADV <span class="visa-date-inline">— <strong>Date :</strong> {{ $sigAdvDateFr ?: '…………' }}</span></div>
            <div class="sig-box">
                @if(!empty($sig['responsable_adv']))
                    <img src="{{ $sig['responsable_adv'] }}" class="sig-img sig-pen-blue" alt="">
                @else
                    Signature
                @endif
            </div>
        </td>
        <td class="visa-cell td-val">
            <div class="visa-title">Visa du client <span class="visa-date-inline">— <strong>Date :</strong> {{ $sigClientDateFr ?: '…………' }}</span></div>
            <div class="sig-box">
                @if(!empty($sig['client']))
                    <img src="{{ $sig['client'] }}" class="sig-img sig-pen-blue" alt="">
                @else
                    Signature
                @endif
            </div>
        </td>
    </tr>
</table>

<div class="footer-legal">
    Un formulaire de réclamation et d’appel clients est disponible, comme précisé dans la note d’information.<br>
    Toute réclamation ou recours sera traité selon la procédure PR-SMQ-04, accessible sur demande.<br>
    Les inspections sont effectuées conformément à l’arrêté 2399-20 et aux procédures PR-VER-01, PR-VER-02.
</div>
</div>
</div>
</body>
</html>
