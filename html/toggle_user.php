<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin_login.php');
    exit();
}

define('SVX_CONF','/etc/svxlink/svxreflector.conf');

$callsign = $_POST['callsign'] ?? '';
$action = $_POST['action'] ?? '';

if (!$callsign || !in_array($action, ['activate','deactivate'])) {
    $_SESSION['msg'] = 'Invalid request';
    header('Location: admin_panel.php');
    exit();
}

// Backup config
$timestamp = date('Ymd_His');
$backup = SVX_CONF.'.bak.'.$timestamp;
copy(SVX_CONF, $backup);

// Read config
$lines = file(SVX_CONF, FILE_IGNORE_NEW_LINES);
$mode = '';
foreach ($lines as $i => $line) {
    $trim = trim($line);
    if ($trim === '[USERS]') { $mode='users'; continue; }
    if ($trim === '[PASSWORDS]') { $mode=''; continue; }
    if (empty($trim) || str_starts_with($trim,'[')) { $mode=''; continue; }

    if ($mode === 'users') {
        $lineCallsign = ltrim($line,'#');
        if (str_starts_with($lineCallsign, $callsign.'=')) {
            // Toggle line
            if ($action === 'activate') {
                $lines[$i] = ltrim($line, '#'); // Remove leading #
            } else {
                if ($line[0] !== '#') {
                    $lines[$i] = '#'.$line; // Add leading #
                }
            }
            break;
        }
    }
}

// Write updated config
file_put_contents(SVX_CONF, implode("\n", $lines));

// Flash message
$_SESSION['msg'] = ucfirst($action)."d $callsign successfully";
header('Location: admin_panel.php');
exit();
