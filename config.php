<?php
// ============================================================
//  Kabootar — Configuration
//  Edit the values below before running install.php
// ============================================================

// ── Database (MySQL via cPanel) ──────────────────────────────
define('DB_HOST', 'localhost');
define('DB_NAME',  'kabootar');   // create this DB in cPanel first
define('DB_USER',  'root');         // your cPanel MySQL user
define('DB_PASS',  '');             // your cPanel MySQL password

// ── Transport mode ───────────────────────────────────────────
// 'polling'   = always use short-polling (best for cPanel / shared hosting)
// 'websocket' = use WebSocket with polling fallback (needs WS proxy)
define('TRANSPORT_MODE', 'polling');

// ── WebSocket server (only used when TRANSPORT_MODE = 'websocket') ──
define('WS_BIND_HOST', '127.0.0.1'); // bind to localhost only (security)
define('WS_PORT',       8080);        // internal port
define('WS_CLIENT_URL', 'ws://chat.radif.shop/ws');

// ── App URL (no trailing slash) ──────────────────────────────
define('APP_URL', 'http://chat.radif.shop');

// ── File uploads ─────────────────────────────────────────────
define('UPLOAD_DIR',      __DIR__ . '/uploads/');
define('UPLOAD_URL',      '/uploads/');
define('MAX_FILE_SIZE',   50 * 1024 * 1024); // 50 MB
define('THUMB_WIDTH',     320);
define('THUMB_HEIGHT',    240);

// ── Security ─────────────────────────────────────────────────
define('SECRET_KEY',      'change_me_to_something_random_and_long_32chars');
define('TOKEN_LIFETIME',  10 * 365 * 24 * 3600); // 10 years — effectively permanent until logout
define('BCRYPT_COST',     12);

// ── Misc ─────────────────────────────────────────────────────
define('APP_NAME',  'Kabootar');
define('APP_VER',   '1.0.0');

// Timezone
date_default_timezone_set('Asia/Tehran');

// Allowed upload extensions
define('ALLOWED_EXTENSIONS', [
    'image' => ['jpg','jpeg','png','gif','webp'],
    'video' => ['mp4','mov','avi','webm','mkv'],
    'file'  => ['pdf','doc','docx','xls','xlsx','txt','zip','rar','mp3'],
]);
