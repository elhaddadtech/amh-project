<?php

return [

    /*
    |--------------------------------------------------------------------------
    | PDF generation (DomPDF) — évite timeouts / mémoire insuffisante en HTTP.
    |--------------------------------------------------------------------------
    */
    'pdf' => [
        'memory_limit' => env('REPORT_PDF_MEMORY_LIMIT', '512M'),
        'time_limit' => (int) env('REPORT_PDF_TIME_LIMIT', 120),
    ],

];
