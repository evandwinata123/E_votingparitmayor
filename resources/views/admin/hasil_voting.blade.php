<?php

use Illuminate\Support\Facades\Auth;

/**
 * Halaman Hasil Perhitungan Suara & Rekapitulasi (E-Voting)
 * Kelurahan Parit Mayor, Kecamatan Pontianak Timur
 *
 * @var array<string, mixed> $session
 * @var array<string, mixed> $summary
 * @var array<int, array<string, mixed>> $kandidats
 * @var array<int, array<string, mixed>> $breakdown_wilayah
 * @var array<int, array<string, mixed>> $hourly_trend
 * @var array<int, array<string, mixed>> $rekap_rw
 * @var array<string, mixed> $audit
 */
$currentUser = Auth::user();
$roleLabel = 'Admin';

$esc = fn ($v) => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
$fmt = fn ($v) => number_format((float) ($v ?? 0), 0, ',', '.');
$pct = fn ($v) => number_format((float) ($v ?? 0), 1, ',', '.');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Hasil Perhitungan Suara (E-Voting) - Kelurahan Parit Mayor</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="stylesheet" href="{{ asset('css/hasil_voting.css') }}">
</head>
<body>
    <!-- Sidebar Partial -->
    <?php echo view('sidebar', ['role' => 'admin'])->render(); ?>

    <div class="sb-shell">
        <!-- Sticky Top Bar -->
        <header class="hv-topbar">
            <div class="hv-topbar-left">
                <nav class="hv-breadcrumb" aria-label="Breadcrumb">
                    <a href="<?php echo route('admin.dashboard'); ?>">Dashboard</a>
                    <span>/</span>
                    <span class="hv-breadcrumb-cur">Hasil Voting</span>
                </nav>
            </div>
            <div class="hv-topbar-right">
                <span class="hv-user-badge">
                    <span><?php echo $esc($currentUser?->name); ?></span>
                    <span class="hv-user-role"><?php echo $esc($roleLabel); ?></span>
                </span>
            </div>
        </header>

        <!-- Main Body -->
        <main class="hv-main">
            <!-- Kop Surat Resmi (Hanya Ditampilkan Saat Dicetak) -->
            <div class="hv-print-header">
                <h2>PEMERINTAH KOTA PONTIANAK</h2>
                <h3>KECAMATAN PONTIANAK TIMUR &mdash; KELURAHAN PARIT MAYOR</h3>
                <p>Jalan Tanjung Raya II, Parit Mayor, Pontianak Timur, Kota Pontianak, Kalimantan Barat 78232</p>
                <div style="margin-top: 10px; font-weight: bold; font-size: 12pt; text-decoration: underline;">
                    BERITA ACARA REKAPITULASI HASIL PEMUNGUTAN SUARA ELEKTRONIK (E-VOTING)
                </div>
                <p style="font-size: 9.5pt;">Nomor Berita Acara: BA/<?php echo date('Y/m'); ?>/EVOTE-PM/<?php echo substr($audit['integrity_hash'], 0, 8); ?></p>
            </div>

            <!-- 1. Executive Summary & Hero Section -->
            <section class="hv-hero">
                <div class="hv-hero-top">
                    <div class="hv-hero-title">
                        <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 8px;">
                            <span class="hv-hero-status-pill <?php echo $esc($session['status_badge_class']); ?>" id="status-badge">
                                <?php if ($session['status'] === 'dibuka') { ?>
                                    <span class="pulse-dot"></span>
                                <?php } ?>
                                <span id="status-label"><?php echo $esc($session['status_label']); ?></span>
                            </span>
                            <?php if (! empty($session['is_multi_session']) && ! empty($session['sesi_ringkasan'])) : ?>
                                <?php $ringkasanSesi = $session['sesi_ringkasan']; ?>
                                <span class="hv-hero-sesi" id="hv-hero-sesi" aria-label="Ringkasan sesi per wilayah">
                                    <span class="hv-sesi-chip is-aktif"><strong><?php echo (int) $ringkasanSesi['aktif']; ?></strong> Aktif</span>
                                    <span class="hv-sesi-chip is-terjadwal"><strong><?php echo (int) $ringkasanSesi['terjadwal']; ?></strong> Terjadwal</span>
                                    <span class="hv-sesi-chip is-selesai"><strong><?php echo (int) $ringkasanSesi['selesai']; ?></strong> Selesai</span>
                                    <?php if (Illuminate\Support\Facades\Route::has('admin.kelola-pemilihan')) : ?>
                                        <a class="hv-sesi-manage" href="<?php echo route('admin.kelola-pemilihan'); ?>">Kelola Sesi</a>
                                    <?php endif; ?>
                                </span>
                            <?php endif; ?>
                            <span style="font-size: 13px; color: rgba(255,255,255,0.75);">
                                Diperbarui: <strong id="last-updated-text"><?php echo $esc($audit['last_updated']); ?></strong>
                            </span>
                        </div>
                        <h1><?php echo $esc($session['judul']); ?></h1>
                        <p><?php echo $esc($session['subjudul']); ?> &bull; Rekapitulasi Suara Sah Real-Time</p>
                    </div>

                    <!-- Action Bar -->
                    <div class="hv-hero-actions">
                        <!-- Auto Refresh Switch -->
                        <div class="hv-toggle-refresh" title="Pembaruan data otomatis per 10 detik">
                            <span>Auto-Refresh:</span>
                            <label class="hv-switch">
                                <input type="checkbox" id="auto-refresh-switch" checked>
                                <span class="hv-slider"></span>
                            </label>
                            <span id="countdown-badge" style="font-weight: 700; color: #32d583;">(10s)</span>
                        </div>

                        <!-- Manual Refresh Button -->
                        <button type="button" class="hv-btn hv-btn-ghost" id="btn-manual-refresh" onclick="fetchLiveResults()" title="Segarkan Data Sekarang">
                            <svg viewBox="0 0 24 24"><path d="M21.5 2v6h-6M21.34 15.57a10 10 0 1 1-.57-8.38l5.67-5.67"/></svg>
                            Segarkan
                        </button>

                        <!-- Export CSV Button -->
                        <a href="<?php echo route('admin.hasil-voting.export'); ?>" class="hv-btn hv-btn-ghost" title="Unduh data dalam format CSV/Excel">
                            <svg viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                            Ekspor CSV
                        </a>

                        <!-- Print Berita Acara Button -->
                        <button type="button" class="hv-btn hv-btn-white" onclick="window.print()" title="Cetak Berita Acara Resmi Kelurahan">
                            <svg viewBox="0 0 24 24"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                            Cetak Laporan
                        </button>
                    </div>
                </div>

                <!-- 4 Ringkasan Eksekutif Cards -->
                <div class="hv-stats-grid">
                    <!-- Total DPT -->
                    <div class="hv-stat-card">
                        <div class="hv-stat-head">
                            <span class="hv-stat-label">Total DPT (Pemilih)</span>
                            <div class="hv-stat-icon">
                                <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                            </div>
                        </div>
                        <div class="hv-stat-val" id="val-dpt"><?php echo $fmt($summary['total_dpt']); ?></div>
                        <div class="hv-stat-sub">
                            <span>Warga Terdaftar Hak Suara Sah</span>
                        </div>
                    </div>

                    <!-- Suara Masuk -->
                    <div class="hv-stat-card">
                        <div class="hv-stat-head">
                            <span class="hv-stat-label">Suara Masuk (Sah)</span>
                            <div class="hv-stat-icon">
                                <svg viewBox="0 0 24 24"><polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                            </div>
                        </div>
                        <div class="hv-stat-val" id="val-suara"><?php echo $fmt($summary['total_suara_masuk']); ?></div>
                        <div class="hv-stat-sub">
                            <span>Suara Sah Tercatat di Ledger</span>
                        </div>
                    </div>

                    <!-- Tingkat Partisipasi -->
                    <div class="hv-stat-card">
                        <div class="hv-stat-head">
                            <span class="hv-stat-label">Tingkat Partisipasi</span>
                            <div class="hv-stat-icon">
                                <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                            </div>
                        </div>
                        <div class="hv-stat-val" id="val-turnout"><?php echo $pct($summary['turnout_percentage']); ?>%</div>
                        <div class="hv-stat-sub">
                            <span id="val-turnout-ratio"><?php echo $fmt($summary['total_suara_masuk']); ?> dari <?php echo $fmt($summary['total_dpt']); ?> Warga</span>
                        </div>
                        <div class="hv-stat-progress-bar">
                            <div class="hv-stat-progress-fill" id="fill-turnout" style="width: <?php echo min(100, (float) $summary['turnout_percentage']); ?>%;"></div>
                        </div>
                    </div>

                    <!-- Belum Memilih / Abstain -->
                    <div class="hv-stat-card">
                        <div class="hv-stat-head">
                            <span class="hv-stat-label">Belum Memilih</span>
                            <div class="hv-stat-icon">
                                <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                            </div>
                        </div>
                        <div class="hv-stat-val" id="val-belum"><?php echo $fmt($summary['total_belum_memilih']); ?></div>
                        <div class="hv-stat-sub">
                            <span id="val-belum-pct"><?php echo $summary['total_dpt'] > 0 ? $pct(($summary['total_belum_memilih'] / $summary['total_dpt']) * 100) : '0'; ?>% Belum Menyalurkan Hak Suara</span>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 2. Visualisasi Perolehan Suara & Candidate Cards -->
            <section class="hv-section">
                <div class="hv-section-head">
                    <div>
                        <h2 class="hv-section-title">
                            <svg viewBox="0 0 24 24"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                            Perolehan Suara Pasangan Calon
                        </h2>
                        <p class="hv-section-desc">Hasil perolehan suara sah masing-masing kandidat pasangan calon.</p>
                    </div>
                </div>

                <!-- Kartu Kandidat Grid -->
                <div class="hv-kandidat-grid" id="kandidat-cards-container">
                    <?php if (empty($kandidats)) { ?>
                        <div style="grid-column: 1/-1; background: #fff; padding: 40px; border-radius: 14px; text-align: center; border: 1px dashed var(--hv-border);">
                            <p style="color: var(--hv-text-muted); margin: 0;">Belum ada data kandidat pasangan calon yang terdaftar.</p>
                        </div>
                    <?php } else { ?>
                        <?php foreach ($kandidats as $k) { ?>
                            <div class="hv-kandidat-card <?php echo $k['is_winner'] ? 'is-winner' : ''; ?>" id="card-kandidat-<?php echo $k['id']; ?>">
                                <?php if ($k['is_winner']) { ?>
                                    <div class="hv-winner-badge">
                                        <svg viewBox="0 0 24 24" style="width:14px;height:14px;fill:currentColor;"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
                                        <span><?php echo $session['status'] === 'selesai' ? 'Pemenang Sah' : 'Unggul Sementara'; ?></span>
                                    </div>
                                <?php } ?>

                                <div>
                                    <div class="hv-kandidat-head">
                                        <div class="hv-no-urut-badge">
                                            <span class="hv-no-urut-num"><?php echo $esc($k['no_urut']); ?></span>
                                            <span class="hv-no-urut-label">Paslon</span>
                                        </div>
                                        <?php if (! empty($k['foto_url'])) { ?>
                                            <img src="<?php echo $esc($k['foto_url']); ?>" alt="Foto <?php echo $esc($k['nama_ketua']); ?>" class="hv-kandidat-avatar">
                                        <?php } else { ?>
                                            <div class="hv-kandidat-avatar-placeholder">
                                                <?php echo mb_substr($k['nama_ketua'], 0, 1).mb_substr($k['nama_wakil'], 0, 1); ?>
                                            </div>
                                        <?php } ?>
                                        <div class="hv-kandidat-names">
                                            <h3 class="hv-kandidat-ketua" title="<?php echo $esc($k['nama_ketua']); ?>">
                                                <?php echo $esc($k['nama_ketua']); ?>
                                            </h3>
                                            <p class="hv-kandidat-wakil" title="Wakil: <?php echo $esc($k['nama_wakil']); ?>">
                                                Wakil: <?php echo $esc($k['nama_wakil']); ?>
                                            </p>
                                        </div>
                                    </div>

                                    <!-- Metric box -->
                                    <div class="hv-kandidat-metric">
                                        <div class="hv-metric-top">
                                            <div class="hv-metric-votes">
                                                <span class="kandidat-votes-val"><?php echo $fmt($k['suara']); ?></span>
                                                <small>Suara</small>
                                            </div>
                                            <div class="hv-metric-pct kandidat-pct-val">
                                                <?php echo $pct($k['persentase']); ?>%
                                            </div>
                                        </div>
                                        <div class="hv-progress-wrap">
                                            <div class="hv-progress-fill kandidat-progress-fill" style="width: <?php echo min(100, (float) $k['persentase']); ?>%;"></div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Footer / Accordion Visi Misi -->
                                <div class="hv-kandidat-footer">
                                    <span style="font-size: 12px; color: var(--hv-text-muted);">
                                        Nomor Urut <?php echo $esc($k['no_urut']); ?>
                                    </span>
                                    <?php if (! empty($k['visi_misi'])) { ?>
                                        <button type="button" class="hv-btn-visimisi" onclick="toggleVisiMisi(<?php echo $k['id']; ?>)">
                                            <span>Visi & Misi</span>
                                            <svg viewBox="0 0 24 24" style="width:12px;height:12px;stroke:currentColor;fill:none;stroke-width:2;"><polyline points="6 9 12 15 18 9"/></svg>
                                        </button>
                                    <?php } ?>
                                </div>
                                <?php if (! empty($k['visi_misi'])) { ?>
                                    <div class="hv-visimisi-panel" id="visimisi-<?php echo $k['id']; ?>">
                                        <?php echo $esc($k['visi_misi']); ?>
                                    </div>
                                <?php } ?>
                            </div>
                        <?php } ?>
                    <?php } ?>
                </div>

                <!-- Grafik Perbandingan Perolehan Suara (Bar Chart) -->
                <div class="hv-chart-card">
                    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;">
                        <div>
                            <h3 style="margin: 0; font-size: 15px; font-weight: 700; color: var(--hv-text);">
                                Diagram Batang Perolehan Suara Riil
                            </h3>
                            <p style="margin: 2px 0 0 0; font-size: 12px; color: var(--hv-text-muted);">
                                Visualisasi perbandingan persentase perolehan suara terhadap total suara sah masuk.
                            </p>
                        </div>
                    </div>

                    <div class="hv-bars-list" id="bars-list-container">
                        <?php
                        $barColors = ['gold', 'blue', 'purple'];
                        foreach ($kandidats as $idx => $k) {
                            $colorClass = $k['is_winner'] ? 'gold' : ($barColors[$idx % count($barColors)] ?? 'blue');
                            ?>
                            <div class="hv-bar-item" id="bar-item-<?php echo $k['id']; ?>">
                                <div class="hv-bar-label-row">
                                    <span class="hv-bar-title">
                                        No. <?php echo $esc($k['no_urut']); ?> &mdash; <?php echo $esc($k['nama_ketua']); ?> &amp; <?php echo $esc($k['nama_wakil']); ?>
                                        <?php if ($k['is_winner']) { ?>
                                            <span style="color:#d97706; font-size:11px; margin-left:6px;">(Unggul)</span>
                                        <?php } ?>
                                    </span>
                                    <span class="hv-bar-score">
                                        <strong class="bar-votes"><?php echo $fmt($k['suara']); ?> Suara</strong>
                                        <span style="color:var(--hv-text-muted); margin-left: 6px;">(<span class="bar-pct"><?php echo $pct($k['persentase']); ?></span>%)</span>
                                    </span>
                                </div>
                                <div class="hv-bar-track">
                                    <div class="hv-bar-fill <?php echo $colorClass; ?> bar-fill" style="width: <?php echo max(5, min(100, (float) $k['persentase'])); ?>%;">
                                        <span><?php echo $pct($k['persentase']); ?>%</span>
                                    </div>
                                </div>
                            </div>
                        <?php } ?>
                    </div>
                </div>
            </section>

            <!-- 3. Rincian & Breakdowns Data (Filter & Statistik Wilayah) -->
            <section class="hv-section">
                <div class="hv-section-head">
                    <div>
                        <h2 class="hv-section-title">
                            <svg viewBox="0 0 24 24"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                            Rincian Perolehan Suara per Wilayah (RT / RW)
                        </h2>
                        <p class="hv-section-desc">Distribusi suara sah perolehan setiap pasangan calon berdasarkan rukun tetangga dan rukun warga.</p>
                    </div>
                </div>

                <!-- Table Breakdown Wilayah -->
                <div class="hv-table-card">
                    <div class="hv-table-toolbar">
                        <div class="hv-filter-group">
                            <label class="hv-filter-label" for="filter-rw">Saring Wilayah RW:</label>
                            <select id="filter-rw" class="hv-select" onchange="filterWilayahTable()">
                                <option value="all">Semua RW (Semua Wilayah)</option>
                                <?php
                                $rws = array_unique(array_column($breakdown_wilayah, 'rw'));
                                sort($rws);
                                foreach ($rws as $rwVal) {
                                    ?>
                                    <option value="<?php echo $esc($rwVal); ?>">RW <?php echo $esc($rwVal); ?></option>
                                <?php } ?>
                            </select>
                        </div>
                        <div style="font-size: 12.5px; color: var(--hv-text-muted);">
                            Menampilkan <strong id="wilayah-count"><?php echo count($breakdown_wilayah); ?></strong> titik RT/RW
                        </div>
                    </div>

                    <div class="hv-table-responsive">
                        <table class="hv-table" id="wilayah-table">
                            <thead>
                                <tr>
                                    <th style="width: 48px; text-align: center;">No</th>
                                    <th>Wilayah (RT / RW)</th>
                                    <th style="text-align: right;">Total DPT</th>
                                    <th style="text-align: right;">Suara Masuk</th>
                                    <th style="text-align: right;">Partisipasi</th>
                                    <?php foreach ($kandidats as $k) { ?>
                                        <th style="text-align: right;">
                                            Paslon #<?php echo $esc($k['no_urut']); ?>
                                        </th>
                                    <?php } ?>
                                    <th>Paslon Terunggul</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($breakdown_wilayah)) { ?>
                                    <tr>
                                        <td colspan="<?php echo 6 + count($kandidats); ?>" style="text-align: center; color: var(--hv-text-muted); padding: 30px;">
                                            Belum ada data wilayah pemilih yang tercatat.
                                        </td>
                                    </tr>
                                <?php } else { ?>
                                    <?php foreach ($breakdown_wilayah as $idx => $w) { ?>
                                        <tr data-rw="<?php echo $esc($w['rw']); ?>">
                                            <td style="text-align: center; color: var(--hv-text-muted); font-weight: 600;">
                                                <?php echo $idx + 1; ?>
                                            </td>
                                            <td>
                                                <strong style="color: var(--hv-primary);"><?php echo $esc($w['wilayah_label']); ?></strong>
                                            </td>
                                            <td style="text-align: right;"><?php echo $fmt($w['dpt']); ?></td>
                                            <td style="text-align: right; font-weight: 700;"><?php echo $fmt($w['suara_masuk']); ?></td>
                                            <td style="text-align: right;">
                                                <span style="font-weight: 700; color: <?php echo $w['turnout_percentage'] >= 75 ? '#027a48' : '#b54708'; ?>;">
                                                    <?php echo $pct($w['turnout_percentage']); ?>%
                                                </span>
                                            </td>
                                            <?php foreach ($kandidats as $k) {
                                                $cv = $w['votes_per_kandidat'][$k['id']] ?? 0;
                                                ?>
                                                <td style="text-align: right; font-weight: 600;">
                                                    <?php echo $fmt($cv); ?>
                                                </td>
                                            <?php } ?>
                                            <td>
                                                <?php if ($w['leading_kandidat_label'] !== '-') { ?>
                                                    <span class="hv-badge-lead">
                                                        <svg viewBox="0 0 24 24" style="width:12px;height:12px;fill:currentColor;"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
                                                        <?php echo $esc($w['leading_kandidat_label']); ?>
                                                    </span>
                                                <?php } else { ?>
                                                    <span style="color: var(--hv-text-muted);">&mdash;</span>
                                                <?php } ?>
                                            </td>
                                        </tr>
                                    <?php } ?>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- 3b. Rekapitulasi per Sesi Pemilihan (jadwal multi RT/RW) -->
                <?php if (! empty($rekap_sesi)) : ?>
                <div class="hv-section-head" style="margin-top: 34px;">
                    <div>
                        <h2 class="hv-section-title">
                            <svg viewBox="0 0 24 24"><path d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2z"/></svg>
                            Rekapitulasi per Sesi Pemilihan (Jadwal per RT / RW)
                        </h2>
                        <p class="hv-section-desc">Hasil dihitung untuk setiap sesi/jadwal pemungutan suara. Setiap wilayah (RT/RW) dihitung terpisah sesuai jadwalnya.</p>
                    </div>
                </div>

                <div class="hv-table-card">
                    <div class="hv-table-responsive">
                        <table class="hv-table" id="sesi-table">
                            <thead>
                                <tr>
                                    <th style="width: 48px; text-align: center;">No</th>
                                    <th>Nama Sesi &amp; Wilayah</th>
                                    <th>Jadwal</th>
                                    <th style="text-align: center;">Status</th>
                                    <th style="text-align: right;">Suara Masuk</th>
                                    <th>Paslon Terunggul</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($rekap_sesi as $idx => $s) : ?>
                                    <tr>
                                        <td style="text-align: center; color: var(--hv-text-muted); font-weight: 600;">
                                            <?php echo $idx + 1; ?>
                                        </td>
                                        <td>
                                            <strong style="color: var(--hv-text);"><?php echo $esc($s['nama']); ?></strong>
                                            <div style="font-size: 12px; color: var(--hv-text-muted); display: inline-flex; align-items: center; gap: 4px;">
                                                <svg style="width:12px; height:12px; stroke:currentColor; fill:none; stroke-width:2; stroke-linecap:round; stroke-linejoin:round;" viewBox="0 0 24 24"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                                                <span><?php echo $esc($s['wilayah_label']); ?></span>
                                            </div>
                                        </td>
                                        <td style="font-size: 12.5px; color: var(--hv-text-muted); white-space: nowrap;">
                                            <?php echo $esc($s['start_at']); ?><br>&rarr; <?php echo $esc($s['end_at']); ?>
                                        </td>
                                        <td style="text-align: center;">
                                            <?php
                                                $sesiBadgeClass = [
                                                    'dibuka' => 'is-active',
                                                    'scheduled' => 'is-scheduled',
                                                    'ditutup' => 'is-locked',
                                                    'selesai' => 'is-finished',
                                                ][$s['status']] ?? 'is-locked';
                                            ?>
                                            <span class="badge <?php echo $sesiBadgeClass; ?>"><?php echo $esc($s['status_label']); ?></span>
                                        </td>
                                        <td style="text-align: right; font-weight: 700;"><?php echo $fmt($s['suara_masuk']); ?></td>
                                        <td>
                                            <?php if (($s['leading_kandidat_label'] ?? '-') !== '-' && $s['leading_kandidat_label'] !== null) : ?>
                                                <span class="hv-badge-lead">
                                                    <svg viewBox="0 0 24 24" style="width:12px;height:12px;fill:currentColor;"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
                                                    <?php echo $esc($s['leading_kandidat_label']); ?>
                                                </span>
                                            <?php else : ?>
                                                <span style="color: var(--hv-text-muted);">&mdash;</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Dua Kolom: Tren Per Jam & Rekapitulasi per RW -->
                <div class="hv-two-col">
                    <!-- Tren Per Jam Hari Ini -->
                    <div class="hv-chart-card">
                        <h3 style="margin: 0; font-size: 15px; font-weight: 700; color: var(--hv-text);">
                            Tren Partisipasi Warga per Jam (07:00 &mdash; 19:00 WIB)
                        </h3>
                        <p style="margin: 2px 0 0 0; font-size: 12px; color: var(--hv-text-muted);">
                            Grafik intensitas waktu kedatangan warga menyalurkan hak suara.
                        </p>
                        <?php
                        $maxHourly = ! empty($hourly_trend) ? max(array_column($hourly_trend, 'suara')) : 0;
                        ?>
                        <div class="hv-hourly-chart" id="hourly-chart">
                            <?php foreach ($hourly_trend as $h) {
                                $hH = $maxHourly > 0 ? round(($h['suara'] / $maxHourly) * 100) : 0;
                                ?>
                                <div class="hv-hourly-col" title="<?php echo $esc($h['jam']); ?>: <?php echo $fmt($h['suara']); ?> Suara">
                                    <span class="hv-hourly-val"><?php echo $h['suara'] > 0 ? $fmt($h['suara']) : ''; ?></span>
                                    <div class="hv-hourly-bar" style="height: <?php echo max(4, $hH); ?>%;"></div>
                                    <span class="hv-hourly-label"><?php echo substr($h['jam'], 0, 2); ?></span>
                                </div>
                            <?php } ?>
                        </div>
                    </div>

                    <!-- Rekap Partisipasi per RW -->
                    <div class="hv-chart-card">
                        <h3 style="margin: 0; font-size: 15px; font-weight: 700; color: var(--hv-text);">
                            Tingkat Partisipasi Antar RW
                        </h3>
                        <p style="margin: 2px 0 0 0; font-size: 12px; color: var(--hv-text-muted);">
                            Perbandingan persentase kehadiran pemilih per rukun warga.
                        </p>
                        <div class="hv-bars-list" style="margin-top: 14px;">
                            <?php if (empty($rekap_rw)) { ?>
                                <p style="color: var(--hv-text-muted); font-size: 12.5px;">Belum ada data RW.</p>
                            <?php } else { ?>
                                <?php foreach ($rekap_rw as $rwItem) { ?>
                                    <div class="hv-bar-item">
                                        <div class="hv-bar-label-row">
                                            <span class="hv-bar-title"><?php echo $esc($rwItem['rw']); ?></span>
                                            <span class="hv-bar-score">
                                                <strong><?php echo $fmt($rwItem['suara']); ?> / <?php echo $fmt($rwItem['dpt']); ?> Warga</strong>
                                                <span style="color: var(--hv-primary); margin-left: 6px;">(<?php echo $pct($rwItem['pct']); ?>%)</span>
                                            </span>
                                        </div>
                                        <div class="hv-progress-wrap" style="height: 8px;">
                                            <div class="hv-progress-fill" style="width: <?php echo min(100, (float) $rwItem['pct']); ?>%;"></div>
                                        </div>
                                    </div>
                                <?php } ?>
                            <?php } ?>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 4. Audit Keamanan & Transparansi Data Cryptographic -->
            <section class="hv-audit-card">
                <div class="hv-audit-head">
                    <div class="hv-audit-title">
                        <svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                        <span>Audit Keamanan &amp; Integritas Data Kriptografis Ledger</span>
                    </div>
                    <span class="hv-audit-verified-badge">
                        <svg viewBox="0 0 24 24" style="width:14px;height:14px;fill:currentColor;"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/></svg>
                        <span><?php echo $esc($audit['verification_status']); ?></span>
                    </span>
                </div>

                <div class="hv-audit-grid">
                    <div class="hv-audit-item">
                        <label>Blok Identifikasi Pemilihan</label>
                        <div style="font-weight: 700; font-size: 15px; color: #fff;">
                            <?php echo $esc($audit['block_id']); ?>
                        </div>
                    </div>
                    <div class="hv-audit-item">
                        <label>Algoritma Keamanan &amp; Protokol</label>
                        <div style="font-weight: 600; font-size: 13.5px; color: #cbd5e1;">
                            <?php echo $esc($audit['algorithm']); ?>
                        </div>
                    </div>
                    <div class="hv-audit-item">
                        <label>Suara Tidak Sah / Rusak</label>
                        <div style="font-weight: 700; font-size: 14px; color: #34d399;">
                            0 Suara (Anti-Surat Suara Rusak)
                        </div>
                    </div>
                    <div class="hv-audit-item" style="grid-column: 1 / -1;">
                        <label>SHA-256 Ledger Hash Signature (Integritas Database):</label>
                        <div class="hv-hash-box">
                            <span id="audit-hash-val"><?php echo $esc($audit['integrity_hash']); ?></span>
                            <button type="button" class="hv-btn-copy-hash" onclick="copyHash('<?php echo $esc($audit['integrity_hash']); ?>')" title="Salin Kode Hash Integrity">
                                <svg viewBox="0 0 24 24" style="width:16px;height:16px;stroke:currentColor;fill:none;stroke-width:2;"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                            </button>
                        </div>
                        <small style="color: #94a3b8; font-size: 11px; margin-top: 4px; display: block;">
                            Hash dihasilkan secara otomatis berdasarkan ledger seluruh transaksi pemungutan suara sah. Setiap perubahan ilegal pada database akan membatalkan tanda tangan digital ini.
                        </small>
                    </div>
                </div>
            </section>

            <!-- 5. Tanda Tangan Berita Acara Resmi (Muncul Saat Cetak) -->
            <div class="hv-print-footer">
                <p style="text-align: justify; font-size: 10pt; line-height: 1.5;">
                    Demikian Berita Acara Rekapitulasi Hasil Pemungutan Suara Secara Elektronik (E-Voting) ini dibuat dengan sebenarnya dalam rangkap secukupnya, ditandatangani oleh Ketua Panitia Pemilihan (KPPS), para saksi pasangan calon, dan disahkan oleh Lurah Parit Mayor untuk dipergunakan sebagaimana mestinya.
                </p>
                <div style="text-align: right; margin-top: 20px; font-size: 10pt;">
                    Pontianak, <?php echo date('d F Y'); ?>
                </div>

                <div class="hv-sign-grid">
                    <div class="hv-sign-box">
                        <div class="hv-sign-role">Saksi Paslon 01 &amp; 02</div>
                        <div style="height: 60px;"></div>
                        <div class="hv-sign-name">( ........................................ )</div>
                        <div class="hv-sign-nip">Saksi Sah Pasangan Calon</div>
                    </div>
                    <div class="hv-sign-box">
                        <div class="hv-sign-role">Ketua Panitia Pemilihan (KPPS)</div>
                        <div style="height: 60px;"></div>
                        <div class="hv-sign-name">( ........................................ )</div>
                        <div class="hv-sign-nip">Panitia Pemilihan Kelurahan</div>
                    </div>
                    <div class="hv-sign-box">
                        <div class="hv-sign-role">Mengetahui,<br>Lurah Parit Mayor</div>
                        <div style="height: 60px;"></div>
                        <div class="hv-sign-name">( ........................................ )</div>
                        <div class="hv-sign-nip">NIP. ........................................</div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Toast Notification -->
    <div class="hv-toast" id="hv-toast">
        <svg viewBox="0 0 24 24" style="width:16px;height:16px;stroke:#32d583;fill:none;stroke-width:2;"><polyline points="20 6 9 17 4 12"/></svg>
        <span id="hv-toast-msg">Notifikasi</span>
    </div>

    <script>
        // Toggle Visi Misi
        function toggleVisiMisi(id) {
            const panel = document.getElementById('visimisi-' + id);
            if (!panel) return;
            panel.style.display = panel.style.display === 'block' ? 'none' : 'block';
        }

        // Salin Hash ke Clipboard
        function copyHash(hash) {
            if (navigator.clipboard) {
                navigator.clipboard.writeText(hash).then(() => {
                    showToast('Kode Hash SHA-256 berhasil disalin!');
                });
            } else {
                const ta = document.createElement('textarea');
                ta.value = hash;
                document.body.appendChild(ta);
                ta.select();
                document.execCommand('copy');
                document.body.removeChild(ta);
                showToast('Kode Hash SHA-256 berhasil disalin!');
            }
        }

        // Filter tabel per RW
        function filterWilayahTable() {
            const sel = document.getElementById('filter-rw').value;
            const rows = document.querySelectorAll('#wilayah-table tbody tr');
            let visibleCount = 0;

            rows.forEach(row => {
                const rw = row.getAttribute('data-rw');
                if (sel === 'all' || rw === sel) {
                    row.style.display = '';
                    visibleCount++;
                } else {
                    row.style.display = 'none';
                }
            });

            const countEl = document.getElementById('wilayah-count');
            if (countEl) countEl.textContent = visibleCount;
        }

        // Toast Helper
        function showToast(msg) {
            const t = document.getElementById('hv-toast');
            const m = document.getElementById('hv-toast-msg');
            if (!t || !m) return;
            m.textContent = msg;
            t.classList.add('show');
            setTimeout(() => {
                t.classList.remove('show');
            }, 3000);
        }

        // Real-Time Auto Refresh Logic
        let refreshSeconds = 10;
        let countdownTimer = null;
        let autoRefreshEnabled = true;

        const autoSwitch = document.getElementById('auto-refresh-switch');
        const countdownBadge = document.getElementById('countdown-badge');

        function startCountdown() {
            clearInterval(countdownTimer);
            refreshSeconds = 10;
            if (countdownBadge) countdownBadge.textContent = '(' + refreshSeconds + 's)';

            countdownTimer = setInterval(() => {
                if (!autoRefreshEnabled) return;
                refreshSeconds--;
                if (countdownBadge) countdownBadge.textContent = '(' + refreshSeconds + 's)';
                if (refreshSeconds <= 0) {
                    fetchLiveResults();
                    refreshSeconds = 10;
                }
            }, 1000);
        }

        if (autoSwitch) {
            autoSwitch.addEventListener('change', function () {
                autoRefreshEnabled = this.checked;
                if (autoRefreshEnabled) {
                    startCountdown();
                    showToast('Auto-refresh diaktifkan (10 detik)');
                } else {
                    clearInterval(countdownTimer);
                    if (countdownBadge) countdownBadge.textContent = '(Off)';
                    showToast('Auto-refresh dinonaktifkan');
                }
            });
        }

        // Fetch Data Hasil Voting via JSON
        function fetchLiveResults() {
            const btn = document.getElementById('btn-manual-refresh');
            if (btn) btn.style.opacity = '0.5';

            fetch('<?php echo route('admin.hasil-voting.data'); ?>', {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(res => res.json())
            .then(data => {
                updateUIWithData(data);
                if (btn) btn.style.opacity = '1';
            })
            .catch(err => {
                console.error('Gagal memperbarui data:', err);
                if (btn) btn.style.opacity = '1';
            });
        }

        function updateUIWithData(data) {
            // Summary metrics
            const fmt = (num) => new Intl.NumberFormat('id-ID').format(num);
            const pct = (num) => Number(num).toFixed(1).replace('.', ',');

            const valDpt = document.getElementById('val-dpt');
            const valSuara = document.getElementById('val-suara');
            const valTurnout = document.getElementById('val-turnout');
            const valTurnoutRatio = document.getElementById('val-turnout-ratio');
            const fillTurnout = document.getElementById('fill-turnout');
            const valBelum = document.getElementById('val-belum');
            const valBelumPct = document.getElementById('val-belum-pct');
            const lastUpdated = document.getElementById('last-updated-text');
            const statusLabel = document.getElementById('status-label');
            const auditHash = document.getElementById('audit-hash-val');

            if (valDpt) valDpt.textContent = fmt(data.summary.total_dpt);
            if (valSuara) valSuara.textContent = fmt(data.summary.total_suara_masuk);
            if (valTurnout) valTurnout.textContent = pct(data.summary.turnout_percentage) + '%';
            if (valTurnoutRatio) valTurnoutRatio.textContent = fmt(data.summary.total_suara_masuk) + ' dari ' + fmt(data.summary.total_dpt) + ' Warga';
            if (fillTurnout) fillTurnout.style.width = Math.min(100, data.summary.turnout_percentage) + '%';
            if (valBelum) valBelum.textContent = fmt(data.summary.total_belum_memilih);
            if (valBelumPct) {
                const bPct = data.summary.total_dpt > 0 ? (data.summary.total_belum_memilih / data.summary.total_dpt * 100) : 0;
                valBelumPct.textContent = pct(bPct) + '% Belum Menyalurkan Hak Suara';
            }
            if (lastUpdated) lastUpdated.textContent = data.audit.last_updated;
            if (statusLabel) statusLabel.textContent = data.session.status_label;
            if (auditHash) auditHash.textContent = data.audit.integrity_hash;

            // Update kandidat cards
            if (data.kandidats && data.kandidats.length > 0) {
                data.kandidats.forEach(k => {
                    const card = document.getElementById('card-kandidat-' + k.id);
                    if (card) {
                        const votesVal = card.querySelector('.kandidat-votes-val');
                        const pctVal = card.querySelector('.kandidat-pct-val');
                        const fillVal = card.querySelector('.kandidat-progress-fill');
                        if (votesVal) votesVal.textContent = fmt(k.suara);
                        if (pctVal) pctVal.textContent = pct(k.persentase) + '%';
                        if (fillVal) fillVal.style.width = Math.min(100, k.persentase) + '%';

                        if (k.is_winner) {
                            card.classList.add('is-winner');
                        } else {
                            card.classList.remove('is-winner');
                        }
                    }

                    // Update bar item
                    const barItem = document.getElementById('bar-item-' + k.id);
                    if (barItem) {
                        const barVotes = barItem.querySelector('.bar-votes');
                        const barPct = barItem.querySelector('.bar-pct');
                        const barFill = barItem.querySelector('.bar-fill');
                        if (barVotes) barVotes.textContent = fmt(k.suara) + ' Suara';
                        if (barPct) barPct.textContent = pct(k.persentase);
                        if (barFill) {
                            barFill.style.width = Math.max(5, Math.min(100, k.persentase)) + '%';
                            const span = barFill.querySelector('span');
                            if (span) span.textContent = pct(k.persentase) + '%';
                        }
                    }
                });
            }
        }

        // Start Auto Refresh Timer on Load
        document.addEventListener('DOMContentLoaded', () => {
            startCountdown();
        });
    </script>
</body>
</html>
