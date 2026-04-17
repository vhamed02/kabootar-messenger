<?php
// ============================================================
//  Kabootar — Pure-PHP WebSocket Server (RFC 6455)
//  Run from CLI:  php websocket_server.php
//  Or via cPanel cron / server_manager.php
// ============================================================
declare(strict_types=1);

// Allow CLI execution path resolution
chdir(__DIR__);
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';

set_time_limit(0);
ini_set('memory_limit', '256M');

// Suppress output buffering in CLI
if (function_exists('ob_implicit_flush')) ob_implicit_flush(true);

// ── Logging helper ───────────────────────────────────────────
function wsLog(string $level, string $msg): void
{
    $ts = date('Y-m-d H:i:s');
    echo "[$ts][$level] $msg\n";
}

// ── WebSocket Server ─────────────────────────────────────────
class WebSocketServer
{
    private $server;                     // master TCP socket
    private array $clients     = [];     // id => [socket, user_id, handshaked, buffer, last_ping]
    private array $userSockets = [];     // user_id => client id
    private Database $db;
    private int $pingInterval  = 30;     // seconds between pings
    private int $pingTimeout   = 120;    // drop client if no pong for N seconds
    private int $lastPingAt    = 0;

    public function __construct(string $host, int $port)
    {
        $this->db = Database::getInstance();

        $ctx    = stream_context_create();
        $socket = stream_socket_server("tcp://$host:$port", $errno, $errstr, STREAM_SERVER_BIND | STREAM_SERVER_LISTEN, $ctx);

        if (!$socket) {
            throw new RuntimeException("Cannot bind $host:$port — $errstr ($errno)");
        }

        stream_set_blocking($socket, false);
        $this->server = $socket;

        wsLog('INFO', "Server started on $host:$port");

        // Mark all users offline on (re)start
        $this->db->query("UPDATE users SET is_online = 0");
    }

    public function run(): void
    {
        while (true) {
            $read   = [$this->server];
            $write  = null;
            $except = null;

            foreach ($this->clients as $c) {
                $read[] = $c['socket'];
            }

            $changed = @stream_select($read, $write, $except, 0, 100_000); // 100 ms
            if ($changed === false) continue;

            // ── New connection ────────────────────────────────
            if (in_array($this->server, $read)) {
                $sock = @stream_socket_accept($this->server, 0, $peer);
                if ($sock) {
                    stream_set_blocking($sock, false);
                    $id = (int)$sock;
                    $this->clients[$id] = [
                        'socket'     => $sock,
                        'user_id'    => null,
                        'handshaked' => false,
                        'buffer'     => '',
                        'connected'  => time(),
                        'last_pong'  => time(),
                    ];
                    wsLog('CONN', "New connection #$id from $peer");
                }
                $pos = array_search($this->server, $read, true);
                unset($read[$pos]);
            }

            // ── Read from clients ─────────────────────────────
            foreach ($read as $sock) {
                $id = (int)$sock;
                if (!isset($this->clients[$id])) continue;

                $data = @fread($sock, 65535);
                if ($data === false || $data === '') {
                    $this->disconnect($id);
                    continue;
                }

                if (!$this->clients[$id]['handshaked']) {
                    $this->doHandshake($id, $data);
                } else {
                    $this->clients[$id]['buffer'] .= $data;
                    $this->processBuffer($id);
                }
            }

            // ── Periodic: ping / clean ────────────────────────
            $this->periodicTasks();
        }
    }

    // ── WebSocket Handshake ───────────────────────────────────
    private function doHandshake(int $id, string $data): void
    {
        if (!preg_match('/Sec-WebSocket-Key:\s*(.+)\r\n/i', $data, $m)) {
            $this->disconnect($id);
            return;
        }
        $accept = base64_encode(sha1(trim($m[1]) . '258EAFA5-E914-47DA-95CA-C5AB0DC85B11', true));
        $resp   = "HTTP/1.1 101 Switching Protocols\r\n"
                . "Upgrade: websocket\r\n"
                . "Connection: Upgrade\r\n"
                . "Sec-WebSocket-Accept: $accept\r\n\r\n";
        @fwrite($this->clients[$id]['socket'], $resp);
        $this->clients[$id]['handshaked'] = true;
        wsLog('WS', "Handshake OK #$id");
    }

    // ── Frame decoder ─────────────────────────────────────────
    private function processBuffer(int $id): void
    {
        while (strlen($this->clients[$id]['buffer']) >= 2) {
            $frame = $this->decodeFrame($this->clients[$id]['buffer'], $consumed);
            if ($frame === null) break;
            $this->clients[$id]['buffer'] = substr($this->clients[$id]['buffer'], $consumed);

            switch ($frame['opcode']) {
                case 0x1: // text
                case 0x2: // binary
                    $this->onMessage($id, $frame['payload']);
                    break;
                case 0x8: // close
                    $this->disconnect($id);
                    return;
                case 0x9: // ping
                    $this->sendFrame($this->clients[$id]['socket'], $frame['payload'], 0xA);
                    break;
                case 0xA: // pong
                    $this->clients[$id]['last_pong'] = time();
                    break;
            }
        }
    }

    private function decodeFrame(string $data, int &$consumed): ?array
    {
        $len = strlen($data);
        if ($len < 2) return null;

        $b1      = ord($data[0]);
        $b2      = ord($data[1]);
        $opcode  = $b1 & 0x0F;
        $masked  = ($b2 & 0x80) !== 0;
        $pLen    = $b2 & 0x7F;
        $offset  = 2;

        if ($pLen === 126) {
            if ($len < 4) return null;
            $pLen   = unpack('n', substr($data, 2, 2))[1];
            $offset = 4;
        } elseif ($pLen === 127) {
            if ($len < 10) return null;
            $pLen   = unpack('J', substr($data, 2, 8))[1];
            $offset = 10;
        }

        $maskStart = $offset;
        if ($masked) {
            if ($len < $offset + 4) return null;
            $offset += 4;
        }

        if ($len < $offset + $pLen) return null;

        $payload = substr($data, $offset, $pLen);

        if ($masked) {
            $mask = substr($data, $maskStart, 4);
            for ($i = 0; $i < $pLen; $i++) {
                $payload[$i] = chr(ord($payload[$i]) ^ ord($mask[$i % 4]));
            }
        }

        $consumed = $offset + $pLen;
        return ['opcode' => $opcode, 'payload' => $payload];
    }

    // ── Frame encoder ─────────────────────────────────────────
    private function sendFrame($socket, string $payload, int $opcode = 0x1): bool
    {
        $len    = strlen($payload);
        $header = chr(0x80 | $opcode);

        if ($len < 126) {
            $header .= chr($len);
        } elseif ($len < 65536) {
            $header .= chr(126) . pack('n', $len);
        } else {
            $header .= chr(127) . pack('J', $len);
        }

        return @fwrite($socket, $header . $payload) !== false;
    }

    private function sendTo(int $id, array $data): bool
    {
        if (!isset($this->clients[$id]) || !$this->clients[$id]['handshaked']) return false;
        return $this->sendFrame($this->clients[$id]['socket'], json_encode($data, JSON_UNESCAPED_UNICODE));
    }

    private function sendToUser(int $userId, array $data): bool
    {
        if (!isset($this->userSockets[$userId])) return false;
        return $this->sendTo($this->userSockets[$userId], $data);
    }

    // ── Message dispatcher ────────────────────────────────────
    private function onMessage(int $id, string $raw): void
    {
        $data = json_decode($raw, true);
        if (!is_array($data) || empty($data['type'])) return;

        switch ($data['type']) {
            case 'auth':    $this->handleAuth($id, $data);    break;
            case 'message': $this->handleChat($id, $data);    break;
            case 'typing':  $this->handleTyping($id, $data);  break;
            case 'read':    $this->handleRead($id, $data);    break;
        }
    }

    // ── Auth ──────────────────────────────────────────────────
    private function handleAuth(int $id, array $data): void
    {
        $token = trim($data['token'] ?? '');
        if (!$token) {
            $this->sendTo($id, ['type' => 'auth_error', 'message' => 'No token']);
            return;
        }

        $user = $this->db->fetchOne(
            "SELECT * FROM users WHERE token = ? AND token_expires > NOW()",
            [$token]
        );

        if (!$user) {
            $this->sendTo($id, ['type' => 'auth_error', 'message' => 'Token invalid or expired']);
            return;
        }

        $uid = (int)$user['id'];

        // Kick old connection if re-auth on different socket
        if (isset($this->userSockets[$uid]) && $this->userSockets[$uid] !== $id) {
            $oldId = $this->userSockets[$uid];
            $this->sendTo($oldId, ['type' => 'kicked', 'message' => 'Signed in elsewhere']);
            $this->disconnect($oldId);
        }

        $this->clients[$id]['user_id']  = $uid;
        $this->userSockets[$uid]        = $id;

        // Mark online
        $this->db->query("UPDATE users SET is_online = 1, last_seen = NOW() WHERE id = ?", [$uid]);

        $this->sendTo($id, [
            'type' => 'auth_success',
            'user' => [
                'id'     => $user['id'],
                'name'   => $user['name'],
                'phone'  => $user['phone'],
                'avatar' => $user['avatar'],
            ],
        ]);

        wsLog('AUTH', "User #{$uid} ({$user['phone']}) authenticated on conn #$id");

        // Notify contacts of presence
        $this->broadcastPresence($uid, true);

        // Deliver unread messages that arrived while offline
        $this->deliverPending($id, $uid);
    }

    private function deliverPending(int $clientId, int $userId): void
    {
        $rows = $this->db->fetchAll(
            "SELECT m.*, u.name AS sender_name
             FROM messages m
             JOIN users u ON u.id = m.sender_id
             WHERE m.receiver_id = ? AND m.delivered_at IS NULL
             ORDER BY m.created_at ASC
             LIMIT 200",
            [$userId]
        );

        foreach ($rows as $m) {
            $this->sendTo($clientId, $this->msgPayload($m, 'delivered'));
            $this->db->query("UPDATE messages SET delivered_at = NOW() WHERE id = ?", [$m['id']]);
        }
    }

    // ── Chat message ──────────────────────────────────────────
    private function handleChat(int $id, array $data): void
    {
        $uid = $this->clients[$id]['user_id'] ?? null;
        if (!$uid) {
            wsLog('ERROR', "handleChat: No user_id for client #$id");
            return;
        }

        $to          = (int)($data['to']           ?? 0);
        $content     = $data['content']             ?? '';
        $msgType     = in_array($data['msg_type'] ?? '', ['text','image','file']) ? $data['msg_type'] : 'text';
        $filePath    = $data['file_path']            ?? null;
        $fileName    = $data['file_name']            ?? null;
        $fileSize    = isset($data['file_size']) ? (int)$data['file_size'] : null;
        $thumb       = $data['thumb']               ?? null;
        $clientMsgId = $data['client_msg_id']        ?? null;

        if (!$to) {
            wsLog('ERROR', "handleChat: No receiver specified by user #$uid");
            return;
        }
        if ($content === '' && !$filePath) {
            wsLog('ERROR', "handleChat: Empty message from user #$uid to #$to");
            return;
        }

        // Validate receiver exists
        $recv = $this->db->fetchOne("SELECT id FROM users WHERE id = ?", [$to]);
        if (!$recv) {
            wsLog('ERROR', "handleChat: Receiver #$to not found");
            return;
        }

        // Persist
        try {
            $msgId = (int)$this->db->insert(
                "INSERT INTO messages (sender_id,receiver_id,msg_type,content,file_path,file_name,file_size,thumb,created_at)
                 VALUES (?,?,?,?,?,?,?,?,NOW())",
                [$uid, $to, $msgType, $content, $filePath, $fileName, $fileSize, $thumb]
            );
            wsLog('INFO', "Message saved: #$msgId from user #$uid to #$to");
        } catch (Exception $e) {
            wsLog('ERROR', "Failed to insert message: " . $e->getMessage());
            $this->sendTo($id, ['type' => 'error', 'message' => 'Failed to save message']);
            return;
        }

        $row = $this->db->fetchOne("SELECT m.*, u.name AS sender_name FROM messages m JOIN users u ON u.id=m.sender_id WHERE m.id=?", [$msgId]);
        if (!$row) {
            wsLog('ERROR', "Failed to fetch saved message #$msgId");
            return;
        }

        // Confirm to sender
        $sentPayload = $this->msgPayload($row, 'sent');
        $sentPayload['client_msg_id'] = $clientMsgId;
        $this->sendTo($id, $sentPayload);

        // Deliver to receiver
        $delivPayload = $this->msgPayload($row, 'delivered');
        $delivPayload['client_msg_id'] = $clientMsgId;
        if ($this->sendToUser($to, $delivPayload)) {
            $this->db->query("UPDATE messages SET delivered_at = NOW() WHERE id = ?", [$msgId]);
            // Notify sender of delivery
            $this->sendTo($id, ['type' => 'delivered', 'msg_id' => $msgId]);
        }
    }

    // ── Typing indicator ──────────────────────────────────────
    private function handleTyping(int $id, array $data): void
    {
        $uid = $this->clients[$id]['user_id'] ?? null;
        if (!$uid) return;
        $to = (int)($data['to'] ?? 0);
        if (!$to) return;
        $this->sendToUser($to, ['type' => 'typing', 'from' => $uid]);
    }

    // ── Read receipt ──────────────────────────────────────────
    private function handleRead(int $id, array $data): void
    {
        $uid  = $this->clients[$id]['user_id'] ?? null;
        if (!$uid) return;
        $from = (int)($data['from'] ?? 0);
        if (!$from) return;

        $this->db->query(
            "UPDATE messages SET read_at = NOW() WHERE sender_id = ? AND receiver_id = ? AND read_at IS NULL",
            [$from, $uid]
        );

        $this->sendToUser($from, ['type' => 'read', 'from' => $uid]);
    }

    // ── Presence ─────────────────────────────────────────────
    private function broadcastPresence(int $userId, bool $online): void
    {
        // Find all users who have this user as a contact (either direction)
        $rows = $this->db->fetchAll(
            "SELECT DISTINCT IF(user_id = ?, contact_user_id, user_id) AS peer_id
             FROM contacts
             WHERE user_id = ? OR contact_user_id = ?",
            [$userId, $userId, $userId]
        );

        $payload = [
            'type'      => 'presence',
            'user_id'   => $userId,
            'online'    => $online,
            'last_seen' => date('Y-m-d H:i:s'),
        ];

        foreach ($rows as $r) {
            $this->sendToUser((int)$r['peer_id'], $payload);
        }
    }

    // ── Disconnect ────────────────────────────────────────────
    private function disconnect(int $id): void
    {
        if (!isset($this->clients[$id])) return;

        $uid = $this->clients[$id]['user_id'];

        @fclose($this->clients[$id]['socket']);
        unset($this->clients[$id]);

        if ($uid) {
            unset($this->userSockets[$uid]);
            $this->db->query("UPDATE users SET is_online = 0, last_seen = NOW() WHERE id = ?", [$uid]);
            $this->broadcastPresence($uid, false);
            wsLog('DISC', "User #$uid disconnected");
        } else {
            wsLog('DISC', "Client #$id disconnected (unauthenticated)");
        }
    }

    // ── Periodic tasks ────────────────────────────────────────
    private function periodicTasks(): void
    {
        $now = time();
        if ($now - $this->lastPingAt < $this->pingInterval) return;
        $this->lastPingAt = $now;

        foreach ($this->clients as $id => $c) {
            if (!$c['handshaked']) {
                // Drop clients that didn't complete handshake in 15 s
                if ($now - $c['connected'] > 15) {
                    wsLog('TIMEOUT', "Dropping non-handshaked client #$id");
                    $this->disconnect($id);
                }
                continue;
            }
            // Drop dead connections
            if ($now - $c['last_pong'] > $this->pingTimeout) {
                wsLog('TIMEOUT', "Dropping idle client #$id");
                $this->disconnect($id);
                continue;
            }
            // Send ping
            $this->sendFrame($c['socket'], '', 0x9);
        }

        wsLog('PING', "Active clients: " . count($this->clients));
    }

    // ── Helper: build message payload ────────────────────────
    private function msgPayload(array $row, string $status): array
    {
        return [
            'type'        => 'message',
            'id'          => (int)$row['id'],
            'from'        => (int)$row['sender_id'],
            'to'          => (int)$row['receiver_id'],
            'content'     => $row['content'],
            'msg_type'    => $row['msg_type'],
            'file_path'   => $row['file_path'],
            'file_name'   => $row['file_name'],
            'file_size'   => $row['file_size'] ? (int)$row['file_size'] : null,
            'thumb'       => $row['thumb'],
            'time'        => $row['created_at'],
            'sender_name' => $row['sender_name'] ?? null,
            'status'      => $status,
        ];
    }
}

// ── Entry point ───────────────────────────────────────────────
// Write PID file so server_manager.php can check if running
$pidFile = sys_get_temp_dir() . '/kabootar_ws.pid';
file_put_contents($pidFile, getmypid());

register_shutdown_function(function () use ($pidFile) {
    @unlink($pidFile);
    wsLog('INFO', 'Server stopped');
});

try {
    $srv = new WebSocketServer(WS_BIND_HOST, WS_PORT);
    $srv->run();
} catch (Throwable $e) {
    wsLog('FATAL', $e->getMessage());
    exit(1);
}
