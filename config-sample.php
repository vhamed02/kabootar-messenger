<?php
// ============================================================
//  Kabootar — Configuration
//  Edit the values below before running install.php
// ============================================================

// ── Database (MySQL via cPanel) ──────────────────────────────
const DB_HOST = 'localhost';
const DB_NAME = 'kabootar';
const DB_USER = 'root';
const DB_PASS = '';

// ── Transport mode ───────────────────────────────────────────
// 'polling'   = always use short-polling (best for cPanel / shared hosting)
// 'websocket' = use WebSocket with polling fallback (needs WS proxy)
const TRANSPORT_MODE = 'polling';

// ── WebSocket server (only used when TRANSPORT_MODE = 'websocket') ──
const WS_BIND_HOST = '127.0.0.1';
const WS_PORT = 8080;
const WS_CLIENT_URL = 'ws://chat.radif.shop/ws';

// ── App URL (no trailing slash) ──────────────────────────────
const APP_URL = 'http://chat.radif.shop';

// ── File uploads ─────────────────────────────────────────────
const UPLOAD_DIR = __DIR__ . '/uploads/';
const UPLOAD_URL = '/uploads/';
const MAX_FILE_SIZE = 50 * 1024 * 1024; // 50 MB
const THUMB_WIDTH = 320;
const THUMB_HEIGHT = 240;

// ── Security ─────────────────────────────────────────────────
const SECRET_KEY = 'change_me_to_something_random_and_long_32chars';
const TOKEN_LIFETIME = 10 * 365 * 24 * 3600;
const BCRYPT_COST = 12;

// ── Misc ─────────────────────────────────────────────────────
const APP_NAME = 'Kabootar';
const APP_VER = '1.0.0';

// Timezone
date_default_timezone_set('Asia/Tehran');

// Allowed upload extensions
const ALLOWED_EXTENSIONS = [
    'image' => ['jpg', 'jpeg', 'png', 'gif', 'webp'],
    'video' => ['mp4', 'mov', 'avi', 'webm', 'mkv'],
    'file' => ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'txt', 'zip', 'rar', 'mp3'],
];
