{{-- Plaquette d'installation — 70 mm × 60 mm (42 cm²), surface ≥ 40 cm², caractères ≥ 1,5 mm (cible 1,6 mm). --}}
@php
    $embed = filter_var($embed ?? false, FILTER_VALIDATE_BOOLEAN);
    $t = fn (?string $v): string => ($v !== null && trim($v) !== '') ? trim($v) : '';
    $marqueLigne = $t($marque_ligne ?? '') ?: 'AMH';
    $centreNom = $t($centre_nom ?? '') ?: 'AMH CONTROLE';
    $centreAdresse = $t($centre_adresse ?? '');
    $centreVille = strtoupper($t($centre_ville ?? '') ?: 'TANGER');
    $centreTelephone = $t($centre_telephone ?? '') ?: '+212 808647402';
    $centreEmail = $t($centre_email ?? '') ?: 'amhcontroltanger@gmail.com';
    $agrement = $t($agrement ?? '') ?: 'M.01.36.34.22';
    $pneus = $t($pneus_ligne ?? '');
    if ($pneus === '') {
        $pneus = trim($t($type_pneu ?? '').' '.$t($dimension_pneu ?? ''));
    }
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Plaquette d'installation</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        html {
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
            -webkit-text-size-adjust: 100%;
            text-size-adjust: 100%;
        }
        body {
            background: #e5e7eb;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: flex-start;
            min-height: 100vh;
            padding: 8mm 4mm 10mm;
            font-family: Arial, Helvetica, sans-serif;
            color: #000;
        }
        body.embed {
            min-height: auto;
            padding: 4mm;
            background: #eceff1;
        }
        .no-print { text-align: center; margin-bottom: 6mm; }
        .btn-print {
            background: #f97316;
            color: #fff;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            font-size: 14px;
            cursor: pointer;
        }
        .sheet { display: flex; flex-direction: column; align-items: center; }
        /*
         * Lisibilité écran + impression : corps ≥ ~8,5 pt, interligne confortable (sans zoom).
         * Étiquette 6,1×8,1 cm : retours à la ligne sur les valeurs longues ; W/K empilés.
         */
        .plaquette {
            width: 6.1cm;
            height: 8.1cm;
            min-width: 6.1cm;
            min-height: 8.1cm;
            max-width: 6.1cm;
            max-height: 8.1cm;
            background: #fff;
            border: 0.3mm dotted #000;
            border-radius: 2mm;
            padding: 1.8mm 2mm 1.6mm;
            display: flex;
            flex-direction: column;
            justify-content: flex-start;
            gap: 0.35mm;
            overflow: hidden;
            page-break-inside: avoid;
            break-inside: avoid;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 8.75pt;
            line-height: 1.22;
            color: #000;
        }
        .plaquette,
        .plaquette * {
            font-weight: 700 !important;
        }
        .pi-top,
        .pi-middle,
        .pi-bottom {
            flex: 0 0 auto;
        }
        .pi-top {
            display: flex;
            flex-direction: column;
            gap: 0.25mm;
        }
        .pi-bottom {
            display: flex;
            flex-direction: column;
            gap: 0.2mm;
        }
        .pi-main-title {
            font-size: 10.5pt;
            font-weight: 700;
            text-align: center;
            line-height: 1.15;
            margin: 0;
        }
        .pi-date-row {
            display: flex;
            flex-direction: row;
            justify-content: space-between;
            align-items: baseline;
            flex-wrap: nowrap;
            gap: 1.5mm;
            width: 100%;
            margin: 0;
            padding: 0;
            font-size: 8.75pt;
            font-weight: 700;
            text-align: left;
            white-space: nowrap;
            line-height: 1.2;
        }
        .pi-date-row span {
            white-space: nowrap;
            font-size: inherit;
        }
        .pi-kv {
            font-size: 9pt;
            line-height: 1.2;
            margin: 0;
            font-weight: 700;
            text-align: center;
            word-break: break-word;
            overflow-wrap: anywhere;
        }
        .pi-kv span.val { font-weight: 700; }
        .pi-org {
            margin: 0;
            font-size: 8.75pt;
            line-height: 1.18;
            font-weight: 700;
            word-break: break-word;
            overflow-wrap: anywhere;
        }
        .pi-org .addr {
            font-weight: 700;
            font-size: 8.75pt;
        }
        .pi-middle {
            margin: 0.2mm 0;
        }
        .pi-metric-row {
            display: flex;
            flex-direction: column;
            gap: 0.15mm;
            font-size: 8.75pt;
            line-height: 1.18;
            font-weight: 700;
            margin: 0;
        }
        .pi-metric-line {
            display: flex;
            flex-direction: row;
            justify-content: space-between;
            align-items: baseline;
            width: 100%;
        }
        .pi-metric-line .unit {
            margin-left: 2mm;
            white-space: nowrap;
            flex-shrink: 0;
        }
        .pi-metric-l {
            margin-top: 0.15mm;
            font-size: 8.75pt;
            line-height: 1.18;
            font-weight: 700;
            display: flex;
            justify-content: space-between;
            align-items: baseline;
        }
        .pi-metric-l .unit {
            margin-left: 2mm;
            white-space: nowrap;
        }
        .pi-line {
            font-size: 8.75pt;
            line-height: 1.18;
            margin: 0;
            font-weight: 700;
            text-align: left;
            word-break: break-word;
            overflow-wrap: anywhere;
        }
        .pi-line .v {
            font-weight: 700;
            word-break: break-word;
            overflow-wrap: anywhere;
        }
        .pi-foot {
            margin-top: 0.2mm;
            font-size: 8.25pt;
            line-height: 1.18;
            font-weight: 700;
            word-break: break-word;
            overflow-wrap: anywhere;
        }
        .pi-foot > div {
            margin: 0;
            padding: 0;
        }
        .pi-foot .tel,
        .pi-foot .mail {
            font-weight: 700;
        }

        @media print {
            @page { size: auto; margin: 0; }
            body, body.embed {
                background: #fff !important;
                padding: 0 !important;
                margin: 0 !important;
                min-height: auto !important;
                align-items: center !important;
                justify-content: flex-start !important;
            }
            .no-print { display: none !important; }
            .sheet { padding: 0; margin: 2mm 0 0; align-items: center !important; }
            .plaquette {
                border-color: #000;
                /* Même rendu lisible qu’à l’écran (évite texte trop petit à l’impression). */
                font-size: 8.75pt !important;
                line-height: 1.22 !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            .pi-main-title {
                font-size: 10.5pt !important;
            }
            .pi-date-row {
                font-size: 8.75pt !important;
            }
            .pi-kv {
                font-size: 9pt !important;
            }
            .pi-org,
            .pi-org .addr,
            .pi-metric-row,
            .pi-metric-l,
            .pi-line {
                font-size: 8.75pt !important;
            }
            .pi-foot {
                font-size: 8.25pt !important;
            }
        }
    </style>
</head>
<body class="{{ $embed ? 'embed' : '' }}">
    @if (! $embed)
        <div class="no-print">
            <button type="button" class="btn-print" onclick="window.print()">Imprimer la plaquette</button>
        </div>
    @endif

    <div class="sheet">
        <div class="plaquette">
            <div class="pi-top">
                <div class="pi-main-title">Plaquette d'installation</div>

                <div class="pi-date-row">
                    <span>Date d'installation :</span>
                    <span>{{ $t($date_installation ?? '') }}</span>
                </div>

                <div class="pi-kv">MARQUE : <span class="val">{{ $marqueLigne }}</span></div>
                <div class="pi-kv">AGREMENT : <span class="val">{{ $agrement }}</span></div>

                <div class="pi-org">
                    <div>{{ $centreNom }}</div>
                    @if($centreAdresse !== '')
                        <div class="addr">{{ $centreAdresse }}</div>
                    @endif
                    <div class="addr">{{ $centreVille }}-MAROC</div>
                </div>
            </div>

            <div class="pi-middle pp">
                <div class="pi-metric-row">
                    <div class="pi-metric-line">
                        <span>W= {{ $t($w_imp_km ?? '') }}</span>
                        <span class="unit">Imp/Km</span>
                    </div>
                    <div class="pi-metric-line">
                        <span>K= {{ $t($k_imp_km ?? '') }}</span>
                        <span class="unit">Imp/Km</span>
                    </div>
                </div>
                <div class="pi-metric-l">
                    <span>L= {{ $t($l_mm ?? '') }}</span>
                    <span class="unit">mm</span>
                </div>
            </div>

            <div class="pi-bottom">
                <div class="pi-line">N° de chassis : <span class="v">{{ $t($numero_chassis ?? '') }}</span></div>
                <div class="pi-line">Type de pneus : <span class="v">{{ $pneus }}</span></div>

                <div class="pi-line">Marque Tachygraphe : <span class="v">{{ $t($marque_tachygraphe ?? '') }}</span></div>
                <div class="pi-line">Type Tachygraphe : <span class="v">{{ $t($type_tachygraphe ?? '') }}</span></div>
                <div class="pi-line">N° de série : <span class="v">{{ $t($numero_serie ?? '') }}</span></div>

                <div class="pi-foot">
                    <div>Votre point service chronotachygraphe :</div>
                    <div class="tel">Tel : {{ $centreTelephone }}</div>
                    <div class="mail">Mail : {{ $centreEmail }}</div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
