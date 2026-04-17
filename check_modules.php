<?php
// Check if Apache modules are available
echo "<h2>Apache Module Check</h2>";

if (function_exists('apache_get_modules')) {
    $modules = apache_get_modules();
    
    $required = [
        'mod_proxy' => 'Required for proxying',
        'mod_proxy_http' => 'Required for HTTP proxy',
        'mod_proxy_wstunnel' => 'Required for WebSocket proxy',
        'mod_rewrite' => 'Required for URL rewriting',
    ];
    
    echo "<table border='1' cellpadding='10'>";
    echo "<tr><th>Module</th><th>Status</th><th>Purpose</th></tr>";
    
    foreach ($required as $mod => $purpose) {
        $enabled = in_array($mod, $modules);
        $status = $enabled ? '✅ Enabled' : '❌ Disabled';
        $color = $enabled ? 'green' : 'red';
        echo "<tr><td><strong>$mod</strong></td><td style='color:$color'>$status</td><td>$purpose</td></tr>";
    }
    
    echo "</table>";
    
    $wsEnabled = in_array('mod_proxy_wstunnel', $modules);
    
    if (!$wsEnabled) {
        echo "<h3 style='color:red'>⚠️ WebSocket Proxy NOT Available</h3>";
        echo "<p>Your hosting provider does not have <code>mod_proxy_wstunnel</code> enabled.</p>";
        echo "<p><strong>Solution:</strong> Use the long-polling fallback (already implemented).</p>";
    } else {
        echo "<h3 style='color:green'>✅ WebSocket Proxy Available</h3>";
        echo "<p>Your server supports WebSocket proxying.</p>";
    }
    
} else {
    echo "<p style='color:orange'>⚠️ Cannot detect Apache modules (not running as Apache module or function disabled).</p>";
    echo "<p>Try the WebSocket connection. If it fails, use long-polling fallback.</p>";
}

echo "<hr>";
echo "<h3>Next Steps:</h3>";
echo "<ol>";
echo "<li>If WebSocket proxy is NOT available, the app will automatically fall back to long-polling</li>";
echo "<li>Long-polling works through regular HTTP (no special modules needed)</li>";
echo "<li>Messages will still save to database and sync across devices</li>";
echo "</ol>";

// Delete this file after checking
echo "<p><small>Delete this file after checking: <code>check_modules.php</code></small></p>";
?>
