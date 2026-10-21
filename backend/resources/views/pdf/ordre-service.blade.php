<!DOCTYPE html>
<html lang="fr">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <meta charset="UTF-8">
    @php
        $amiriPath = str_replace('\\', '/', storage_path('fonts/Amiri-Regular.ttf'));
        $amiriOk = is_readable($amiriPath);
        $arabicPdfFontPath = $amiriOk ? $amiriPath : str_replace('\\', '/', public_path('fonts/arialmt-bold.ttf'));
        $arabicPdfFontOk = is_readable($arabicPdfFontPath);

        /* =========================================================================
         * CONFIGURATION DU PDF — modifier uniquement les valeurs ci-dessous
         * Regroupée par zone du document pour modification rapide :
         *   page / font / header / section / body / validation / visa / legal
         * ========================================================================= */
        $cfg = [
            // --- PAGE (format + marges : haut droite bas gauche) ---
            'page' => [
                'size' => 'A4 portrait', // 210 × 297 mm — ne pas dépasser
                'margin' => '4mm 4.5mm 3mm 4.5mm', // marges imprimables (zone morte des imprimantes)
            ],

            // --- POLICE GÉNÉRALE ---
            'font' => [
                'family' => 'Calibri, "Calibri (Corps)", DejaVu Sans, Arial, sans-serif',
                'size' => '13pt', // corps général
                'line' => '1.14',
            ],

            // --- ENTÊTE (bandeau logo / SMQ / titre / référence-version / N° OS) ---
            'header' => [
                'title' => '16pt', // titre "Ordre de service"
                'smq' => '10pt', // cellule "SYSTEME DE MANAGEMENT DE LA QUALITE"
                'meta' => '9.5pt', // référence, version, pagination
                'os_id' => '11.5pt', // bandeau "ORDRE DE SERVICE N° / Date"
                'bg' => '#ffffff', // fond blanc (impression noir & blanc)
                'text' => '#000000', // titre principal (noir)
            ],

            // --- TITRES DE SECTION (règle unique : INFORMATION CLIENT, DEMANDE CLIENT,
            //     Étude de faisabilité, Conditions contractuelles, Conflit d'intérêt, ...) ---
            'section' => [
                'size' => '14pt', // taille de TOUS les titres
                'bg' => '#e9e9e9', // fond gris clair (sans couleur)
                'text' => '#000000', // texte des titres (noir)
                'align' => 'center', // alignement des titres (center / left)
            ],

            // --- CORPS DES TABLEAUX (libellés + valeurs : Nom du client, Marque / Modèle, ...) ---
            'body' => [
                'size' => '9.75pt', // libellés et valeurs (max mesuré sur 1 page A4)
                'line' => '1.12', // interligne des cellules
                'check_size' => '10.5pt', // cases à cocher ☒ / ☐
                'label_bg' => '#f2f2f2', // fond des libellés (gris très clair)
                'label_text' => '#000000', // texte des libellés
                'value_bg' => '#ffffff', // fond des valeurs
                'value_text' => '#000000', // texte des valeurs
                'border' => '#808080', // bordures des tableaux (gris moyen)
                'cell_v' => '1.0px', // espacement vertical des cellules
                'cell_h' => '4.0px', // espacement horizontal des cellules
                'gap' => '0.5px', // espace entre les blocs/tableaux
            ],

            // --- VALIDATION (bloc arabe + français) ---
            'validation' => [
                'ar_size' => '9.5pt',
                'ar_line' => '1.14',
                'fr_size' => '9.25pt',
                'fr_line' => '1.10',
            ],

            // --- VISAS & SIGNATURES ---
            'visa' => [
                'size' => '9.25pt', // titres "Visa du Responsable ADV" / "Visa du client"
                'text' => '#000000',
                'box_height' => '72px', // hauteur du cadre de signature (papier) ≈ 19 mm
                'img_height' => '64px', // hauteur max de l'image de signature (zoom papier) ≈ 17 mm
                'max_width' => '250px', // largeur max de l'image de signature (largeur de la cellule)
            ],

            // --- MENTIONS LÉGALES (bas de page) ---
            'legal' => [
                'size' => '6pt',
                'line' => '1.0',
            ],
        ];

        // Nettoyage automatique : convertit #rrggbbaa (ex: #6176bcff) en #rrggbb valide pour DomPDF
        array_walk_recursive($cfg, function (&$v) {
            if (is_string($v) && str_starts_with($v, '#') && strlen($v) === 9) {
                $v = substr($v, 0, 7);
            }
        });
    @endphp
    <style>
        /* Une page A4 — typographie professionnelle paramétrable via variables $cfg */
        @page {
            size: {{ $cfg['page']['size'] }};
            margin: {{ $cfg['page']['margin'] }};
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

        @if ($arabicPdfFontOk)
            @font-face {
                font-family: 'ArabicPdf';
                font-style: normal;
                font-weight: normal;
                src: url('{{ $arabicPdfFontPath }}') format('truetype');
            }
        @endif
        * {
            box-sizing: border-box;
        }

        html,
        body {
            margin: 0;
            padding: 0;
            width: 100%;
        }

        body {
            font-family: {{ $cfg['font']['family'] }} !important;
            font-size: {{ $cfg['font']['size'] }};
            color: {{ $cfg['body']['value_text'] }};
        }

        .os-pdf-page {
            page-break-after: avoid;
            padding: 0;
            font-family: {{ $cfg['font']['family'] }} !important;
            font-size: {{ $cfg['font']['size'] }};
            line-height: {{ $cfg['font']['line'] }};
            color: {{ $cfg['body']['value_text'] }};
        }

        .os-pdf-block {
            margin-top: {{ $cfg['body']['gap'] }};
        }

        table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            page-break-inside: avoid;
            margin-top: {{ $cfg['body']['gap'] }};
        }

        th,
        td {
            border: 1px solid {{ $cfg['body']['border'] }};
            vertical-align: middle;
            padding: {{ $cfg['body']['cell_v'] }} {{ $cfg['body']['cell_h'] }};
            font-size: {{ $cfg['body']['size'] }};
            line-height: {{ $cfg['body']['line'] }};
            text-align: left;
        }

        /*
         * Titre de section — règle UNIQUE pour tous les titres du document :
         *   INFORMATION CLIENT · INFORMATION VEHICULE · DEMANDE CLIENT ·
         *   Étude de faisabilité / OBSERVATIONS · Conditions contractuelles ·
         *   Présence de conflit d'intérêt ADV · INFORMATION CHRONOTACHYGRAPHE ·
         *   Validation de la demande
         * Une seule modification ici s'applique donc à tous les titres.
         */
        .th-section {
            background: {{ $cfg['section']['bg'] }};
            color: {{ $cfg['section']['text'] }};
            font-weight: bold;
            font-size: {{ $cfg['section']['size'] }};
            text-align: {{ $cfg['section']['align'] }};
            vertical-align: middle;
            line-height: 1.05;
            text-transform: uppercase;
            padding: 0 2px;
            letter-spacing: 0.02em;
            border: 1px solid {{ $cfg['body']['border'] }};
        }

        .th-label {
            background: {{ $cfg['body']['label_bg'] }};
            color: {{ $cfg['body']['label_text'] }};
            font-weight: bold;
            font-size: {{ $cfg['body']['size'] }};
            width: 38%;
            padding: {{ $cfg['body']['cell_v'] }} {{ $cfg['body']['cell_h'] }};
            border: 1px solid #b0b0b0;
            text-align: left;
        }

        .td-val {
            background: {{ $cfg['body']['value_bg'] }};
            color: {{ $cfg['body']['value_text'] }};
            font-size: {{ $cfg['body']['size'] }};
            padding: {{ $cfg['body']['cell_v'] }} {{ $cfg['body']['cell_h'] }};
            border: 1px solid #b0b0b0;
        }

        .mono {
            font-family: DejaVu Sans Mono, 'Courier New', monospace;
            font-size: {{ $cfg['font']['size'] }};
        }

        .header-logo-img {
            width: 34mm;
            max-width: 95%;
            height: auto;
            max-height: 12.5mm;
            display: block;
            margin: 0 auto;
        }

        .os-id {
            margin: 0.5px 0;
            padding: 0.5px 6px;
            background: {{ $cfg['header']['bg'] }};
            border: 1px solid #b0b0b0;
            border-left: 3.5px solid #000000;
            font-size: {{ $cfg['header']['os_id'] }};
            line-height: {{ $cfg['font']['line'] }};
        }

        .os-id strong {
            color: {{ $cfg['section']['text'] }};
        }

        .footer-legal {
            margin-top: 1.5px;
            padding: 0;
            font-size: {{ $cfg['legal']['size'] }};
            font-style: italic;
            text-align: center;
            color: #555555;
            line-height: {{ $cfg['legal']['line'] }};
        }

        .os-pdf-tail {
            margin-top: 0;
        }

        .visa-cell {
            width: 50%;
            padding: 3px 6px;
            vertical-align: top;
            background: #ffffff;
            border: 1px solid {{ $cfg['body']['border'] }};
        }

        .visa-title {
            font-weight: bold;
            font-size: {{ $cfg['visa']['size'] }};
            margin-bottom: 1px;
            line-height: 1.15;
            color: {{ $cfg['visa']['text'] }};
            text-transform: none !important;
        }

        .visa-date-row {
            font-size: {{ $cfg['visa']['size'] }};
            margin: 0 0 1.5px;
            line-height: 1.20;
            color: #000000;
            text-transform: none !important;
        }

        .os-date-fill {
            display: inline-block;
            border-bottom: 1px dotted #444444;
            min-width: 100px;
            padding: 0 4px;
            font-weight: 600;
        }

        .sig-box {
            border: 1px dashed #555555;
            height: {{ $cfg['visa']['box_height'] }};
            min-height: {{ $cfg['visa']['box_height'] }};
            text-align: center;
            background: #ffffff;
            padding: 2px 4px;
        }

        .sig-box .sig-img {
            height: {{ $cfg['visa']['img_height'] }};
            max-height: {{ $cfg['visa']['img_height'] }};
            width: auto;
            max-width: 92%;
            display: inline-block;
            margin: 0 auto;
            vertical-align: middle;
        }

        .sig-placeholder {
            color: #808080;
            font-size: 9pt;
            font-style: italic;
            line-height: {{ $cfg['visa']['box_height'] }};
            display: block;
            text-transform: none !important;
        }

        .sig-img.sig-pen-blue {
            filter: brightness(0) saturate(100%) invert(22%) sepia(92%) saturate(3800%) hue-rotate(207deg) brightness(1.06);
        }

        .os-chk {
            font-family: "DejaVu Sans", "DejaVu Sans Mono", monospace !important;
            font-size: {{ $cfg['body']['check_size'] }};
            line-height: 1;
            display: inline-block;
            vertical-align: middle;
        }

        .os-chk-item {
            display: inline-block;
            margin-right: 10px;
            white-space: nowrap;
            vertical-align: middle;
        }

        .os-pdf-logo-cell {
            text-align: center;
            vertical-align: middle !important;
            padding: 1mm 2mm !important;
            background: #ffffff;
            border: 1px solid {{ $cfg['body']['border'] }};
        }

        .os-pdf-smq-cell {
            font-size: {{ $cfg['header']['smq'] }};
            font-weight: bold;
            text-transform: uppercase;
            text-align: center;
            vertical-align: middle !important;
            letter-spacing: 0.02em;
            line-height: 1.12;
            padding: 2px 4px !important;
            background: {{ $cfg['header']['bg'] }};
            color: {{ $cfg['section']['text'] }};
            border: 1px solid {{ $cfg['body']['border'] }};
        }

        .os-pdf-title-cell {
            font-size: {{ $cfg['header']['title'] }};
            font-weight: bold;
            text-transform: uppercase;
            text-align: center;
            vertical-align: middle !important;
            line-height: 1.12;
            padding: 2px 4px !important;
            background: #ffffff;
            color: {{ $cfg['header']['text'] }};
            border: 1px solid {{ $cfg['body']['border'] }};
        }

        .os-pdf-meta-cell {
            font-size: {{ $cfg['header']['meta'] }};
            font-weight: normal;
            text-align: center;
            vertical-align: middle !important;
            line-height: 1.15;
            padding: 2px 4px !important;
            background: {{ $cfg['header']['bg'] }};
            color: #333333;
            border: 1px solid {{ $cfg['body']['border'] }};
        }

        .os-pdf-meta-cell strong {
            font-weight: bold;
            color: {{ $cfg['body']['value_text'] }};
        }

        .td-val,
        .os-id,
        .os-pdf-line,
        .os-obs-area-pdf,
        .os-td-val,
        .os-fill,
        .os-fill-inline,
        .os-dotted-block,
        .os-val-name-line,
        .os-obs-area {
            text-transform: uppercase;
        }

        .os-val-fr-pdf,
        .os-val-fr-pdf *,
        .os-val-block.os-val-ar,
        .os-val-block.os-val-ar *,
        .os-conditions-pdf,
        .os-conditions-pdf *,
        .os-footnote-pdf,
        .footer-legal,
        .visa-title,
        .visa-date-row,
        .os-date-fill,
        .sig-placeholder,
        .os-chk,
        .os-chk-item {
            text-transform: none !important;
        }

        .os-validation-td {
            padding: 2.5px 5px !important;
            background: #ffffff;
        }

        .os-val-block.os-val-ar {
            text-align: right;
            margin-bottom: 2px;
            font-size: {{ $cfg['validation']['ar_size'] }};
            line-height: {{ $cfg['validation']['ar_line'] }};
        }

        .os-val-block.os-val-ar .os-val-p,
        .os-val-block.os-val-ar .os-val-checks-ar,
        .os-val-block.os-val-ar .os-val-note-ar {
            font-family: @if ($arabicPdfFontOk)
                'ArabicPdf',
            @endif
            DejaVu Sans,
            sans-serif;
            font-size: {{ $cfg['validation']['ar_size'] }};
            direction: ltr;
            unicode-bidi: embed;
            text-align: right;
            line-height: {{ $cfg['validation']['ar_line'] }};
            margin: 0 0 1.5px;
        }

        .os-val-divider-pdf {
            border-top: 1px solid #b0b0b0;
            margin: 2px 0 2px;
        }

        .os-obs-title-pdf {
            font-weight: bold;
            font-size: 9pt;
            margin-bottom: 1px;
            text-align: center;
            color: #000000;
        }

        .os-obs-area-pdf {
            min-height: 8px;
            max-height: 36px;
            overflow: hidden;
            font-size: 9pt;
            white-space: pre-wrap;
            border: 1px dashed #808080;
            padding: 2px 4px;
            background: #f2f2f2;
            line-height: 1.18;
        }

        .os-footnote-pdf {
            font-size: 7.6pt;
            font-style: italic;
            margin-top: 1px;
            color: #555555;
        }

        .os-pdf-line {
            margin-top: 0;
        }

        .os-pdf-ul {
            margin: 0;
            padding-left: 1.1em;
        }

        .os-pdf-ul li {
            margin-bottom: 0.5px;
            line-height: 1.20;
        }

        .os-val-fr-pdf {
            line-height: {{ $cfg['validation']['fr_line'] }};
            font-size: {{ $cfg['validation']['fr_size'] }};
        }

        .header-brand {
            font-size: 13.5pt;
            font-weight: 800;
            color: #000000;
        }

        .header-sub {
            font-size: 8.75pt;
            color: #000000;
        }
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
            /*
             * Taille d'affichage des signatures : DomPDF ne garde pas les proportions
 * quand `max-width` se déclenche (largeur bridée, hauteur figée) => la
 * signature serait écrasée. On calcule donc la taille en PHP (zoomée
 * jusqu'à la hauteur du cadre, bornée par la largeur de la cellule).
             */
            $sigFit = function ($src) use ($cfg) {
                if (!is_string($src) || $src === '') {
                    return null;
                }
                if (!preg_match('/^data:image\/[a-z0-9.+-]+;base64,(.+)$/is', $src, $m)) {
                    return null; // URL distante : on garde le comportement CSS
                }
                $bin = base64_decode($m[1], true);
                if ($bin === false) {
                    return null;
                }
                $info = @getimagesizefromstring($bin);
                if (!is_array($info) || (int) ($info[0] ?? 0) < 1 || (int) ($info[1] ?? 0) < 1) {
                    return null;
                }
                $ratio = (int) $info[0] / (int) $info[1];
                $maxH = (float) $cfg['visa']['img_height'];
                $maxW = (float) $cfg['visa']['max_width'];
                $h = $maxH;
                $w = $h * $ratio;
                if ($w > $maxW) {
                    $w = $maxW;
                    $h = $w / $ratio;
                }
                return ['w' => (int) round($w), 'h' => (int) round($h)];
            };
            $sigAdvSize = $sigFit($sig['responsable_adv'] ?? null);
            $sigClientSize = $sigFit($sig['client'] ?? null);
            $doc = is_array($o['document'] ?? null) ? $o['document'] : [];
            $docRef = trim((string) ($doc['reference'] ?? 'EN-VER -02')) ?: 'EN-VER -02';
            $docVersion = trim((string) ($doc['version'] ?? '06')) ?: '06';
            $chrono = $o['chronotachygraphe'] ?? null;
            $chrono = is_array($chrono) ? $chrono : [];
            // Repli : si le contrôleur (version antérieure du serveur) ne fournit
            // pas les informations de l'instrument, on prend celles lues dans la
            // demande. Aucune valeur ne doit rester vide.
            $amhFb = json_decode((string) view('pdf.partials.metrologie')->render(), true);
            $amhFb = is_array($amhFb) ? $amhFb : [];
            foreach ([
                'numero_serie' => 'numero_serie',
                'v_max' => 'v_max',
                'marque' => 'marque',
                'type' => 'type_modele',
                'annee_fabrication' => 'annee_fabrication',
                'numero_homologation' => 'numero_homologation',
            ] as $amhKey => $amhFbKey) {
                $amhCurrent = trim((string) ($chrono[$amhKey] ?? ''));
                if ($amhCurrent === '' || $amhCurrent === '—') {
                    $amhFbValue = trim((string) ($amhFb[$amhFbKey] ?? ''));
                    $chrono[$amhKey] = ($amhFbValue !== '' && $amhFbValue !== '—')
                        ? $amhFbValue
                        : '—';
                }
            }
            $upper = function ($value) {
                if ($value === null || $value === '') {
                    return $value;
                }
                $text = (string) $value;
                return function_exists('mb_strtoupper') ? mb_strtoupper($text, 'UTF-8') : strtoupper($text);
            };
            // Valeurs numériques : séparateur décimal français (virgule).
            //   125      → 125        (valeur entière : pas de décimale)
            //   125.5    → 125,50
            //   150000   → 150000
            $fmtNum = function ($value) {
                if ($value === null || $value === '') {
                    return $value;
                }
                $text = trim((string) $value);
                $normalized = str_replace(["\u{00A0}", ' ', ','], ['', '', '.'], $text);
                if (! is_numeric($normalized)) {
                    return $value;
                }
                $num = (float) $normalized;

                return fmod($num, 1.0) === 0.0
                    ? number_format($num, 0, ',', '')
                    : number_format($num, 2, ',', '');
            };
            $pc = $o['prestation_code'] ?? '';
            $pcs = $o['prestation_codes'] ?? null;
            if (!is_array($pcs) || $pcs === []) {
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
                try {
                    $dateFr = \Carbon\Carbon::parse($o['date'])->format('d/m/Y');
                } catch (\Throwable $e) {
                    $dateFr = $o['date'];
                }
            }
            $mark = fn($on) => '<span class="os-chk">' . ($on ? '&#9746;' : '&#9744;') . '</span>';
            $yn = function ($value, $yesFirst = true) use ($mark) {
                if ($value === true) {
                    return $yesFirst
                        ? '<span class="os-chk-item">' .
                                $mark(true) .
                                '&nbsp;OUI</span><span class="os-chk-item">' .
                                $mark(false) .
                                '&nbsp;NON</span>'
                        : '<span class="os-chk-item">' .
                                $mark(false) .
                                '&nbsp;OUI</span><span class="os-chk-item">' .
                                $mark(true) .
                                '&nbsp;NON</span>';
                }
                if ($value === false) {
                    return $yesFirst
                        ? '<span class="os-chk-item">' .
                                $mark(false) .
                                '&nbsp;OUI</span><span class="os-chk-item">' .
                                $mark(true) .
                                '&nbsp;NON</span>'
                        : '<span class="os-chk-item">' .
                                $mark(true) .
                                '&nbsp;OUI</span><span class="os-chk-item">' .
                                $mark(false) .
                                '&nbsp;NON</span>';
                }
                return '<span class="os-chk-item">' .
                    $mark(false) .
                    '&nbsp;OUI</span><span class="os-chk-item">' .
                    $mark(false) .
                    '&nbsp;NON</span>';
            };
            $queue = function ($fa) use ($mark) {
                if ($fa === true) {
                    return '<span class="os-chk-item">' .
                        $mark(false) .
                        '&nbsp;NON</span><span class="os-chk-item">' .
                        $mark(true) .
                        '&nbsp;OUI</span>';
                }
                if ($fa === false) {
                    return '<span class="os-chk-item">' .
                        $mark(true) .
                        '&nbsp;NON</span><span class="os-chk-item">' .
                        $mark(false) .
                        '&nbsp;OUI</span>';
                }
                return '<span class="os-chk-item">' .
                    $mark(false) .
                    '&nbsp;NON</span><span class="os-chk-item">' .
                    $mark(false) .
                    '&nbsp;OUI</span>';
            };
            $fa = $ef['file_attente'] ?? null;
            $nAtt = $fa === true && ($ef['file_attente_nombre'] ?? 0) >= 1 ? (int) $ef['file_attente_nombre'] : 0;
            $phraseAttente = '';
            if ($nAtt === 1) {
                $phraseAttente = '— 1 client en attente';
            } elseif ($nAtt > 1) {
                $phraseAttente = '— ' . $nAtt . ' clients en attente';
            }
            $obs = '';
            if ($phraseAttente !== '') {
                $obs .= $phraseAttente . "\n";
            }
            $det = trim((string) ($ef['file_attente_detail'] ?? ''));
            if ($det !== '') {
                $obs .= $det . "\n";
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
            if (!empty($sig['responsable_adv_date'])) {
                try {
                    $sigAdvDateFr = \Carbon\Carbon::parse($sig['responsable_adv_date'])->format('d/m/Y');
                } catch (\Throwable $e) {
                    $sigAdvDateFr = (string) $sig['responsable_adv_date'];
                }
            }
            $sigClientDateFr = '';
            if (!empty($sig['client_date'])) {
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
                    @if ($osLogoOk)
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
                <td class="os-pdf-meta-cell">Version : {{ $docVersion }}<br>Page <strong>1</strong> sur
                    <strong>1</strong>
                </td>
            </tr>
        </table>

        <div class="os-id os-id-line"><strong>ORDRE DE SERVICE N° :</strong> {{ $o['ordre_service'] ?? '—' }}
            &nbsp;&nbsp; <strong>Date :</strong> {{ $dateFr }}</div>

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
                    ['k' => 'Kilométrage', 'v' => $fmtNum($v['kilometrage'] ?? 'RAS')],
                ];
                $clientRows = array_map(fn($row) => ['k' => $row['k'], 'v' => $upper($row['v'] ?? '—')], $clientRows);
                $vehRows = array_map(fn($row) => ['k' => $row['k'], 'v' => $upper($row['v'] ?? '—')], $vehRows);
                $maxRows = max(count($clientRows), count($vehRows));
            @endphp
            <tr>
                <th colspan="2" class="th-section">INFORMATION CLIENT</th>
                <th colspan="2" class="th-section">INFORMATION VEHICULE</th>
            </tr>
            @for ($i = 0; $i < $maxRows; $i++)
                <tr>
                    <th class="th-label" style="width:23%;">{{ $clientRows[$i]['k'] ?? '—' }}</th>
                    <td class="td-val" style="width:27%;">{{ $clientRows[$i]['v'] ?? '—' }}</td>
                    <th class="th-label" style="width:23%;">{{ $vehRows[$i]['k'] ?? '—' }}</th>
                    <td class="td-val" style="width:27%;">{{ $vehRows[$i]['v'] ?? '—' }}</td>
                </tr>
            @endfor
        </table>

        <table class="os-pdf-block">
            <tr>
                <th colspan="2" class="th-section">DEMANDE CLIENT</th>
            </tr>
            <tr>
                <td colspan="2" class="td-val" style="padding: 2.5px 6px;">
                    <strong>Prestation demandée :</strong> &nbsp;
                    <span class="os-chk-item">{!! $mark($hasInstallation) !!}&nbsp;INSTALLATION</span>
                    <span class="os-chk-item">{!! $mark($hasVai) !!}&nbsp;VAI</span>
                    <span class="os-chk-item">{!! $mark($hasVp) !!}&nbsp;VP</span>
                </td>
            </tr>
            <tr>
                <td colspan="2" class="td-val" style="padding: 2.5px 6px;">
                    <strong>Exigences spécifiques du client :</strong> {{ $upper($o['exigences_client'] ?? 'RAS') }}
                </td>
            </tr>
            <tr>
                <th colspan="2" class="th-section">Étude de faisabilité / OBSERVATIONS</th>
            </tr>
            <tr>
                <td class="td-val" style="width:58%; padding: 2.5px 6px;">
                    <div class="os-pdf-line"><strong>Ressources disponibles :</strong> &nbsp;{!! $yn($ef['ressources_disponibles'] ?? null, true) !!}
                    </div>
                    <div class="os-pdf-line"><strong>File d’attente :</strong> &nbsp;{!! $queue($fa) !!}</div>
                    @if ($phraseAttente !== '')
                        <div class="os-pdf-line" style="color:#444444; padding-left:10px;">{{ $phraseAttenteDisplay }}
                        </div>
                    @endif
                    <div class="os-pdf-line"><strong>Mode de paiement :</strong>
                        {{ $upper($ef['mode_paiement'] ?? '—') }}</div>
                    <div class="os-pdf-line"><strong>Modalités de paiement :</strong>
                        {{ $upper($ef['modalites_paiement'] ?? '—') }}</div>
                </td>
                <td class="td-val" style="width:42%; border-left:1px solid #333333; padding: 2.5px 6px;">
                    <div class="os-obs-title-pdf">OBSERVATIONS</div>
                    <div class="os-obs-area-pdf">{{ $obsDisplay }}</div>
                </td>
            </tr>
            <tr>
                <th colspan="2" class="th-section">Conditions contractuelles</th>
            </tr>
            <tr>
                <td colspan="2" class="td-val os-conditions-pdf" style="padding: 2.5px 6px;">
                    <ul class="os-pdf-ul os-conditions-ul">
                        <li><strong>Référentiel réglementaire appliqué :</strong> Arrêté 2399-20</li>
                        <li><strong>Procédure appliquée :</strong>
                            @php
                                $procOs = (string) ($cc['procedure_appliquee'] ?? '');
                                $markInstProc = $procOs === 'Inst' || $procOs === 'Inst+VAI';
                                $markVaiProc = $procOs === 'VAI' || $procOs === 'Inst+VAI';
                                $markVpProc = $procOs === 'VP';
                            @endphp
                            &nbsp;
                            <span class="os-chk-item">{!! $mark($markInstProc) !!}&nbsp;INST</span>
                            <span class="os-chk-item">{!! $mark($markVaiProc) !!}&nbsp;VAI</span>
                            <span class="os-chk-item">{!! $mark($markVpProc) !!}&nbsp;VP</span>
                        </li>
                        <li><strong>Transmission du rapport d’inspection :</strong> &nbsp;{!! $yn($cc['transmission_rapport'] ?? null, true) !!}</li>
                        <li><strong>Impartialité et confidentialité :</strong> le traitement de cette demande est
                            réalisé dans le respect des règles d’impartialité et de confidentialité prévues par les
                            conditions générales de vente et la politique qualité AMH.</li>
                    </ul>
                </td>
            </tr>
            <tr>
                <th colspan="2" class="th-section">Présence de conflit d’intérêt ADV</th>
            </tr>
            <tr>
                <td colspan="2" class="td-val" style="padding: 2.5px 6px;">
                    <span class="os-chk-item"><strong>OUI* :</strong> &nbsp;{!! $mark(($o['conflit_interet'] ?? null) === true) !!}</span>
                    &nbsp;&nbsp;&nbsp;&nbsp;
                    <span class="os-chk-item"><strong>NON :</strong> &nbsp;{!! $mark(($o['conflit_interet'] ?? null) === false) !!}</span>
                    <span class="os-footnote-pdf" style="margin-left: 14px;">* remplir le formulaire de déclaration de
                        conflit d’intérêt</span>
                </td>
            </tr>
        </table>

        @if ($chrono)
            <table class="os-pdf-block">
                <tr>
                    <th colspan="4" class="th-section">INFORMATION CHRONOTACHYGRAPHE</th>
                </tr>
                <tr>
                    <th class="th-label">Marque</th>
                    <td class="td-val">{{ $upper($chrono['marque'] ?? '—') }}</td>
                    <th class="th-label">Année fab.</th>
                    <td class="td-val">{{ $upper($chrono['annee_fabrication'] ?? '—') }}</td>
                </tr>
                <tr>
                    <th class="th-label">Type</th>
                    <td class="td-val">{{ $upper($chrono['type'] ?? '—') }}</td>
                    <th class="th-label">V max</th>
                    <td class="td-val">
                        {{ isset($chrono['v_max']) && $chrono['v_max'] !== null && $chrono['v_max'] !== '' ? $upper($fmtNum($chrono['v_max']) . ' km/h') : '—' }}
                    </td>
                </tr>
                <tr>
                    <th class="th-label">N° série</th>
                    <td class="td-val">{{ $upper($chrono['numero_serie'] ?? '—') }}</td>
                    <th class="th-label">N° homolog.</th>
                    <td class="td-val">{{ $upper($chrono['numero_homologation'] ?? '—') }}</td>
                </tr>
            </table>
        @endif

        <div class="os-pdf-tail">
            <table class="os-pdf-block os-pdf-validation">
                <tr>
                    <th colspan="2" class="th-section">Validation de la demande</th>
                </tr>
                <tr>
                    <td colspan="2" class="td-val os-validation-td">
                        <div class="os-val-block os-val-ar" lang="ar">
                            <p class="os-val-p" style="margin:0 0 2px;">{{ $arPdf['validation_intro_line'] }}</p>
                            <div class="os-val-checks-ar" style="margin:2px 0;">
                                <span class="os-chk-item">{!! $mark(($val['accord'] ?? null) === true) !!} {{ $arPdf['label_accord'] }}</span>
                                &nbsp;&nbsp;&nbsp;&nbsp;
                                <span class="os-chk-item">{!! $mark(($val['accord'] ?? null) === false) !!} {{ $arPdf['label_refus'] }}</span>
                            </div>
                            <p class="os-val-p os-val-note-ar" style="margin:2px 0 0;">
                                {{ $arPdf['label_note'] }} : <span class="os-date-fill"
                                    style="min-width:140px;">{{ $val['commentaire'] ?? '…………' }}</span>
                            </p>
                        </div>
                        <div class="os-val-divider-pdf"></div>
                        <div class="os-val-fr-pdf" dir="ltr" lang="fr">
                            <p class="os-val-p" style="margin:0 0 2px;">
                                Je soussigné(e) <strong>{{ $upper($c['nom'] ?? '…………') }}</strong>, déclare avoir pris
                                connaissance des résultats du contrôle et
                                @if (($val['accord'] ?? null) === true)
                                    <strong>accepte</strong>
                                @elseif(($val['accord'] ?? null) === false)
                                    <strong>refuse</strong>
                                @else(accepte / refuse)
                                @endif
                                la prestation proposée.
                            </p>
                            <div class="os-val-fr-checks" style="margin:2.5px 0 3px;">
                                <span class="os-chk-item">{!! $mark(($val['accord'] ?? null) === true) !!}&nbsp;Accord pour la réalisation de
                                    la demande</span>
                                &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                                <span class="os-chk-item">{!! $mark(($val['accord'] ?? null) === false) !!}&nbsp;Refus de la réalisation de la
                                    demande</span>
                            </div>
                            <div class="os-val-comment-fr" style="margin:2px 0 0;">
                                <strong>Commentaire :</strong> <span class="os-date-fill"
                                    style="min-width:140px;">{{ !empty($val['commentaire']) ? $upper($val['commentaire']) : '…………………………………………' }}</span>
                            </div>
                        </div>
                    </td>
                </tr>
            </table>

            <table class="os-pdf-block os-pdf-visa">
                <tr>
                    <td class="visa-cell">
                        <div class="visa-title">Visa du Responsable ADV</div>
                        <div class="visa-date-row"><strong>Date :</strong> <span
                                class="os-date-fill">{{ $sigAdvDateFr ?: '………………' }}</span></div>
                        <div class="sig-box">
                            @if (!empty($sig['responsable_adv']))
                                <img src="{{ $sig['responsable_adv'] }}" class="sig-img sig-pen-blue"
                                    @if ($sigAdvSize) style="width: {{ $sigAdvSize['w'] }}px; height: {{ $sigAdvSize['h'] }}px;" @endif
                                    alt="">
                            @else
                                <span class="sig-placeholder">Signature</span>
                            @endif
                        </div>
                    </td>
                    <td class="visa-cell">
                        <div class="visa-title">Visa du client :</div>
                        <div class="visa-date-row"><strong>Date :</strong> <span
                                class="os-date-fill">{{ $sigClientDateFr ?: '………………' }}</span></div>
                        <div class="sig-box">
                            @if (!empty($sig['client']))
                                <img src="{{ $sig['client'] }}" class="sig-img sig-pen-blue"
                                    @if ($sigClientSize) style="width: {{ $sigClientSize['w'] }}px; height: {{ $sigClientSize['h'] }}px;" @endif
                                    alt="">
                            @else
                                <span class="sig-placeholder">Signature</span>
                            @endif
                        </div>
                    </td>
                </tr>
            </table>

            <div class="footer-legal">
                Un formulaire de réclamation et d’appel clients est disponible, comme précisé dans la note
                d’information.<br>
                Toute réclamation ou recours sera traité selon la procédure PR-SMQ-04, accessible sur demande.<br>
                Les inspections sont effectuées conformément à l’arrêté 2399-20 et aux procédures PR-VER-01, PR-VER-02.
            </div>
        </div>
    </div>
</body>

</html>
