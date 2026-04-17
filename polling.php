<?php
// ============================================================
//  Kabootar — Long Polling Fallback
//  When WebSocket proxy is not available
// ============================================================
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

set_time_limit(30);

$db = Database::getInstance();

// Get auth token - try multiple methods
$token = null;

// Method 1: Authorization header
if (isset($_SERVER['HTTP_AUTHORIZATION'])) {
    if (preg_match('/Bearer\s+(.+)/i', $_SERVER['HTTP_AUTHORIZATION'], $m)) {
        $token = $m[1];
    }
}

// Method 2: Alternative header name (some servers use this)
if (!$token && isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
    if (preg_match('/Bearer\s+(.+)/i', $_SERVER['REDIRECT_HTTP_AUTHORIZATION'], $m)) {
        $token = $m[1];
    }
}

// Method 3: Query parameter fallback
if (!$token && isset($_GET['token'])) {
    $token = $_GET['token'];
}

if (!$token) {
    http_response_code(401);
    die(json_encode(['error' => 'Unauthorized', 'debug' => 'No token found in request']));
}

// Verify user via sessions table (multi-device support)
$session = $db->fetchOne(
    "SELECT s.user_id FROM sessions s WHERE s.token = ? AND s.token_expires > NOW()",
    [$token]
);

if (!$session) {
    http_response_code(401);
    die(json_encode(['error' => 'Invalid token']));
}

$user = $db->fetchOne("SELECT * FROM users WHERE id = ?", [$session['user_id']]);
if (!$user) {
    http_response_code(401);
    die(json_encode(['error' => 'Invalid token']));
}

$userId = (int)$user['id'];
$action = $_GET['action'] ?? $_POST['action'] ?? '';

// ── Send message ──────────────────────────────────────────────
if ($action === 'send' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
    
    $to         = (int)($input['to'] ?? 0);
    $content    = $input['content'] ?? '';
    $msgType    = in_array($input['msg_type'] ?? '', ['text','image','file','video']) ? $input['msg_type'] : 'text';
    $filePath   = $input['file_path'] ?? null;
    $fileName   = $input['file_name'] ?? null;
    $fileSize   = isset($input['file_size']) ? (int)$input['file_size'] : null;
    $thumb      = $input['thumb'] ?? null;
    $replyToId  = isset($input['reply_to_id']) ? (int)$input['reply_to_id'] : null;

    if (!$to || ($content === '' && !$filePath)) {
        http_response_code(400);
        die(json_encode(['error' => 'Invalid message']));
    }

    // Validate receiver
    $recv = $db->fetchOne("SELECT id FROM users WHERE id = ?", [$to]);
    if (!$recv) {
        http_response_code(404);
        die(json_encode(['error' => 'Receiver not found']));
    }

    // Insert message
    try {
        $msgId = (int)$db->insert(
            "INSERT INTO messages (sender_id,receiver_id,msg_type,content,file_path,file_name,file_size,thumb,reply_to_id,created_at,delivered_at)
             VALUES (?,?,?,?,?,?,?,?,?,NOW(),NOW())",
            [$userId, $to, $msgType, $content, $filePath, $fileName, $fileSize, $thumb, $replyToId]
        );

        $msg = $db->fetchOne(
            "SELECT m.*, 
                    u.name AS sender_name,
                    r.content     AS reply_content,
                    r.msg_type    AS reply_msg_type,
                    r.file_name   AS reply_file_name,
                    ru.name       AS reply_sender_name
             FROM messages m
             JOIN users u ON u.id = m.sender_id
             LEFT JOIN messages r  ON r.id  = m.reply_to_id
             LEFT JOIN users    ru ON ru.id = r.sender_id
             WHERE m.id = ?",
            [$msgId]
        );
        
        echo json_encode(['ok' => true, 'message' => $msg]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to save message: ' . $e->getMessage()]);
    }
    exit;
}

// ── Poll for new messages ─────────────────────────────────────
if ($action === 'poll') {
    $lastId = (int)($_GET['last_id'] ?? 0);

    // Short polling — no while loop, just one DB hit and return immediately.
    // Shared hosting kills long-running connections; the JS side re-polls every second.
    $messages = $db->fetchAll(
        "SELECT m.*,
                u.name AS sender_name,
                r.content     AS reply_content,
                r.msg_type    AS reply_msg_type,
                r.file_name   AS reply_file_name,
                ru.name       AS reply_sender_name
         FROM messages m
         JOIN users u  ON u.id  = m.sender_id
         LEFT JOIN messages r  ON r.id  = m.reply_to_id
         LEFT JOIN users    ru ON ru.id = r.sender_id
         WHERE m.receiver_id = ? AND m.id > ?
         ORDER BY m.id ASC
         LIMIT 50",
        [$userId, $lastId]
    );

    // Read receipts: messages I sent that were recently read
    $readReceipts = $db->fetchAll(
        "SELECT id, read_at
         FROM messages
         WHERE sender_id = ?
           AND read_at IS NOT NULL
           AND read_at > DATE_SUB(NOW(), INTERVAL 30 SECOND)
         ORDER BY read_at DESC
         LIMIT 50",
        [$userId]
    );

    // Mark fetched messages as delivered
    if ($messages) {
        $ids = array_column($messages, 'id');
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $db->query(
            "UPDATE messages SET delivered_at = NOW()
             WHERE id IN ($placeholders) AND delivered_at IS NULL",
            $ids
        );
    }

    echo json_encode([
        'ok'           => true,
        'messages'     => $messages     ?: [],
        'read_receipts'=> $readReceipts ?: [],
    ]);
    exit;
}

// ── Mark as read ──────────────────────────────────────────────
if ($action === 'read' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
    $msgIds = $input['msg_ids'] ?? [];
    $senderId = (int)($input['sender_id'] ?? 0);
    
    // Mark all messages from sender as read
    if ($senderId) {
        $db->query(
            "UPDATE messages SET read_at = NOW() 
             WHERE sender_id = ? AND receiver_id = ? AND read_at IS NULL",
            [$senderId, $userId]
        );
    }
    // Or mark specific message IDs
    elseif ($msgIds && is_array($msgIds)) {
        $placeholders = implode(',', array_fill(0, count($msgIds), '?'));
        $db->query(
            "UPDATE messages SET read_at = NOW() 
             WHERE id IN ($placeholders) AND receiver_id = ? AND read_at IS NULL",
            array_merge($msgIds, [$userId])
        );
    }
    
    echo json_encode(['ok' => true]);
    exit;
}

http_response_code(400);
echo json_encode(['error' => 'Invalid action']);
