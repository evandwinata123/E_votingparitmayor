<?php

use Illuminate\Support\Facades\Auth;

/** Halaman Profil. @var \App\Models\User $user @var string $role */
$currentUser = $user ?? Auth::user();
$roleKey = $role ?? ($currentUser?->role ?? 'admin');
$isSuper = $roleKey === 'superadmin';
$roleLabel = $isSuper ? 'Super Admin' : 'Admin';
$dashRoute = $isSuper ? 'superadmin.dashboard' : 'admin.dashboard';
$esc = fn ($v) => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Profil Saya - E-Voting Kelurahan Parit Mayor</title>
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
        .logo { width: 38px; height: 38px; display: grid; place-items: center; border-radius: 10px; background: var(--green); color: var(--yellow); font-weight: 800; }
        .brand strong { display: block; line-height: 1.2; }
        .brand small { color: var(--muted); font-size: 11.5px; }
        .main { width: 100%; max-width: 1100px; margin: 0 auto; padding: 22px 28px 48px; }
        .breadcrumb { display: flex; gap: 8px; color: var(--muted); font-size: 13px; margin-bottom: 10px; }
        .breadcrumb a { color: inherit; text-decoration: none; }
        .breadcrumb strong { color: var(--green); }
        .page-head h1 { margin: 0; font-size: 24px; }
        .page-head p { margin: 4px 0 18px; color: var(--muted); }
        .btn { display: inline-flex; align-items: center; gap: 8px; padding: 9px 18px; border-radius: 9px; border: 1px solid transparent; font: inherit; font-weight: 700; cursor: pointer; text-decoration: none; }
        .btn-green { background: var(--green); color: #fff; }
        .btn-yellow { background: var(--yellow); color: #3b2a00; }
        .alert { display: flex; gap: 12px; padding: 12px 16px; border-radius: 10px; margin-bottom: 16px; }
        .alert-success { background: var(--success-soft); border: 1px solid #a6f4c5; color: #05603a; }
        .alert-error { background: var(--danger-soft); border: 1px solid #fecdca; color: #b42318; }
        .alert ul { margin: 4px 0 0; padding-left: 18px; }
        .field { margin-bottom: 16px; }
        .label { display: block; margin-bottom: 5px; font-size: 12px; font-weight: 600; color: #344054; }
        .req { color: var(--danger); }
        .input { width: 100%; min-height: 38px; padding: 8px 12px; border: 1px solid #d0d5dd; border-radius: 8px; background: #fff; color: var(--text); font: inherit; }
        .hint { display: block; margin-top: 4px; color: var(--muted); font-size: 11.5px; }
        @media (max-width: 768px) { .topbar { padding: 12px 16px; } .main { padding: 18px 14px 36px; } }
    </style>
</head>
<body>
    <?php echo view('sidebar', ['role' => $roleKey])->render(); ?>
    <div class="sb-shell">
        <header class="topbar">
            <div class="brand">
                <span class="logo" aria-hidden="true">EV</span>
                <span><strong>Profil Saya</strong><small>E-Voting Kelurahan Parit Mayor</small></span>
            </div>
        </header>
        <main class="main">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <a href="<?php echo route($dashRoute); ?>">Beranda</a>
                <span>/</span><strong>Profil Saya</strong>
            </nav>
            <div class="page-head">
                <h1>Profil Saya</h1>
                <p>Kelola nama tampil, foto profil, nomor HP, dan password akun <?php echo $esc($roleLabel); ?> Anda.</p>
            </div>
            <?php if (session('success')) : ?>
                <div class="alert alert-success" role="status"><span><?php echo $esc(session('success')); ?></span></div>
            <?php endif; ?>
            <?php if (isset($errors) && $errors->any()) : ?>
                <div class="alert alert-error" role="alert"><div><strong>Periksa kembali isian Anda:</strong>
                <ul><?php foreach ($errors->all() as $err) : ?><li><?php echo $esc($err); ?></li><?php endforeach; ?></ul></div></div>
            <?php endif; ?>
            <?php echo view('admin.partials.profil', ['user' => $currentUser, 'role' => $roleKey])->render(); ?>
        </main>
    </div>
</body>
</html>