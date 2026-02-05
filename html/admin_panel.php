<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin_login.php');
    exit();
}

include_once 'functions.php';
define('SVX_CONF','/etc/svxlink/svxreflector.conf');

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
            $active[] = !str_starts_with($trim,'#');
            $users[] = ltrim($trim,'#');
        }

        if ($mode==='passwords' && str_contains($trim,'=')) {
            [$pseudo, $realpw] = explode('=', $trim, 2);
            $pseudoMap[trim($pseudo)] = trim($realpw);
        }
    }

    $result=[];
    foreach ($users as $idx => $line) {
        if (str_contains($line,'=')) {
            [$call,$pseudo]=explode('=',$line,2);
            $call=trim($call);
            $pseudo=trim($pseudo);
        } else {
            $call=trim($line);
            $pseudo=strtolower($call);
        }
        $realpw=$pseudoMap[$pseudo]??'';
        $result[]= ['callsign'=>$call,'password'=>$realpw,'active'=>$active[$idx]??false,'pseudo'=>$pseudo];
    }
    return $result;
}

$users = readConfig();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>SVXReflector  Panneau d'Administration</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<header>
    <h1>SVXReflector Panneau d'Administration</h1>
    <a href="new_callsign.php" class="info-link">Addition Nouvel Indicatif</a>
    <a href="manage_users.php" class="info-link">Effacer Un Indicatif</a>
    <a href="logout.php" class="info-link">Logout</a>
</header>


<div class="user-form">
    <div style="text-align:center; margin-bottom:20px;">
    <button id="restartBtn">Redemarrer SvxReflector</button>
    </div>
    <h2>Utilseurs Existants</h2>
    <table class="users-list">
        <thead>
            <tr>
                <th>Indicatif</th>
                <th>Mot-pass</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
        <?php if (!empty($users)): ?>
            <?php foreach ($users as $user): ?>
            <tr>
                <td><?= htmlspecialchars($user['callsign']) ?></td>
                <td><?= htmlspecialchars($user['password']) ?></td>
                <td><?= $user['active'] ? 'ACTIVE' : 'INACTIVE' ?></td>
                <td>
                    <form method="post" action="toggle_user.php" style="display:inline">
                        <input type="hidden" name="callsign" value="<?= htmlspecialchars($user['callsign']) ?>">
                        <input type="hidden" name="action" value="<?= $user['active'] ? 'deactivate' : 'activate' ?>">
                        <button type="submit"><?= $user['active'] ? 'Deactivate' : 'Activate' ?></button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr><td colspan="4">No users found</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<script>
document.getElementById('restartBtn').addEventListener('click', async () => {
    if (!confirm("Are you sure you want to restart SVXReflector?")) return;

    try {
        const resp = await fetch('restart_svx.php', {
            method: 'POST'
        });
        const text = await resp.text();
        alert(text);
    } catch (err) {
        alert("Error restarting service: " + err);
    }
});
</script>

</body>
</html>
