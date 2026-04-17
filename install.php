<?php
// ============================================================
//  Kabootar — Installer
//  Visit  http://chat.test/install.php  once to create tables.
//  DELETE or rename this file after setup!
// ============================================================
require_once __DIR__ . '/config.php';

// Allow running from CLI too
$cli = (php_sapi_name() === 'cli');
if (!$cli) {
    header('Content-Type: text/plain; charset=utf-8');
}

function say(string $msg): void { echo $msg . "\n"; }

say("Kabootar Installer — v" . APP_VER);
say(str_repeat('-', 50));

// ── 1. Connect ───────────────────────────────────────────────
try {
    $dsn  = "mysql:host=" . DB_HOST . ";charset=utf8mb4";
    $pdo  = new PDO($dsn, DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    say("✅ Connected to MySQL");
} catch (Exception $e) {
    say("❌ MySQL connection failed: " . $e->getMessage());
    say("   → Check DB_HOST / DB_USER / DB_PASS in config.php");
    exit(1);
}

// ── 2. Create database ───────────────────────────────────────
$pdo->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$pdo->exec("USE `" . DB_NAME . "`");
say("✅ Database `" . DB_NAME . "` ready");

// ── 3. Create tables ─────────────────────────────────────────
$tables = [

    'users' => "
    CREATE TABLE IF NOT EXISTS `users` (
        `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `phone`         VARCHAR(20)  NOT NULL,
        `name`          VARCHAR(100) NOT NULL,
        `password_hash` VARCHAR(255) NOT NULL,
        `avatar`        VARCHAR(500) DEFAULT NULL,
        `bio`           VARCHAR(255) DEFAULT NULL,
        `is_online`     TINYINT(1)   NOT NULL DEFAULT 0,
        `last_seen`     DATETIME     DEFAULT NULL,
        `token`         VARCHAR(80)  DEFAULT NULL,
        `token_expires` DATETIME     DEFAULT NULL,
        `created_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY `uq_phone` (`phone`),
        KEY `idx_token`   (`token`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    'contacts' => "
    CREATE TABLE IF NOT EXISTS `contacts` (
        `id`               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `user_id`          INT UNSIGNED NOT NULL,
        `contact_user_id`  INT UNSIGNED NOT NULL,
        `name`             VARCHAR(100) NOT NULL,
        `created_at`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`user_id`)         REFERENCES `users`(`id`) ON DELETE CASCADE,
        FOREIGN KEY (`contact_user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
        UNIQUE KEY `uq_contact` (`user_id`,`contact_user_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    'sessions' => "
    CREATE TABLE IF NOT EXISTS `sessions` (
        `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `user_id`       INT UNSIGNED NOT NULL,
        `token`         VARCHAR(80)  NOT NULL,
        `token_expires` DATETIME     NOT NULL,
        `device_name`   VARCHAR(255) DEFAULT NULL,
        `created_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
        UNIQUE KEY `uq_token` (`token`),
        KEY `idx_user`  (`user_id`),
        KEY `idx_expires` (`token_expires`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    'messages' => "
    CREATE TABLE IF NOT EXISTS `messages` (
        `id`            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `sender_id`     INT UNSIGNED NOT NULL,
        `receiver_id`   INT UNSIGNED NOT NULL,
        `msg_type`      ENUM('text','image','file') NOT NULL DEFAULT 'text',
        `content`       TEXT DEFAULT NULL,
        `file_path`     VARCHAR(500) DEFAULT NULL,
        `file_name`     VARCHAR(255) DEFAULT NULL,
        `file_size`     INT UNSIGNED DEFAULT NULL,
        `thumb`         VARCHAR(500) DEFAULT NULL,
        `delivered_at`  DATETIME DEFAULT NULL,
        `read_at`       DATETIME DEFAULT NULL,
        `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`sender_id`)   REFERENCES `users`(`id`) ON DELETE CASCADE,
        FOREIGN KEY (`receiver_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
        KEY `idx_conversation` (`sender_id`, `receiver_id`),
        KEY `idx_receiver`     (`receiver_id`, `delivered_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
];

foreach ($tables as $name => $sql) {
    try {
        $pdo->exec($sql);
        say("✅ Table `$name` ready");
    } catch (Exception $e) {
        say("❌ Failed to create `$name`: " . $e->getMessage());
    }
}

// ── 4. Create upload directories ─────────────────────────────
$dirs = [
    UPLOAD_DIR . 'files',
    UPLOAD_DIR . 'thumbs',
    UPLOAD_DIR . 'avatars',
];
foreach ($dirs as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
        say("✅ Created directory: $dir");
    } else {
        say("✅ Directory exists: $dir");
    }
}

// ── 5. Write .htaccess for uploads ───────────────────────────
$uHtaccess = UPLOAD_DIR . '.htaccess';
if (!file_exists($uHtaccess)) {
    file_put_contents($uHtaccess,
        "Options -Indexes\n" .
        "<FilesMatch \"\.(php|phtml|php3|php4|php5|pl|py|rb|cgi)$\">\n" .
        "    Deny from all\n</FilesMatch>\n"
    );
    say("✅ Created uploads/.htaccess (blocks PHP execution in uploads)");
}

say(str_repeat('-', 50));
say("🎉 Installation complete!");
say("   → Open http://chat.test/ to use the app");
say("   → Start WebSocket server: see server_manager.php");
say("   ⚠  DELETE install.php after setup for security!");
