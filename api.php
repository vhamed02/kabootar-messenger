<?php
// ============================================================
//  Kabootar — REST API
//  POST /api.php   body: JSON  { "action": "...", ... }
// ============================================================
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

$db     = Database::getInstance();
$input  = json_decode(file_get_contents('php://input'), true) ?? [];
$action = $input['action'] ?? ($_GET['action'] ?? '');

// ── Auth helper ──────────────────────────────────────────────
function getBearerToken(): ?string
{
    // Try multiple methods (cPanel / shared hosting often strips Authorization header)
    $headers = [
        $_SERVER['HTTP_AUTHORIZATION'] ?? '',
        $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '',
    ];

    // Also try apache_request_headers() as last resort
    if (function_exists('apache_request_headers')) {
        $apacheHeaders = apache_request_headers();
        $headers[] = $apacheHeaders['Authorization'] ?? $apacheHeaders['authorization'] ?? '';
    }

    foreach ($headers as $h) {
        if ($h && preg_match('/Bearer\s+(.+)/i', $h, $m)) return $m[1];
    }

    // Query parameter fallback (for environments that strip all headers)
    if (!empty($_GET['token'])) return $_GET['token'];

    return null;
}

function requireAuth(Database $db): array
{
    $token = getBearerToken();
    if (!$token) apiError('Unauthorized', 401);

    // Look up token in sessions table (multi-device support)
    $session = $db->fetchOne(
        "SELECT s.user_id, s.token_expires FROM sessions s WHERE s.token = ? AND s.token_expires > NOW()",
        [$token]
    );
    if (!$session) apiError('Unauthorized', 401);

    $user = $db->fetchOne("SELECT * FROM users WHERE id = ?", [$session['user_id']]);
    if (!$user) apiError('Unauthorized', 401);
    return $user;
}

// ── Response helpers ─────────────────────────────────────────
function apiOk(array $data = []): never
{
    echo json_encode(['ok' => true] + $data, JSON_UNESCAPED_UNICODE);
    exit;
}

function apiError(string $msg, int $code = 400): never
{
    http_response_code($code);
    echo json_encode(['ok' => false, 'error' => $msg], JSON_UNESCAPED_UNICODE);
    exit;
}

function generateToken(): string
{
    return bin2hex(random_bytes(40));
}

function safeUser(array $u): array
{
    return [
        'id'        => (int)$u['id'],
        'name'      => $u['name'],
        'phone'     => $u['phone'],
        'avatar'    => $u['avatar'],
        'is_online' => (bool)$u['is_online'],
        'last_seen' => $u['last_seen'],
    ];
}

// ── Router ────────────────────────────────────────────────────
switch ($action) {

    // ── Register ─────────────────────────────────────────────
    case 'register':
        $phone    = trim($input['phone']    ?? '');
        $name     = trim($input['name']     ?? '');
        $password = trim($input['password'] ?? '');

        if (!$phone || !$name || !$password)
            apiError('phone, name and password are required');

        // Basic phone sanitisation
        $phone = preg_replace('/[^\d+]/', '', $phone);
        if (strlen($phone) < 7) apiError('Invalid phone number');
        if (strlen($password) < 6) apiError('Password must be at least 6 characters');

        $exists = $db->fetchOne("SELECT id FROM users WHERE phone = ?", [$phone]);
        if ($exists) apiError('Phone number already registered');

        $hash  = password_hash($password, PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]);
        $token = generateToken();
        $exp   = date('Y-m-d H:i:s', time() + TOKEN_LIFETIME);

        $uid = (int)$db->insert(
            "INSERT INTO users (phone,name,password_hash) VALUES (?,?,?)",
            [$phone, $name, $hash]
        );

        // Create session for this device
        $deviceName = $input['device_name'] ?? 'Unknown device';
        $db->insert(
            "INSERT INTO sessions (user_id, token, token_expires, device_name) VALUES (?,?,?,?)",
            [$uid, $token, $exp, $deviceName]
        );

        $user = $db->fetchOne("SELECT * FROM users WHERE id = ?", [$uid]);
        apiOk(['token' => $token, 'user' => safeUser($user)]);


    // ── Login ─────────────────────────────────────────────────
    case 'login':
        $phone    = trim($input['phone']    ?? '');
        $password = trim($input['password'] ?? '');

        if (!$phone || !$password) apiError('phone and password are required');

        $phone = preg_replace('/[^\d+]/', '', $phone);
        $user  = $db->fetchOne("SELECT * FROM users WHERE phone = ?", [$phone]);

        if (!$user || !password_verify($password, $user['password_hash']))
            apiError('Invalid phone number or password', 401);

        $token = generateToken();
        $exp   = date('Y-m-d H:i:s', time() + TOKEN_LIFETIME);

        // Create a NEW session (don't replace existing ones — multi-device)
        $deviceName = $input['device_name'] ?? 'Unknown device';
        $db->insert(
            "INSERT INTO sessions (user_id, token, token_expires, device_name) VALUES (?,?,?,?)",
            [$user['id'], $token, $exp, $deviceName]
        );

        apiOk(['token' => $token, 'user' => safeUser($user)]);


    // ── Logout ────────────────────────────────────────────────
    case 'logout':
        $user = requireAuth($db);
        $token = getBearerToken();
        // Only delete THIS session, not all sessions (multi-device)
        $db->query("DELETE FROM sessions WHERE token = ?", [$token]);
        // If no sessions left, mark user offline
        $remaining = $db->fetchOne("SELECT COUNT(*) AS cnt FROM sessions WHERE user_id = ? AND token_expires > NOW()", [$user['id']]);
        if ((int)($remaining['cnt'] ?? 0) === 0) {
            $db->query("UPDATE users SET is_online = 0 WHERE id = ?", [$user['id']]);
        }
        apiOk();


    // ── Me ───────────────────────────────────────────────────
    case 'me':
        $user = requireAuth($db);
        apiOk(['user' => safeUser($user)]);


    // ── Search user by phone ──────────────────────────────────
    case 'search_user':
        requireAuth($db);
        $phone = preg_replace('/[^\d+]/', '', trim($input['phone'] ?? $_GET['phone'] ?? ''));
        if (!$phone) apiError('phone is required');

        $found = $db->fetchOne(
            "SELECT id,name,phone,avatar,is_online,last_seen FROM users WHERE phone = ?",
            [$phone]
        );
        if (!$found) apiError('No user registered with that phone number', 404);
        apiOk(['user' => $found]);


    // ── Get contacts ─────────────────────────────────────────
    case 'contacts':
        $me = requireAuth($db);
        $contacts = $db->fetchAll(
            "SELECT c.id AS contact_id, c.name AS contact_name,
                    u.id, u.phone, u.avatar, u.is_online, u.last_seen,
                    (SELECT COUNT(*) FROM messages
                     WHERE receiver_id = ? AND sender_id = u.id AND read_at IS NULL) AS unread
             FROM contacts c
             JOIN users u ON u.id = c.contact_user_id
             WHERE c.user_id = ?
             ORDER BY u.is_online DESC, c.name ASC",
            [$me['id'], $me['id']]
        );
        apiOk(['contacts' => $contacts]);


    // ── Add contact ───────────────────────────────────────────
    case 'add_contact':
        $me    = requireAuth($db);
        $phone = preg_replace('/[^\d+]/', '', trim($input['phone'] ?? ''));
        $name  = trim($input['name'] ?? '');

        if (!$phone) apiError('phone is required');
        if (!$name)  apiError('name is required');

        $found = $db->fetchOne(
            "SELECT id,name,phone,avatar,is_online,last_seen FROM users WHERE phone = ?",
            [$phone]
        );
        if (!$found) apiError('No user registered with that phone number', 404);
        if ((int)$found['id'] === (int)$me['id']) apiError("You can't add yourself");

        // Upsert contact
        try {
            $db->insert(
                "INSERT INTO contacts (user_id, contact_user_id, name) VALUES (?,?,?)
                 ON DUPLICATE KEY UPDATE name = VALUES(name)",
                [$me['id'], $found['id'], $name]
            );
        } catch (Exception $e) {
            apiError('Could not add contact: ' . $e->getMessage());
        }

        apiOk([
            'contact' => [
                'id'           => $found['id'],
                'phone'        => $found['phone'],
                'contact_name' => $name,
                'avatar'       => $found['avatar'],
                'is_online'    => $found['is_online'],
                'last_seen'    => $found['last_seen'],
            ],
        ]);


    // ── Delete contact ────────────────────────────────────────
    case 'delete_contact':
        $me          = requireAuth($db);
        $contactUserId = (int)($input['contact_user_id'] ?? 0);
        if (!$contactUserId) apiError('contact_user_id required');
        $db->query("DELETE FROM contacts WHERE user_id = ? AND contact_user_id = ?",
                   [$me['id'], $contactUserId]);
        apiOk();


    // ── Load messages ─────────────────────────────────────────
    case 'messages':
        $me     = requireAuth($db);
        $peerId = (int)($input['user_id'] ?? $_GET['user_id'] ?? 0);
        $page   = max(1, (int)($input['page']    ?? $_GET['page']    ?? 1));
        $limit  = 40;
        $offset = ($page - 1) * $limit;

        if (!$peerId) apiError('user_id required');

        // Mark as read
        $db->query(
            "UPDATE messages SET read_at = NOW()
             WHERE sender_id = ? AND receiver_id = ? AND read_at IS NULL",
            [$peerId, $me['id']]
        );

        $messages = $db->fetchAll(
            "SELECT m.*,
                    r.content     AS reply_content,
                    r.msg_type    AS reply_msg_type,
                    r.file_name   AS reply_file_name,
                    CASE 
                        WHEN r.sender_id = ? THEN 'You'
                        ELSE ru.name
                    END AS reply_sender_name
             FROM messages m
             LEFT JOIN messages r  ON r.id  = m.reply_to_id
             LEFT JOIN users    ru ON ru.id = r.sender_id
             WHERE (m.sender_id = ? AND m.receiver_id = ?)
                OR (m.sender_id = ? AND m.receiver_id = ?)
             ORDER BY m.created_at DESC
             LIMIT $limit OFFSET $offset",
            [$me['id'], $me['id'], $peerId, $peerId, $me['id']]
        );

        $messages = array_reverse($messages); // oldest first
        apiOk(['messages' => $messages]);


    // ── Update profile ────────────────────────────────────────
    case 'update_profile':
        $me   = requireAuth($db);
        $name = trim($input['name'] ?? '');
        $bio  = trim($input['bio']  ?? '');

        if ($name) {
            $db->query("UPDATE users SET name = ?, bio = ? WHERE id = ?",
                       [$name, $bio, $me['id']]);
        }
        $user = $db->fetchOne("SELECT * FROM users WHERE id = ?", [$me['id']]);
        apiOk(['user' => safeUser($user)]);


    // ── Get last message ID (for polling init) ─────────────────
    case 'last_msg_id':
        $me = requireAuth($db);
        $row = $db->fetchOne(
            "SELECT MAX(id) AS last_id FROM messages
             WHERE sender_id = ? OR receiver_id = ?",
            [$me['id'], $me['id']]
        );
        apiOk(['last_id' => (int)($row['last_id'] ?? 0)]);


    // ── Change password ───────────────────────────────────────
    case 'change_password':
        $me      = requireAuth($db);
        $current = $input['current_password'] ?? '';
        $newPw   = $input['new_password']     ?? '';

        if (!password_verify($current, $me['password_hash']))
            apiError('Current password is incorrect');
        if (strlen($newPw) < 6) apiError('New password must be at least 6 characters');

        $hash = password_hash($newPw, PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]);
        $db->query("UPDATE users SET password_hash = ? WHERE id = ?", [$hash, $me['id']]);
        apiOk();


    default:
        apiError("Unknown action: $action", 404);
}
