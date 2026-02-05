<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin_login.php');
    exit();
}

include_once 'functions.php'; // for generate_random_password()
define('SVX_CONF','/etc/svxlink/svxreflector.conf');

$message = '';
$addedCallsign = '';
$generatedPassword = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $callsign = strtoupper(trim($_POST['callsign'] ?? ''));

    if (!$callsign || !preg_match('/^[A-Z0-9-]+$/', $callsign)) {
        $message = "Invalid callsign format.";
    } else {
        // Read existing config
        $lines = file(SVX_CONF, FILE_IGNORE_NEW_LINES);
        $users = [];
        $mode = '';
        foreach ($lines as $line) {
            $trim = trim($line);
            if ($trim === '[USERS]') { $mode = 'users'; continue; }
            if ($trim === '[PASSWORDS]') { $mode = 'passwords'; continue; }
            if (empty($trim) || str_starts_with($trim,'[')) { $mode = ''; continue; }

            if ($mode === 'users' && !str_starts_with($trim,'#')) {
                $parts = explode('=',$trim,2);
                $users[] = trim($parts[0]);
            }
        }

        if (in_array($callsign, $users)) {
            $message = "Callsign $callsign already exists.";
        } else {
            // Generate pseudo password: lowercase callsign + 4 random letters
            $pseudo = strtolower($callsign) . substr(str_shuffle('abcdefghijklmnopqrstuvwxyz'),0,4);
            // Generate real password 13 alphanumeric
            $realpw = generate_random_password(13);

            // Backup config
            $timestamp = date('Ymd_His');
            copy(SVX_CONF, SVX_CONF.'.bak.'.$timestamp);

            // Insert in USERS section before [PASSWORDS]
            $newLines = [];
            $mode = '';
            $insertedUser = false;
            $insertedPassword = false;
            foreach ($lines as $line) {
                if (trim($line) === '[PASSWORDS]' && !$insertedUser) {
                    $newLines[] = "$callsign=$pseudo"; // add user line before [PASSWORDS]
                    $insertedUser = true;
                }
                $newLines[] = $line;
            }

            // If [PASSWORDS] section exists, insert password after it
            $lines = $newLines;
            $newLines = [];
            $mode = '';
            foreach ($lines as $line) {
                $trim = trim($line);
                if ($trim === '[PASSWORDS]') { $mode = 'passwords'; $newLines[] = $line; continue; }
                $newLines[] = $line;
                if ($mode === 'passwords' && !$insertedPassword) {
                    $newLines[] = "$pseudo=\"$realpw\"";
                    $insertedPassword = true;
                }
            }

            file_put_contents(SVX_CONF, implode("\n",$newLines));

            $message = "Callsign $callsign added successfully. SVXReflector has been automatically restarted.";
            $addedCallsign = $callsign;
            $generatedPassword = $realpw;

            // Optionally restart svxreflector (if permitted)
            shell_exec('systemctl restart svxreflector 2>&1');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Addition Nouvel Indicatif - SVXReflector</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<header>
    <h1>Addition Nouvel Indicatif</h1>
    <a href="admin_panel.php" class="info-link">Retour au Panneaux d'Admin</a>
    <a href="index.php" class="info-link">Tableau de Bord</a>
</header>

<div class="user-form">
    <?php if($message): ?>
        <p style="color:white; font-weight:bold;"><?= htmlspecialchars($message) ?></p>
        <?php if($addedCallsign): ?>
            <p>Indicatif: <strong><?= htmlspecialchars($addedCallsign) ?></strong></p>
            <p>Mot-Pass: <strong><?= htmlspecialchars($generatedPassword) ?></strong></p>
        <?php endif; ?>
        <p>
            <a href="new_callsign.php" style="color:white;">Addition d'un autre Indicatif</a> |
            <a href="admin_panel.php" style="color:white;">Retour au Panneaux d'Admin</a> |
            <a href="index.php" style="color:white;">Dashboard</a>
        </p>
    <?php else: ?>
        <form method="post">
            <label>Indicatif (lettres, chiffres, tiret):</label><br>
            <input type="text" name="callsign" required style="text-transform:uppercase" oninput="this.value = this.value.toUpperCase();">
            <br><br>
            <button type="submit">Addition de l'Indicatif</button>
            &nbsp; <a href="admin_panel.php">Cancel</a>
        </form>
    <?php endif; ?>
</div>
</body>
</html>


