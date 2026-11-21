<?php

$frontendExtras = array_filter(array_map('trim', explode(',', (string) env('FRONTEND_URLS', ''))));

return [
    'paths' => ['api/*', 'sanctum/csrf-cookie'],
    'allowed_methods' => ['*'],
    'allowed_origins' => array_values(array_filter(array_unique(array_merge(
        [
            env('FRONTEND_URL', 'http://localhost:5173'),
            'http://localhost:5173',
            'http://127.0.0.1:5173',
            // `npm run preview` (Vite)
            'http://localhost:4173',
            'http://127.0.0.1:4173',
            // Application Tauri (webview selon OS / version)
            'https://tauri.localhost',
            'http://tauri.localhost',
            'tauri://localhost',
        ],
        $frontendExtras,
    )))),
    /**
     * Localhost / 127.0.0.1 (tous ports), Tauri, et réseau privé (RFC 1918) : accès UI depuis un
     * autre appareil sur le LAN (ex. http://192.168.1.10:5173 après `vite --host`). Pour un
     * hostname .local ou domaine fixe, ajoutez-le dans FRONTEND_URLS (.env).
     */
    'allowed_origins_patterns' => [
        '#^https?://localhost(:\d+)?$#i',
        '#^https?://127\.0\.0\.1(:\d+)?$#i',
        '#^https?://\[::1\](:\d+)?$#i',
        '#^https?://tauri\.localhost(:\d+)?$#i',
        '#^tauri://localhost$#i',
        '#^https?://192\.168\.\d{1,3}\.\d{1,3}(:\d+)?$#i',
        '#^https?://10\.\d{1,3}\.\d{1,3}\.\d{1,3}(:\d+)?$#i',
        '#^https?://172\.(1[6-9]|2\d|3[0-1])\.\d{1,3}\.\d{1,3}(:\d+)?$#i',
    ],
    'allowed_headers' => ['*'],
    'exposed_headers' => [],
    // Évite un preflight OPTIONS à chaque appel cross-origin (Authorization / X-Device-*).
    'max_age' => 600,
    'supports_credentials' => false,
];
