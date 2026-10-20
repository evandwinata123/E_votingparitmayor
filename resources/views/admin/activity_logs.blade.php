<?php

use Illuminate\Support\Facades\Auth;

/**
 * Halaman "Semua Aktivitas" dari card Log Aktivitas dashboard.
 * Akses: Admin & Super Admin (route role:admin,superadmin).
 *
 * @var \Illuminate\Pagination\LengthAwarePaginator $logs
 * @var \Illuminate\Support\Collection $actions
 * @var array{q:string, aksi:string} $filters
 * @var int $total
 */
$currentUser = Auth::user();
$currentRole = $currentUser?->role ?? 'admin';
$roleLabel = $currentRole === 'superadmin' ? 'Super Admin' : 'Admin';
$dashboardRoute = $currentRole === 'superadmin' ? 'superadmin.dashboard' : 'admin.dashboard';

$esc = fn ($v) => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');

$actionLabel = fn (string $action): string => match ($action) {
    'login' => 'Login',
    'voting' => 'Voting',
    'sesi' => 'Ubah Sesi',
    'buat_sesi' => 'Buat Sesi',
    'ubah_sesi' => 'Ubah Sesi',
    'hapus_sesi' => 'Hapus Sesi',
    'buka_sesi' => 'Buka Sesi',
    'kunci_sesi' => 'Kunci Sesi',
    'selesai_sesi' => 'Selesai Sesi',
    'perpanjang_sesi' => 'Perpanjang Sesi',
    'jadwal_pemilihan' => 'Jadwal Pemilihan',
    'force_action' => 'Kontrol Darurat',
    'perpanjang_waktu' => 'Perpanjang Waktu',
    'clear_logs' => 'Bersihkan Log',
    'hapus_log_aktivitas' => 'Hapus Log Aktivitas',
    'tambah_warga' => 'Tambah Warga',
    'ubah_warga' => 'Ubah Warga',
    'hapus_warga' => 'Hapus Warga',
    'tambah_admin' => 'Tambah Admin',
    'ubah_admin' => 'Ubah Admin',
    'hapus_admin' => 'Hapus Admin',
    'tambah_calon' => 'Tambah Calon',
    'ubah_calon' => 'Ubah Calon',
    'hapus_calon' => 'Hapus Calon',
    default => ucwords(str_replace('_', ' ', $action)),
};
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Semua Aktivitas - E-Voting Kelurahan Parit Mayor</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <style>
        :root {
            --green: #15803d; --green-dark: #0b3d20; --green-soft: #ecf7f0;
            --yellow: #eab308; --bg: #f5f7f6; --card: #fff; --border: #e2e9e4;
            --text: #0f1f17; --muted: #5a6b62; --danger: #d92d20;
            --success-soft: #f0fdf4; --radius: 14px; --sb-width: 250px;
        }
        * { box-sizing: border-box; }
        body { margin: 0; font: 14px/1.55 "Inter", "Segoe UI", system-ui, sans-serif; background: var(--bg); color: var(--text); }
        :focus-visible { outline: 3px solid var(--yellow); outline-offset: 2px; }
        .sb-shell { display: flex; flex-direction: column; min-height: 100vh; }
        @media (min-width: 769px) { .sb-shell { margin-left: var(--sb-width); } html.sb-collapsed .sb-shell { margin-left: 74px; } }
        .topbar { position: sticky; top: 0; z-index: 40; display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 12px 28px; background: var(--card); border-bottom: 3px solid var(--yellow); }
        .breadcrumb { display: flex; align-items: center; gap: 8px; color: var(--muted); font-size: 13px; }
        .breadcrumb a { color: inherit; text-decoration: none; }
        .breadcrumb strong { color: var(--green-dark); }
        .user-badge { display: inline-flex; align-items: center; gap: 8px; padding: 5px 6px 5px 14px; border: 1px solid var(--border); border-radius: 999px; font-weight: 600; font-size: 13px; background: #fff; }
        .role-tag { padding: 2px 10px; border-radius: 999px; background: var(--green-dark); color: var(--yellow); font-size: 11px; font-weight: 700; }
        .main { width: 100%; max-width: 1280px; margin: 0 auto; padding: 26px 28px 48px; }
        .card { background: var(--card); border: 1px solid var(--border); border-radius: var(--radius); padding: 20px 22px; }
        .card-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin: 0 0 14px; }
        .card-title { margin: 0; font-size: 16px; font-weight: 700; color: var(--green-dark); display: flex; align-items: center; gap: 10px; }
        .card-title::before { content: ""; width: 4px; height: 18px; border-radius: 2px; background: var(--yellow); }
        .alert-success { padding: 13px 18px; border-radius: 12px; margin-bottom: 18px; background: var(--success-soft); color: #14532d; border: 1px solid #bbf7d0; border-left: 4px solid #16a34a; font-weight: 500; }
        .btn { display: inline-flex; align-items: center; gap: 8px; padding: 9px 16px; border: 1px solid transparent; border-radius: 10px; font: inherit; font-size: 13px; font-weight: 700; cursor: pointer; text-decoration: none; }
        .btn svg { width: 15px; height: 15px; }
        .btn-ghost { background: #fff; color: #344054; border-color: var(--border); }
        .btn-danger { background: var(--danger); color: #fff; }
        .filters { display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 14px; }
        .filters input, .filters select { padding: 9px 13px; border: 1px solid #d0d5dd; border-radius: 9px; font: inherit; font-size: 13px; background: #fff; }
        .filters input { flex: 1 1 220px; }
        .count-badge { font-size: 12px; font-weight: 700; background: #f1f5f9; color: #475569; padding: 2px 10px; border-radius: 999px; }
        .table-wrap { overflow-x: auto; border: 1px solid var(--border); border-radius: 10px; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th { padding: 10px 12px; background: var(--green-soft); color: var(--green-dark); font-size: 11px; font-weight: 800; letter-spacing: .05em; text-transform: uppercase; text-align: left; white-space: nowrap; }
        td { padding: 10px 12px; border-top: 1px solid var(--border); vertical-align: top; color: #344054; }
        tbody tr:hover { background: #fbfdfb; }
        .badge { display: inline-flex; padding: 2px 10px; border-radius: 999px; font-size: 11.5px; font-weight: 700; white-space: nowrap; background: #f1f5f9; color: #475569; }
        .meta { font-size: 11.5px; color: var(--muted); }
        .meta code { background: #f1f5f9; padding: 1px 6px; border-radius: 5px; font-size: 11px; }
        .pagination { display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; margin-top: 14px; font-size: 13px; color: var(--muted); }
        .pager { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }
        .pager a, .pager span.pg-num { display: inline-flex; align-items: center; justify-content: center; min-width: 32px; height: 32px; padding: 0 10px; border: 1px solid var(--border); border-radius: 8px; background: #fff; color: var(--text); text-decoration: none; font-weight: 600; font-size: 13px; }
        .pager a:hover { border-color: var(--green); color: var(--green-dark); }
        .pager span.pg-current { display: inline-flex; align-items: center; justify-content: center; min-width: 32px; height: 32px; padding: 0 10px; border: 1px solid var(--green); border-radius: 8px; background: var(--green); color: #fff; font-weight: 700; font-size: 13px; }
        .pager span.pg-dots { color: var(--muted); padding: 0 2px; }
        .pager a.pg-disabled { opacity: .45; pointer-events: none; }
        .empty { padding: 28px 10px; text-align: center; color: var(--muted); }
    </style>
</head>
<body>
    <?php echo view('sidebar', ['role' => $currentRole])->render(); ?>

    <div class="sb-shell">
        <header class="topbar">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <a href="<?php echo route($dashboardRoute); ?>">Dashboard</a>
                <span>/</span>
                <strong>Semua Aktivitas</strong>
            </nav>
            <span class="user-badge">
                <span><?php echo $esc($currentUser?->name); ?></span>
                <span class="role-tag"><?php echo $esc($roleLabel); ?></span>
            </span>
        </header>

        <main class="main">
            <?php if (session('success')) : ?>
                <div class="alert-success" role="status"><?php echo $esc(session('success')); ?></div>
            <?php endif; ?>

            <section class="card">
                <div class="card-head">
                    <h2 class="card-title">Semua Aktivitas <span class="count-badge"><?php echo number_format($total, 0, ',', '.'); ?> entri</span></h2>
                    <div style="display:flex; gap:8px; flex-wrap:wrap;">
                        <a class="btn btn-ghost" href="<?php echo route($dashboardRoute); ?>">Kembali ke Dashboard</a>
                        <?php if ($total > 0) : ?>
                            <form method="POST" action="<?php echo route('admin.activity-logs.destroy'); ?>" onsubmit="return confirm('Hapus SELURUH log aktivitas? Tidak bisa dibatalkan.');" style="margin:0;">
                                <?php echo csrf_field(); ?>
                                <?php echo method_field('DELETE'); ?>
                                <button type="submit" class="btn btn-danger">Hapus Aktivitas</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
                <form class="filters" method="GET" action="<?php echo route('admin.activity-logs'); ?>">
                    <input type="text" name="q" value="<?php echo $esc($filters['q']); ?>" placeholder="Cari deskripsi, nama pelaku, atau IP..." maxlength="100">
                    <select name="aksi" aria-label="Filter jenis aksi">
                        <option value="semua">Semua aksi</option>
                        <?php foreach ($actions as $a) : ?>
                            <option value="<?php echo $esc($a); ?>" <?php echo $filters['aksi'] === $a ? 'selected' : ''; ?>><?php echo $esc($actionLabel($a)); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-ghost">Filter</button>
                </form>
                <?php if ($logs->isEmpty()) : ?>
                    <p class="empty">Belum ada aktivitas tercatat.</p>
                <?php else : ?>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th scope="col">Waktu</th>
                                    <th scope="col">Aksi</th>
                                    <th scope="col">Deskripsi</th>
                                    <th scope="col">Pelaku</th>
                                    <th scope="col">IP</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($logs as $log) : ?>
                                    <tr>
                                        <td style="white-space:nowrap;"><?php echo $esc($log->created_at?->translatedFormat('d M Y, H:i')); ?><br><span class="meta"><?php echo $esc($log->created_at?->diffForHumans()); ?></span></td>
                                        <td><span class="badge"><?php echo $esc($actionLabel($log->action)); ?></span></td>
                                        <td><?php echo $esc($log->description); ?></td>
                                        <td><?php echo $esc($log->user?->name ?? 'Sistem'); ?></td>
                                        <td><span class="meta"><?php echo $esc($log->ip_address ?? '-'); ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="pagination">
                        <span>Menampilkan <?php echo $logs->firstItem(); ?>&ndash;<?php echo $logs->lastItem(); ?> dari <?php echo number_format($logs->total(), 0, ',', '.'); ?> entri</span>
                        <?php if ($logs->hasPages()) : ?>
                            <nav class="pager" aria-label="Navigasi halaman">
                                <?php if ($logs->onFirstPage()) : ?>
                                    <a class="pg-disabled" aria-disabled="true" tabindex="-1">&laquo; Prev</a>
                                <?php else : ?>
                                    <a href="<?php echo $esc($logs->previousPageUrl()); ?>" rel="prev">&laquo; Prev</a>
                                <?php endif; ?>
                                <?php
                                $current = $logs->currentPage();
                                $last = $logs->lastPage();
                                $window = 1;
                                $start = max(1, $current - $window);
                                $end = min($last, $current + $window);
                                if ($start > 1) {
                                    echo '<a href="'.$esc($logs->url(1)).'">1</a>';
                                    if ($start > 2) { echo '<span class="pg-dots">&hellip;</span>'; }
                                }
                                for ($p = $start; $p <= $end; $p++) {
                                    if ($p === $current) { echo '<span class="pg-current" aria-current="page">'.$p.'</span>'; }
                                    else { echo '<a href="'.$esc($logs->url($p)).'">'.$p.'</a>'; }
                                }
                                if ($end < $last) {
                                    if ($end < $last - 1) { echo '<span class="pg-dots">&hellip;</span>'; }
                                    echo '<a href="'.$esc($logs->url($last)).'">'.$last.'</a>';
                                }
                                ?>
                                <?php if ($logs->hasMorePages()) : ?>
                                    <a href="<?php echo $esc($logs->nextPageUrl()); ?>" rel="next">Next &raquo;</a>
                                <?php else : ?>
                                    <a class="pg-disabled" aria-disabled="true" tabindex="-1">Next &raquo;</a>
                                <?php endif; ?>
                            </nav>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </section>
        </main>
    </div>
</body>
</html>
