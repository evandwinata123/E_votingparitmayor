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
$roleLabel   = 'Admin';

$esc = fn ($v) => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Jadwal Sesi Pemilihan - E-Voting Kelurahan Paritmayor</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="{{ asset('css/kelola_pemilihan.css') }}?v={{ filemtime(public_path('css/kelola_pemilihan.css')) }}">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body>
    <?php echo view('sidebar', ['role' => 'admin'])->render(); ?>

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
            @include('admin.partials.sesi_pemilihan')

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