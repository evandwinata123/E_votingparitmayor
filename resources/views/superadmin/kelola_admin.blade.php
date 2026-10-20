<?php

use Illuminate\Support\Facades\Auth;

/** Halaman Kelola Admin. @var \Illuminate\Pagination\LengthAwarePaginator $admins @var array $filters @var array $stats */
$currentUser = Auth::user();
$esc = fn ($v) => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
$q = (string) ($filters['q'] ?? '');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kelola Admin - E-Voting Kelurahan Parit Mayor</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <style>
        :root { --green: #1a5c3a; --green-dark: #11422a; --green-soft: #eaf4ed; --yellow: #f5b82e; --yellow-dark: #d99a12; --bg: #f6f8f4; --card: #fff; --border: #e3e9e4; --text: #17251d; --muted: #667085; --danger: #d92d20; --danger-soft: #fef3f2; --success: #027a48; --success-soft: #ecfdf3; --radius: 14px; --sb-width: 250px; }
        * { box-sizing: border-box; }
        body { margin: 0; font: 14px/1.55 "Segoe UI", system-ui, sans-serif; background: var(--bg); color: var(--text); }
        .sb-shell { display: flex; flex-direction: column; min-height: 100vh; transition: margin-left .25s; }
        @media (min-width: 769px) { .sb-shell { margin-left: var(--sb-width); } html.sb-collapsed .sb-shell { margin-left: 74px; } }
        .topbar { position: sticky; top: 0; z-index: 40; display: flex; align-items: center; gap: 16px; padding: 12px 28px; background: #fff; border-bottom: 3px solid var(--yellow); }
        .brand { display: flex; align-items: center; gap: 10px; }
        .logo { width: 38px; height: 38px; display: grid; place-items: center; border-radius: 10px; background: #12432b; color: var(--yellow); font-weight: 800; }
        .brand strong { display: block; line-height: 1.2; }
        .brand small { color: var(--muted); font-size: 11.5px; }
        .main { width: 100%; max-width: 1100px; margin: 0 auto; padding: 22px 28px 48px; }
        .breadcrumb { display: flex; gap: 8px; color: var(--muted); font-size: 13px; margin-bottom: 10px; }
        .breadcrumb a { color: inherit; text-decoration: none; }
        .breadcrumb strong { color: var(--green); }
        .page-head { display: flex; align-items: center; justify-content: space-between; gap: 14px; flex-wrap: wrap; margin-bottom: 18px; }
        .page-head h1 { margin: 0; font-size: 24px; }
        .page-head p { margin: 4px 0 0; color: var(--muted); }
        .btn { display: inline-flex; align-items: center; gap: 8px; padding: 9px 18px; border-radius: 9px; border: 1px solid transparent; font: inherit; font-weight: 700; cursor: pointer; text-decoration: none; }
        .btn-green { background: var(--green); color: #fff; }
        .btn-yellow { background: var(--yellow); color: #3b2a00; }
        .btn-outline { background: #fff; color: #344054; border-color: #d0d5dd; }
        .btn-danger { background: var(--danger); color: #fff; }
        .btn-sm { padding: 7px 12px; font-size: 12.5px; }
        .card { background: var(--card); border: 1px solid var(--border); border-radius: var(--radius); padding: 22px; }
        .alert { display: flex; gap: 12px; padding: 12px 16px; border-radius: 10px; margin-bottom: 16px; }
        .alert-success { background: var(--success-soft); border: 1px solid #a6f4c5; color: #05603a; }
        .input { width: 100%; min-height: 38px; padding: 8px 12px; border: 1px solid #d0d5dd; border-radius: 8px; font: inherit; }
        table { width: 100%; border-collapse: collapse; }
        th { padding: 12px 16px; background: var(--green-soft); color: var(--green); font-size: 12px; text-align: left; border-bottom: 2px solid var(--yellow); white-space: nowrap; }
        td { padding: 12px 16px; border-bottom: 1px solid #f0f3f1; vertical-align: middle; }
        .person { display: flex; align-items: center; gap: 12px; }
        .person-av { width: 36px; height: 36px; display: grid; place-items: center; flex: none; border-radius: 50%; background: var(--green-soft); border: 1px solid #cfe3d5; color: var(--green); font-size: 13px; font-weight: 700; overflow: hidden; }
        .person-av img { width: 100%; height: 100%; object-fit: cover; }
        .row-actions { display: flex; gap: 8px; flex-wrap: wrap; justify-content: flex-end; }
        .searchbar { display: flex; gap: 10px; margin-bottom: 16px; flex-wrap: wrap; }
        .searchbar .input { max-width: 360px; }
        .empty { padding: 28px; text-align: center; color: var(--muted); }
    </style>
</head>
<body>
    <?php echo view('sidebar', ['role' => 'superadmin'])->render(); ?>
    <div class="sb-shell">
        <header class="topbar">
            <div class="brand">
                <span class="logo" aria-hidden="true">EV</span>
                <span><strong>Kelola Admin</strong><small>Super Admin &middot; Parit Mayor</small></span>
            </div>
        </header>
        <main class="main">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <a href="<?php echo route('superadmin.dashboard'); ?>">Beranda</a>
                <span>/</span><strong>Kelola Admin</strong>
            </nav>
            <div class="page-head">
                <div>
                    <h1>Kelola Admin (<?php echo (int) ($stats['total_admin'] ?? 0); ?> akun)</h1>
                    <p>Tambah, ubah, reset password, atau hapus akun admin.</p>
                </div>
                <a class="btn btn-green" href="<?php echo route('superadmin.kelola-admin.create'); ?>">+ Tambah Admin</a>
            </div>
            <?php if (session('success')) : ?>
                <div class="alert alert-success" role="status"><span><?php echo $esc(session('success')); ?></span></div>
            <?php endif; ?>
            <div class="card">
                <form class="searchbar" method="get" action="<?php echo route('superadmin.kelola-admin'); ?>">
                    <input type="text" name="q" class="input" placeholder="Cari nama / NIK / email / no HP..." value="<?php echo $esc($q); ?>">
                    <button type="submit" class="btn btn-outline">Cari</button>
                    <?php if ($q !== '') : ?><a class="btn btn-outline" href="<?php echo route('superadmin.kelola-admin'); ?>">Reset</a><?php endif; ?>
                </form>
                <?php if ($admins->isEmpty()) : ?>
                    <p class="empty">Belum ada akun admin. Klik <strong>Tambah Admin</strong> untuk membuat akun pertama.</p>
                <?php else : ?>
                    <div style="overflow-x: auto;">
                    <table>
                        <thead><tr><th>Admin</th><th>NIK</th><th>Kontak</th><th style="text-align: right;">Aksi</th></tr></thead>
                        <tbody>
                        <?php foreach ($admins as $a) : ?>
                            <tr>
                                <td><div class="person">
                                    <span class="person-av" aria-hidden="true"><?php if ($a->foto_url) : ?><img src="<?php echo $esc($a->foto_url); ?>" alt=""><?php else : ?><?php echo $esc(mb_strtoupper(mb_substr($a->name, 0, 2))); ?><?php endif; ?></span>
                                    <span><strong><?php echo $esc($a->name); ?></strong><br><small style="color: var(--muted);"><?php echo $esc($a->email); ?></small></span>
                                </div></td>
                                <td><code><?php echo $esc(\App\Models\User::maskNik($a->nik)); ?></code></td>
                                <td><?php echo $esc($a->no_hp ?? '-'); ?></td>
                                <td><div class="row-actions">
                                    <a class="btn btn-outline btn-sm" href="<?php echo route('superadmin.kelola-admin.edit', $a); ?>">Ubah</a>
                                    <form method="post" action="<?php echo route('superadmin.kelola-admin.reset-password', $a); ?>" onsubmit="return confirm('Reset password <?php echo $esc($a->name); ?>?')">
                                        <?php echo csrf_field(); ?>
                                        <button type="submit" class="btn btn-yellow btn-sm">Reset PW</button>
                                    </form>
                                    <form method="post" action="<?php echo route('superadmin.kelola-admin.destroy', $a); ?>" onsubmit="return confirm('Hapus akun <?php echo $esc($a->name); ?>?')">
                                        <?php echo csrf_field(); ?><?php echo method_field('DELETE'); ?>
                                        <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                    </form>
                                </div></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                    </div>
                    <div style="margin-top: 14px;"><?php echo $admins->links(); ?></div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>
