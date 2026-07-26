{{-- Plaquette physique — modèle blanc (reproduction visuelle). Impression navigateur. --}}
@php
    $fmt = fn ($v) => ($v === null || $v === '' || $v === '—') ? '—' : (string) $v;
    $agrement = $fmt($agrement ?? '');
    $centreNom = trim((string) ($centre_nom ?? 'AMH CONTROLE')) ?: 'AMH CONTROLE';
    $dateExp = $fmt($date_expiration ?? '');
    $embed = filter_var($embed ?? false, FILTER_VALIDATE_BOOLEAN);
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Plaquette de contrôle — {{ $agrement }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        html { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        body {
            background: #e5e7eb;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: flex-start;
            min-height: 100vh;
            padding: 10mm 6mm 14mm;
            font-family: Arial, Helvetica, sans-serif;
        }

        body.embed {
            min-height: auto;
            padding: 6mm 4mm 8mm;
            background: #eceff1;
        }

        .no-print { text-align: center; margin-bottom: 8mm; }
        .btn-print {
            background: #f97316;
            color: #fff;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            font-size: 14px;
            cursor: pointer;
        }
        .btn-print:hover { background: #ea580c; }

        .sheet {
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        /*
         * Portrait, fond blanc, texte noir — aligné sur plaquette physique.
         * Contenu regroupé en haut (~1/3), bas volontairement vide.
         */
        .plaquette {
            width: 6.1cm;
            height: 8.1cm;
            min-width: 6.1cm;
            min-height: 8.1cm;
            max-width: 6.1cm;
            max-height: 8.1cm;
            background: #ffffff;
            color: #000000;
            border-radius: 2.4mm;
            padding: 2mm 2.5mm;
            display: flex;
            flex-direction: column;
            align-items: stretch;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.12);
            page-break-inside: avoid;
            break-inside: avoid;
            overflow: hidden;
        }

        .plaquette,
        .plaquette * {
            font-weight: 800 !important;
            line-height: 1.2 !important;
        }

        .plaquette-top {
            flex: 0 0 auto;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            gap: 1.5mm;
            word-break: break-word;
        }

        .plaquette-spacer {
            flex: 1 1 auto;
            min-height: 0;
        }

        .t-title {
            font-size: 12pt;
            font-weight: 800;
            letter-spacing: 0.02em;
        }

        .t-brand {
            font-size: 12pt;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        .t-agrement {
            font-size: 12pt;
            font-weight: 800;
        }

        .t-date-row {
            display: flex;
            flex-direction: row;
            justify-content: space-between;
            align-items: baseline;
            flex-wrap: nowrap;
            gap: 2mm;
            width: 100%;
            margin-top: 1mm;
            padding: 0;
            font-size: 10pt;
            font-weight: 800;
            text-align: left;
            white-space: nowrap;
        }

        .t-date-row span {
            white-space: nowrap;
            font-size: inherit;
        }

        @media print {
            @page {
                size: auto;
                margin: 0;
            }

            body,
            body.embed {
                background: #fff !important;
                padding: 0 !important;
                margin: 0 !important;
                min-height: auto !important;
                align-items: center !important;
                justify-content: flex-start !important;
            }

            .no-print { display: none !important; }
            .sheet {
                padding: 0;
                margin: 2mm 0 0;
                align-items: center !important;
            }
            .plaquette {
                box-shadow: none;
                border: 0.3mm dotted #000;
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
            <div class="plaquette-top">
                <div class="t-title">Plaquette de contrôle</div>
                <div class="t-brand">{{ $centreNom }}</div>
                <div class="t-agrement">{{ $agrement }}</div>
                <div class="t-date-row">
                    <span>Date expiration :</span>
                    <span>{{ $dateExp }}</span>
                </div>
            </div>
            <div class="plaquette-spacer" aria-hidden="true"></div>
        </div>
    </div>
</body>
</html>
