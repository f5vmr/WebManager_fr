<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    http_response_code(403);
    exit('Not authorized');
}

// Restart the service
$output = null;
$return_var = null;
exec('sudo systemctl restart svxreflector.service 2>&1', $output, $return_var);

if ($return_var === 0) {
    echo "Service redemarré avec succès";
} else {
    echo "Error restarting service: " . implode("\n", $output);
}
