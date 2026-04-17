<?php
// ============================================================
//  Kabootar — WebSocket Server Manager
//  Visit http://chat.test/server_manager.php
//  Protect this page in production (add basic auth or IP lock)
// ============================================================

// ── Simple IP protection (optional) ─────────────────────────
// Uncomment and edit to restrict access:
// $allowed = ['127.0.0.1', '::1'];
// if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', $allowed)) {
//     http_response_code(403); die('Forbidden');
// }

require_once __DIR__ . '/config.php';

$pidFile  = sys_get_temp_dir() . '/kabootar_ws.pid';
$logFile  = sys_get_temp_dir() . '/kabootar_ws.log';
$phpBin   = PHP_BINARY ?: 'php';
$script   = __DIR__ . '/websocket_server.php';

function isRunning(string $pidFile): bool {
    if (!file_exists($pidFile)) return false;
    $pid = (int)file_get_contents($pidFile);
    if ($pid <= 0) return false;
    if (function_exists('posix_kill')) return posix_kill($pid, 0);
    // Fallback: check /proc
    return file_exists("/proc/$pid");
}

function startServer(string $phpBin, string $script, string $logFile): int|false {
    if (function_exists('proc_open')) {
        $desc = [['file', '/dev/null', 'r'], ['file', $logFile, 'a'], ['file', $logFile, 'a']];
        $proc = proc_open(escapeshellarg($phpBin) . ' ' . escapeshellarg($script), $desc, $pipes);
        if ($proc) {
            $status = proc_get_status($proc);
            proc_close($proc);
            return $status['pid'] ?? false;
        }
    } elseif (function_exists('shell_exec')) {
        $cmd = escapeshellarg($phpBin) . ' ' . escapeshellarg($script) . ' >> ' . escapeshellarg($logFile) . ' 2>&1 &';
        shell_exec($cmd);
        sleep(1);
        // Try to get PID from pidfile
        if (file_exists(sys_get_temp_dir() . '/kabootar_ws.pid')) {
            return (int)file_get_contents(sys_get_temp_dir() . '/kabootar_ws.pid');
        }
        return -1;
    }
    return false;
}

function stopServer(string $pidFile): bool {
    if (!file_exists($pidFile)) return false;
    $pid = (int)file_get_contents($pidFile);
    if ($pid <= 0) return false;
    if (function_exists('posix_kill')) {
        posix_kill($pid, SIGTERM);
        sleep(1);
        if (posix_kill($pid, 0)) posix_kill($pid, SIGKILL);
        @unlink($pidFile);
        return true;
    }
    @unlink($pidFile);
    return false;
}

$action  = $_POST['action'] ?? '';
$message = '';
$msgType = 'info';

if ($action === 'start') {
    if (isRunning($pidFile)) {
        $message = 'Server is already running.';
        $msgType = 'warning';
    } else {
        $pid = startServer($phpBin, $script, $logFile);
        if ($pid !== false) {
            sleep(1);
            if (isRunning($pidFile)) {
                $message = "✅ Server started successfully! (PID: $pid)";
                $msgType = 'success';
            } else {
                $message = "⚠️ Start command sent but server may not be running. Check the log below. Make sure PHP exec functions are enabled on your host.";
                $msgType = 'warning';
            }
        } else {
            $message = "❌ Cannot start server — exec/proc_open functions are disabled. Use a cron job instead (see below).";
            $msgType = 'error';
        }
    }
} elseif ($action === 'stop') {
    if (stopServer($pidFile)) {
        $message = '🛑 Stop signal sent.';
        $msgType = 'warning';
    } else {
        $message = 'Server was not running or could not be stopped.';
        $msgType = 'info';
    }
} elseif ($action === 'clear_log') {
    file_put_contents($logFile, '');
    $message = 'Log cleared.';
}

$running  = isRunning($pidFile);
$pid      = $running && file_exists($pidFile) ? (int)file_get_contents($pidFile) : 0;
$logLines = file_exists($logFile) ? array_slice(file($logFile), -50) : [];
$logHtml  = htmlspecialchars(implode('', $logLines) ?: '(empty)');
$canExec  = function_exists('proc_open') || function_exists('shell_exec');
$phpVer   = PHP_VERSION;
$port     = WS_PORT;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Kabootar — Server Manager</title>
<style>
  *{box-sizing:border-box;margin:0;padding:0}
  body{font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;background:#f0f2f5;color:#333;font-size:14px}
  .container{max-width:860px;margin:30px auto;padding:0 20px}
  h1{font-size:22px;margin-bottom:4px;color:#111}
  .subtitle{color:#888;font-size:14px;margin-bottom:24px}
  .card{background:#fff;border-radius:12px;padding:24px;margin-bottom:20px;box-shadow:0 2px 8px rgba(0,0,0,.08)}
  .card h2{font-size:16px;font-weight:600;margin-bottom:16px;color:#222}
  .status-badge{display:inline-flex;align-items:center;gap:6px;padding:6px 14px;border-radius:20px;font-size:13px;font-weight:600}
  .status-badge.running{background:#e8f8ed;color:#2e7d32}
  .status-badge.stopped{background:#fde8e8;color:#c62828}
  .status-badge::before{content:'';width:8px;height:8px;border-radius:50%;background:currentColor}
  .btn{padding:10px 20px;border:none;border-radius:8px;font-size:14px;font-weight:600;cursor:pointer;transition:.15s}
  .btn-green{background:#4caf50;color:#fff}.btn-green:hover{background:#43a047}
  .btn-red{background:#f44336;color:#fff}.btn-red:hover{background:#e53935}
  .btn-gray{background:#e0e0e0;color:#555}.btn-gray:hover{background:#d5d5d5}
  .btn-actions{display:flex;gap:10px;margin-top:16px;flex-wrap:wrap}
  .alert{padding:10px 16px;border-radius:8px;font-size:13px;margin-bottom:16px}
  .alert.success{background:#e8f8ed;color:#2e7d32;border:1px solid #b9e4c2}
  .alert.warning{background:#fff3e0;color:#e65100;border:1px solid #ffcc80}
  .alert.error  {background:#fde8e8;color:#c62828;border:1px solid #f8c4c4}
  .alert.info   {background:#e8f4fd;color:#0d47a1;border:1px solid #90caf9}
  .info-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}
  .info-item{background:#f8f9fa;border-radius:8px;padding:12px}
  .info-label{font-size:12px;color:#888;margin-bottom:4px}
  .info-value{font-size:14px;font-weight:600;color:#111}
  pre{background:#1e2733;color:#c5d2dd;padding:16px;border-radius:8px;font-size:12px;line-height:1.6;max-height:300px;overflow-y:auto;white-space:pre-wrap;word-break:break-all}
  .cron-box{background:#f8f9fa;border:1px solid #e0e0e0;border-radius:8px;padding:14px;font-family:monospace;font-size:13px;color:#333;word-break:break-all;margin:10px 0}
  .step{display:flex;gap:12px;margin-bottom:14px}
  .step-num{width:24px;height:24px;background:#2AABEE;color:#fff;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;flex-shrink:0;margin-top:2px}
  .step-text{flex:1;line-height:1.5}
  code{background:#f0f2f5;padding:2px 6px;border-radius:4px;font-size:12px}
  @media(max-width:600px){.info-grid{grid-template-columns:1fr}}
</style>
</head>
<body>
<div class="container">
  <h1>🔧 Kabootar Server Manager</h1>
  <p class="subtitle">Manage the WebSocket server process</p>

  <?php if ($message): ?>
  <div class="alert <?= $msgType ?>"><?= htmlspecialchars($message) ?></div>
  <?php endif; ?>

  <!-- Status -->
  <div class="card">
    <h2>Server Status</h2>
    <span class="status-badge <?= $running ? 'running' : 'stopped' ?>">
      <?= $running ? "Running (PID: $pid)" : 'Stopped' ?>
    </span>
    <form method="POST">
      <div class="btn-actions">
        <?php if (!$running): ?>
          <button name="action" value="start" class="btn btn-green" <?= $canExec ? '' : 'disabled title="exec functions disabled"' ?>>
            ▶ Start Server
          </button>
        <?php else: ?>
          <button name="action" value="stop" class="btn btn-red">⏹ Stop Server</button>
        <?php endif; ?>
        <a href="" class="btn btn-gray">↻ Refresh</a>
      </div>
    </form>
    <?php if (!$canExec): ?>
    <p style="margin-top:12px;color:#e65100;font-size:13px">
      ⚠ <strong>exec/proc_open</strong> functions are disabled. Use the cron job method below to start the server.
    </p>
    <?php endif; ?>
  </div>

  <!-- Info -->
  <div class="card">
    <h2>Configuration</h2>
    <div class="info-grid">
      <div class="info-item"><div class="info-label">PHP Version</div><div class="info-value"><?= esc($phpVer) ?></div></div>
      <div class="info-item"><div class="info-label">WebSocket Port</div><div class="info-value"><?= $port ?></div></div>
      <div class="info-item"><div class="info-label">PHP Binary</div><div class="info-value"><?= esc($phpBin) ?></div></div>
      <div class="info-item"><div class="info-label">PID File</div><div class="info-value"><?= esc($pidFile) ?></div></div>
    </div>
  </div>

  <!-- Cron Job Instructions -->
  <div class="card">
    <h2>📋 Setting Up via cPanel Cron Job (Recommended)</h2>
    <p style="color:#666;margin-bottom:16px;line-height:1.6">
      Since you don't have SSH, set up a cron job in cPanel to keep the WebSocket server running 24/7.
      The server will auto-restart if it stops.
    </p>

    <div class="step">
      <div class="step-num">1</div>
      <div class="step-text">In cPanel, go to <strong>Cron Jobs</strong> (under Advanced)</div>
    </div>
    <div class="step">
      <div class="step-num">2</div>
      <div class="step-text">Set it to run <strong>every minute</strong> (select "* * * * *")</div>
    </div>
    <div class="step">
      <div class="step-num">3</div>
      <div class="step-text">
        Paste this command (replace path with your real path):
        <div class="cron-box"><?= esc($phpBin) ?> <?= esc($script) ?> >> <?= esc($logFile) ?> 2>&1 &</div>
        <small style="color:#888">Or use this keep-alive version that only starts if not running:</small>
        <div class="cron-box">pgrep -f websocket_server.php || <?= esc($phpBin) ?> <?= esc($script) ?> >> <?= esc($logFile) ?> 2>&1 &</div>
      </div>
    </div>
    <div class="step">
      <div class="step-num">4</div>
      <div class="step-text">Click <strong>Add New Cron Job</strong> and wait up to 1 minute for it to start</div>
    </div>

    <p style="margin-top:8px;color:#888;font-size:13px">
      💡 To find your PHP binary path, check cPanel → <strong>Select PHP Version</strong> or ask your host.
      Common paths: <code>/usr/local/bin/php</code> or <code>/usr/bin/php8.4</code>
    </p>
  </div>

  <!-- Log -->
  <div class="card">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px">
      <h2 style="margin:0">Server Log (last 50 lines)</h2>
      <form method="POST" style="margin:0">
        <button name="action" value="clear_log" class="btn btn-gray" style="padding:6px 14px;font-size:13px">Clear</button>
      </form>
    </div>
    <pre><?= $logHtml ?></pre>
  </div>

  <p style="text-align:center;color:#aaa;font-size:12px;margin-bottom:30px">
    Kabootar v<?= APP_VER ?> — <a href="/" style="color:#2AABEE">Open App</a>
  </p>
</div>
</body>
</html>
<?php function esc(string $s): string { return htmlspecialchars($s, ENT_QUOTES); } ?>
