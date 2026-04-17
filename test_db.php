<?php
// ============================================================
//  Test Database Connection & Message Insert
// ============================================================
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';

echo "Testing database connection...\n\n";

try {
    $db = Database::getInstance();
    echo "✅ Database connection successful\n\n";
    
    // Check if tables exist
    $tables = ['users', 'contacts', 'messages'];
    foreach ($tables as $table) {
        $result = $db->fetchOne("SHOW TABLES LIKE '$table'");
        if ($result) {
            echo "✅ Table '$table' exists\n";
        } else {
            echo "❌ Table '$table' NOT FOUND - run install.php\n";
        }
    }
    
    echo "\n";
    
    // Check users
    $users = $db->fetchAll("SELECT id, name, phone FROM users LIMIT 5");
    echo "Users in database: " . count($users) . "\n";
    foreach ($users as $u) {
        echo "  - User #{$u['id']}: {$u['name']} ({$u['phone']})\n";
    }
    
    echo "\n";
    
    // Check messages
    $msgCount = $db->fetchOne("SELECT COUNT(*) as cnt FROM messages");
    echo "Total messages in database: " . $msgCount['cnt'] . "\n";
    
    $recentMsgs = $db->fetchAll("SELECT id, sender_id, receiver_id, msg_type, content, created_at FROM messages ORDER BY created_at DESC LIMIT 5");
    if ($recentMsgs) {
        echo "\nRecent messages:\n";
        foreach ($recentMsgs as $m) {
            $preview = substr($m['content'] ?? '[file]', 0, 50);
            echo "  - Msg #{$m['id']}: {$m['sender_id']} → {$m['receiver_id']} | {$m['msg_type']} | {$preview} | {$m['created_at']}\n";
        }
    } else {
        echo "No messages found in database.\n";
    }
    
    echo "\n✅ Database test completed successfully\n";
    
} catch (Exception $e) {
    echo "❌ ERROR: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
}
