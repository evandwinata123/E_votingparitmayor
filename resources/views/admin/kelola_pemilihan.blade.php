<?php

use Illuminate\Support\Facades\Auth;

/**
 * Halaman Kelola Sesi Pemilihan per Wilayah (RT / RW)
 * E-Voting Kelurahan Parit Mayor
 *
 * @var \Illuminate\Support\Collection $sesi_list
 * @var array<string, string> $sesi_statuses
 * @var \Illuminate\Database\Eloquent\Collection $all_kandidats
 * @var \Illuminate\Database\Eloquent\Collection $recent_logs
 * @var array<string, mixed> $summary
 */
$currentUser = Auth::user();
$currentRole = $currentUser?->role ?? 'admin';
$roleLabel   = $currentRole === 'superadmin' ? 'Super Admin' : 'Admin';

$esc = fn ($v) => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Jadwal Sesi Pemilihan - E-Voting Kelurahan Parit Mayor</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --green: #15803d;
            --green-dark: #0b3d20;
            --green-soft: #ecf7f0;
            --yellow: #eab308;
            --yellow-dark: #ca8a04;
            --yellow-soft: #fef9e1;
            --yellow-line: #f3e3a0;
            --bg: #f5f7f6;
            --card: #fff;
            --border: #e2e9e4;
            --text: #0f1f17;
            --muted: #5a6b62;
            --danger: #d92d20;
            --danger-soft: #fef3f2;
            --success: #15803d;
            --success-soft: #f0fdf4;
            --radius: 14px;
            --sb-width: 250px;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font: 14px/1.55 "Inter", "Segoe UI", system-ui, -apple-system, Roboto, sans-serif;
            background: var(--bg);
            color: var(--text);
            -webkit-font-smoothing: antialiased;
        }
        :focus-visible { outline: 3px solid var(--yellow); outline-offset: 2px; }
        [hidden] { display: none !important; }

        /* ---------- Layout ---------- */
        .sb-shell { display: flex; flex-direction: column; min-height: 100vh; transition: margin-left .25s; }
        @media (min-width: 769px) {
            .sb-shell { margin-left: var(--sb-width); }
            html.sb-collapsed .sb-shell { margin-left: 74px; }
        }
        .topbar {
            position: sticky; top: 0; z-index: 40;
            display: flex; align-items: center; justify-content: space-between; gap: 16px;
            padding: 12px 28px; background: var(--card);
            border-bottom: 3px solid var(--yellow);
            box-shadow: 0 2px 10px rgba(11,61,32,.05);
        }
        .breadcrumb { display: flex; align-items: center; gap: 8px; color: var(--muted); font-size: 13px; min-width: 0; }
        .breadcrumb a { color: inherit; text-decoration: none; }
        .breadcrumb a:hover { color: var(--green); }
        .breadcrumb strong { color: var(--green-dark); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .user-badge {
            display: inline-flex; align-items: center; gap: 8px; flex: none;
            padding: 5px 6px 5px 14px; border: 1px solid var(--border);
            border-radius: 999px; font-weight: 600; font-size: 13px; background: #fff;
        }
        .role-tag { padding: 2px 10px; border-radius: 999px; background: var(--green-dark); color: var(--yellow); font-size: 11px; font-weight: 700; letter-spacing: .3px; }
        .main { width: 100%; max-width: 1280px; margin: 0 auto; padding: 26px 28px 48px; }
        @media (max-width: 900px) { .main { padding: 18px 14px 32px; } .topbar { padding: 10px 14px; } }
        @media (max-width: 560px) { .user-badge { padding-left: 6px; } .user-badge > :first-child { display: none; } }

        /* ---------- Card & section ---------- */
        .card { background: var(--card); border: 1px solid var(--border); border-radius: var(--radius); padding: 20px 22px; box-shadow: 0 1px 3px rgba(11,61,32,.05); }
        .card-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin: 0 0 14px; }
        .card-title { margin: 0; font-size: 16px; font-weight: 700; color: var(--green-dark); display: flex; align-items: center; gap: 10px; }
        .card-title::before { content: ""; width: 4px; height: 18px; border-radius: 2px; background: var(--yellow); }

        /* ---------- Alerts ---------- */
        .alert { display: flex; gap: 12px; align-items: flex-start; padding: 13px 18px; border-radius: 12px; margin-bottom: 18px; font-weight: 500; }
        .alert svg { flex: none; margin-top: 2px; }
        .alert-success { background: var(--success-soft); color: #14532d; border: 1px solid #bbf7d0; border-left: 4px solid #16a34a; }
        .alert-error { background: var(--danger-soft); color: #7f1d1d; border: 1px solid #fecdca; border-left: 4px solid var(--danger); }
        .alert ul { margin: 0; padding-left: 18px; }

        svg.i { width: 16px; height: 16px; flex: none; stroke: currentColor; fill: none; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }
        svg.i-lg { width: 22px; height: 22px; }
        svg.i-xl { width: 28px; height: 28px; }

        /* ---------- Buttons ---------- */
        .btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; padding: 10px 18px; border: 1px solid transparent; border-radius: 10px; font: inherit; font-weight: 700; cursor: pointer; text-decoration: none; transition: background .15s; }
        .btn-green { background: var(--green); color: #fff; box-shadow: 0 1px 2px rgba(11,61,32,.25); }
        .btn-green:hover { background: var(--green-dark); }
        .btn-yellow { background: var(--yellow); color: #2d2200; }
        .btn-yellow:hover { background: var(--yellow-dark); }
        .btn-ghost { background: #fff; color: #344054; border-color: var(--border); }
        .btn-ghost:hover { background: var(--bg); }

        /* ---------- Form elements ---------- */
        .field { margin-bottom: 16px; }
        .label { display: block; margin-bottom: 6px; font-weight: 600; color: #344054; font-size: 13px; }
        .req { color: var(--danger); }
        .input { width: 100%; padding: 10px 13px; border: 1px solid #d0d5dd; border-radius: 9px; background: #fff; color: var(--text); font: inherit; }
        .input:focus { outline: none; border-color: var(--green); box-shadow: 0 0 0 3px rgba(234,179,8,.35); }
        .input:invalid:not(:placeholder-shown):not(:focus) { border-color: var(--danger); }
        .hint { display: block; margin-top: 5px; color: var(--muted); font-size: 12px; }
        .row-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        @media (max-width: 640px) { .row-2 { grid-template-columns: 1fr; gap: 0; } }

        .kandidat-list { max-height: 260px; overflow-y: auto; padding-right: 4px; }
        .kandidat { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 11px 14px; margin-bottom: 8px; border: 1px solid var(--border); border-radius: 10px; cursor: pointer; background: #fbfdfb; }
        .kandidat:hover { background: var(--yellow-soft); }
        .kandidat:has(input:checked) { border-color: var(--green); background: var(--green-soft); }
        .kandidat-info { display: flex; align-items: center; gap: 12px; }
        .kandidat-foto { position: relative; width: 52px; height: 52px; flex: none; display: grid; place-items: center; border-radius: 10px; background: linear-gradient(135deg, var(--green-soft), var(--yellow-soft)); color: #7fa68e; border: 1px solid var(--border); }
        .kandidat-foto img { position: absolute; inset: 0; z-index: 1; width: 100%; height: 100%; object-fit: cover; border-radius: 9px; }
        .kandidat-no { position: absolute; z-index: 2; left: -6px; bottom: -6px; min-width: 22px; height: 22px; padding: 0 5px; display: grid; place-items: center; border-radius: 6px; background: var(--green-dark); color: var(--yellow); border: 2px solid #fff; font-size: 11px; font-weight: 800; }
        .kandidat strong { display: block; }
        .kandidat span.sub { display: inline-flex; align-items: center; gap: 4px; color: var(--muted); font-size: 12px; }
        .check { width: 18px; height: 18px; accent-color: var(--green); cursor: pointer; }
        .empty { padding: 18px; border: 1px dashed var(--border); border-radius: 10px; text-align: center; color: var(--muted); }

        /* ---------- Riwayat kontrol sesi ---------- */
        .log-section { margin-top: 28px; }
        .log-list { display: flex; flex-direction: column; margin: 0; padding: 0; list-style: none; }
        .log-item { position: relative; padding: 0 0 18px 24px; font-size: 13px; }
        .log-item:last-child { padding-bottom: 0; }
        .log-item::before { content: ""; position: absolute; left: 3px; top: 8px; width: 9px; height: 9px; border-radius: 50%; background: var(--dot-color, var(--yellow)); box-shadow: 0 0 0 3px rgba(0,0,0,.04); }
        .log-item::after { content: ""; position: absolute; left: 7px; top: 22px; bottom: -4px; width: 1px; background: var(--border); }
        .log-item:last-child::after { display: none; }
        .log-badge { display: inline-flex; align-items: center; gap: 4px; padding: 2px 8px; border-radius: 6px; font-size: 11px; font-weight: 700; }
        .log-item strong { display: block; font-weight: 600; color: #1e293b; line-height: 1.4; margin-bottom: 3px; }
        .log-meta { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; color: var(--muted); font-size: 12px; }

        /* ---------- Modals ---------- */
        .modal-backdrop { position: fixed; inset: 0; z-index: 100; display: none; align-items: center; justify-content: center; padding: 20px; background: rgba(8,26,17,.55); backdrop-filter: blur(2px); overflow-y: auto; }
        .modal-backdrop.is-open { display: flex; }
        .modal { width: 100%; max-width: 500px; max-height: calc(100vh - 40px); max-height: calc(100dvh - 40px); display: flex; flex-direction: column; background: #fff; border-radius: var(--radius); overflow: hidden; border-top: 5px solid var(--yellow); box-shadow: 0 20px 40px rgba(0,0,0,.25); margin: auto; }
        .modal > form { display: flex; flex-direction: column; flex: 1 1 auto; min-height: 0; overflow: hidden; margin: 0; }
        .modal-head, .modal-foot { display: flex; align-items: center; padding: 16px 22px; flex: none; }
        .modal-head { justify-content: space-between; border-bottom: 1px solid var(--border); }
        .modal-head h3 { margin: 0; font-size: 17px; color: var(--green-dark); }
        .modal-close { border: 0; background: none; font-size: 24px; line-height: 1; cursor: pointer; color: var(--muted); }
        .modal-close:hover { color: var(--text); }
        .modal-body { padding: 20px 22px; overflow-y: auto; flex: 1 1 auto; min-height: 0; max-height: calc(100vh - 160px); max-height: calc(100dvh - 160px); overscroll-behavior: contain; -webkit-overflow-scrolling: touch; }
        .modal-body::-webkit-scrollbar { width: 6px; }
        .modal-body::-webkit-scrollbar-track { background: #f1f5f2; border-radius: 8px; }
        .modal-body::-webkit-scrollbar-thumb { background: #c2cfc5; border-radius: 8px; }
        .modal-foot { justify-content: flex-end; gap: 10px; background: #f9fafb; border-top: 1px solid var(--border); }
        .choices { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
        .choice { display: flex; align-items: center; gap: 8px; padding: 10px 12px; border: 1px solid var(--border); border-radius: 8px; font-weight: 600; cursor: pointer; }
        .choice:has(input:checked) { border-color: var(--green); background: var(--green-soft); }

        @media (prefers-reduced-motion: reduce) { *, *::before, *::after { animation: none !important; transition: none !important; } }
    </style>
</head>
<body>
    <?php echo view('sidebar', ['role' => $currentRole])->render(); ?>

    <div class="sb-shell">
        <header class="topbar">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <a href="<?php echo route('admin.dashboard'); ?>">Dashboard</a>
                <span>/</span>
                <strong>Jadwal Sesi Pemilihan</strong>
            </nav>
            <span class="user-badge">
                <span><?php echo $esc($currentUser?->name); ?></span>
                <span class="role-tag"><?php echo $esc($roleLabel); ?></span>
            </span>
        </header>

        <main class="main">
            <?php if (session('success')) : ?>
                <div class="alert alert-success" role="status">
                    <svg class="i" viewBox="0 0 24 24"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                    <span><?php echo $esc(session('success')); ?></span>
                </div>
            <?php endif; ?>

            <?php if (isset($errors) && $errors->any()) : ?>
                <div class="alert alert-error" role="alert">
                    <svg class="i" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    <ul>
                        <?php foreach ($errors->all() as $error) : ?>
                            <li><?php echo $esc($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <!-- Daftar & pengelolaan sesi (judul, filter, kartu sesi, semua modal) -->
            <?php echo $__env->make('admin.partials.sesi_pemilihan', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>

            <!-- Riwayat kontrol sesi -->
            <?php
            $getLogMeta = function (?string $action): array {
                $iconSvg = match ($action) {
                    'buka_sesi' => '<svg class="i" viewBox="0 0 24 24" style="width:12px; height:12px;"><polygon points="6 3 20 12 6 21 6 3"/></svg>',
                    'kunci_sesi' => '<svg class="i" viewBox="0 0 24 24" style="width:12px; height:12px;"><rect x="6" y="4" width="4" height="16"/><rect x="14" y="4" width="4" height="16"/></svg>',
                    'selesai_sesi' => '<svg class="i" viewBox="0 0 24 24" style="width:12px; height:12px;"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>',
                    'perpanjang_sesi', 'perpanjang_waktu' => '<svg class="i" viewBox="0 0 24 24" style="width:12px; height:12px;"><path d="M10 2h4M12 14l3-3"/><circle cx="12" cy="14" r="8"/></svg>',
                    'buat_sesi' => '<svg class="i" viewBox="0 0 24 24" style="width:12px; height:12px;"><path d="M12 5v14M5 12h14"/></svg>',
                    'ubah_sesi' => '<svg class="i" viewBox="0 0 24 24" style="width:12px; height:12px;"><path d="M17 3a2.85 2.85 0 0 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/></svg>',
                    'hapus_sesi' => '<svg class="i" viewBox="0 0 24 24" style="width:12px; height:12px;"><path d="M3 6h18M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M10 11v6M14 11v6"/></svg>',
                    'force_action' => '<svg class="i" viewBox="0 0 24 24" style="width:12px; height:12px;"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>',
                    'jadwal_pemilihan' => '<svg class="i" viewBox="0 0 24 24" style="width:12px; height:12px;"><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>',
                    'sesi' => '<svg class="i" viewBox="0 0 24 24" style="width:12px; height:12px;"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>',
                    'clear_logs' => '<svg class="i" viewBox="0 0 24 24" style="width:12px; height:12px;"><path d="M3 6h18M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M10 11v6M14 11v6"/></svg>',
                    default => '<svg class="i" viewBox="0 0 24 24" style="width:12px; height:12px;"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>',
                };

                return match ($action) {
                    'buka_sesi' => ['label' => 'Sesi Dibuka', 'bg' => '#dcfce7', 'color' => '#15803d', 'dot' => '#16a34a', 'icon' => $iconSvg],
                    'kunci_sesi' => ['label' => 'Sesi Ditutup Sementara', 'bg' => '#fef3c7', 'color' => '#b45309', 'dot' => '#d97706', 'icon' => $iconSvg],
                    'selesai_sesi' => ['label' => 'Sesi Selesai (Final)', 'bg' => '#e0e7ff', 'color' => '#3730a3', 'dot' => '#4f46e5', 'icon' => $iconSvg],
                    'perpanjang_sesi', 'perpanjang_waktu' => ['label' => 'Waktu Diperpanjang', 'bg' => '#f3e8ff', 'color' => '#6b21a8', 'dot' => '#9333ea', 'icon' => $iconSvg],
                    'buat_sesi' => ['label' => 'Sesi Dibuat', 'bg' => '#ccfbf1', 'color' => '#0f766e', 'dot' => '#0d9488', 'icon' => $iconSvg],
                    'ubah_sesi' => ['label' => 'Sesi Diperbarui', 'bg' => '#e0f2fe', 'color' => '#0369a1', 'dot' => '#0284c7', 'icon' => $iconSvg],
                    'hapus_sesi' => ['label' => 'Sesi Dihapus', 'bg' => '#fee2e2', 'color' => '#b91c1c', 'dot' => '#dc2626', 'icon' => $iconSvg],
                    'force_action' => ['label' => 'Kontrol Darurat', 'bg' => '#ffedd5', 'color' => '#c2410c', 'dot' => '#ea580c', 'icon' => $iconSvg],
                    'jadwal_pemilihan' => ['label' => 'Konfigurasi Jadwal', 'bg' => '#ede9fe', 'color' => '#5b21b6', 'dot' => '#7c3aed', 'icon' => $iconSvg],
                    'sesi' => ['label' => 'Status Diubah', 'bg' => '#fef9c3', 'color' => '#854d0e', 'dot' => '#ca8a04', 'icon' => $iconSvg],
                    'clear_logs' => ['label' => 'Riwayat Dibersihkan', 'bg' => '#f1f5f9', 'color' => '#475569', 'dot' => '#64748b', 'icon' => $iconSvg],
                    default => ['label' => 'Aktivitas Sesi', 'bg' => '#f1f5f9', 'color' => '#334155', 'dot' => 'var(--yellow)', 'icon' => $iconSvg],
                };
            };
            ?>
            <section class="log-section">
                <div class="card">
                    <div class="card-head">
                        <div style="display:flex; align-items:center; gap:10px;">
                            <h2 class="card-title">Riwayat Kontrol Sesi</h2>
                            <?php if (! $recent_logs->isEmpty()) : ?>
                                <span style="font-size:12px; font-weight:700; background:#f1f5f9; color:#475569; padding:2px 10px; border-radius:999px;">
                                    <?php echo $recent_logs->count(); ?> aktivitas terbaru
                                </span>
                            <?php endif; ?>
                        </div>
                        <?php if (! $recent_logs->isEmpty()) : ?>
                            <form method="POST" action="<?php echo route('admin.kelola-pemilihan.clear-logs'); ?>" onsubmit="return confirm('Apakah Anda yakin ingin membersihkan riwayat kontrol sesi ini?');" style="margin:0;">
                                <?php echo csrf_field(); ?>
                                <button type="submit" class="btn btn-ghost" style="padding:6px 12px; font-size:12px; font-weight:600; color:#dc2626; border-color:#fecaca;">
                                    <svg class="i" viewBox="0 0 24 24" style="width:14px; height:14px;"><path d="M3 6h18M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M10 11v6M14 11v6"/></svg>
                                    Bersihkan Riwayat
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                    <?php if ($recent_logs->isEmpty()) : ?>
                        <p class="empty">Belum ada aktivitas. Setiap kali sesi dibuka, ditutup, diperpanjang, atau diselesaikan, catatannya akan otomatis muncul di sini.</p>
                    <?php else : ?>
                        <ul class="log-list">
                            <?php foreach ($recent_logs as $log) : 
                                $meta = $getLogMeta($log->action);
                            ?>
                                <li class="log-item" style="--dot-color: <?php echo $meta['dot']; ?>;">
                                    <div style="display:flex; align-items:center; gap:8px; margin-bottom:4px; flex-wrap:wrap;">
                                        <span class="log-badge" style="background:<?php echo $meta['bg']; ?>; color:<?php echo $meta['color']; ?>; display:inline-flex; align-items:center; gap:5px;">
                                            <?php echo $meta['icon']; ?>
                                            <span><?php echo $esc($meta['label']); ?></span>
                                        </span>
                                        <span class="log-time-badge" style="display:inline-flex; align-items:center; gap:4px; font-size:11.5px; color:#64748b;">
                                            <svg class="i" viewBox="0 0 24 24" style="width:12px; height:12px;"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                                            <span><?php echo $esc($log->created_at?->translatedFormat('d M Y, H:i')); ?> WIB (<?php echo $esc($log->created_at?->diffForHumans()); ?>)</span>
                                        </span>
                                    </div>
                                    <strong><?php echo $esc($log->description); ?></strong>
                                    <div class="log-meta">
                                        <span style="display:inline-flex; align-items:center; gap:4px;">
                                            <svg class="i" viewBox="0 0 24 24" style="width:12px; height:12px;"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                            <span>Oleh: <strong><?php echo $esc($log->user?->name ?? 'Admin'); ?></strong><?php if ($log->user?->role) : ?> (<?php echo $esc(ucfirst($log->user->role)); ?>)<?php endif; ?></span>
                                        </span>
                                        <?php if (!empty($log->ip_address)) : ?>
                                            <span style="display:inline-flex; align-items:center; gap:4px;">
                                                <span>&bull;</span>
                                                <svg class="i" viewBox="0 0 24 24" style="width:12px; height:12px;"><circle cx="12" cy="12" r="10"/><path d="M2 12h20"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
                                                <span>IP: <code><?php echo $esc($log->ip_address); ?></code></span>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </section>
        </main>
    </div>
</body>
</html>