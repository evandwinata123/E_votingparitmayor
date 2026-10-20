<?php
use Illuminate\Support\Facades\Auth;

/** @var \App\Models\User $user */
/** @var \App\Models\Vote|null $vote */
/** @var bool $has_voted */
/** @var bool|null $is_eligible */
/** @var bool|null $is_out_of_scope */
/** @var bool|null $has_sesi */
/** @var string|null $target_scope_label */
/** @var \Illuminate\Database\Eloquent\Collection|\App\Models\Kandidat[] $kandidat */
/** @var \Illuminate\Support\Collection $perolehan */
/** @var array $sesi */
/** @var \App\Models\SesiPemilihan|null $active_sesi */
/** @var \App\Models\SesiPemilihan|null $upcoming_sesi */
/** @var bool|null $sesi_dibuka */
/** @var array|null $per_rt */
/** @var array|null $pemenang_per_rt */
/** @var int $dpt_count */
/** @var int $vote_count */

$fmt = fn ($val) => number_format((float) $val, 0, ',', '.');
$pct = fn ($val) => number_format((float) $val, 1, ',', '.');
$esc = fn ($val) => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');

// ---- Ikon SVG (gaya Lucide) ----
$icons = [
    'vote'     => '<path d="m9 12 2 2 4-4"/><path d="M5 7c0-1.1.9-2 2-2h10a2 2 0 0 1 2 2v12H5V7Z"/><path d="M22 19H2"/>',
    'pin'      => '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>',
    'check'    => '<circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/>',
    'alert'    => '<path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/>',
    'clock'    => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
    'calendar' => '<rect width="18" height="18" x="3" y="4" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
    'id'       => '<rect width="18" height="14" x="3" y="5" rx="2"/><circle cx="9" cy="11" r="2"/><path d="M15 9h3M15 13h3M6 17c.5-1.5 1.5-2 3-2s2.5.5 3 2"/>',
    'user'     => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
    'file'     => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8M8 17h8"/>',
    'printer'  => '<path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect width="12" height="8" x="6" y="14"/>',
    'trophy'   => '<path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6M18 9h1.5a2.5 2.5 0 0 0 0-5H18M4 22h16M10 14.66V17c0 .55-.47.98-1.21 1.21C7.85 18.75 7 20.24 7 22M14 14.66V17c0 .55.47.98 1.21 1.21C16.15 18.75 17 20.24 17 22"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/>',
    'scale'    => '<path d="M12 3v18M5 7h14M5 7l-3 8a4 4 0 0 0 6 0L5 7zM19 7l-3 8a4 4 0 0 0 6 0l-3-8z"/>',
    'landmark' => '<path d="M3 22h18M6 18v-7M10 18v-7M14 18v-7M18 18v-7M12 2 3 7h18z"/>',
    'ban'      => '<circle cx="12" cy="12" r="10"/><path d="m4.9 4.9 14.2 14.2"/>',
    'shield'   => '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/>',
];
$ic = fn (string $name, string $cls = '') => '<svg class="ic ' . $cls . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($icons[$name] ?? '') . '</svg>';

$currentUser = $user ?? Auth::user();
$isVerified = $currentUser?->isVerified() ?? false;
$hasVoted = $has_voted ?? ($currentUser?->hasVoted() ?? false);
$userVote = $vote ?? $currentUser?->vote;
$isEligible = $is_eligible ?? true;
$isOutOfScope = ! empty($is_out_of_scope);
$hasSesi = $has_sesi ?? (($active_sesi !== null) || ($upcoming_sesi !== null));
$targetScopeLabel = $target_scope_label ?? 'Seluruh Kelurahan Parit Mayor';

$activeTab = request()->query('tab', 'beranda');
if (!in_array($activeTab, ['beranda', 'bukti', 'hasil'], true)) {
    $activeTab = 'beranda';
}

// Sesi aktif & sesi akan datang (mode multi-sesi).
$sesiAktif = $active_sesi ?? null;
$upcomingSesi = $upcoming_sesi ?? null;

// Pemenang resmi per RT/RW dari sesi yang sudah selesai (mode multi-sesi).
$pemenangPerRt = $pemenang_per_rt ?? [];

$firstName = explode(' ', trim($currentUser?->name ?? 'Warga'))[0] ?: 'Warga';
$partisipasi = $dpt_count > 0 ? round($vote_count / $dpt_count * 100, 1) : 0;
$sesiDibuka = ($sesi['status'] ?? '') === 'dibuka';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="<?php echo csrf_token(); ?>">
    <meta name="theme-color" content="#0b3d20">
    <title>Beranda Warga - E-Voting Kelurahan Parit Mayor</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">

    <!-- Font Inter (Google Fonts) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('css/warga-dashboard.css') }}">
</head>
<body>
<div class="app">

    <!-- ================= HERO ================= -->
    <header class="hero">
        <div class="hero-top">
            <div class="brand">
                <div class="brand-logo">
                    <img src="{{ asset('images/logoparma.png') }}" alt="Logo E-Voting">
                </div>
                <span>E-VOTE Paritmayor</span>
            </div>
            <div class="hero-actions">
                <form method="POST" action="<?php echo route('logout'); ?>" onsubmit="return confirm('Yakin ingin keluar dari akun? Pastikan Anda sudah menyelesaikan pilihan Anda.');">
                    <?php echo csrf_field(); ?>
                    <button type="submit" class="logout-btn" title="Keluar dari akun" aria-label="Keluar dari akun">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                        Keluar
                    </button>
                </form>
            </div>
        </div>

        <h1 class="hero-title">Selamat Datang, <?php echo $esc($firstName); ?>!</h1>
        <p class="hero-sub">Mari gunakan hak suara Anda hari ini</p>
        <div class="hero-meta">
            <span class="pill"><?php echo $ic('id', 'ic-sm'); ?> <?php echo $esc(\App\Models\User::maskNik($currentUser?->nik)); ?></span>
            <span class="pill"><?php echo $ic('pin', 'ic-sm'); ?> <?php echo $esc($currentUser?->wilayah ?? 'RT - / RW -'); ?></span>
        </div>
    </header>

    <main class="content">

        <?php if (session('success')): ?>
            <div class="alert alert-success lift"><?php echo $ic('check'); ?><span><?php echo $esc(session('success')); ?></span></div>
        <?php endif; ?>
        <?php if (session('error')): ?>
            <div class="alert alert-error lift"><?php echo $ic('alert'); ?><span><?php echo $esc(session('error')); ?></span></div>
        <?php endif; ?>

        <!-- ================= TAB: BERANDA ================= -->
        <div id="tab-beranda" class="tab-content" style="display: <?php echo $activeTab === 'beranda' ? 'block' : 'none'; ?>;">

            <!-- Kartu pemilihan aktif -->
            <div class="card election-card lift">
                <?php if ($hasVoted): ?>
                    <span class="tag green"><?php echo $ic('check', 'ic-sm'); ?> Suara Tercatat</span>
                <?php elseif ($sesiDibuka): ?>
                    <span class="tag"><?php echo $ic('vote', 'ic-sm'); ?> Pemilihan Aktif</span>
                <?php else: ?>
                    <span class="tag gray"><?php echo $esc($sesi['label']); ?></span>
                <?php endif; ?>

                <?php if (! empty($active_sesi)): ?>
                    <div><span class="sesi-badge"><?php echo $ic('vote', 'ic-sm'); ?> Sesi Wilayah: <?php echo $esc($active_sesi->wilayah_label); ?></span></div>
                <?php endif; ?>

                <h2 class="election-title"><?php echo $esc($sesi['judul']); ?></h2>
                <p class="election-desc">
                    <?php if ($hasVoted): ?>
                        Terima kasih sudah berpartisipasi. Simpan bukti voting digital Anda.
                    <?php elseif ($sesiDibuka): ?>
                        Pilih pasangan calon sebelum sesi pemilihan berakhir.
                    <?php elseif ($upcomingSesi): ?>
                        Sesi wilayah Anda (<?php echo $esc(optional($upcomingSesi)->wilayah_label); ?>) dijadwalkan pada <strong><?php echo $esc(optional(optional($upcomingSesi)->start_at)->translatedFormat('d F Y, H:i')); ?> &ndash; <?php echo $esc(optional(optional($upcomingSesi)->end_at)->translatedFormat('H:i')); ?> WIB</strong>.
                    <?php elseif (! $hasSesi): ?>
                        Panitia pemilihan belum menambahkan jadwal sesi untuk wilayah Anda (<?php echo $esc($currentUser?->wilayah); ?>). Silakan tunggu pengumuman jadwal sesi dari panitia.
                    <?php else: ?>
                        Sesi pemungutan suara saat ini: <?php echo $esc(mb_strtolower((string) ($sesi['label'] ?? ''), 'UTF-8')); ?>.
                    <?php endif; ?>
                </p>

                <?php if ($hasVoted): ?>
                    <button type="button" class="btn yellow" onclick="switchTab('bukti')"><?php echo $ic('file'); ?> Lihat Bukti Voting</button>
                <?php elseif ($sesiDibuka): ?>
                    <button type="button" class="btn" onclick="goVote()"><?php echo $ic('vote'); ?> Mulai Memilih</button>
                <?php elseif ($upcomingSesi): ?>
                    <button type="button" class="btn" disabled><?php echo $ic('clock'); ?> Menunggu Jadwal (<?php echo $esc($upcomingSesi->start_at?->translatedFormat('H:i')); ?> WIB)</button>
                <?php else: ?>
                    <button type="button" class="btn" disabled>Belum Tersedia</button>
                <?php endif; ?>
            </div>

            <?php if ($upcomingSesi && ! $sesiAktif && ! $hasVoted): ?>
                <div class="schedule-card">
                    <?php echo $ic('calendar'); ?>
                    <div>
                        <strong class="h">Jadwal Pemilihan Wilayah Anda: <?php echo $esc($upcomingSesi->nama ?? ''); ?></strong>
                        <p>Wilayah: <strong><?php echo $esc(isset($upcomingSesi) ? ($upcomingSesi->wilayah_label ?? '') : ''); ?></strong></p>
                        <div class="schedule-time">
                            <?php echo $ic('clock', 'ic-sm'); ?>
                            <?php echo $esc($upcomingSesi->start_at?->translatedFormat('l, d F Y - \J\a\m H:i')); ?> s/d <?php echo $esc($upcomingSesi->end_at?->translatedFormat('H:i \W\I\B')); ?>
                        </div>
                        <p class="note">Bilik suara akan otomatis dibuka begitu jam pemilihan dimulai. Anda dapat kembali ke halaman ini pada jam tersebut untuk mencoblos.</p>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Status -->
            <section class="section">
                <div class="stats">
                    <div class="card stat">
                        <div class="stat-label">Status DPT</div>
                        <div class="stat-value <?php echo $isVerified ? 'c-green' : 'c-orange'; ?>">
                            <?php echo $isVerified ? $ic('shield') . ' Terverifikasi' : $ic('clock') . ' Menunggu'; ?>
                        </div>
                        <div class="stat-desc">Daftar Pemilih Tetap</div>
                    </div>
                    <div class="card stat">
                        <div class="stat-label">Hak Pilih</div>
                        <div class="stat-value <?php echo $hasVoted ? 'c-green' : ($sesiDibuka ? 'c-red' : 'c-orange'); ?>">
                            <?php
                            if ($hasVoted) {
                                echo $ic('check') . ' Sudah Memilih';
                            } elseif ($sesiDibuka) {
                                echo $ic('alert') . ' Belum Memilih';
                            } elseif ($upcomingSesi) {
                                echo $ic('clock') . ' Menunggu Jadwal';
                            } else {
                                echo $ic('clock') . ' Menunggu Sesi';
                            }
                            ?>
                        </div>
                        <div class="stat-desc">
                            <?php
                            if ($hasVoted) {
                                echo 'Suara tercatat';
                            } elseif ($sesiDibuka) {
                                echo 'Gunakan hak suara Anda';
                            } elseif ($upcomingSesi) {
                                echo 'Sesi dijadwalkan';
                            } else {
                                echo 'Jadwal belum ditentukan';
                            }
                            ?>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Pilih kandidat (ringkas) -->
            <section class="section" id="pilih">
                <div class="section-head">
                    <h2 class="section-title"><?php echo $ic('vote'); ?> Pilih Pasangan Calon</h2>
                    <span class="badge-count"><?php echo count($kandidat); ?> paslon</span>
                </div>

                <?php if ($isOutOfScope && !$hasVoted): ?>
                    <div class="alert alert-error"><?php echo $ic('alert'); ?><span>Alamat Anda (<?php echo $esc($currentUser?->wilayah); ?>) berada di luar cakupan pemilih pemilihan ini (<?php echo $esc($targetScopeLabel); ?>).</span></div>
                <?php endif; ?>
                <?php if ($hasVoted): ?>
                    <div class="alert alert-success"><?php echo $ic('check'); ?><span>Anda telah memberikan suara. Hak suara tersimpan dengan aman.</span></div>
                <?php elseif ($isEligible && !$isVerified): ?>
                    <div class="alert alert-warn"><?php echo $ic('clock'); ?><span>Akun Anda menunggu verifikasi DPT sebelum bisa memilih.</span></div>
                <?php endif; ?>

                <?php if ($kandidat->isEmpty()): ?>
                    <div class="card empty">
                        <div class="big"><?php echo $ic('vote', 'ic-lg'); ?></div>
                        <h3>Tidak Ada Pasangan Calon</h3>
                        <p style="margin:0;">
                            <?php if ($sesiAktif): ?>
                                Belum ada pasangan calon pada sesi <strong><?php echo $esc($sesiAktif->nama); ?></strong> untuk wilayah Anda.
                            <?php elseif ($isOutOfScope): ?>
                                Alamat Anda (<?php echo $esc($currentUser?->wilayah); ?>) berada di luar cakupan pemilih sesi ini.
                            <?php elseif (! $hasSesi): ?>
                                Panitia pemilihan belum menambahkan jadwal sesi untuk wilayah Anda (<?php echo $esc($currentUser?->wilayah); ?>). Pasangan calon dan bilik suara akan ditampilkan saat panitia menjadwalkan sesi pemilihan.
                            <?php else: ?>
                                Belum ada sesi pemilihan yang aktif untuk wilayah Anda saat ini.
                            <?php endif; ?>
                        </p>
                    </div>
                <?php else: ?>
                    <div class="cand-stack">
                        <?php foreach ($kandidat as $k): ?>
                            <div class="cand-row <?php echo ($hasVoted && $userVote?->kandidat_id === $k->id) ? 'picked' : ''; ?>">
                                <div class="cand-thumb">
                                    <?php if ($k->foto_url): ?>
                                        <img src="<?php echo $esc($k->foto_url); ?>" alt="Foto Paslon <?php echo $esc($k->no_urut); ?>" loading="lazy">
                                    <?php else: ?><?php echo $ic('user', 'ic-xl'); ?><?php endif; ?>
                                    <span class="cand-no">0<?php echo $esc($k->no_urut); ?></span>
                                </div>
                                <div class="cand-info">
                                    <div class="cand-row-name"><?php echo $esc($k->nama_ketua); ?></div>
                                    <div class="cand-row-wakil">&amp; <?php echo $esc($k->nama_wakil); ?></div>
                                    <div class="cand-row-wil"><?php echo $ic('pin', 'ic-sm'); ?> <?php echo $esc($k->wilayah); ?></div>
                                    <div class="cand-btns">
                                        <button type="button" class="btn ghost xs"
                                            data-no="0<?php echo $esc($k->no_urut); ?>"
                                            data-nama="<?php echo $esc($k->nama_ketua); ?> &amp; <?php echo $esc($k->nama_wakil); ?>"
                                            data-visi="<?php echo $esc($k->visi_misi ?? 'Visi & Misi belum diunggah oleh pasangan calon.'); ?>"
                                            onclick="openVisi(this)">Visi Misi</button>

                                        <?php if ($isOutOfScope): ?>
                                            <button type="button" class="btn xs" disabled><?php echo $ic('ban'); ?> Tidak Sesuai</button>
                                        <?php elseif (!$hasVoted && $sesiDibuka && $isVerified): ?>
                                            <button type="button" class="btn xs"
                                                data-id="<?php echo $k->id; ?>"
                                                data-no="0<?php echo $esc($k->no_urut); ?>"
                                                data-nama="<?php echo $esc($k->nama_ketua); ?> &amp; <?php echo $esc($k->nama_wakil); ?>"
                                                onclick="openVoteModal(this)">Coblos</button>
                                        <?php elseif ($hasVoted && $userVote?->kandidat_id === $k->id): ?>
                                            <button type="button" class="btn xs picked" disabled><?php echo $ic('check'); ?> Pilihan Anda</button>
                                        <?php elseif ($hasVoted): ?>
                                            <button type="button" class="btn xs" disabled>Sudah Memilih</button>
                                        <?php elseif (!$isVerified): ?>
                                            <button type="button" class="btn xs" disabled><?php echo $ic('clock'); ?> Verifikasi</button>
                                        <?php else: ?>
                                            <button type="button" class="btn xs" disabled>Sesi Nonaktif</button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <!-- Total suara -->
            <section class="section">
                <div class="card ring-row">
                    <div class="ring" style="--p: <?php echo $partisipasi; ?>;"><span><?php echo $pct($partisipasi); ?>%</span></div>
                    <div style="flex:1;">
                        <div class="stat-label">Total Suara Masuk</div>
                        <div class="total-num">
                            <?php echo $fmt($vote_count); ?> <small>/ <?php echo $fmt($dpt_count); ?> pemilih</small>
                        </div>
                        <button type="button" class="link-btn" onclick="switchTab('hasil')">Lihat hasil suara &rarr;</button>
                    </div>
                </div>
            </section>

            <!-- Tata cara -->
            <section class="section">
                <div class="section-head"><h2 class="section-title">Tata Cara Memilih</h2></div>
                <div class="card steps">
                    <div class="step"><div class="step-no">1</div><div><b>Lihat Pasangan Calon</b><p>Pelajari visi &amp; misi setiap paslon di halaman Beranda.</p></div></div>
                    <div class="step"><div class="step-no">2</div><div><b>Tentukan Pilihan</b><p>Tekan "Coblos" lalu konfirmasi pada dialog keamanan.</p></div></div>
                    <div class="step"><div class="step-no">3</div><div><b>Simpan Bukti</b><p>Resit bukti voting digital terbit otomatis setelah memilih.</p></div></div>
                </div>
            </section>
        </div>

        <!-- ================= TAB: BUKTI VOTING ================= -->
        <div id="tab-bukti" class="tab-content" style="display: <?php echo $activeTab === 'bukti' ? 'block' : 'none'; ?>;">
            <section class="section lift">
                <?php if ($hasVoted && $userVote): ?>
                    <div class="ticket">
                        <div class="ticket-head">
                            <div class="ticket-seal"><?php echo $ic('landmark', 'ic-lg'); ?></div>
                            <div class="ticket-title">Kelurahan Parit Mayor</div>
                            <div class="section-sub">Kecamatan Pontianak Timur &bull; Kota Pontianak</div>
                            <div class="ticket-kicker">BUKTI KEABSAHAN HAK PILIH (DIGITAL VOTE RECEIPT)</div>
                        </div>

                        <div class="ticket-row"><span>No. Referensi</span><span class="mono">E-VOTE-PM-<?php echo strtoupper(substr(md5($userVote->id . $currentUser->id), 0, 8)); ?></span></div>
                        <div class="ticket-row"><span>Nama Pemilih</span><span><?php echo $esc($currentUser->name); ?></span></div>
                        <div class="ticket-row"><span>NIK Warga</span><span><?php echo $esc(\App\Models\User::maskNik($currentUser->nik)); ?></span></div>
                        <div class="ticket-row"><span>Wilayah DPT</span><span><?php echo $esc($currentUser->wilayah); ?></span></div>
                        <div class="ticket-row"><span>Waktu Pencoblosan</span><span><?php echo $userVote->created_at ? $userVote->created_at->format('d M Y, H:i') . ' WIB' : 'Hari ini'; ?></span></div>
                        <div class="ticket-row"><span>Status</span><span class="c-green inline-ic">SAH &amp; TERENKRIPSI <?php echo $ic('check', 'ic-sm'); ?></span></div>

                        <div class="qr">[ QR VERIFIKASI RESMI ]<br>E-VOTING PARIT MAYOR</div>
                        <p class="section-sub center-note">Pilihan Anda tersimpan rahasia &amp; aman sesuai asas LUBER JURDIL.</p>

                        <div class="no-print mt-btn">
                            <button type="button" class="btn dark" onclick="window.print()"><?php echo $ic('printer'); ?> Cetak / Simpan Bukti</button>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="card empty">
                        <div class="big"><?php echo $ic('file', 'ic-lg'); ?></div>
                        <h3>Bukti Voting Belum Tersedia</h3>
                        <p>Resit digital terbit otomatis setelah Anda memberikan suara di Bilik Voting.</p>
                        <button type="button" class="btn" onclick="switchTab('beranda'); setTimeout(goVote, 150);">Ke Halaman Pemilihan</button>
                    </div>
                <?php endif; ?>

                <form method="POST" action="<?php echo route('logout'); ?>" class="no-print mt-btn"
                      onsubmit="return confirm('Yakin ingin keluar dari akun? Pastikan Anda sudah menyelesaikan pilihan Anda.');">
                    <?php echo csrf_field(); ?>
                    <button type="submit" class="btn ghost">Keluar dari Akun</button>
                </form>
            </section>
        </div>

        <!-- ================= TAB: HASIL ================= -->
        <div id="tab-hasil" class="tab-content" style="display: <?php echo $activeTab === 'hasil' ? 'block' : 'none'; ?>;">
            <section class="section lift">
                <div class="card quick-card">
                    <div class="ring-row">
                        <div class="ring" id="ring-partisipasi" style="--p: <?php echo $partisipasi; ?>;"><span id="val-persen"><?php echo $pct($partisipasi); ?>%</span></div>
                        <div>
                            <div class="stat-label">
                                Real-Time Quick Count
                                <span id="live-dot" class="live-dot"></span>
                            </div>
                            <div class="total-num">
                                <span id="val-suara-masuk"><?php echo $fmt($vote_count); ?></span> / <span id="val-dpt"><?php echo $fmt($dpt_count); ?></span>
                            </div>
                            <div class="stat-desc">Suara masuk dari total DPT &bull; <span id="val-updated">memuat…</span></div>
                        </div>
                    </div>
                </div>

                <?php foreach ($perolehan as $p): ?>
                    <div class="card result" data-kandidat-id="<?php echo (int) $p['id']; ?>">
                        <div class="result-head">
                            <div class="result-name">0<?php echo $esc($p['no_urut']); ?>. <?php echo $esc($p['ketua']); ?> &amp; <?php echo $esc($p['wakil']); ?></div>
                            <div class="result-score" data-score><?php echo $fmt($p['suara']); ?> (<?php echo $pct($p['pct']); ?>%)</div>
                        </div>
                        <div class="bar-bg"><div class="bar" data-bar style="width: <?php echo $p['pct']; ?>%;"></div></div>
                    </div>
                <?php endforeach; ?>

                <!-- Rekapitulasi Suara per RT/RW (Real-Time) -->
                <?php $perRt = $per_rt ?? []; ?>
                <div class="card mt-16" id="card-per-rt">
                    <div class="card-title"><?php echo $ic('pin'); ?> Rekapitulasi Suara per RT / RW</div>
                    <p class="stat-desc" style="margin:0 0 14px;">Jumlah DPT dan suara masuk di setiap wilayah RT/RW, diperbarui otomatis.</p>

                    <?php if (empty($perRt)): ?>
                        <p class="stat-desc" style="margin:0;">Belum ada data wilayah pemilih.</p>
                    <?php else: ?>
                        <div class="table-wrap">
                            <table id="tabel-per-rt">
                                <thead>
                                    <tr>
                                        <th>Wilayah</th>
                                        <th class="num">DPT</th>
                                        <th class="num">Suara Masuk</th>
                                        <th class="num">Partisipasi</th>
                                    </tr>
                                </thead>
                                <tbody id="tbody-per-rt">
                                    <?php foreach ($perRt as $row): ?>
                                        <tr>
                                            <td class="wil"><?php echo $esc($row['wilayah_label']); ?></td>
                                            <td class="num"><?php echo $fmt($row['dpt']); ?></td>
                                            <td class="strong"><?php echo $fmt($row['suara_masuk']); ?></td>
                                            <td class="num"><?php echo $pct($row['turnout_percentage']); ?>%</td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if (!empty($pemenangPerRt)): ?>
                    <div class="card mt-16">
                        <div class="card-title"><?php echo $ic('trophy'); ?> Pemenang Resmi per Wilayah</div>
                        <p class="stat-desc" style="margin:0 0 14px;">Daftar pemenang dari setiap sesi pemilihan (RT/RW) yang telah selesai.</p>

                        <div class="winners-grid">
                            <?php foreach ($pemenangPerRt as $w): ?>
                                <div class="winner-card">
                                    <?php if (!empty($w['imbang'])): ?>
                                        <div class="winner-crown" aria-hidden="true"><?php echo $ic('scale', 'ic-md'); ?></div>
                                    <?php elseif (empty($w['pemenang_id'])): ?>
                                        <div class="winner-crown" aria-hidden="true"><?php echo $ic('clock', 'ic-md'); ?></div>
                                    <?php else: ?>
                                        <div class="winner-crown" aria-hidden="true"><?php echo $ic('trophy', 'ic-md'); ?></div>
                                    <?php endif; ?>

                                    <div class="winner-wil"><?php echo $esc($w['wilayah_label']); ?></div>

                                    <?php if (!empty($w['imbang'])): ?>
                                        <div class="winner-main">
                                            <div class="winner-tie">Hasil Imbang</div>
                                            <div class="winner-meta">Total <?php echo $fmt($w['total_suara']); ?> suara</div>
                                        </div>
                                    <?php elseif (empty($w['pemenang_id'])): ?>
                                        <div class="winner-main">
                                            <div class="winner-none">Belum ada suara masuk</div>
                                            <div class="winner-meta">Total <?php echo $fmt($w['total_suara']); ?> suara</div>
                                        </div>
                                    <?php else: ?>
                                        <div class="winner-main">
                                            <div class="winner-photo">
                                                <?php if (!empty($w['pemenang_foto'])): ?>
                                                    <img src="<?php echo $esc($w['pemenang_foto']); ?>" alt="Foto Pemenang <?php echo $esc($w['pemenang_no_urut']); ?>" loading="lazy">
                                                <?php else: ?>
                                                    <?php echo $ic('user', 'ic-xl'); ?>
                                                <?php endif; ?>
                                            </div>
                                            <div class="winner-no">0<?php echo $esc($w['pemenang_no_urut']); ?></div>
                                            <div class="winner-info">
                                                <div class="winner-label">Pemenang</div>
                                                <div class="winner-name"><?php echo $esc($w['pemenang_nama']); ?></div>
                                            </div>
                                            <div class="winner-meta">Menang dengan <?php echo $fmt($w['pemenang_suara']); ?> dari <?php echo $fmt($w['total_suara']); ?> suara</div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </main>
</div>

<!-- ================= BOTTOM NAV ================= -->
<nav class="bottom-nav" aria-label="Navigasi utama">
    <button type="button" class="nav-btn <?php echo $activeTab === 'beranda' ? 'active' : ''; ?>" data-tab="beranda" onclick="switchTab('beranda')">
        <span class="nav-ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/><path d="M10 20v-6h4v6"/></svg></span>
        Beranda
    </button>
    <button type="button" class="nav-btn <?php echo $activeTab === 'bukti' ? 'active' : ''; ?>" data-tab="bukti" onclick="switchTab('bukti')">
        <span class="nav-ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"/><path d="M9 8h6M9 12h6"/></svg></span>
        Bukti
    </button>
    <button type="button" class="nav-btn <?php echo $activeTab === 'hasil' ? 'active' : ''; ?>" data-tab="hasil" onclick="switchTab('hasil')">
        <span class="nav-ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/></svg></span>
        Hasil
    </button>
</nav>

<!-- ================= SHEET VISI MISI ================= -->
<div id="visiSheet" class="overlay" onclick="closeOverlay('visiSheet')">
    <div class="sheet" onclick="event.stopPropagation()">
        <div class="grab"></div>
        <span class="tag" id="visiNo"></span>
        <h3 id="visiNama"></h3>
        <div class="visi" id="visiText"></div>
        <button type="button" class="btn" onclick="closeOverlay('visiSheet')">Tutup</button>
    </div>
</div>

<!-- ================= MODAL KONFIRMASI ================= -->
<div id="voteModal" class="overlay center" onclick="closeOverlay('voteModal')">
    <div class="dialog" onclick="event.stopPropagation()">
        <div class="dialog-ic"><?php echo $ic('vote', 'ic-lg'); ?></div>
        <h3>Konfirmasi Coblos Kandidat</h3>
        <p>
            Yakin memberikan suara untuk <strong id="modalCandName" class="cand-name-strong"></strong>?<br>
            <span class="final-warn"><?php echo $ic('alert', 'ic-sm'); ?> Pilihan bersifat FINAL dan tidak dapat diubah setelah dikonfirmasi.</span>
        </p>
        <form id="voteForm" method="POST" action="<?php echo route('warga.vote'); ?>">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="kandidat_id" id="modalCandId" value="">
            <div class="dialog-actions">
                <button type="button" class="btn ghost" onclick="closeOverlay('voteModal')">Batal</button>
                <button type="submit" class="btn">Ya, Saya Yakin</button>
            </div>
        </form>
    </div>
</div>

<script>
    function switchTab(name) {
        document.querySelectorAll('.tab-content').forEach(el => el.style.display = 'none');
        document.querySelectorAll('.nav-btn').forEach(b => b.classList.toggle('active', b.dataset.tab === name));
        const target = document.getElementById('tab-' + name);
        if (target) target.style.display = 'block';
        const url = new URL(window.location);
        url.searchParams.set('tab', name);
        window.history.replaceState({}, '', url);
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function goVote() {
        const el = document.getElementById('pilih');
        if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    function openVisi(btn) {
        document.getElementById('visiNo').textContent = 'Paslon No. ' + btn.dataset.no;
        document.getElementById('visiNama').textContent = btn.dataset.nama;
        document.getElementById('visiText').textContent = btn.dataset.visi;
        document.getElementById('visiSheet').classList.add('open');
    }

    function openVoteModal(btn) {
        document.getElementById('modalCandId').value = btn.dataset.id;
        document.getElementById('modalCandName').textContent = 'Paslon No. ' + btn.dataset.no + ' (' + btn.dataset.nama + ')';
        document.getElementById('voteModal').classList.add('open');
    }

    function closeOverlay(id) {
        document.getElementById(id).classList.remove('open');
    }

    // ===== Real-Time Quick Count (halaman warga, tab Hasil) =====
    (function () {
        const ENDPOINT = '<?php echo e(route('warga.hasil-data')); ?>';
        const INTERVAL_MS = 5000; // refresh tiap 5 detik

        const fmtInt = (n) => (n ?? 0).toLocaleString('id-ID');
        const pctFmt = (n) => {
            const v = Number(n ?? 0);
            return v.toLocaleString('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 1 });
        };

        function updateSummary(data) {
            const s = data.summary || {};
            const elDpt = document.getElementById('val-dpt');
            const elSuara = document.getElementById('val-suara-masuk');
            const elPersen = document.getElementById('val-persen');
            const elRing = document.getElementById('ring-partisipasi');
            const elUpdated = document.getElementById('val-updated');

            if (elDpt) elDpt.textContent = fmtInt(s.total_dpt);
            if (elSuara) elSuara.textContent = fmtInt(s.total_suara_masuk);
            if (elPersen) elPersen.textContent = pctFmt(s.turnout_percentage) + '%';
            if (elRing) elRing.style.setProperty('--p', s.turnout_percentage ?? 0);
            if (elUpdated) {
                const t = data.server_time ? new Date(data.server_time) : new Date();
                elUpdated.textContent = 'diperbarui ' + t.toLocaleTimeString('id-ID');
            }
        }

        function updatePerolehan(list) {
            (list || []).forEach((p) => {
                const card = document.querySelector('.card.result[data-kandidat-id="' + p.id + '"]');
                if (!card) return;
                const score = card.querySelector('[data-score]');
                const bar = card.querySelector('[data-bar]');
                if (score) score.textContent = fmtInt(p.suara) + ' (' + pctFmt(p.pct) + '%)';
                if (bar) bar.style.width = (p.pct ?? 0) + '%';
            });
        }

        function updatePerRt(rows) {
            const tbody = document.getElementById('tbody-per-rt');
            if (!tbody) return;
            if (!rows || rows.length === 0) {
                tbody.innerHTML = '<tr><td colspan="4" style="color: var(--muted);">Belum ada data wilayah pemilih.</td></tr>';
                return;
            }
            tbody.innerHTML = rows.map((r) => `
                <tr>
                    <td class="wil">${r.wilayah_label}</td>
                    <td class="num">${fmtInt(r.dpt)}</td>
                    <td class="strong">${fmtInt(r.suara_masuk)}</td>
                    <td class="num">${pctFmt(r.turnout_percentage)}%</td>
                </tr>
            `).join('');
        }

        async function refresh() {
            try {
                const res = await fetch(ENDPOINT, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                });
                if (!res.ok) return;
                const data = await res.json();
                updateSummary(data);
                updatePerolehan(data.perolehan);
                updatePerRt(data.per_rt);
            } catch (e) {
                // Gagal fetch (mis. sesi habis) — biarkan angka terakhir tetap tampil.
            }
        }

        let timer = null;
        function start() { if (!timer) { refresh(); timer = setInterval(refresh, INTERVAL_MS); } }
        function stop() { if (timer) { clearInterval(timer); timer = null; } }

        document.addEventListener('visibilitychange', () => {
            if (document.hidden) stop(); else start();
        });

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', start);
        } else {
            start();
        }
    })();
</script>
</body>
</html>