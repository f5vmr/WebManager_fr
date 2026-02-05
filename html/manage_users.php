<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin_login.php');
    exit();
}

define('SVX_CONF','/etc/svxlink/svxreflector.conf');

$msg = '';
$stage = 'input'; // input, confirm, done
$callsign = '';
$pseudo = '';
$realpw = '';

// --- Helpers ---
function readConfig() {
    $lines = file(SVX_CONF, FILE_IGNORE_NEW_LINES);
    $users = [];
    $pseudoMap = [];
    $active = [];
    $mode = '';

    foreach ($lines as $line) {
        $trim = trim($line);
        if ($trim === '[USERS]') { $mode='users'; continue; }
        if ($trim === '[PASSWORDS]') { $mode='passwords'; continue; }
        if (empty($trim) || str_starts_with($trim,'[')) { $mode=''; continue; }

        if ($mode==='users') {
            $users[] = ltrim($trim,'#');
        }

        if ($mode==='passwords' && str_contains($trim,'=')) {
            [$pseudo, $realpw] = explode('=', $trim, 2);
            $pseudoMap[trim($pseudo)] = trim($realpw);
        }
    }

    $result=[];
    foreach ($users as $line) {
        if (str_contains($line,'=')) {
            [$call,$ps]=explode('=',$line,2);
            $call=trim($call);
            $ps=trim($ps);
        } else {
            $call=trim($line);
            $ps=strtolower($call);
        }
        $result[$call]=['pseudo'=>$ps, 'password'=>$pseudoMap[$ps] ?? ''];
    }
    return $result;
}

function backupConfig() {
    $timestamp = date('Ymd_His');
    $backup = SVX_CONF.'.bak.'.$timestamp;
    copy(SVX_CONF, $backup);
}

// --- Handle POST ---
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $callsign = strtoupper(trim($_POST['callsign'] ?? ''));
    $action = $_POST['action'] ?? '';

    $users = readConfig();

    if ($action === 'verify') {
        if (!$callsign || !isset($users[$callsign])) {
            $msg = "Callsign $callsign not found!";
        } else {
            // Present confirmation
            $pseudo = $users[$callsign]['pseudo'];
            $realpw = $users[$callsign]['password'];
            $stage = 'confirm';
        }
    }

    if ($action === 'delete') {
        // Remove from config
        backupConfig();
        $lines = file(SVX_CONF, FILE_IGNORE_NEW_LINES);
        $mode = '';
        $newLines = [];
        foreach ($lines as $line) {
            $trim = trim($line);
            if ($trim === '[USERS]') { $mode='users'; $newLines[]=$line; continue; }
            if ($trim === '[PASSWORDS]') { $mode='passwords'; $newLines[]=$line; continue; }
            if (empty($trim) || str_starts_with($trim,'[')) { $newLines[]=$line; $mode=''; continue; }

            if ($mode==='users') {
                $lineCallsign = ltrim($line,'#');
                if (!str_starts_with($lineCallsign,$callsign.'=')) {
                    $newLines[]=$line;
                }
            } elseif ($mode==='passwords') {
                if (!str_starts_with($trim,$pseudo.'=')) {
                    $newLines[]=$line;
                }
            } else {
                $newLines[]=$line;
            }
        }

        file_put_contents(SVX_CONF, implode("\n",$newLines));

        // Restart SvxReflector (button equivalent)
        shell_exec('systemctl restart svxreflector');

        $msg = "Callsign $callsign removed successfully. SvxReflector restarted.";
        $stage = 'done';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manage Users - SVXReflector</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<header>
    <h1>Manage Users</h1>
    <a href="admin_panel.php" class="info-link">Admin Panel</a>
    <a href="index.php" class="info-link">Dashboard</a>
</header>

<div class="user-form">
<?php if ($msg): ?>
    <p style="color:purple; font-weight:bold;"><?= htmlspecialchars($msg) ?></p>
<?php endif; ?>

<?php if ($stage==='input'): ?>
    <form method="post">
        <label>Callsign to remove:</label><br>
        <input type="text" name="callsign" required 
               style="text-transform:uppercase" 
               oninput="this.value=this.value.toUpperCase();">
        <br><br>
        <button type="submit" name="action" value="verify">Verify</button>
        &nbsp; <a href="admin_panel.php">Cancel</a>
    </form>
<?php elseif ($stage==='confirm'): ?>
    <p>Are you sure you want to remove the following callsign?</p>
    <ul>
        <li><strong>Indicatif:</strong> <?= htmlspecialchars($callsign) ?></li>
        <li><strong>Pseudo mot-pass:</strong> <?= htmlspecialchars($pseudo) ?></li>
        <li><strong>Actuel mot-pass:</strong> <?= htmlspecialchars($realpw) ?></li>
    </ul>
    <form method="post">
        <input type="hidden" name="callsign" value="<?= htmlspecialchars($callsign) ?>">
        <input type="hidden" name="action" value="delete">
        <button type="submit">Confirm Deletion</button>
        &nbsp; <a href="manage_users.php">Cancel</a>
    </form>
<?php elseif ($stage==='done'): ?>
    <div style="text-align:center;">
        <p><?= htmlspecialchars($msg) ?></p>
        <a href="admin_panel.php" class="info-link">Retour to Panneaux d'Admin </a> |
        <a href="index.php" class="info-link">Tableau de Bord</a> |
        <a href="manage_users.php" class="info-link">Manage un autre Indicatif</a>
    </div>
<?php endif; ?>
</div>
</body>
</html>
