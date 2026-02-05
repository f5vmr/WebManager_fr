<?php
// ============================
// Admin Utilsateurs Configuration
// ============================
// Uniquement ces indicatifs sont valids. Le mots-pass commence vide.
$ADMIN_USERS = [
    'F4ABC' => '',
    'F5XYZ' => '',
    '' => ''
];

// ============================
// Logging function
// ============================
function logAdminAction($username, $action) {
    $logFile = __DIR__ . '/admin.log';
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'CLI';
    $entry = sprintf("[%s] - %s - %s - %s\n", date('Y-m-d H:i:s'), $ip, $username, $action);
    file_put_contents($logFile, $entry, FILE_APPEND);
}

// ============================
// enregtration de mot-pass au config.php
// ============================
function setAdminPassword($username, $passwordHash) {
    global $ADMIN_USERS;
    $ADMIN_USERS[$username] = $passwordHash;

    // Start building new config content
    $lines = ["<?php", "// ============================", "// Admin Users Configuration", "// ============================"];
    $lines[] = '$ADMIN_USERS = [';
    foreach ($ADMIN_USERS as $user => $hash) {
        // single quotes to avoid $-parsing issues
        $lines[] = "    '{$user}' => '{$hash}',";
    }
    $lines[] = "];\n";
    
    // Append the rest of the file (logging function)
    $lines[] = "// ============================";
    $lines[] = "// Logging function";
    $lines[] = "// ============================";
    $lines[] = file_get_contents(__FILE__, false, null, strpos(file_get_contents(__FILE__), "// ============================\n// Logging function"));

    // Write safely back to config.php
    file_put_contents(__FILE__, implode("\n", $lines));
}

