<?php

use Illuminate\Support\Facades\Auth;

/** Halaman Ubah Admin. @var \App\Models\User $admin */
$esc = fn ($v) => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ubah Admin - E-Voting Kelurahan Parit Mayor</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <style>
        :root { --green: #1a5c3a; --bg: #f6f8f4; --card: #fff; --border: #e3e9e4; --text: #17251d; --muted: #667085; --danger: #d92d20; --danger-soft: #fef3f2; --yellow: #f5b82e; --radius: 14px; --sb-width: 250px; }
        * { box-sizing: border-box; }
        body { margin: 0; font: 14px/1.55 "Segoe UI", system-ui, sans-serif; background: var(--bg); color: var(--text); }
        .sb-shell { display: flex; flex-direction: column; min-height: 100vh; }
        @media (min-width: 769px) { .sb-shell { margin-left: var(--sb-width); } html.sb-collapsed .sb-shell { margin-left: 74px; } }
        .topbar { position: sticky; top: 0; z-index: 40; display: flex; align-items: center; padding: 12px 28px; background: #fff; border-bottom: 3px solid var(--yellow); }
        .brand { display: flex; align-items: center; gap: 10px; }
        .logo { width: 38px; height: 38px; display: grid; place-items: center; border-radius: 10px; background: #12432b; color: var(--yellow); font-weight: 800; }
        .main { width: 100%; max-width: 760px; margin: 0 auto; padding: 22px 28px 48px; }
        .breadcrumb { display: flex; gap: 8px; color: var(--muted); font-size: 13px; margin-bottom: 10px; }
        .breadcrumb a { color: inherit; text-decoration: none; }
        .breadcrumb strong { color: var(--green); }
        .page-head h1 { margin: 0; font-size: 24px; }
        .page-head p { margin: 4px 0 18px; color: var(--muted); }
        .btn { display: inline-flex; align-items: center; gap: 8px; padding: 9px 18px; border-radius: 9px; border: 1px solid #d0d5dd; font: inherit; font-weight: 700; cursor: pointer; text-decoration: none; background: #fff; color: #344054; }
        .btn-green { background: var(--green); border-color: transparent; color: #fff; }
        .card { background: var(--card); border: 1px solid var(--border); border-radius: var(--radius); padding: 22px; }
        .alert-error { background: var(--danger-soft); border: 1px solid #fecdca; color: #b42318; border-radius: 10px; padding: 12px 16px; margin-bottom: 16px; }
        .field { margin-bottom: 16px; }
        .label { display: block; margin-bottom: 5px; font-size: 12px; font-weight: 600; }
        .req { color: var(--danger); }
        .input { width: 100%; min-height: 38px; padding: 8px 12px; border: 1px solid #d0d5dd; border-radius: 8px; font: inherit; }
        .form-actions { display: flex; gap: 10px; margin-top: 18px; flex-wrap: wrap; }
    </style>
</head>
<body>
    <?php echo view('sidebar', ['role' => 'superadmin'])->render(); ?>
    <div class="sb-shell">
        <header class="topbar"><div class="brand">
            <span class="logo" aria-hidden="true">EV</span>
            <span><strong>Ubah Admin</strong><small>Super Admin &middot; Parit Mayor</small></span>
        </div></header>
        <main class="main">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <a href="<?php echo route('superadmin.dashboard'); ?>">Beranda</a><span>/</span>
                <a href="<?php echo route('superadmin.kelola-admin'); ?>">Kelola Admin</a><span>/</span><strong>Ubah: <?php echo $esc($admin->name); ?></strong>
            </nav>
            <div class="page-head"><h1>Ubah Admin</h1>
                <p>Kosongkan password bila tidak ingin menggantinya.</p></div>
            <?php if (isset($errors) && $errors->any()) : ?>
                <div class="alert-error" role="alert"><strong>Periksa kembali isian Anda:</strong>
                <ul><?php foreach ($errors->all() as $err) : ?><li><?php echo $esc($err); ?></li><?php endforeach; ?></ul></div>
            <?php endif; ?>
            <div class="card">
                <form method="post" action="<?php echo route('superadmin.kelola-admin.update', $admin); ?>">
                    <?php echo csrf_field(); ?><?php echo method_field('PUT'); ?>
                    <div class="field"><label class="label" for="ea-name">Nama lengkap <span class="req">*</span></label>
                        <input type="text" id="ea-name" name="name" class="input" required maxlength="255" value="<?php echo $esc(old('name', $admin->name)); ?>"></div>
                    <div class="field"><label class="label" for="ea-nik">NIK (16 digit) <span class="req">*</span></label>
                        <input type="text" id="ea-nik" name="nik" class="input" required minlength="16" maxlength="16" inputmode="numeric" value="<?php echo $esc(old('nik', $admin->nik)); ?>"></div>
                    <div class="field"><label class="label" for="ea-email">Email <span class="req">*</span></label>
                        <input type="email" id="ea-email" name="email" class="input" required maxlength="255" value="<?php echo $esc(old('email', $admin->email)); ?>"></div>
                    <div class="field"><label class="label" for="ea-hp">No. HP (opsional)</label>
                        <input type="text" id="ea-hp" name="no_hp" class="input" maxlength="20" value="<?php echo $esc(old('no_hp', $admin->no_hp)); ?>"></div>
                    <div class="field"><label class="label" for="ea-pw">Password baru (opsional)</label>
                        <input type="password" id="ea-pw" name="password" class="input" minlength="8" autocomplete="new-password" placeholder="Kosongkan jika tidak diganti"></div>
                    <div class="field"><label class="label" for="ea-pw2">Konfirmasi password baru</label>
                        <input type="password" id="ea-pw2" name="password_confirmation" class="input" minlength="8" autocomplete="new-password"></div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-green">Simpan Perubahan</button>
                        <a class="btn" href="<?php echo route('superadmin.kelola-admin'); ?>">Batal</a>
                    </div>
                </form>
            </div>
        </main>
    </div>
</body>
</html>
