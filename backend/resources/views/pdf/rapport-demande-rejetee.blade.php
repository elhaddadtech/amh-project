<!DOCTYPE html>
<html lang="fr">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <meta charset="UTF-8">
    <style>
        @page { margin: 6mm 7mm; }
        * { box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 7.1pt; line-height: 1.2; color: #000; margin: 0; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        th, td { border: 1px solid #000; padding: 2px 4px; vertical-align: top; }
        .th-head { background: #e7ecf5; font-weight: bold; text-align: left; }
        .th-section { background: #4472c4; color: #fff; font-weight: bold; text-align: center; text-transform: uppercase; }
        .logo {
            display: block;
            margin: 0 auto;
            width: 38mm;
            max-width: 94%;
            height: auto;
            max-height: 24mm;
            object-fit: contain;
        }
        .top-meta th, .top-meta td { font-size: 6.4pt; padding: 1px 3px; }
        .muted { color: #666; font-style: italic; }
        .sig { max-height: 72px; max-width: 100%; display: block; margin-top: 4px; }
        .sig.sig-pen-blue,
        .sig-img.sig-pen-blue {
            -webkit-filter: brightness(0) saturate(100%) invert(22%) sepia(92%) saturate(3800%) hue-rotate(207deg)
                brightness(1.06);
            filter: brightness(0) saturate(100%) invert(22%) sepia(92%) saturate(3800%) hue-rotate(207deg)
                brightness(1.06);
        }
        .rdr-td-id,
        .rdr-td-cell,
        .rdr-motif,
        .rdr-sig-client-name {
            text-transform: uppercase;
        }
        .foot { margin-top: 6px; text-align: center; font-size: 6.4pt; line-height: 1.25; }
        .foot p { margin: 0 0 2px; }
        .box-inner { border: 1px solid #000; padding: 4px 6px; margin: 2px 0; }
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
    $doc = $r['document'] ?? [];
    $ent = $r['entete'] ?? [];
    $cl = $r['client'] ?? [];
    $veh = $r['vehicule'] ?? [];
    $ch = $r['chronotachygraphe'] ?? null;
    $rej = $r['rejet'] ?? [];
    $sig = $r['signatures'] ?? [];
    $logo = $r['logo_centre'] ?? [];
    $pied = $r['pied_page'] ?? [];
    $logoPath = $logo['path'] ?? public_path('images/amh-logo.png');
    $logoOk = !empty($logo['ok']) && is_readable($logoPath);
    $fmt = fn ($v, $s = '') => ($v === null || $v === '') ? '—' : ((string) $v).$s;
    $logoPdfSrc = $logo['pdf_src'] ?? null;
@endphp

<table>
    <tr>
        <td style="width:22%; text-align:center; vertical-align:middle; padding:2mm 3mm;">
            @if(!empty($logoPdfSrc))
                <img src="{{ $logoPdfSrc }}" alt="AMH" class="logo">
            @elseif($logoOk)
                <img src="{{ str_replace('\\', '/', $logoPath) }}" alt="AMH" class="logo">
            @else
                <strong>AMH</strong>
            @endif
        </td>
        <td style="width:48%; text-align:center;">
            <div><strong>SYSTÈME DE MANAGEMENT DE LA QUALITÉ</strong></div>
            <div style="margin-top:2px;"><strong>RAPPORT DE DEMANDE REJETÉE</strong></div>
        </td>
        <td style="width:30%; padding:0;">
            <table class="top-meta">
                <tr><th class="th-head">Référence</th><td>{{ $doc['reference'] ?? 'EN-VER-REJ' }}</td></tr>
                <tr><th class="th-head">Version</th><td>{{ $doc['version'] ?? '01' }}</td></tr>
                <tr><th class="th-head">Page</th><td>{{ $doc['page'] ?? 'Page 1 sur 1' }}</td></tr>
            </table>
        </td>
    </tr>
</table>

<table style="margin-top:5px;">
    <tr>
        <th class="th-head" style="width:50%;">N° Demande</th>
        <td>{{ $ent['numero_demande'] ?? '—' }}</td>
        <th class="th-head" style="width:18%;">Date</th>
        <td>{{ $ent['date_demande'] ?? '—' }}</td>
    </tr>
    <tr>
        <th class="th-head">Type de demande</th>
        <td colspan="3">{{ $ent['type_demande'] ?? '—' }}</td>
    </tr>
</table>

<table style="margin-top:5px;">
    <tr><th colspan="4" class="th-section">Informations client</th></tr>
    <tr><th class="th-head">Nom du client</th><td colspan="3">{{ $cl['nom'] ?? '—' }}</td></tr>
    <tr><th class="th-head">CIN / ICE</th><td colspan="3">{{ $cl['cin_ice'] ?? '—' }}</td></tr>
    <tr><th class="th-head">Adresse</th><td colspan="3">{{ $cl['adresse'] ?? '—' }}</td></tr>
    <tr><th class="th-head">Téléphone</th><td>{{ $cl['telephone'] ?? '—' }}</td><th class="th-head">Email</th><td>{{ $cl['email'] ?? '—' }}</td></tr>
</table>

<table style="margin-top:5px;">
    <tr><th colspan="4" class="th-section">Informations véhicule</th></tr>
    <tr><th class="th-head">Marque</th><td>{{ $veh['marque'] ?? '—' }}</td><th class="th-head">Date de MEC</th><td>{{ $veh['date_mec'] ?? '—' }}</td></tr>
    <tr><th class="th-head">Type</th><td>{{ $veh['type'] ?? '—' }}</td><th class="th-head">N° Châssis</th><td>{{ $veh['numero_chassis'] ?? '—' }}</td></tr>
    <tr><th class="th-head">Immatriculation</th><td>{{ $veh['immatriculation'] ?? '—' }}</td><th class="th-head">Kilométrage</th><td>{{ $fmt($veh['kilometrage'] ?? null, ' km') }}</td></tr>
</table>

<table style="margin-top:5px;">
    <tr><th colspan="4" class="th-section">Informations chronotachygraphe (si applicable)</th></tr>
    @if($ch)
        <tr><th class="th-head">Marque</th><td>{{ $ch['marque'] ?? '—' }}</td><th class="th-head">N° Série</th><td>{{ $ch['numero_serie'] ?? '—' }}</td></tr>
        <tr><th class="th-head">Type</th><td>{{ $ch['type'] ?? '—' }}</td><th class="th-head">Année</th><td>{{ $ch['annee'] ?? '—' }}</td></tr>
        <tr><th class="th-head">N° Homologation</th><td>{{ $ch['numero_homologation'] ?? '—' }}</td><th class="th-head">V max</th><td>{{ isset($ch['v_max']) && $ch['v_max'] !== null && $ch['v_max'] !== '' && $ch['v_max'] !== '—' ? $ch['v_max'].' km/h' : '—' }}</td></tr>
    @else
        <tr><td colspan="4" class="muted">Non applicable / non renseigné</td></tr>
    @endif
</table>

<table style="margin-top:5px;">
    <tr><th colspan="4" class="th-section">Rapport de rejet</th></tr>
    <tr><th class="th-head">Type de rejet</th><td colspan="3">{{ $rej['type_libelle'] ?? '—' }}</td></tr>
    <tr><th class="th-head">Date de rejet</th><td colspan="3">{{ $rej['date_heure'] ?? '—' }}</td></tr>
    <tr>
        <th class="th-head">Rejeté par</th>
        <td colspan="3">
            {{ $rej['rejete_par_nom'] ?? '—' }}
            @if(!empty($rej['rejete_par_role']) && ($rej['rejete_par_role'] ?? '') !== '—')
                ({{ $rej['rejete_par_role'] }})
            @endif
        </td>
    </tr>
    <tr><th class="th-head" colspan="4">Motif du rejet</th></tr>
    <tr><td colspan="4"><div class="box-inner">{{ $rej['motif'] ?? '—' }}</div></td></tr>
    @if(!empty($rej['afficher_elements_nc']))
        <tr><th class="th-head" colspan="4">Éléments non conformes (terrain — installateur / vérificateur)</th></tr>
        <tr>
            <td colspan="4">
                <div class="box-inner">
                    @php $extras = $rej['elements_non_conformes'] ?? []; @endphp
                    @if(count($extras))
                        @foreach($extras as $line)
                            <div style="margin-top:2px;">• {{ $line }}</div>
                        @endforeach
                    @else
                        <span class="muted">—</span>
                    @endif
                </div>
            </td>
        </tr>
    @endif
</table>

<table style="margin-top:5px;">
    <tr><th colspan="3" class="th-section">Validation</th></tr>
    <tr>
        <td style="width:34%; vertical-align:top;">
            <div style="font-weight:bold; margin-bottom:4px;">Signature responsable</div>
            @if(!empty($sig['responsable']))
                <img src="{{ $sig['responsable'] }}" alt="" class="sig sig-pen-blue">
            @else
                <div class="muted" style="min-height:28px;">—</div>
            @endif
        </td>
        <td style="width:34%; vertical-align:top;">
            <div style="font-weight:bold; margin-bottom:4px;">Signature client</div>
            <div style="font-size:6.6pt; margin-bottom:4px;">{{ $sig['client_nom'] ?? ($cl['nom'] ?? '—') }}</div>
            @if(!empty($sig['client']))
                <img src="{{ $sig['client'] }}" alt="" class="sig sig-pen-blue">
            @else
                <div class="muted" style="min-height:28px;">—</div>
            @endif
        </td>
        <td style="width:32%; vertical-align:top;">
            <div style="font-weight:bold; margin-bottom:4px;">Cachet du centre</div>
            <div class="muted" style="min-height:36px;"> </div>
        </td>
    </tr>
</table>

<div class="foot">
    <p>{{ $pied['ligne1'] ?? '' }}</p>
    <p>{{ $pied['ligne2'] ?? '' }}</p>
    @if(!empty($pied['ligne3']))
        <p>{{ $pied['ligne3'] }}</p>
    @endif
    @if(!empty($pied['ligne4']))
        <p>{{ $pied['ligne4'] }}</p>
    @endif
</div>
</body>
</html>
