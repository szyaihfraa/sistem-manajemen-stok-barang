<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

if (current_user()) {
    redirect('index.php');
}

function account_is_active(array $acc): bool
{
    if (array_key_exists('aktif', $acc)) {
        $val = $acc['aktif'];
        if (is_bool($val)) {
            return $val;
        }
        if (is_int($val) || is_float($val)) {
            return (int) $val === 1;
        }
        $norm = strtolower(trim((string) $val));
        return in_array($norm, ['1', 'true', 't', 'yes', 'y', 'aktif', 'active'], true);
    }

    if (array_key_exists('status', $acc)) {
        $status = strtolower(trim((string) $acc['status']));
        return in_array($status, ['aktif', 'active', 'enabled'], true);
    }

    return true;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $secret   = (string) ($_POST['secret'] ?? '');

    if ($username === '' || $secret === '') {
        flash_set('warning', 'ID/Username dan Password/Kode Akses wajib diisi.');
        redirect('login.php');
    }

    $accounts = accounts_store($pdo ?? null);
    $acc = $accounts[$username] ?? null;
    $matchedKey = is_array($acc) ? $username : null;

    if (!is_array($acc)) {
        $needle = strtolower($username);
        foreach ($accounts as $k => $row) {
            if (!is_array($row)) {
                continue;
            }
            $rowUser = strtolower(trim((string) ($row['username'] ?? $k)));
            if ($rowUser === $needle) {
                $acc = $row;
                $matchedKey = (string) $k;
                break;
            }
        }
    }

    $hash = is_array($acc) ? (string) ($acc['secret_hash'] ?? '') : '';

    if (!is_array($acc) || $hash === '' || !password_verify($secret, $hash)) {
        flash_set('error', 'ID/Username atau Password/Kode Akses tidak valid.');
        redirect('login.php');
    }

    if (!account_is_active($acc)) {
        flash_set('error', 'Akun ini sedang dinonaktifkan. Hubungi Owner untuk mengaktifkan kembali.');
        redirect('login.php');
    }

    if (password_needs_rehash($hash, PASSWORD_DEFAULT) && $matchedKey !== null) {
        if (isset($_SESSION['accounts'][$matchedKey]) && is_array($_SESSION['accounts'][$matchedKey])) {
            $_SESSION['accounts'][$matchedKey]['secret_hash'] = password_hash($secret, PASSWORD_DEFAULT);
        }
    }

    $resolvedUsername = (string) ($acc['username'] ?? $matchedKey ?? $username);
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'username'   => $resolvedUsername,
        'role'       => (string) ($acc['role'] ?? 'staff'),
        'id_pegawai' => isset($acc['id_pegawai']) && $acc['id_pegawai'] !== null ? (string) $acc['id_pegawai'] : null,
        'nama'       => (string) ($acc['nama'] ?? $resolvedUsername),
    ];

    flash_set('success', 'Selamat datang, ' . (string) $_SESSION['user']['nama'] . '.');
    redirect('index.php');
}

$flashes = flash_consume();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login • Stok Penjualan</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body { margin:0; min-height:100vh; display:grid; place-items:center; padding:16px; background:#f6f8fa; font-family:system-ui,sans-serif; color:#1f2328; }
        .box { width:100%; max-width:400px; background:#fff; border:1px solid #d0d7de; border-radius:10px; padding:26px; }
        h1 { margin:0 0 6px; font-size:20px; }
        p { margin:0 0 18px; color:#57606a; font-size:13.5px; }
        label { display:block; font-size:13px; font-weight:600; margin-bottom:4px; }
        input { width:100%; padding:9px 11px; border:1px solid #c5cdd5; border-radius:6px; margin-bottom:14px; font-size:14px; }
        button { width:100%; padding:10px; border:0; border-radius:6px; background:#0f172a; color:#fff; font-weight:600; cursor:pointer; }
        button:hover { background:#1e293b; }
        .flash { padding:10px 12px; border-radius:6px; margin-bottom:14px; font-size:13.5px; border:1px solid transparent; }
        .flash-error { background:#ffebe9; color:#82071e; border-color:#ff8182; }
        .flash-success { background:#dafbe1; color:#116329; border-color:#4ac26b; }
        .flash-warning { background:#fff8c5; color:#633c01; border-color:#d4a72c; }
        .flash-info { background:#ddf4ff; color:#0969da; border-color:#54aeff; }
    </style>
</head>
<body>
<div class="box">
    <h1>Stok Penjualan</h1>
    <p>Masuk dengan ID akun Anda. Peran (Owner / Staf) ditentukan otomatis oleh server.</p>
    <?php foreach ($flashes as $f): ?>
        <?php $type = in_array($f['type'] ?? '', ['success', 'error', 'warning', 'info'], true) ? $f['type'] : 'info'; ?>
        <div class="flash flash-<?= h($type) ?>"><?= h($f['message'] ?? '') ?></div>
    <?php endforeach; ?>
    <form method="post" autocomplete="off">
        <label for="username">ID / Username</label>
        <input id="username" name="username" required autofocus placeholder="contoh: syifa123 atau caldero123">
        <label for="secret">Password / Kode Akses</label>
        <input id="secret" name="secret" type="password" required placeholder="Password / Kode Akses">
        <button type="submit">Masuk</button>
    </form>
</div>
</body>
</html>