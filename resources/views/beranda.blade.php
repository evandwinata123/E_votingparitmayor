<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/**
 * Konten beranda dashboard Admin.
 *
 * @var array<string, mixed> $stats Agregat dari DashboardController::berandaStats()
 * @var string              $role  Peran pengguna
 */

/* ------------------------------------------------------------------ */
/* Pengguna                                                            */
/* ------------------------------------------------------------------ */
$currentUser = Auth::user();
$roleLabel = 'Admin';
$initials = mb_strtoupper(mb_substr((string) $currentUser?->name, 0, 2));

/* ------------------------------------------------------------------ */
/* Helper format                                                       */
/* ------------------------------------------------------------------ */
$fmt = fn ($value) => number_format((float) $value, 0, ',', '.');
$pct = fn ($value) => number_format((float) $value, 1, ',', '.');
$esc = fn ($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');

/* ------------------------------------------------------------------ */
/* Ikon (satu tempat, dipakai ulang di seluruh halaman)                */
/* ------------------------------------------------------------------ */
$iconPaths = [
    'users' => '<path d="M16 19v-1.5a3.5 3.5 0 0 0-3.5-3.5h-5A3.5 3.5 0 0 0 4 17.5V19"/><circle cx="10" cy="8" r="3.2"/><path d="M20 19v-1.5a3.5 3.5 0 0 0-2.6-3.4"/><path d="M15.5 5.2a3.2 3.2 0 0 1 0 5.6"/>',
    'voted' => '<rect x="4" y="4" width="16" height="16" rx="4"/><path d="M8.5 12.2l2.4 2.4 4.6-5"/>',
    'clock' => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 1.8"/>',
    'star' => '<path d="M12 4l2.4 4.9 5.4.8-3.9 3.8.9 5.4-4.8-2.5-4.8 2.5.9-5.4-3.9-3.8 5.4-.8z"/>',
    'search' => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/>',
    'lock' => '<rect x="4.5" y="10.5" width="15" height="10" rx="2"/><path d="M8 10.5V7.5a4 4 0 0 1 8 0v3"/>',
    'chevron' => '<path d="M6 9.5l6 6 6-6"/>',
    'logout' => '<path d="M9 5H6a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h3"/><path d="M15 16l4-4-4-4"/><path d="M19 12H9"/>',
    'plus' => '<path d="M12 5v14"/><path d="M5 12h14"/>',
    'print' => '<path d="M7 9V4.5h10V9"/><rect x="4.5" y="9" width="15" height="7" rx="1.5"/><path d="M7 14h10v5.5H7z"/>',
    'download' => '<path d="M12 4v10"/><path d="M8 10.5l4 4 4-4"/><path d="M5 19.5h14"/>',
    'megaphone' => '<path d="M4 10.5v3l11 4V6.5z"/><path d="M15 8.5a3.5 3.5 0 0 1 0 7"/><path d="M6.5 14.5v3.8a1.7 1.7 0 0 0 3.4 0V15"/>',
    'check' => '<path d="M4.5 12.5l5 5L19.5 7"/>',
    'shield' => '<path d="M12 3.5l7 2.7v5.2c0 4.1-2.8 7.7-7 8.9-4.2-1.2-7-4.8-7-8.9V6.2z"/><path d="M9.3 12l1.9 1.9 3.5-3.7"/>',
];

$icon = fn (string $name): string => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
    .($iconPaths[$name] ?? '').'</svg>';

/* ------------------------------------------------------------------ */
/* Data tampilan                                                       */
/* ------------------------------------------------------------------ */
// Palet grafik: hijau & kuning sebagai warna utama.
$palettes = ['#1f9d55', '#f5c518', '#146c3a', '#c8862d', '#8fd66a'];

$sesi = $stats['sesi'];
$sesiClass = 'is-'.$sesi['status'];
$sesiRingkasan = $stats['sesi_ringkasan'] ?? null;
$sesiKendali = $stats['sesi_kendali'] ?? [];
$hasSesi = $sesiRingkasan !== null && ($sesiRingkasan['total'] ?? 0) > 0;
$sesiStatusDot = [
    'dibuka' => '<svg width="10" height="10" viewBox="0 0 24 24" fill="#1f9d55" stroke="none"><circle cx="12" cy="12" r="10"/></svg>',
    'scheduled' => '<svg width="10" height="10" viewBox="0 0 24 24" fill="#f5c518" stroke="none"><circle cx="12" cy="12" r="10"/></svg>',
    'ditutup' => '<svg width="10" height="10" viewBox="0 0 24 24" fill="#98a2b3" stroke="none"><circle cx="12" cy="12" r="10"/></svg>',
    'selesai' => '<svg width="10" height="10" viewBox="0 0 24 24" fill="#146c3a" stroke="none"><circle cx="12" cy="12" r="10"/></svg>',
];
$sesiStatusLabel = [
    'dibuka' => 'Sedang berlangsung',
    'scheduled' => 'Terjadwal',
    'ditutup' => 'Ditutup sementara',
    'selesai' => 'Selesai',
];
$canManageWarga = Route::has('admin.kelola-warga');
$canManageSesi = Route::has('admin.kelola-pemilihan');
$canLihatHasil = Route::has('admin.hasil-voting');

// Ringkasan multi-sesi (model baru). Bila belum ada sesi, tampilkan fallback global.
$sesiRingkasan = $stats['sesi_ringkasan'] ?? [
    'total' => 0, 'aktif' => 0, 'terjadwal' => 0, 'ditutup' => 0, 'selesai' => 0, 'sesi_aktif' => [],
];
$adaSesi = ($sesiRingkasan['total'] ?? 0) > 0;
$sesiAktifList = $sesiRingkasan['sesi_aktif'] ?? [];

// Bila ada sesi aktif, banner mengikuti status multi-sesi (wilayah berlangsung),
// bukan lagi satu status global. Judul pun menyesuaikan.
if ($adaSesi && ($sesiRingkasan['aktif'] ?? 0) > 0) {
    $sesiClass = 'is-dibuka';
}
$bannerJudul = $adaSesi
    ? (! empty($sesiAktifList)
        ? count($sesiAktifList).' sesi sedang berlangsung'
        : 'Multi-Sesi Pemilihan per Wilayah (RT/RW)')
    : $sesi['judul'];

// Jam tersibuk untuk keterangan grafik aktivitas.
$peak = null;
foreach ($stats['per_jam'] as $row) {
    if ($peak === null || $row['suara'] > $peak['suara']) {
        $peak = $row;
    }
}
$peakText = ($peak !== null && $peak['suara'] > 0)
    ? 'Puncak aktivitas '.$peak['jam']
    : 'Belum ada suara masuk';

// Tanggal hari ini (WIB) untuk header.
$hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
$bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$now = new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));
$tanggal = $hari[(int) $now->format('w')].', '.$now->format('j').' '.$bulan[(int) $now->format('n')].' '.$now->format('Y');

// Kartu statistik: dirender lewat loop agar markup tidak berulang.
$statCards = [
    [
        'id' => 'stat-dpt', 'icon' => 'users', 'label' => 'Total DPT',
        'value' => $fmt($stats['dpt']), 'unit' => 'Warga', 'unitId' => null,
        'sub' => 'Daftar Pemilih Tetap terdaftar di sistem',
        'accent' => '#146c3a', 'soft' => 'rgba(20, 108, 58, 0.10)', 'bar' => null,
    ],
    [
        'id' => 'stat-sudah', 'icon' => 'voted', 'label' => 'Sudah Memilih',
        'value' => $fmt($stats['sudah']), 'unit' => '('.$pct($stats['sudah_pct']).'%)', 'unitId' => 'stat-sudah-pct',
        'sub' => 'Warga yang telah menggunakan hak pilih',
        'accent' => '#1f9d55', 'soft' => 'rgba(31, 157, 85, 0.12)',
        'bar' => ['id' => 'bar-sudah', 'pct' => $stats['sudah_pct'], 'color' => '#1f9d55'],
    ],
    [
        'id' => 'stat-belum', 'icon' => 'clock', 'label' => 'Belum Memilih',
        'value' => $fmt($stats['belum']), 'unit' => '('.$pct($stats['belum_pct']).'%)', 'unitId' => 'stat-belum-pct',
        'sub' => 'Warga yang belum menggunakan hak pilih',
        'accent' => '#b58900', 'soft' => 'rgba(245, 197, 24, 0.20)',
        'bar' => ['id' => 'bar-belum', 'pct' => $stats['belum_pct'], 'color' => '#f5c518'],
    ],
    [
        'id' => 'stat-paslon', 'icon' => 'star', 'label' => 'Total Paslon',
        'value' => $fmt($stats['paslon_total']), 'unit' => 'Paslon', 'unitId' => null,
        'sub' => 'Calon bersaing pada periode ini',
        'accent' => '#c8862d', 'soft' => 'rgba(200, 134, 45, 0.12)', 'bar' => null,
    ],
];

// Aksi cepat: satu definisi, tiga kemungkinan tampilan (link / tombol / nonaktif).
$quickActions = [
    [
        'icon' => 'plus', 'title' => 'Tambah Warga', 'desc' => 'Daftarkan pemilih baru ke DPT',
        'href' => $canManageWarga ? route('admin.kelola-warga') : null, 'id' => null, 'enabled' => $canManageWarga,
    ],
    [
        'icon' => 'search', 'title' => 'Cek NIK Warga', 'desc' => 'Verifikasi data pemilih',
        'href' => null, 'id' => 'br-action-cek-nik', 'enabled' => true,
    ],
    [
        'icon' => 'print', 'title' => 'Cetak Laporan', 'desc' => 'Simpan sebagai PDF',
        'href' => null, 'id' => 'br-action-print', 'enabled' => true,
    ],
    [
        'icon' => 'download', 'title' => 'Export Data', 'desc' => 'Unduh rekap CSV / Excel',
        'href' => null, 'id' => 'br-action-export', 'enabled' => true,
    ],
    [
        'icon' => 'megaphone', 'title' => 'Kirim Pengumuman', 'desc' => 'WhatsApp / SMS ke warga',
        'href' => null, 'id' => null, 'enabled' => false,
    ],
];

?>


<!-- ================================================================== -->
<!-- Topbar                                                              -->
<!-- ================================================================== -->
<header class="br-topbar">
    <div class="br-brand">
        <span class="br-logo" aria-hidden="true">EV</span>
        <span class="br-brand-text">
            <strong>Beranda</strong>
            <span>E-Voting Kelurahan Parit Mayor</span>
        </span>
    </div>

    <form class="br-search" id="br-search-form" method="get" action="<?= route('admin.dashboard.cek-nik') ?>">
        <?= $icon('search') ?>
        <input
            type="text"
            id="br-search-nik"
            name="nik"
            inputmode="numeric"
            maxlength="16"
            autocomplete="off"
            placeholder="Cari NIK warga (16 digit)..."
            aria-label="Cari NIK warga"
        >
        <button type="submit">Cari</button>
    </form>

    <div class="br-topbar-right">
        <span class="br-pill br-pill--ok br-pill--desktop" title="Koneksi server aplikasi stabil">
            <span class="br-dot" aria-hidden="true"></span>
            Server Normal
        </span>
        <span class="br-pill br-pill--desktop" title="Enkripsi data aplikasi (AES-256-CBC) aktif">
            <?= $icon('lock') ?>
            Enkripsi AES-256
        </span>

        <div class="br-profile">
            <button type="button" class="br-profile-btn" id="br-profile-btn" aria-expanded="false" aria-controls="br-profile-menu">
                <span class="br-avatar" aria-hidden="true"><?= $esc($initials) ?></span>
                <span class="br-profile-meta">
                    <strong><?= $esc($currentUser?->name) ?></strong>
                    <small><?= $esc($roleLabel) ?></small>
                </span>
                <?= $icon('chevron') ?>
            </button>

            <div class="br-profile-menu" id="br-profile-menu" hidden>
                <div class="br-profile-card">
                    <strong><?= $esc($currentUser?->name) ?></strong>
                    <span><?= $esc($roleLabel) ?> &middot; NIK <?= $esc(User::maskNik($currentUser?->nik)) ?></span>
                </div>
                <?php $brProfileRoute = 'admin.profile'; ?>
                <?php if (Route::has($brProfileRoute)) : ?>
                    <a class="br-profile-link" href="<?= route($brProfileRoute) ?>"><?= $icon('shield') ?> Profil Saya</a>
                <?php endif; ?>
                <form method="post" action="<?= url('/logout') ?>">
                    <?= csrf_field() ?>
                    <button type="submit"><?= $icon('logout') ?> Logout</button>
                </form>
            </div>
        </div>
    </div>
</header>

<main class="br-main">
    <!-- Judul halaman -->
    <div class="br-heading">
        <div>
            <h1>Dashboard <?= $esc($roleLabel) ?></h1>
            <p>Selamat datang, <strong><?= $esc($currentUser?->name) ?></strong> &mdash; Kantor Kelurahan Parit Mayor</p>
        </div>
        <span class="br-date"><?= $esc($tanggal) ?></span>
    </div>

    <!-- Hero Kendali Sesi (gaya disamakan dengan Hasil Voting) -->
    <section class="br-hero" aria-label="Kendali sesi pemilihan">
        <div class="br-hero-top">
            <div>
                <span class="br-hero-status <?= $esc($sesiClass) ?>">
                    <span class="br-status-dot" aria-hidden="true"></span>
                    <?= strtoupper($esc($sesi['label'])) ?>
                </span>
                <?php if ($hasSesi) : ?>
                    <div class="br-hero-chips">
                        <span class="br-hero-chip"><strong><?= (int) $sesiRingkasan['aktif'] ?></strong>&nbsp;Berlangsung</span>
                        <span class="br-hero-chip"><strong><?= (int) $sesiRingkasan['terjadwal'] ?></strong>&nbsp;Terjadwal</span>
                        <span class="br-hero-chip"><strong><?= (int) $sesiRingkasan['selesai'] ?></strong>&nbsp;Selesai</span>
                        <?php if ($canManageSesi) : ?>
                            <a class="br-hero-manage" href="<?= route('admin.kelola-pemilihan') ?>">Kelola Sesi</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
            <span class="br-hero-updated">Diperbarui: <strong><?= date('d/m/Y H:i') ?></strong></span>
        </div>
        <h1><?= $esc($sesi['judul']) ?></h1>
        <p>
            <?php if ($hasSesi) : ?>
                <?= (int) $sesiRingkasan['total'] ?> sesi wilayah terdaftar &bull; Kendali buka / tutup / perpanjang per RT&ndash;RW
            <?php else : ?>
                Kendali sesi pemilihan &bull; Buka / tutup / jadwalkan pemungutan suara
            <?php endif; ?>
        </p>
        <div class="br-hero-actions">
            <?php if ($canManageSesi) : ?>
                <a class="br-btn br-btn-white" href="<?= route('admin.kelola-pemilihan') ?>">
                    <?= $icon('clock') ?>
                    Kelola Sesi
                </a>
            <?php endif; ?>
            <?php if ($canLihatHasil) : ?>
                <a class="br-btn br-btn-ghost" href="<?= route('admin.hasil-voting') ?>">
                    <?= $icon('star') ?>
                    Lihat Hasil
                </a>
            <?php endif; ?>
            <?php if ($canManageWarga) : ?>
                <a class="br-btn br-btn-ghost" href="<?= route('admin.kelola-warga') ?>">
                    <?= $icon('users') ?>
                    Kelola Warga
                </a>
            <?php endif; ?>
        </div>
        <?php if (! empty($sesiKendali)) : ?>
            <div class="br-sesi-mini">
                <?php foreach (array_slice($sesiKendali, 0, 6) as $mini) : ?>
                    <div class="br-sesi-mini-card">
                        <span class="br-mini-dot" aria-hidden="true"><?= $sesiStatusDot[$mini['status']] ?? '<svg width="10" height="10" viewBox="0 0 24 24" fill="#98a2b3" stroke="none"><circle cx="12" cy="12" r="10"/></svg>' ?></span>
                        <div style="min-width: 0;">
                            <strong><?= $esc($mini['nama']) ?></strong>
                            <small><?= $esc($mini['wilayah']) ?> &bull; <?= $esc($sesiStatusLabel[$mini['status']] ?? $mini['status']) ?></small>
                        </div>
                        <div class="br-sesi-mini-meta">
                            <?= $fmt($mini['suara_count']) ?><small>suara</small>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- Hasil pencarian NIK (diisi oleh JS) -->
    <section class="br-card br-nik-result" id="br-nik-panel" hidden aria-live="polite">
        <div class="br-card-head">
            <h2>Hasil Cek NIK</h2>
            <button type="button" class="br-link-btn br-hint" id="br-nik-close">Tutup &times;</button>
        </div>
        <div id="br-nik-body">
            <p class="br-nik-empty">Masukkan 16 digit NIK pada kolom pencarian di atas.</p>
        </div>
    </section>

    <!-- Banner status sesi pemilihan -->
    <section class="br-banner <?= $sesiClass ?>" id="br-banner" aria-label="Status sesi pemilihan">
        <div class="br-banner-info">
            <span class="br-banner-status" id="br-banner-status">Sesi Pemilihan <?= $esc($sesi['label']) ?></span>
            <h2 class="br-banner-title"><?= $esc($bannerJudul) ?></h2>
            <p>
                Sesi pemilihan <?= $esc(mb_strtolower($sesi['label'])) ?> s/d jam
                <strong><?= $esc($sesi['end_time']) ?> WIB</strong>
                &mdash; <span id="br-countdown">memuat&hellip;</span>
            </p>
        </div>

        <?php if ($adaSesi): ?>
            <div class="br-banner-sesi" id="br-sesi-summary" aria-label="Ringkasan sesi pemilihan">
                <div class="br-sesi-badges">
                    <span class="br-sesi-badge is-aktif">
                        <strong id="br-sesi-aktif"><?= (int) $sesiRingkasan['aktif'] ?></strong> Aktif
                    </span>
                    <span class="br-sesi-badge is-terjadwal">
                        <strong id="br-sesi-terjadwal"><?= (int) $sesiRingkasan['terjadwal'] ?></strong> Terjadwal
                    </span>
                    <span class="br-sesi-badge is-selesai">
                        <strong id="br-sesi-selesai"><?= (int) $sesiRingkasan['selesai'] ?></strong> Selesai
                    </span>
                </div>
                <?php if (! empty($sesiAktifList)): ?>
                    <p class="br-sesi-aktif-note" id="br-sesi-aktif-note">
                        Berlangsung:
                        <?= $esc(implode(', ', array_map(fn ($s): string => $s['wilayah'], $sesiAktifList))) ?>
                    </p>
                <?php endif; ?>
                <?php if ($canManageSesi): ?>
                    <a class="br-sesi-manage" href="<?= route('admin.kelola-pemilihan') ?>">Kelola Sesi &amp; Jadwal</a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <a class="br-sesi-manage" href="<?= route('admin.kelola-pemilihan') ?>">Kelola Sesi &amp; Jadwal</a>
        <?php endif; ?>
    </section>

    <!-- Kartu ringkasan statistik -->
    <section class="br-stats" aria-label="Ringkasan statistik">
        <?php foreach ($statCards as $card): ?>
            <article class="br-card br-stat" style="--br-accent: <?= $card['accent'] ?>; --br-soft: <?= $card['soft'] ?>;">
                <div class="br-stat-head">
                    <span class="br-stat-ico"><?= $icon($card['icon']) ?></span>
                    <span class="br-stat-label"><?= $esc($card['label']) ?></span>
                </div>
                <p class="br-stat-value" id="<?= $card['id'] ?>">
                    <?= $card['value'] ?><small<?= $card['unitId'] ? ' id="'.$card['unitId'].'"' : '' ?>><?= $esc($card['unit']) ?></small>
                </p>
                <p class="br-stat-sub"><?= $esc($card['sub']) ?></p>
                <?php if ($card['bar']): ?>
                    <div class="br-progress">
                        <span id="<?= $card['bar']['id'] ?>" style="width: <?= $pct($card['bar']['pct']) ?>%; background: <?= $card['bar']['color'] ?>;"></span>
                    </div>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </section>

    <!-- Aksi cepat -->
    <section class="br-card br-quick" aria-label="Aksi cepat">
        <div class="br-card-head"><h2>Aksi Cepat</h2></div>
        <div class="br-actions">
            <?php foreach ($quickActions as $action): ?>
                <?php
                $body = '<span class="br-action-ico">'.$icon($action['icon']).'</span>'
                    .'<span class="br-action-text"><strong>'.$esc($action['title']).'</strong><small>'.$esc($action['desc']).'</small></span>';
                ?>
                <?php if ($action['enabled'] && $action['href']): ?>
                    <a class="br-action" href="<?= $action['href'] ?>"><?= $body ?></a>
                <?php elseif ($action['enabled']): ?>
                    <button type="button" class="br-action" id="<?= $action['id'] ?>"><?= $body ?></button>
                <?php else: ?>
                    <button type="button" class="br-action" disabled title="Halaman belum tersedia"><?= $body ?></button>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    </section>

   

    <!-- Grafik & panel monitoring -->
    <section class="br-grid" aria-label="Monitoring dan grafik">
        <!-- Perolehan suara -->
        <article class="br-card br-col-6">
            <div class="br-card-head">
                <h2>Perolehan Suara Paslon</h2>
                <span class="br-live">Real-Time</span>
            </div>
            <div class="br-chart-wrap" style="height:210px">
                <canvas id="chart-suara" aria-label="Grafik perolehan suara paslon" role="img"></canvas>
                <div class="br-doughnut-center">
                    <strong id="chart-suara-total"><?= $fmt($stats['sudah']) ?></strong>
                    <span>Suara Masuk</span>
                </div>
            </div>
            <ul class="br-legend" id="perolehan-list">
                <?php foreach ($stats['perolehan'] as $index => $paslon): ?>
                    <li data-kandidat="<?= (int) $paslon['id'] ?>">
                        <span class="br-legend-dot" style="background: <?= $palettes[$index % count($palettes)] ?>;"></span>
                        <span class="br-legend-name">
                            <strong>No. <?= (int) $paslon['no_urut'] ?> &mdash; <?= $esc($paslon['ketua']) ?></strong>
                            <span><?= $esc($paslon['wakil']) ?></span>
                        </span>
                        <span class="br-legend-value">
                            <strong><?= $fmt($paslon['suara']) ?> suara</strong>
                            <span><?= $pct($paslon['pct']) ?>%</span>
                        </span>
                    </li>
                <?php endforeach; ?>
                <?php if (count($stats['perolehan']) === 0): ?>
                    <li class="br-empty">Belum ada data paslon.</li>
                <?php endif; ?>
            </ul>
        </article>

        <!-- Partisipasi per RT/RW -->
        <article class="br-card br-col-6">
            <div class="br-card-head">
                <h2>Partisipasi per RT/RW</h2>
                <span class="br-key" aria-label="Keterangan warna">
                    <span><i style="background: #1f9d55;"></i>&ge;70%</span>
                    <span><i style="background: #f5c518;"></i>50&ndash;69%</span>
                    <span><i style="background: #d64545;"></i>&lt;50%</span>
                </span>
            </div>
            <div class="br-chart-wrap" style="height:330px">
                <canvas id="chart-partisipasi" aria-label="Diagram batang partisipasi per RT/RW" role="img"></canvas>
            </div>
        </article>

        <!-- Aktivitas per jam -->
        <article class="br-card br-col-6">
            <div class="br-card-head">
                <h2>Aktivitas Jam Pemilihan</h2>
                <span class="br-hint" id="jam-hint"><?= $esc($peakText) ?></span>
            </div>
            <div class="br-chart-wrap" style="height:240px">
                <canvas id="chart-jam" aria-label="Tren waktu voting per jam" role="img"></canvas>
            </div>
        </article>

        <!-- Log aktivitas & keamanan -->
        <article class="br-card br-col-6">
            <div class="br-card-head br-card-head--log">
                <h2>Log Aktivitas &amp; Keamanan</h2>
                <div class="br-card-actions">
                    <span class="br-live">Live</span>
                    <?php if (Route::has('admin.activity-logs')) : ?>
                        <a class="br-btn-card" href="<?= route('admin.activity-logs') ?>">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/></svg>
                            <span>Lihat Semua Aktivitas</span>
                        </a>
                    <?php endif; ?>
                    <?php if (Route::has('admin.activity-logs.destroy')) : ?>
                        <form method="POST" action="<?= route('admin.activity-logs.destroy') ?>" onsubmit="return confirm('Hapus SELURUH log aktivitas? Tindakan ini tidak bisa dibatalkan.');">
                            <?= csrf_field() ?>
                            <?= method_field('DELETE') ?>
                            <button type="submit" class="br-btn-card br-btn-card--danger">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><path d="M10 11v6M14 11v6"/></svg>
                                <span>Hapus Aktivitas</span>
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
            <ul class="br-feed" id="feed-list">
                <?php foreach ($stats['feed'] as $item): ?>
                    <?php $isSuara = $item['tipe'] === 'suara'; ?>
                    <li class="br-feed-item" data-waktu="<?= $esc($item['waktu']) ?>">
                        <span class="br-feed-ico <?= $isSuara ? 'is-suara' : ($item['aksi'] === 'sesi' ? 'is-sesi' : 'is-log') ?>">
                            <?= $icon($isSuara ? 'check' : 'shield') ?>
                        </span>
                        <div class="br-feed-body">
                            <?php if ($isSuara): ?>
                                <p class="br-feed-title">Suara baru masuk dari <strong><?= $esc($item['wilayah']) ?></strong></p>
                                <p class="br-feed-meta">Tanpa identitas pemilih &middot; <time datetime="<?= $esc($item['waktu']) ?>"><?= $esc($item['waktu_relatif']) ?></time></p>
                            <?php else: ?>
                                <p class="br-feed-title"><?= $esc($item['deskripsi']) ?></p>
                                <p class="br-feed-meta"><?= $esc($item['pelaku']) ?> &middot; <time datetime="<?= $esc($item['waktu']) ?>"><?= $esc($item['waktu_relatif']) ?></time></p>
                            <?php endif; ?>
                        </div>
                    </li>
                <?php endforeach; ?>
                <?php if (count($stats['feed']) === 0): ?>
                    <li class="br-empty">Belum ada aktivitas tercatat.</li>
                <?php endif; ?>
            </ul>
        </article>
    </section>

    <!-- Tabel verifikasi + status sistem -->
    <section class="br-grid" aria-label="Verifikasi pemilih dan status sistem">
        <article class="br-card br-col-8">
            <div class="br-card-head">
                <h2>Verifikasi Pemilih Terbaru</h2>
                <span class="br-hint">8 warga terakhir yang diverifikasi &amp; aktif</span>
            </div>
            <div class="br-table-wrap">
                <table class="br-table">
                    <thead>
                        <tr>
                            <th scope="col">NIK</th>
                            <th scope="col">Nama Warga</th>
                            <th scope="col">RT/RW</th>
                            <th scope="col">Status Voting</th>
                            <th scope="col">Waktu Aktif</th>
                        </tr>
                    </thead>
                    <tbody id="tbl-terverifikasi">
                        <?php foreach ($stats['terverifikasi'] as $warga): ?>
                            <tr>
                                <td><code class="br-nik"><?= $esc($warga['nik']) ?></code></td>
                                <td><?= $esc($warga['nama']) ?></td>
                                <td><?= $esc($warga['wilayah']) ?></td>
                                <td>
                                    <span class="br-badge <?= $warga['status_voting'] === 'Sudah' ? 'br-badge--sudah' : 'br-badge--belum' ?>">
                                        <?= $esc($warga['status_voting']) ?>
                                    </span>
                                </td>
                                <td class="br-time" data-waktu="<?= $esc($warga['aktif_pada']) ?>"><?= $esc($warga['waktu_aktif']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (count($stats['terverifikasi']) === 0): ?>
                            <tr><td colspan="5" class="br-empty">Belum ada warga terverifikasi.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </article>

        <article class="br-card br-col-4">
            <div class="br-card-head"><h2>Status Sistem</h2></div>
            <ul class="br-sistem" id="sistem-list">
                <?php foreach ($stats['sistem'] as $item): ?>
                    <li>
                        <span class="br-sistem-label"><?= $esc($item['label']) ?></span>
                        <span class="br-sistem-value <?= $item['ok'] ? '' : 'is-bad' ?>"><?= $esc($item['nilai']) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </article>
    </section>
</main>

<div class="br-toast" id="br-toast" role="status" aria-live="polite">
    <?= $icon('check') ?>
    <span id="br-toast-text"></span>
</div>

<?= view('beranda_scripts', [
    'stats' => $stats,
    'palettes' => $palettes,
    'icons' => [
        'suara' => $icon('check'),
        'log' => $icon('shield'),
    ],
])->render() ?>