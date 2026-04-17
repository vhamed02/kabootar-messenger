<?php
require_once __DIR__ . '/config.php';

// Compute the base web path so the app works whether it lives at the
// domain root (chat.test/) OR in a subdirectory (chat.test/Kabootar/).
// Result: '' when at root, '/subdir' when nested — never a trailing slash.
$base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
if ($base === '.') $base = '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">

    <!-- PWA / iOS home-screen -->
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="Kabootar">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="application-name" content="Kabootar">
    <meta name="theme-color" content="#2AABEE" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#2b3a4a"  media="(prefers-color-scheme: dark)">
    <title>Kabootar</title>

    <!-- Favicon -->
    <link rel="icon" type="image/png" sizes="192x192" href="<?= $base ?>/icon-192.png">
    <link rel="icon" type="image/svg+xml" href="<?= $base ?>/icon.svg">

    <!-- Apple Touch Icon — must be a real PNG (not data: URI) -->
    <link rel="apple-touch-icon" sizes="180x180" href="<?= $base ?>/apple-touch-icon.png">

    <!-- iOS splash screens (covers common iPhone sizes) -->
    <!-- iPhone 16 Pro Max -->
    <link rel="apple-touch-startup-image" media="screen and (device-width: 440px) and (device-height: 956px) and (-webkit-device-pixel-ratio: 3)"
          href="<?= $base ?>/apple-touch-icon.png">
    <!-- iPhone 16 Pro -->
    <link rel="apple-touch-startup-image" media="screen and (device-width: 402px) and (device-height: 874px) and (-webkit-device-pixel-ratio: 3)"
          href="<?= $base ?>/apple-touch-icon.png">
    <!-- iPhone 14 Pro Max / 15 Plus -->
    <link rel="apple-touch-startup-image" media="screen and (device-width: 430px) and (device-height: 932px) and (-webkit-device-pixel-ratio: 3)"
          href="<?= $base ?>/apple-touch-icon.png">
    <!-- iPhone 14 Pro / 15 -->
    <link rel="apple-touch-startup-image" media="screen and (device-width: 393px) and (device-height: 852px) and (-webkit-device-pixel-ratio: 3)"
          href="<?= $base ?>/apple-touch-icon.png">
    <!-- iPhone 14 / 13 / 12 -->
    <link rel="apple-touch-startup-image" media="screen and (device-width: 390px) and (device-height: 844px) and (-webkit-device-pixel-ratio: 3)"
          href="<?= $base ?>/apple-touch-icon.png">
    <!-- iPhone 11 Pro Max / XS Max -->
    <link rel="apple-touch-startup-image" media="screen and (device-width: 414px) and (device-height: 896px) and (-webkit-device-pixel-ratio: 3)"
          href="<?= $base ?>/apple-touch-icon.png">
    <!-- iPhone SE 3rd gen / 8 -->
    <link rel="apple-touch-startup-image" media="screen and (device-width: 375px) and (device-height: 667px) and (-webkit-device-pixel-ratio: 2)"
          href="<?= $base ?>/apple-touch-icon.png">

    <!-- PWA Manifest (dynamic PHP for correct start_url in any subdirectory) -->
    <link rel="manifest" href="<?= $base ?>/manifest.php">
    
    <link rel="stylesheet" href="<?= $base ?>/assets/css/style.css?v=<?= filemtime(__DIR__.'/assets/css/style.css') ?>">
    <!-- No external resources — fully intranet-safe.
         Run download_fonts.php once on a connected machine to get Inter locally. -->
</head>
<body>

<!-- ── Auth Screen ──────────────────────────────────────────── -->
<div id="auth-screen" class="auth-screen hidden">
    <div class="auth-card">
        <div class="auth-logo">
            <div class="auth-logo-icon">
                <svg viewBox="0 0 40 40" fill="none"><circle cx="20" cy="20" r="20" fill="#2AABEE"/><path d="M8 20.5l7 7 17-17" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </div>
            <h1>Kabootar</h1>
            <p>Fast. Simple. Secure.</p>
        </div>

        <!-- Login form -->
        <div id="login-form">
            <h2>Sign In</h2>
            <div class="form-group">
                <label>Phone Number</label>
                <input type="tel" id="login-phone" placeholder="+1234567890" autocomplete="tel">
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" id="login-password" placeholder="Your password" autocomplete="current-password">
            </div>
            <div id="login-error" class="form-error hidden"></div>
            <button class="btn-primary" id="btn-login">Sign In</button>
            <p class="auth-switch">Don't have an account? <a href="#" id="show-register">Register</a></p>
        </div>

        <!-- Register form -->
        <div id="register-form" class="hidden">
            <h2>Create Account</h2>
            <div class="form-group">
                <label>Your Name</label>
                <input type="text" id="reg-name" placeholder="John Doe" autocomplete="name">
            </div>
            <div class="form-group">
                <label>Phone Number</label>
                <input type="tel" id="reg-phone" placeholder="+1234567890" autocomplete="tel">
            </div>
            <div class="form-group">
                <label>Password <span class="hint">(min 6 chars)</span></label>
                <input type="password" id="reg-password" placeholder="Choose a password" autocomplete="new-password">
            </div>
            <div id="reg-error" class="form-error hidden"></div>
            <button class="btn-primary" id="btn-register">Create Account</button>
            <p class="auth-switch">Already have an account? <a href="#" id="show-login">Sign In</a></p>
        </div>
    </div>
</div>

<!-- ── Main App ──────────────────────────────────────────────── -->
<div id="app" class="app-layout hidden">

    <!-- Left sidebar -->
    <aside class="sidebar">
        <!-- Sidebar header -->
        <div class="sidebar-header">
            <div class="my-avatar" id="my-avatar-btn" title="Profile">
                <div class="avatar-img" id="sidebar-avatar"></div>
            </div>
            <div class="sidebar-title">Kabootar</div>
            <div class="sidebar-actions">
                <button class="icon-btn" id="btn-add-contact" title="New Contact">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/></svg>
                </button>
                <button class="icon-btn" id="btn-menu" title="Menu">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="5" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="12" cy="19" r="1"/></svg>
                </button>
            </div>
        </div>

        <!-- Search -->
        <div class="search-bar">
            <svg class="search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
            <input type="text" id="contact-search" placeholder="Search contacts…">
        </div>

        <!-- Contact list -->
        <div class="contact-list" id="contact-list">
            <div class="empty-contacts hidden" id="empty-contacts">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                <p>No contacts yet</p>
                <small>Add a contact to start chatting</small>
            </div>
        </div>
    </aside>

    <!-- Chat area -->
    <main class="chat-area" id="chat-area">
        <!-- Welcome state -->
        <div class="chat-welcome" id="chat-welcome">
            <div class="welcome-icon">
                <svg viewBox="0 0 80 80" fill="none"><circle cx="40" cy="40" r="40" fill="#E8F4FD"/><path d="M20 30h40v28a4 4 0 0 1-4 4H24a4 4 0 0 1-4-4V30z" fill="#2AABEE" opacity=".15"/><rect x="20" y="24" width="40" height="34" rx="4" stroke="#2AABEE" stroke-width="2" fill="none"/><circle cx="32" cy="41" r="3" fill="#2AABEE"/><circle cx="40" cy="41" r="3" fill="#2AABEE"/><circle cx="48" cy="41" r="3" fill="#2AABEE"/></svg>
            </div>
            <h2>Select a conversation</h2>
            <p>Choose from your contacts or add a new one to start chatting</p>
        </div>

        <!-- Chat header (hidden until chat open) -->
        <div class="chat-header hidden" id="chat-header">
            <button class="back-btn icon-btn" id="btn-back">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
            </button>
            <div class="chat-header-avatar" id="chat-header-avatar"></div>
            <div class="chat-header-info">
                <div class="chat-header-name" id="chat-header-name"></div>
                <div class="chat-header-status" id="chat-header-status"></div>
            </div>
        </div>

        <!-- Messages -->
        <div class="messages-wrap hidden" id="messages-wrap">
            <div class="messages-list" id="messages-list">
                <div class="msgs-loading" id="msgs-loading">
                    <div class="spinner"></div>
                </div>
            </div>
        </div>

        <!-- Reply preview bar (shown when replying) -->
        <div class="reply-bar hidden" id="reply-bar">
            <div class="reply-bar-line"></div>
            <div class="reply-bar-body">
                <div class="reply-bar-name" id="reply-bar-name"></div>
                <div class="reply-bar-text" id="reply-bar-text"></div>
            </div>
            <button class="reply-bar-close icon-btn" id="reply-bar-close">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>

        <!-- Message composer (hidden until chat open) -->
        <div class="composer hidden" id="composer">
            <button class="icon-btn composer-attach" id="btn-attach" title="Attach file">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m21.44 11.05-9.19 9.19a6 6 0 0 1-8.49-8.49l8.57-8.57A4 4 0 1 1 18 8.84l-8.59 8.57a2 2 0 0 1-2.83-2.83l8.49-8.48"/></svg>
            </button>
            <input type="file" id="file-input" style="display:none" accept="image/*,.pdf,.doc,.docx,.xls,.xlsx,.txt,.zip,.rar,.mp4,.mov,.mp3">
            <button class="icon-btn composer-emoji" id="btn-emoji" title="Emoji">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M8 14s1.5 2 4 2 4-2 4-2"/><line x1="9" y1="9" x2="9.01" y2="9"/><line x1="15" y1="9" x2="15.01" y2="9"/></svg>
            </button>
            <div class="composer-input-wrap">
                <div class="composer-input" id="composer-input" contenteditable="true" dir="auto" data-placeholder="Write a message…" role="textbox" aria-multiline="true"></div>
            </div>
            <button class="btn-send" id="btn-send" title="Send">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
            </button>
        </div>
    </main>
</div>

<!-- ── Add Contact Modal ──────────────────────────────────────── -->
<div class="modal-overlay hidden" id="modal-add-contact">
    <div class="modal">
        <div class="modal-header">
            <h3>Add Contact</h3>
            <button class="icon-btn modal-close" data-modal="modal-add-contact">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <div class="modal-body">
            <div class="form-group">
                <label>Phone Number</label>
                <input type="tel" id="add-phone" placeholder="+1234567890">
            </div>
            <div class="form-group">
                <label>Contact Name</label>
                <input type="text" id="add-name" placeholder="Name to display">
            </div>
            <div id="add-contact-error" class="form-error hidden"></div>
            <div id="add-contact-success" class="form-success hidden"></div>
        </div>
        <div class="modal-footer">
            <button class="btn-secondary modal-close" data-modal="modal-add-contact">Cancel</button>
            <button class="btn-primary" id="btn-confirm-add-contact">Add Contact</button>
        </div>
    </div>
</div>

<!-- ── Profile Modal ─────────────────────────────────────────── -->
<div class="modal-overlay hidden" id="modal-profile">
    <div class="modal">
        <div class="modal-header">
            <h3>My Profile</h3>
            <button class="icon-btn modal-close" data-modal="modal-profile">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <div class="modal-body">
            <div class="profile-avatar-big" id="profile-avatar-big"></div>
            <div class="form-group">
                <label>Name</label>
                <input type="text" id="profile-name" placeholder="Your name">
            </div>
            <div class="form-group">
                <label>Phone</label>
                <input type="tel" id="profile-phone" disabled>
            </div>
            <div id="profile-error"   class="form-error   hidden"></div>
            <div id="profile-success" class="form-success hidden"></div>
        </div>
        <div class="modal-footer">
            <button class="btn-secondary" id="btn-logout">Sign Out</button>
            <button class="btn-primary"   id="btn-save-profile">Save Changes</button>
        </div>
    </div>
</div>

<!-- ── Emoji Picker ───────────────────────────────────────────── -->
<div class="emoji-picker hidden" id="emoji-picker"></div>

<!-- ── Context Menu ──────────────────────────────────────────── -->
<div class="dropdown-menu hidden" id="app-menu">
    <button class="dropdown-item" id="menu-profile">My Profile</button>
    <button class="dropdown-item" id="menu-add-contact">New Contact</button>
    <div class="dropdown-divider"></div>
    <button class="dropdown-item danger" id="menu-logout">Sign Out</button>
</div>

<!-- ── Lightbox (Image + Video) ──────────────────────────────── -->
<div class="lightbox hidden" id="lightbox">
    <button class="lightbox-close icon-btn" id="lightbox-close-btn">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
    </button>
    <img id="lightbox-img" src="" alt="" style="display:none">
    <video id="lightbox-video" controls playsinline style="display:none" src=""></video>
</div>

<!-- ── Upload progress toast ─────────────────────────────────── -->
<div class="toast hidden" id="upload-toast">
    <div class="toast-text" id="upload-toast-text">Uploading…</div>
    <div class="toast-progress"><div class="toast-bar" id="toast-bar"></div></div>
</div>

<!-- ── Config injected from PHP (base path + WS URL) ─────────── -->
<script>
    window.KABOOTAR = {
        wsUrl:     <?= json_encode(WS_CLIENT_URL) ?>,
        base:      <?= json_encode($base) ?>,          // '' at root, '/sub' when nested
        transport: <?= json_encode(TRANSPORT_MODE) ?>,  // 'polling' or 'websocket'
    };
</script>
<script src="<?= $base ?>/assets/js/app.js?v=<?= filemtime(__DIR__.'/assets/js/app.js') ?>"></script>
</body>
</html>
