<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function base_url(string $path = ''): string
{
    $base = '/stok_penjualan';
    $clean = ltrim($path, '/');
    return $clean === '' ? $base . '/' : $base . '/' . $clean;
}

function h(string|int|float|null $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function rupiah(int|float|string|null $amount): string
{
    if ($amount === null || $amount === '') {
        return '-';
    }
    return 'Rp ' . number_format((float) $amount, 0, ',', '.');
}

function fmt_date(?string $date): string
{
    if ($date === null || trim($date) === '') {
        return '-';
    }
    $ts = strtotime($date);
    return $ts === false ? h($date) : date('d-m-Y', $ts);
}

function redirect(string $path): never
{
    $target = (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '/'))
        ? $path
        : base_url($path);
    header('Location: ' . $target);
    exit;
}

function flash_set(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/** @return array<int, array{type: string, message: string}> */
function flash_consume(): array
{
    $msgs = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $msgs;
}

function extract_pg_exception_message(string $raw): ?string
{
    if (preg_match('/ERROR:\s+([^\n]+)/', $raw, $m)) {
        return trim($m[1]);
    }
    return null;
}

function map_db_error(PDOException $e, string $context = 'operasi'): string
{
    $sqlState = (string) (($e->errorInfo[0] ?? null) ?: $e->getCode());
    return match ($sqlState) {
        '23502' => "Ada kolom wajib (NOT NULL) yang masih kosong saat {$context}.",
        '23503' => 'Diblokir (ON DELETE RESTRICT): data masih dipakai di relasi/transaksi lain.',
        '23505' => 'Data duplikat: kode atau nomor unik sudah terdaftar.',
        '23514' => 'Melanggar aturan CHECK constraint di database.',
        '42P01' => "Tabel tidak ditemukan di schema aktif saat {$context}.",
        '42703' => "Nama kolom tidak sesuai dengan skema database saat {$context}.",
        'P0001' => extract_pg_exception_message($e->getMessage()) ?: "Validasi trigger gagal saat {$context}.",
        '22P02' => "Format input tidak valid saat {$context}.",
        default => "Kesalahan database ({$sqlState}) saat {$context}.",
    };
}

function accounts_has_db_table(PDO $pdo): bool
{
    static $cache = null;
    if (is_bool($cache)) {
        return $cache;
    }
    try {
        $st = $pdo->query("SELECT to_regclass('akun_pengguna') IS NOT NULL");
        $cache = (bool) $st->fetchColumn();
    } catch (PDOException) {
        $cache = false;
    }
    return $cache;
}

function accounts_store(?PDO $pdo = null): array
{
    if (!isset($_SESSION['accounts'])) {
        $_SESSION['accounts'] = [
            'syifa123' => [
                'username'    => 'syifa123',
                'secret_hash' => password_hash('owner123', PASSWORD_DEFAULT),
                'role'        => 'owner',
                'id_pegawai'  => null,
                'nama'        => 'Syifa (Owner)',
                'aktif'       => true,
            ],
            'caldero123' => [
                'username'    => 'caldero123',
                'secret_hash' => password_hash('staf123', PASSWORD_DEFAULT),
                'role'        => 'staff',
                'id_pegawai'  => 'G01',
                'nama'        => 'Caldero',
                'aktif'       => true,
            ],
            'nina123' => [
                'username'    => 'nina123',
                'secret_hash' => password_hash('staf123', PASSWORD_DEFAULT),
                'role'        => 'staff',
                'id_pegawai'  => 'G02',
                'nama'        => 'Nina',
                'aktif'       => true,
            ],
        ];
    }

    if ($pdo instanceof PDO && accounts_has_db_table($pdo)) {
        try {
            $stmt = $pdo->query("
                SELECT username, secret_hash, role, id_pegawai, nama, aktif
                FROM akun_pengguna
                ORDER BY username
            ");
            $rows = $stmt->fetchAll();
            if ($rows) {
                $dbAccounts = [];
                foreach ($rows as $r) {
                    $uname = strtolower(trim((string) $r['username']));
                    $aktifRaw = $r['aktif'];
                    $aktif = is_bool($aktifRaw)
                        ? $aktifRaw
                        : in_array(strtolower((string) $aktifRaw), ['1', 't', 'true', 'yes', 'y'], true);

                    $dbAccounts[$uname] = [
                        'username'    => $uname,
                        'secret_hash' => (string) $r['secret_hash'],
                        'role'        => (string) $r['role'],
                        'id_pegawai'  => $r['id_pegawai'] !== null ? (string) $r['id_pegawai'] : null,
                        'nama'        => (string) $r['nama'],
                        'aktif'       => $aktif,
                    ];
                }
                $_SESSION['accounts'] = $dbAccounts;
                return $dbAccounts;
            }
        } catch (PDOException) {
            // Fallback ke store sesi jika query gagal.
        }
    }

    return $_SESSION['accounts'];
}

function current_user(?PDO $pdo = null): ?array
{
    $user = $_SESSION['user'] ?? null;
    if (!is_array($user)) {
        return null;
    }

    $uname = strtolower(trim((string) ($user['username'] ?? '')));
    if ($uname === '') {
        return $user;
    }

    $accounts = accounts_store($pdo);
    if (isset($accounts[$uname]) && empty($accounts[$uname]['aktif'])) {
        unset($_SESSION['user']);
        return null;
    }

    return $user;
}

function require_login(?PDO $pdo = null): array
{
    $user = current_user($pdo);
    if (!$user) {
        flash_set('warning', 'Silakan login terlebih dahulu atau akun Anda sedang dinonaktifkan.');
        redirect('login.php');
    }
    return $user;
}

/** @param string[] $roles */
function require_role(array $roles, ?PDO $pdo = null): array
{
    $user = require_login($pdo);
    if (!in_array($user['role'], $roles, true)) {
        flash_set('error', 'Akses ditolak: halaman ini khusus untuk peran ' . implode('/', $roles) . '.');
        redirect('index.php');
    }
    return $user;
}

function is_owner(?PDO $pdo = null): bool
{
    return (current_user($pdo)['role'] ?? '') === 'owner';
}

function barang_has_relations(PDO $pdo, string $kode): bool
{
    $sql = "SELECT (
        EXISTS (SELECT 1 FROM pemasok_barang WHERE kodebarang = :k)
        OR EXISTS (SELECT 1 FROM detail_penerimaan WHERE kodebarang = :k)
        OR EXISTS (SELECT 1 FROM detail_penyesuaian_stok WHERE kodebarang = :k)
        OR EXISTS (SELECT 1 FROM perpindahan_stok WHERE kodebarang = :k)
    )";
    $st = $pdo->prepare($sql);
    $st->execute(['k' => $kode]);
    return (bool) $st->fetchColumn();
}

function pemasok_has_relations(PDO $pdo, int $id): bool
{
    $st = $pdo->prepare("SELECT EXISTS (SELECT 1 FROM pemasok_barang WHERE id_pemasok = :id)");
    $st->execute(['id' => $id]);
    return (bool) $st->fetchColumn();
}

function pegawai_has_relations(PDO $pdo, string $id): bool
{
    $sql = "SELECT (
        EXISTS (SELECT 1 FROM penerimaan_stok WHERE id_pegawai = :id)
        OR EXISTS (SELECT 1 FROM dokumen_penyesuaian WHERE id_pegawai = :id)
        OR EXISTS (SELECT 1 FROM perpindahan_stok WHERE id_pegawai = :id)
    )";
    $st = $pdo->prepare($sql);
    $st->execute(['id' => $id]);
    return (bool) $st->fetchColumn();
}

function layout_header(string $title = 'stok_penjualan', string $active = ''): void
{
    $pdo = $GLOBALS['pdo'] ?? null;
    $user = current_user($pdo instanceof PDO ? $pdo : null);
    $role = $user['role'] ?? 'guest';
    $flashes = flash_consume();
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= h($title) ?> • Stok Penjualan</title>
        <style>
            :root { --bg:#f6f8fa; --card:#fff; --border:#d0d7de; --ink:#1f2328; --muted:#57606a; --navy:#0f172a; --navy-2:#1e293b; --sidebar-ink:#cbd5e1; --sidebar-muted:#94a3b8; }
            *, *::before, *::after { box-sizing: border-box; }
            body { margin:0; font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif; background:var(--bg); color:var(--ink); }
            .topbar { background:var(--navy); color:#fff; padding:12px 20px; display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap; position:sticky; top:0; z-index:20; border-bottom:1px solid rgba(255,255,255,.08); }
            .topbar-left { display:flex; align-items:center; gap:12px; flex-wrap:wrap; }
            .brand { font-weight:700; font-size:15px; }
            .badge { font-size:12px; padding:3px 9px; border-radius:999px; background:var(--navy-2); color:#e2e8f0; }
            .toggle-btn { display:inline-flex; align-items:center; gap:6px; padding:6px 10px; border-radius:6px; border:1px solid #334155; background:var(--navy-2); color:#f8fafc; font-size:13px; cursor:pointer; }
            .toggle-btn:hover { background:#334155; }
            .nav-top { display:flex; gap:14px; flex-wrap:wrap; align-items:center; }
            .nav-top a { color:#cbd5e1; text-decoration:none; padding:6px 2px; font-size:13.5px; border-bottom:2px solid transparent; }
            .nav-top a:hover { color:#fff; }
            .nav-top a.active { color:#fff; font-weight:600; border-bottom-color:#93c5fd; }
            .shell { display:flex; min-height:calc(100vh - 54px); }
            .sidebar { width:240px; background:var(--navy); color:var(--sidebar-ink); border-right:1px solid rgba(255,255,255,.08); padding:16px 12px; flex-shrink:0; transition:margin-left .2s ease; }
            .shell.sidebar-hidden .sidebar { margin-left:-240px; }
            .sb-group { font-size:11px; text-transform:uppercase; letter-spacing:.06em; color:var(--sidebar-muted); margin:14px 8px 6px; font-weight:700; }
            .sb-group:first-child { margin-top:2px; }
            .sb-link { display:block; padding:8px 10px; border-radius:6px; color:var(--sidebar-ink); text-decoration:none; font-size:14px; margin-bottom:2px; border-left:3px solid transparent; }
            .sb-link:hover { background:rgba(255,255,255,.07); color:#fff; }
            .sb-link.active { background:rgba(147,197,253,.14); color:#fff; font-weight:600; border-left-color:#93c5fd; }
            .content { flex:1; max-width:1240px; margin:0 auto; padding:22px 20px; width:100%; }
            .grid-4 { display:grid; grid-template-columns:repeat(auto-fit,minmax(210px,1fr)); gap:14px; margin-bottom:18px; }
            .grid-3 { display:grid; grid-template-columns:repeat(auto-fit,minmax(230px,1fr)); gap:14px; margin-bottom:18px; }
            .grid-2 { display:grid; grid-template-columns:repeat(auto-fit,minmax(320px,1fr)); gap:16px; margin-bottom:18px; }
            .card { background:var(--card); border:1px solid var(--border); border-radius:8px; padding:16px; margin-bottom:16px; }
            .kpi-val { font-size:24px; font-weight:700; margin:6px 0 4px; }
            .muted { color:var(--muted); font-size:13px; }
            table { width:100%; border-collapse:collapse; font-size:13.5px; }
            th, td { border-bottom:1px solid #d8dee4; padding:8px 10px; text-align:left; vertical-align:top; }
            th { background:#f6f8fa; font-weight:600; }
            .btn { display:inline-block; padding:7px 12px; border-radius:6px; border:1px solid var(--navy); background:var(--navy); color:#fff; text-decoration:none; font-size:13px; cursor:pointer; }
            .btn-secondary { background:#fff; color:var(--ink); border-color:var(--border); }
            .btn-danger { background:#cf222e; border-color:#cf222e; }
            .flash { padding:11px 14px; border-radius:8px; margin-bottom:14px; font-size:14px; border:1px solid transparent; }
            .flash-success { background:#dafbe1; border-color:#4ac26b; color:#116329; }
            .flash-error { background:#ffebe9; border-color:#ff8182; color:#82071e; }
            .flash-warning { background:#fff8c5; border-color:#d4a72c; color:#633c01; }
            .flash-info { background:#ddf4ff; border-color:#54aeff; color:#0969da; }
            label { display:block; font-size:13px; font-weight:600; margin-bottom:4px; }
            input, select, textarea { width:100%; padding:8px 10px; border:1px solid #c5cdd5; border-radius:6px; font-size:14px; margin-bottom:10px; }
            .row-gap { display:flex; gap:8px; flex-wrap:wrap; align-items:center; }
            form.inline { display:inline; margin:0; }
            @media (max-width:860px) {
                .shell { flex-direction:column; }
                .sidebar { width:100%; border-right:0; border-bottom:1px solid rgba(255,255,255,.08); }
                .shell.sidebar-hidden .sidebar { display:none; margin-left:0; }
            }
            .nav-top a.btn-logout { display:inline-flex; align-items:center; gap:6px; padding:6px 8px; color:#ff7b72; font-weight:500; }
            .nav-top a.btn-logout:hover { background:rgba(255,123,114,.12); color:#ffa198; }
            .nav-top a.btn-logout svg { width:15px; height:15px; flex-shrink:0; }
        </style>
    </head>
    <body>
    <header class="topbar">
        <div class="topbar-left">
            <?php if ($role === 'owner'): ?>
                <button type="button" class="toggle-btn" id="btnToggleSidebar" aria-label="Sembunyikan/Tampilkan Sidebar">☰ Sidebar</button>
            <?php endif; ?>
            <span class="brand">Stok Penjualan</span>
            <?php if ($user): ?>
                <span class="badge">
                    <?= strtoupper(h($role)) ?> •
                    <?= $role === 'staff' ? h(($user['id_pegawai'] ?? '-') . ' • ' . $user['nama']) : h($user['nama']) ?>
                </span>
            <?php endif; ?>
        </div>
        <?php if ($user): ?>
            <?php if ($role === 'staff'): ?>
                <nav class="nav-top">
                    <a href="<?= h(base_url('index.php')) ?>" class="<?= $active === 'home' ? 'active' : '' ?>">Beranda</a>
                    <a href="<?= h(base_url('transaksi/penerimaan.php')) ?>" class="<?= $active === 'penerimaan' ? 'active' : '' ?>">Penerimaan</a>
                    <a href="<?= h(base_url('transaksi/penyesuaian.php')) ?>" class="<?= $active === 'penyesuaian' ? 'active' : '' ?>">Penyesuaian</a>
                    <a href="<?= h(base_url('transaksi/perpindahan.php')) ?>" class="<?= $active === 'perpindahan' ? 'active' : '' ?>">Perpindahan</a>
                    <a href="<?= h(base_url('laporan/katalog_stok.php')) ?>" class="<?= $active === 'katalog' ? 'active' : '' ?>">Cek Stok</a>
                    <a href="<?= h(base_url('logout.php')) ?>" class="btn-logout" title="Keluar dari sesi">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                        <span>Logout</span>
                    </a>
                </nav>
            <?php else: ?>
                <nav class="nav-top">
                    <a href="<?= h(base_url('logout.php')) ?>" class="btn-logout" title="Keluar dari sesi">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                        <span>Logout</span>
                    </a>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </header>

    <div class="shell" id="appShell">
        <?php if ($role === 'owner'): ?>
            <aside class="sidebar" id="ownerSidebar">
                <div class="sb-group">Ringkasan</div>
                <a class="sb-link <?= $active === 'home' ? 'active' : '' ?>" href="<?= h(base_url('index.php')) ?>">Dashboard Owner</a>

                <div class="sb-group">Master Data</div>
                <a class="sb-link <?= $active === 'barang' ? 'active' : '' ?>" href="<?= h(base_url('master/barang.php')) ?>">Barang</a>
                <a class="sb-link <?= $active === 'pemasok' ? 'active' : '' ?>" href="<?= h(base_url('master/pemasok.php')) ?>">Pemasok & Relasi</a>
                <a class="sb-link <?= $active === 'pegawai' ? 'active' : '' ?>" href="<?= h(base_url('master/pegawai.php')) ?>">Pegawai</a>

                <div class="sb-group">Akses Staf</div>
                <a class="sb-link <?= $active === 'akun_staf' ? 'active' : '' ?>" href="<?= h(base_url('master/akun_staf.php')) ?>">Kelola ID Staf</a>

                <div class="sb-group">Operasional</div>
                <a class="sb-link <?= $active === 'penerimaan' ? 'active' : '' ?>" href="<?= h(base_url('transaksi/penerimaan.php')) ?>">Penerimaan</a>
                <a class="sb-link <?= $active === 'penyesuaian' ? 'active' : '' ?>" href="<?= h(base_url('transaksi/penyesuaian.php')) ?>">Penyesuaian</a>
                <a class="sb-link <?= $active === 'perpindahan' ? 'active' : '' ?>" href="<?= h(base_url('transaksi/perpindahan.php')) ?>">Perpindahan</a>

                <div class="sb-group">Laporan & Rekonsiliasi</div>
                <a class="sb-link <?= $active === 'katalog' ? 'active' : '' ?>" href="<?= h(base_url('laporan/katalog_stok.php')) ?>">Katalog & Margin</a>
                <a class="sb-link <?= $active === 'rekonsiliasi' ? 'active' : '' ?>" href="<?= h(base_url('laporan/rekonsiliasi.php')) ?>">Rekonsiliasi Stok</a>
            </aside>
        <?php endif; ?>

        <main class="content">
            <?php foreach ($flashes as $f): ?>
                <?php $t = in_array($f['type'], ['success','error','warning','info'], true) ? $f['type'] : 'info'; ?>
                <div class="flash flash-<?= h($t) ?>"><?= h($f['message']) ?></div>
            <?php endforeach; ?>
    <?php
}

function layout_footer(): void
{
    ?>
        </main>
    </div>
    <script>
    (function () {
        const shell = document.getElementById('appShell');
        const btn = document.getElementById('btnToggleSidebar');
        if (!shell || !btn) return;
        const KEY = 'stok_sidebar_hidden';
        if (localStorage.getItem(KEY) === '1') {
            shell.classList.add('sidebar-hidden');
        }
        btn.addEventListener('click', function () {
            shell.classList.toggle('sidebar-hidden');
            localStorage.setItem(KEY, shell.classList.contains('sidebar-hidden') ? '1' : '0');
        });
    })();
    </script>
    </body>
    </html>
    <?php
}