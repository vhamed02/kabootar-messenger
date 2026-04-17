<?php
// ============================================================
//  Kabootar — Font Downloader
//
//  Run this ONCE from a machine that has internet access,
//  e.g. your local dev box or any online server.
//  It downloads the Inter font (WOFF2 + WOFF) to assets/fonts/
//  so the app works fully offline / on an intranet.
//
//  Usage:
//    CLI:  php download_fonts.php
//    Web:  http://chat.test/download_fonts.php
//
//  After running, DELETE this file from the server.
// ============================================================

$cli = (php_sapi_name() === 'cli');
if (!$cli) {
    header('Content-Type: text/plain; charset=utf-8');
}

$destDir = __DIR__ . '/assets/fonts/';
if (!is_dir($destDir)) {
    mkdir($destDir, 0755, true);
}

// ── Font files to download ────────────────────────────────────
// Source: Inter font, hosted on Google Fonts CDN (WOFF2) and
// the Inter GitHub release (WOFF fallback via jsDelivr).
// If one mirror fails the script tries the next.
$fonts = [
    [
        'filename' => 'Inter-Light.woff2',
        'weight'   => '300',
        'mirrors'  => [
            'https://fonts.gstatic.com/s/inter/v13/UcCO3FwrK3iLTeHuS_fvQtMwCp50KnMw2boKoduKmMEVuLyfAZ9hiJ-Ek-_EeA.woff2',
            'https://cdn.jsdelivr.net/npm/@fontsource/inter@5/files/inter-latin-300-normal.woff2',
        ],
    ],
    [
        'filename' => 'Inter-Regular.woff2',
        'weight'   => '400',
        'mirrors'  => [
            'https://fonts.gstatic.com/s/inter/v13/UcCO3FwrK3iLTeHuS_fvQtMwCp50KnMw2boKoduKmMEVuLyfAZ9hiJ-Ek-_EeA.woff2',
            'https://cdn.jsdelivr.net/npm/@fontsource/inter@5/files/inter-latin-400-normal.woff2',
        ],
    ],
    [
        'filename' => 'Inter-Medium.woff2',
        'weight'   => '500',
        'mirrors'  => [
            'https://cdn.jsdelivr.net/npm/@fontsource/inter@5/files/inter-latin-500-normal.woff2',
            'https://fonts.gstatic.com/s/inter/v13/UcCO3FwrK3iLTeHuS_fvQtMwCp50KnMw2boKoduKmMEVuLyfAZ9hiJ-Ek-_EeA.woff2',
        ],
    ],
    [
        'filename' => 'Inter-SemiBold.woff2',
        'weight'   => '600',
        'mirrors'  => [
            'https://cdn.jsdelivr.net/npm/@fontsource/inter@5/files/inter-latin-600-normal.woff2',
            'https://fonts.gstatic.com/s/inter/v13/UcCO3FwrK3iLTeHuS_fvQtMwCp50KnMw2boKoduKmMEVuLyfAZ9hiJ-Ek-_EeA.woff2',
        ],
    ],
    [
        'filename' => 'Inter-Light.woff',
        'weight'   => '300',
        'mirrors'  => ['https://cdn.jsdelivr.net/npm/@fontsource/inter@5/files/inter-latin-300-normal.woff'],
    ],
    [
        'filename' => 'Inter-Regular.woff',
        'weight'   => '400',
        'mirrors'  => ['https://cdn.jsdelivr.net/npm/@fontsource/inter@5/files/inter-latin-400-normal.woff'],
    ],
    [
        'filename' => 'Inter-Medium.woff',
        'weight'   => '500',
        'mirrors'  => ['https://cdn.jsdelivr.net/npm/@fontsource/inter@5/files/inter-latin-500-normal.woff'],
    ],
    [
        'filename' => 'Inter-SemiBold.woff',
        'weight'   => '600',
        'mirrors'  => ['https://cdn.jsdelivr.net/npm/@fontsource/inter@5/files/inter-latin-600-normal.woff'],
    ],
];

// ── Download helper ───────────────────────────────────────────
function fetchUrl(string $url): string|false
{
    // Try file_get_contents first
    $ctx = stream_context_create(['http' => [
        'timeout'          => 20,
        'follow_location'  => true,
        'user_agent'       => 'Mozilla/5.0 Kabootar-FontDownloader/1.0',
    ]]);
    $data = @file_get_contents($url, false, $ctx);
    if ($data !== false && strlen($data) > 100) return $data;

    // Fallback: cURL
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_USERAGENT      => 'Mozilla/5.0 Kabootar-FontDownloader/1.0',
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $data = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($data !== false && $code === 200 && strlen($data) > 100) return $data;
    }

    return false;
}

// ── Run ───────────────────────────────────────────────────────
say("Kabootar Font Downloader");
say(str_repeat('-', 50));

$ok = 0;
$fail = 0;

foreach ($fonts as $font) {
    $dest = $destDir . $font['filename'];

    if (file_exists($dest) && filesize($dest) > 1000) {
        say("⏭  Already exists: {$font['filename']} (" . round(filesize($dest)/1024) . " KB)");
        $ok++;
        continue;
    }

    $downloaded = false;
    foreach ($font['mirrors'] as $url) {
        say("⬇  Downloading {$font['filename']} from " . parse_url($url, PHP_URL_HOST) . "…");
        $data = fetchUrl($url);
        if ($data !== false) {
            file_put_contents($dest, $data);
            say("✅ Saved {$font['filename']} (" . round(strlen($data)/1024) . " KB)");
            $downloaded = true;
            $ok++;
            break;
        }
        say("   ↳ Mirror failed, trying next…");
    }

    if (!$downloaded) {
        say("❌ Failed to download {$font['filename']} — all mirrors exhausted.");
        say("   Manually download Inter " . $font['weight'] . " from https://fonts.google.com/specimen/Inter");
        $fail++;
    }
}

say(str_repeat('-', 50));
if ($fail === 0) {
    say("🎉 All {$ok} font files downloaded successfully!");
    say("   The app will now use Inter font locally.");
    say("   ⚠  DELETE this file (download_fonts.php) from your server.");
} else {
    say("⚠  {$ok} succeeded, {$fail} failed.");
    say("   Fallback: the app will use your system's built-in sans-serif font.");
    say("   It still looks great — no action needed unless you want Inter.");
}

// ── Verify @font-face references ─────────────────────────────
say("");
say("Checking @font-face references in style.css…");
$cssPath = __DIR__ . '/assets/css/style.css';
if (file_exists($cssPath)) {
    preg_match_all('/url\([\'"]?\.\.\/(fonts\/[^\'")]+)[\'"]?\)/i', file_get_contents($cssPath), $m);
    foreach ($m[1] as $ref) {
        $path = __DIR__ . '/assets/' . $ref;
        $exists = file_exists($path);
        say(($exists ? "✅" : "⚠ ") . " assets/$ref " . ($exists ? "(" . round(filesize($path)/1024) . " KB)" : "(missing — WOFF2 fallback only needed if browser is ancient)"));
    }
}

function say(string $s): void { echo $s . "\n"; }
