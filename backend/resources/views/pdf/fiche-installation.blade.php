<!DOCTYPE html>
<html lang="fr">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <meta charset="UTF-8">
    <style>
        @page { margin: 6mm 7mm; }
        * { box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 7.2pt; line-height: 1.2; color: #000; margin: 0; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        th, td { border: 1px solid #000; padding: 2px 4px; vertical-align: middle; }
        table td { text-transform: uppercase; }
        .th-head { background: #e7ecf5; font-weight: bold; text-align: left; }
        .th-section { background: #4472c4; color: #fff; font-weight: bold; text-align: center; text-transform: uppercase; }
        .th-sub { background: #d9e2f3; font-weight: bold; text-align: center; }
        .mono { font-family: DejaVu Sans Mono, monospace; }
        .logo {
            display: block;
            margin: 0 auto;
            width: 34mm;
            max-width: 94%;
            height: auto;
            max-height: 22mm;
            object-fit: contain;
        }
        .top-meta th, .top-meta td { font-size: 6.4pt; padding: 1px 3px; }
        .muted { color: #666; font-style: italic; }
        .tiny { font-size: 6.4pt; }
        .noborder { border: none !important; }
        .sig { max-height: 52px; max-width: 240px; display: block; margin-top: 4px; }
        .sig.sig-pen-blue,
        .sig-img.sig-pen-blue {
            -webkit-filter: brightness(0) saturate(100%) invert(22%) sepia(92%) saturate(3800%) hue-rotate(207deg)
                brightness(1.06);
            filter: brightness(0) saturate(100%) invert(22%) sepia(92%) saturate(3800%) hue-rotate(207deg)
                brightness(1.06);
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
        }
        .th-section,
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
    $ch = $p['chronotachygraphe'] ?? null;
    $pn = $p['pneus'] ?? [];
    $cd = $p['controle_disque'] ?? [];
    $ess = $p['essais'] ?? [];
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
    $acts = is_array($cd['tests_activite'] ?? null) ? $cd['tests_activite'] : [];
    if ($acts === []) {
        $acts = [['vitesse' => '—', 'duree_min' => 3, 'activite' => '—', 'conforme' => null]];
    }
@endphp

<table>
    <tr>
        <td style="width:22%; text-align:center; vertical-align:middle; padding:2mm 3mm;">
            @if($logoOk)
                <img src="{{ $logoSrc }}" alt="AMH" class="logo">
            @else
                <strong>AMH</strong>
            @endif
        </td>
        <td style="width:48%; text-align:center;">
            <div class="tiny"><strong>SYSTÈME DE MANAGEMENT DE LA QUALITÉ</strong></div>
            <div class="tiny">{{ $doc['agrement'] ?? '' }}</div>
            <div><strong>FICHE D'INSTALLATION</strong></div>
        </td>
        <td style="width:30%; padding:0;">
            <table class="top-meta">
                <tr><th class="th-head">Référence</th><td>{{ $doc['reference'] ?? 'EN-VER-14' }}</td></tr>
                <tr><th class="th-head">Version</th><td>{{ $doc['version'] ?? '02' }}</td></tr>
                <tr><th class="th-head">Page</th><td>{{ $doc['page'] ?? 'Page 1 sur 1' }}</td></tr>
            </table>
        </td>
    </tr>
</table>

<table style="margin-top:5px;">
    <tr>
        <th class="th-head" style="width:18%;">Ordre de service N°</th>
        <td style="width:32%;">{{ $ent['numero_ordre_service'] ?? '—' }}</td>
        <th class="th-head" style="width:18%;">Intervenant</th>
        <td style="width:32%;">{{ $ent['intervenant'] ?? '—' }}</td>
    </tr>
    <tr>
        <td colspan="4">
            Présence de conflit d'intérêt :
            <span class="mono">{{ $mark($ent['conflit_interet'] ?? null, true) }} OUI / {{ $mark($ent['conflit_interet'] ?? null, false) }} NON</span>
        </td>
    </tr>
</table>

<table style="margin-top:5px;">
    <tr><th colspan="4" class="th-section">IDENTIFICATION VÉHICULE</th></tr>
    <tr><th class="th-head">Marque</th><td>{{ $veh['marque'] ?? '—' }}</td><th class="th-head">Date de MEC</th><td>{{ $fmtDate($veh['date_mec'] ?? null) }}</td></tr>
    <tr><th class="th-head">Type</th><td>{{ $veh['type'] ?? '—' }}</td><th class="th-head">N° Chassis</th><td>{{ $veh['numero_chassis'] ?? '—' }}</td></tr>
    <tr><th class="th-head">Immatriculation</th><td>{{ $veh['immatriculation'] ?? '—' }}</td><th class="th-head">Kilométrage</th><td>{{ $fmt($veh['kilometrage'] ?? null, ' km') }}</td></tr>
</table>

<table style="margin-top:5px;">
    <tr><th colspan="4" class="th-section">IDENTIFICATION CHRONOTACHYGRAPHE</th></tr>
    @if($ch)
        <tr><th class="th-head">Marque</th><td>{{ $ch['marque'] ?? '—' }}</td><th class="th-head">N° Série</th><td>{{ $ch['numero_serie'] ?? '—' }}</td></tr>
        <tr><th class="th-head">Type</th><td>{{ $ch['type'] ?? '—' }}</td><th class="th-head">Année Fab.</th><td>{{ $ch['annee_fabrication'] ?? '—' }}</td></tr>
        <tr><th class="th-head">V max</th><td>{{ isset($ch['v_max']) && $ch['v_max'] !== null && $ch['v_max'] !== '' ? $ch['v_max'].' km/h' : '—' }}</td><th class="th-head">N° Homologation</th><td>{{ $ch['numero_homologation'] ?? '—' }}</td></tr>
    @else
        <tr><td colspan="4" class="muted">—</td></tr>
    @endif
</table>

<table style="margin-top:5px;">
    <tr><th colspan="4" class="th-section">IDENTIFICATION DES PNEUS</th></tr>
    <tr><th class="th-head">Marque</th><td>{{ $pn['marque'] ?? '—' }}</td><th class="th-head">Dimension</th><td>{{ $pn['dimension'] ?? '—' }}</td></tr>
</table>

<table style="margin-top:5px;">
    <tr><th colspan="5" class="th-section">CONTROLE DE DISQUE</th></tr>
    <tr>
        <td colspan="5">
            <strong>Km avant:</strong> {{ $fmt($cd['kilometrage_avant'] ?? null, ' km') }}
            &nbsp; | &nbsp;
            <strong>Km après:</strong> {{ $fmt($cd['kilometrage_apres'] ?? null, ' km') }}
        </td>
    </tr>
    <tr>
        <th class="th-sub" style="width:32%;">Contrôle</th>
        <th class="th-sub" style="width:26%;">Valeur</th>
        <th class="th-sub" style="width:18%;">Écart</th>
        <th class="th-sub" style="width:12%;">OUI</th>
        <th class="th-sub" style="width:12%;">NON</th>
    </tr>
    <tr>
        <th class="th-head">Dérive d'horloge (s)</th>
        <td>{{ $fmt($cd['horloge']['valeur'] ?? null, ' s/jr') }}</td>
        <td>-</td>
        <td class="mono" style="text-align:center;">{{ $mark($cd['horloge']['conforme'] ?? null, true) }}</td>
        <td class="mono" style="text-align:center;">{{ $mark($cd['horloge']['conforme'] ?? null, false) }}</td>
    </tr>
    <tr>
        <th class="th-head">Distance (km)</th>
        <td>{{ $fmt($cd['distance']['valeur'] ?? null, ' km') }}</td>
        <td>-</td>
        <td class="mono" style="text-align:center;">{{ $mark($cd['distance']['conforme'] ?? null, true) }}</td>
        <td class="mono" style="text-align:center;">{{ $mark($cd['distance']['conforme'] ?? null, false) }}</td>
    </tr>
    <tr>
        <th class="th-sub">Vitesse (km/h)</th>
        <th class="th-sub">Durée (min)</th>
        <th class="th-sub">Activité</th>
        <th class="th-sub">VALEUR (s/jr)</th>
        <th class="th-sub">Écart</th>
        <th class="th-sub">OUI</th>
        <th class="th-sub">NON</th>
    </tr>
    @foreach($acts as $r)
        <tr>
            <td style="text-align:center;">{{ $r['vitesse'] ?? '—' }}</td>
            <td style="text-align:center;">{{ $r['duree_min'] ?? 3 }}</td>
            <td style="text-align:center;">{{ $r['activite'] ?? 'Conduite' }}</td>
            <td style="text-align:center;">{{ $fmt($r['valeur_mesuree'] ?? null) }}</td>
            <td style="text-align:center;">{{ $fmt($r['ecart'] ?? null) }}</td>
            <td class="mono" style="text-align:center;">{{ $mark($r['conforme'] ?? null, true) }}</td>
            <td class="mono" style="text-align:center;">{{ $mark($r['conforme'] ?? null, false) }}</td>
        </tr>
    @endforeach
</table>

<table style="margin-top:5px;">
    <tr><th colspan="1" class="th-section">ESSAIS MÉTROLOGIQUES</th></tr>
    <tr>
        <td>
            Si L ≥ 2400 : La mesure se fait sur Banc à rouleaux
            <span style="margin-left:6px;">| <strong>L =</strong> {{ $fmt($ess['l_mm'] ?? null, ' mm') }}</span><br>
            Si L &lt; 2400 : mesure sur piste (Ld + Lg)/2
        </td>
    </tr>
    <tr><td><strong>Ld:</strong> {{ $fmt($ess['ld'] ?? null, ' mm') }} &nbsp; <strong>Lg:</strong> {{ $fmt($ess['lg'] ?? null, ' mm') }} &nbsp; <strong>Lm:</strong> {{ $fmt($ess['lm'] ?? null, ' mm') }}</td></tr>
    <tr><td><strong>W1:</strong> {{ $fmt($ess['w1'] ?? null) }} &nbsp; <strong>W2:</strong> {{ $fmt($ess['w2'] ?? null) }} &nbsp; <strong>W3:</strong> {{ $fmt($ess['w3'] ?? null) }}</td></tr>
    <tr><td><strong>W:</strong> {{ $fmt($ess['w'] ?? null) }} &nbsp; | &nbsp; <strong>k:</strong> {{ $fmt($ess['k'] ?? null) }}</td></tr>
    <tr><td>Apposition des scellements : <span class="mono">{{ $mark($ess['scellements_apposes'] ?? null, true) }} OUI / {{ $mark($ess['scellements_apposes'] ?? null, false) }} NON</span></td></tr>
    <tr><td><strong>Observations:</strong> {{ $ess['observations'] ?? ' ' }}</td></tr>
</table>

<table style="margin-top:5px;">
    <tr><th class="th-section">VALIDATION</th></tr>
    <tr><th class="th-sub">VISA INSTALLATEUR</th></tr>
    <tr>
        <td>
            @if(!empty($val['visa_installateur_signature']))
                <img src="{{ $val['visa_installateur_signature'] }}" alt="signature" class="sig sig-pen-blue">
            @else
                <span class="muted">Signature</span>
            @endif
            <div style="margin-top:4px;"><strong>Date :</strong> {{ $fmtDate($val['visa_installateur_date'] ?? null) }}</div>
        </td>
    </tr>
</table>

</body>
</html>
