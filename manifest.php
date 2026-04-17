<?php
// Dynamic PWA manifest — works whether app lives at domain root or in a sub-directory.
$base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
if ($base === '.') $base = '';

header('Content-Type: application/manifest+json');
header('Cache-Control: no-cache');

$manifest = [
    'name'                => 'Kabootar',
    'short_name'          => 'Kabootar',
    'description'         => 'Fast. Simple. Secure messaging.',
    'id'                  => $base . '/',
    'start_url'           => $base . '/',
    'scope'               => $base . '/',
    'display'             => 'standalone',
    'display_override'    => ['standalone', 'minimal-ui'],
    'background_color'    => '#2b3a4a',
    'theme_color'         => '#2AABEE',
    'orientation'         => 'portrait-primary',
    'prefer_related_applications' => false,
    'categories'          => ['social', 'communication'],
    'icons'               => [
        [
            'src'     => $base . '/icon-192.png',
            'sizes'   => '192x192',
            'type'    => 'image/png',
            'purpose' => 'any',
        ],
        [
            'src'     => $base . '/icon-192.png',
            'sizes'   => '192x192',
            'type'    => 'image/png',
            'purpose' => 'maskable',
        ],
        [
            'src'     => $base . '/icon-512.png',
            'sizes'   => '512x512',
            'type'    => 'image/png',
            'purpose' => 'any',
        ],
        [
            'src'     => $base . '/icon-512.png',
            'sizes'   => '512x512',
            'type'    => 'image/png',
            'purpose' => 'maskable',
        ],
    ],
    'screenshots' => [
        [
            'src'          => $base . '/icon-512.png',
            'sizes'        => '512x512',
            'type'         => 'image/png',
            'form_factor'  => 'narrow',
            'label'        => 'Kabootar messenger',
        ],
    ],
];

echo json_encode($manifest, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
