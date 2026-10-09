<?php

use Illuminate\Support\Facades\Auth;

/**
 * Halaman Kelola Pemilihan & Waktu Sesi (E-Voting)
 * E-Voting Kelurahan Parit Mayor
 *
 * @var string $status                 dibuka | scheduled | ditutup | selesai
 * @var string $status_label
 * @var string $title
 * @var string $type
 * @var string $timezone
 * @var \Carbon\Carbon $start_at
 * @var \Carbon\Carbon $end_at
 * @var string $start_input
 * @var string $end_input
 * @var string $target_scope
 * @var string|null $target_rt
 * @var string|null $target_rw
 * @var \Illuminate\Database\Eloquent\Collection $all_kandidats
 * @var array<int> $selected_kandidat_ids
 * @var array<string, mixed> $summary
 * @var \Illuminate\Database\Eloquent\Collection $recent_logs
 */
$currentUser = Auth::user();
$currentRole = $currentUser?->role ?? 'admin';
$roleLabel   = $currentRole === 'superadmin' ? 'Super Admin' : 'Admin';

$esc = fn ($v) => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
$fmt = fn ($v) => number_format((float) ($v ?? 0), 0, ',', '.');

$target_rt = $target_rt ?? '';
$target_rw = $target_rw ?? '';
$isCustomScope = in_array($target_scope, ['rt_rw', 'custom'], true);

// Peta status -> kelas badge
$badgeClass = [
    'dibuka'    => 'is-active',
    'scheduled' => 'is-scheduled',
    'ditutup'   => 'is-locked',
    'selesai'   => 'is-finished',
][$status] ?? 'is-locked';

// Judul countdown ditentukan di server, JS hanya memperbarui angka
$countdownTitle = match (true) {
    $status === 'scheduled' => 'Menuju pembukaan pemungutan suara',
    $status === 'dibuka'    => 'Sisa waktu pemungutan suara',
    default                 => 'Sesi pemilihan sudah ditutup',
};

$tipePemilihan = [
    'rt_rw'     => 'Gabungan RT & RW',
    'rt'        => 'Ketua RT saja',
    'rw'        => 'Ketua RW saja',
    'kelurahan' => 'Tingkat Kelurahan / LPM',
    'custom'    => 'Pemilihan khusus (lainnya)',
];

// Aksi cepat admin (satu sumber, dirender dengan loop)
$forceActions = [
    ['action' => 'buka',       'class' => 'btn-green',  'label' => 'Buka voting sekarang',
     'confirm' => 'Buka pemungutan suara sekarang secara manual?',
     'icon' => '<polygon points="5 3 19 12 5 21 5 3"/>'],
    ['action' => 'kunci',      'class' => 'btn-yellow', 'label' => 'Kunci voting darurat',
     'confirm' => 'PERINGATAN: Kunci dan hentikan sementara voting sekarang? Warga tidak akan bisa mencoblos.',
     'icon' => '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>'],
    ['action' => 'selesaikan', 'class' => 'btn-dark',   'label' => 'Tandai pemilihan selesai',
     'confirm' => 'Tandai pemilihan telah selesai resmi? Form voting akan dikunci permanen.',
     'icon' => '<polyline points="20 6 9 17 4 12"/>'],
    ['action' => 'jadwalkan',  'class' => 'btn-ghost',  'label' => 'Reset ke terjadwal',
     'confirm' => 'Kembalikan status voting ke mode Terjadwal?',
     'icon' => '<path d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/><path d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16"/><path d="M3 21v-5h5"/>'],
];

$extendOptions = ['30' => '+ 30 menit', '60' => '+ 1 jam', '120' => '+ 2 jam', 'custom' => 'Kustom'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kelola Pemilihan &amp; Sesi Voting - E-Voting Kelurahan Parit Mayor</title>
    <style>
        :root {
            --green: #1a5c3a;
            --green-dark: #11422a;
            --green-soft: #eaf4ed;
            --yellow: #f5b82e;
            --yellow-dark: #d99a12;
            --yellow-soft: #fff8e1;
            --bg: #f6f8f4;
            --card: #fff;
            --border: #e3e9e4;
            --text: #17251d;
            --muted: #667085;
            --danger: #d92d20;
            --danger-soft: #fef3f2;
            --success: #027a48;
            --success-soft: #ecfdf3;
            --radius: 14px;
            --sb-width: 250px;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font: 14px/1.5 "Segoe UI", system-ui, -apple-system, Roboto, sans-serif;
            background: var(--bg);
            color: var(--text);
            -webkit-font-smoothing: antialiased;
        }
        :focus-visible { outline: 3px solid var(--yellow); outline-offset: 2px; }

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
        }
        .breadcrumb { display: flex; gap: 8px; color: var(--muted); font-size: 13px; }
        .breadcrumb a { color: inherit; text-decoration: none; }
        .breadcrumb a:hover { color: var(--green); }
        .breadcrumb strong { color: var(--green); }
        .user-badge {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 5px 6px 5px 14px; border: 1px solid var(--border);
            border-radius: 999px; font-weight: 600; font-size: 13px;
        }
        .role-tag { padding: 2px 10px; border-radius: 999px; background: var(--yellow); color: #3b2a00; font-size: 11px; font-weight: 700; }
        .main { width: 100%; max-width: 1280px; margin: 0 auto; padding: 24px 28px 40px; }
        .grid { display: grid; grid-template-columns: minmax(0, 2fr) minmax(280px, 1fr); gap: 20px; align-items: start; }
        .stack { display: flex; flex-direction: column; gap: 20px; }
        @media (max-width: 992px) { .grid { grid-template-columns: 1fr; } .main { padding: 18px 14px 32px; } }

        /* ---------- Card ---------- */
        .card { background: var(--card); border: 1px solid var(--border); border-radius: var(--radius); padding: 22px 24px; }
        .card-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin: 0 0 18px; }
        .card-title { margin: 0; font-size: 16px; font-weight: 700; display: flex; align-items: center; gap: 10px; }
        .card-title::before { content: ""; width: 4px; height: 18px; border-radius: 2px; background: var(--yellow); }
        .card-sub { color: var(--muted); font-size: 12.5px; margin: 2px 0 0 14px; }
        .section-label { margin: 22px 0 12px; padding-top: 18px; border-top: 1px dashed var(--border); font-weight: 700; color: var(--green); }
        .section-label:first-of-type { margin-top: 0; padding-top: 0; border: 0; }

        .alert { display: flex; gap: 12px; align-items: flex-start; padding: 13px 18px; border-radius: 12px; margin-bottom: 18px; font-weight: 500; }
        .alert svg { flex: none; margin-top: 2px; }
        .alert-success { background: var(--success-soft); color: var(--success); border: 1px solid #a6f4c5; }
        .alert-error { background: var(--danger-soft); color: var(--danger); border: 1px solid #fecdca; }
        .alert ul { margin: 0; padding-left: 18px; }

        svg.i { width: 16px; height: 16px; stroke: currentColor; fill: none; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }

        /* ---------- Hero ---------- */
        .hero {
            background: linear-gradient(135deg, var(--green) 0%, var(--green-dark) 100%);
            color: #fff; border-radius: var(--radius); padding: 26px 28px; margin-bottom: 20px;
            border-bottom: 5px solid var(--yellow);
        }
        .hero-top { display: flex; justify-content: space-between; align-items: flex-start; gap: 18px; flex-wrap: wrap; }
        .hero h1 { margin: 10px 0 4px; font-size: 24px; letter-spacing: -.3px; }
        .hero p { margin: 0; color: rgba(255,255,255,.85); font-size: 13.5px; }
        .hero-meta { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; font-size: 13px; color: rgba(255,255,255,.8); }

        .status-badge { display: inline-flex; align-items: center; gap: 8px; padding: 6px 16px; border-radius: 999px; font-weight: 700; font-size: 13px; color: #fff; }
        .status-badge.is-active { background: var(--success); }
        .status-badge.is-scheduled { background: var(--yellow); color: #3b2a00; }
        .status-badge.is-locked { background: #b54708; }
        .status-badge.is-finished { background: #475467; }
        .pulse { width: 9px; height: 9px; border-radius: 50%; background: #32d583; animation: pulse 1.6s infinite; }
        @keyframes pulse {
            0% { box-shadow: 0 0 0 0 rgba(50,213,131,.7); }
            70% { box-shadow: 0 0 0 8px rgba(50,213,131,0); }
            100% { box-shadow: 0 0 0 0 rgba(50,213,131,0); }
        }

        .votes { text-align: right; padding: 12px 18px; border-radius: 12px; background: rgba(255,255,255,.1); border: 1px solid rgba(255,255,255,.18); }
        .votes small { display: block; color: rgba(255,255,255,.75); }
        .votes b { font-size: 24px; }
        .votes span { color: rgba(255,255,255,.7); }
        .votes em { display: block; font-style: normal; font-weight: 700; color: var(--yellow); }

        .countdown { margin-top: 20px; padding: 18px 22px; border-radius: 12px; background: rgba(0,0,0,.2); border: 1px solid rgba(255,255,255,.16); display: flex; justify-content: space-between; align-items: center; gap: 18px; flex-wrap: wrap; }
        .countdown small { display: block; color: rgba(255,255,255,.75); }
        .countdown strong { font-size: 15px; }
        .cd-boxes { display: flex; align-items: center; gap: 10px; }
        .cd-box { min-width: 66px; padding: 9px 6px; text-align: center; border-radius: 10px; background: rgba(255,255,255,.12); border: 1px solid rgba(255,255,255,.2); }
        .cd-box b { display: block; font-size: 26px; line-height: 1; font-variant-numeric: tabular-nums; color: var(--yellow); }
        .cd-box span { font-size: 11px; color: rgba(255,255,255,.75); }
        .cd-sep { font-weight: 800; color: rgba(255,255,255,.45); }
        @media (max-width: 520px) { .cd-box { min-width: 54px; } .cd-box b { font-size: 21px; } }

        /* ---------- Buttons ---------- */
        .btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; padding: 9px 16px; border: 1px solid transparent; border-radius: 10px; font: inherit; font-weight: 600; cursor: pointer; text-decoration: none; transition: background .15s; }
        .btn-green { background: var(--green); color: #fff; }
        .btn-green:hover { background: var(--green-dark); }
        .btn-yellow { background: var(--yellow); color: #3b2a00; }
        .btn-yellow:hover { background: var(--yellow-dark); }
        .btn-dark { background: #344054; color: #fff; }
        .btn-dark:hover { background: #1d2939; }
        .btn-ghost { background: #fff; color: #344054; border-color: var(--border); }
        .btn-ghost:hover { background: var(--bg); }
        .btn-soft { background: var(--green-soft); color: var(--green); border-color: rgba(26,92,58,.2); }
        .btn-soft:hover { background: #d7edd9; }
        .actions { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 10px; }
        .actions form { margin: 0; }
        .actions .btn { width: 100%; }

        /* ---------- Form ---------- */
        .field { margin-bottom: 16px; }
        .label { display: block; margin-bottom: 6px; font-weight: 600; color: #344054; font-size: 13px; }
        .req { color: var(--danger); }
        .input { width: 100%; padding: 10px 13px; border: 1px solid var(--border); border-radius: 9px; background: #fff; color: var(--text); font: inherit; }
        .input:focus { outline: none; border-color: var(--green); box-shadow: 0 0 0 3px rgba(245,184,46,.35); }
        .hint { display: block; margin-top: 5px; color: var(--muted); font-size: 12px; }
        .row-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        @media (max-width: 640px) { .row-2 { grid-template-columns: 1fr; } }
        [hidden] { display: none !important; }

        .kandidat-list { max-height: 260px; overflow-y: auto; padding-right: 4px; }
        .kandidat { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 11px 14px; margin-bottom: 8px; border: 1px solid var(--border); border-radius: 10px; cursor: pointer; background: #fbfdfb; }
        .kandidat:hover { background: var(--yellow-soft); }
        .kandidat:has(input:checked) { border-color: var(--green); background: var(--green-soft); }
        .kandidat-info { display: flex; align-items: center; gap: 12px; }
        .kandidat-no { width: 34px; height: 34px; display: grid; place-items: center; border-radius: 8px; background: var(--green); color: #fff; font-weight: 700; }
        .kandidat strong { display: block; }
        .kandidat span.sub { color: var(--muted); font-size: 12px; }
        .check { width: 18px; height: 18px; accent-color: var(--green); cursor: pointer; }
        .empty { padding: 18px; border: 1px dashed var(--border); border-radius: 10px; text-align: center; color: var(--muted); }
        .form-foot { display: flex; justify-content: flex-end; margin-top: 22px; }

        /* ---------- Side cards ---------- */
        .info-list { margin: 0; padding-left: 18px; color: #475467; line-height: 1.7; font-size: 13px; }
        .log-list { display: flex; flex-direction: column; gap: 10px; }
        .log-item { padding: 10px 14px; border-left: 3px solid var(--yellow); background: var(--yellow-soft); border-radius: 0 8px 8px 0; font-size: 12.5px; }
        .log-item small { display: block; margin-top: 2px; color: var(--muted); }

        /* ---------- Modal ---------- */
        .modal-backdrop { position: fixed; inset: 0; z-index: 100; display: none; align-items: center; justify-content: center; padding: 20px; background: rgba(0,0,0,.5); }
        .modal-backdrop.is-open { display: flex; }
        .modal { width: 100%; max-width: 480px; background: #fff; border-radius: var(--radius); overflow: hidden; border-top: 5px solid var(--yellow); }
        .modal-head, .modal-foot { display: flex; align-items: center; padding: 16px 22px; }
        .modal-head { justify-content: space-between; border-bottom: 1px solid var(--border); }
        .modal-head h3 { margin: 0; font-size: 16px; }
        .modal-close { border: 0; background: none; font-size: 22px; line-height: 1; cursor: pointer; color: var(--muted); }
        .modal-body { padding: 20px 22px; }
        .modal-foot { justify-content: flex-end; gap: 10px; background: #f9fafb; border-top: 1px solid var(--border); }
        .choices { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
        .choice { display: flex; align-items: center; gap: 8px; padding: 10px 12px; border: 1px solid var(--border); border-radius: 8px; font-weight: 600; cursor: pointer; }
        .choice:has(input:checked) { border-color: var(--green); background: var(--green-soft); }
        .choice-inline { display: flex; align-items: center; gap: 8px; margin-top: 14px; cursor: pointer; color: #344054; }

        @media (prefers-reduced-motion: reduce) { .pulse { animation: none; } * { transition: none !important; } }
    </style>
</head>
<body>
    <?php echo view('sidebar', ['role' => $currentRole])->render(); ?>

    <div class="sb-shell">
        <header class="topbar">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <a href="<?php echo route('admin.dashboard'); ?>">Dashboard</a>
                <span>/</span>
                <strong>Kelola Pemilihan &amp; Sesi</strong>
            </nav>
            <span class="user-badge">
                <?php echo $esc($currentUser?->name); ?>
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

            <!-- Status & Countdown -->
            <section class="hero">
                <div class="hero-top">
                    <div>
                        <div class="hero-meta">
                            <span class="status-badge <?php echo $badgeClass; ?>">
                                <?php if ($status === 'dibuka') : ?><span class="pulse"></span><?php endif; ?>
                                <?php echo $esc($status_label); ?>
                            </span>
                            <span>Zona waktu: <strong><?php echo $esc($timezone); ?></strong></span>
                        </div>
                        <h1><?php echo $esc($title); ?></h1>
                        <p>Kelurahan Parit Mayor, Kecamatan Pontianak Timur</p>
                    </div>

                    <div class="votes">
                        <small>Suara masuk saat ini</small>
                        <b><?php echo $fmt($summary['total_suara'] ?? 0); ?></b>
                        <span>/ <?php echo $fmt($summary['total_dpt'] ?? 0); ?> DPT</span>
                        <em>Partisipasi <?php echo $esc($summary['turnout_pct'] ?? 0); ?>%</em>
                    </div>
                </div>

                <div class="countdown">
                    <div>
                        <small id="countdown-title"><?php echo $esc($countdownTitle); ?></small>
                        <strong>
                            <?php echo $start_at->translatedFormat('d F Y, H:i'); ?> &ndash;
                            <?php echo $end_at->translatedFormat('d F Y, H:i'); ?>
                        </strong>
                    </div>
                    <div class="cd-boxes" role="timer" aria-live="off">
                        <div class="cd-box"><b id="cd-days">00</b><span>Hari</span></div>
                        <span class="cd-sep">:</span>
                        <div class="cd-box"><b id="cd-hours">00</b><span>Jam</span></div>
                        <span class="cd-sep">:</span>
                        <div class="cd-box"><b id="cd-minutes">00</b><span>Menit</span></div>
                        <span class="cd-sep">:</span>
                        <div class="cd-box"><b id="cd-seconds">00</b><span>Detik</span></div>
                    </div>
                </div>
            </section>

            <!-- Kontrol cepat -->
            <section class="card" style="margin-bottom:20px;">
                <div class="card-head">
                    <div>
                        <h2 class="card-title">Kontrol cepat admin</h2>
                        <p class="card-sub">Ubah status sekarang tanpa mengubah jadwal otomatis.</p>
                    </div>
                    <button type="button" class="btn btn-soft" data-open-modal="modal-extend">
                        <svg class="i" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                        Perpanjang waktu
                    </button>
                </div>

                <div class="actions">
                    <?php foreach ($forceActions as $a) : ?>
                        <form method="post" action="<?php echo route('admin.kelola-pemilihan.force-action'); ?>"
                              data-confirm="<?php echo $esc($a['confirm']); ?>">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="action" value="<?php echo $esc($a['action']); ?>">
                            <button type="submit" class="btn <?php echo $a['class']; ?>">
                                <svg class="i" viewBox="0 0 24 24"><?php echo $a['icon']; ?></svg>
                                <?php echo $esc($a['label']); ?>
                            </button>
                        </form>
                    <?php endforeach; ?>
                </div>
            </section>

            <div class="grid">
                <!-- Form pengaturan -->
                <div class="card">
                    <div class="card-head">
                        <h2 class="card-title">Pengaturan jadwal &amp; pemilihan</h2>
                    </div>

                    <form method="post" action="<?php echo route('admin.kelola-pemilihan.update-jadwal'); ?>">
                        <?php echo csrf_field(); ?>

                        <p class="section-label">Informasi pemilihan</p>
                        <div class="field">
                            <label class="label" for="title">Judul kegiatan <span class="req">*</span></label>
                            <input type="text" id="title" name="title" class="input" required
                                   value="<?php echo $esc(old('title', $title)); ?>"
                                   placeholder="Contoh: Pemilihan Ketua RT 03 / RW 01 Kelurahan Parit Mayor">
                            <span class="hint">Nama resmi yang tampil di banner pemilih dan berita acara.</span>
                        </div>

                        <div class="row-2">
                            <div class="field">
                                <label class="label" for="type">Tipe pemilihan <span class="req">*</span></label>
                                <select id="type" name="type" class="input" required>
                                    <?php foreach ($tipePemilihan as $value => $label) : ?>
                                        <option value="<?php echo $value; ?>" <?php echo $type === $value ? 'selected' : ''; ?>><?php echo $esc($label); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="field">
                                <label class="label" for="target_scope">Wilayah pemilih</label>
                                <select id="target_scope" name="target_scope" class="input">
                                    <option value="semua" <?php echo $target_scope === 'semua' ? 'selected' : ''; ?>>Seluruh Kelurahan Parit Mayor</option>
                                    <option value="rt_rw" <?php echo $isCustomScope ? 'selected' : ''; ?>>RT &amp; RW tertentu</option>
                                </select>
                            </div>
                        </div>

                        <div class="row-2" id="wrap-scope" <?php echo $isCustomScope ? '' : 'hidden'; ?>>
                            <div class="field">
                                <label class="label" for="target_rt">RT (opsional)</label>
                                <input type="text" id="target_rt" name="target_rt" class="input" value="<?php echo $esc($target_rt); ?>" placeholder="cth: 01">
                                <span class="hint">Kosongkan untuk semua RT dalam RW.</span>
                            </div>
                            <div class="field">
                                <label class="label" for="target_rw">RW (opsional)</label>
                                <input type="text" id="target_rw" name="target_rw" class="input" value="<?php echo $esc($target_rw); ?>" placeholder="cth: 03">
                            </div>
                        </div>

                        <p class="section-label">Waktu pemungutan suara</p>
                        <div class="row-2">
                            <div class="field">
                                <label class="label" for="start_at">Mulai <span class="req">*</span></label>
                                <input type="datetime-local" id="start_at" name="start_at" class="input" required value="<?php echo $esc($start_input); ?>">
                                <span class="hint">Voting dibuka otomatis pada waktu ini.</span>
                            </div>
                            <div class="field">
                                <label class="label" for="end_at">Selesai <span class="req">*</span></label>
                                <input type="datetime-local" id="end_at" name="end_at" class="input" required value="<?php echo $esc($end_input); ?>">
                                <span class="hint">Voting dikunci otomatis setelah waktu ini.</span>
                            </div>
                        </div>

                        <p class="section-label">Pasangan calon</p>
                        <?php if ($all_kandidats->isEmpty()) : ?>
                            <div class="empty">
                                Belum ada calon terdaftar.
                                <a href="<?php echo route('admin.kelola-calon'); ?>">Tambah calon sekarang</a>
                            </div>
                        <?php else : ?>
                            <div class="kandidat-list">
                                <?php foreach ($all_kandidats as $k) : ?>
                                    <label class="kandidat" for="kandidat-<?php echo (int) $k->id; ?>">
                                        <span class="kandidat-info">
                                            <span class="kandidat-no"><?php echo $esc(str_pad((string) $k->no_urut, 2, '0', STR_PAD_LEFT)); ?></span>
                                            <span>
                                                <strong><?php echo $esc($k->nama_ketua); ?></strong>
                                                <span class="sub">Wakil: <?php echo $esc($k->nama_wakil); ?></span>
                                            </span>
                                        </span>
                                        <input type="checkbox" class="check" id="kandidat-<?php echo (int) $k->id; ?>"
                                               name="kandidat_ids[]" value="<?php echo (int) $k->id; ?>"
                                               <?php echo in_array($k->id, $selected_kandidat_ids, true) ? 'checked' : ''; ?>>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                            <span class="hint">
                                Centang calon yang tampil di surat suara.
                                <a href="<?php echo route('admin.kelola-calon'); ?>">Kelola data calon</a>
                            </span>
                        <?php endif; ?>

                        <div class="form-foot">
                            <button type="submit" class="btn btn-green">
                                <svg class="i" viewBox="0 0 24 24"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                                Simpan pengaturan
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Kolom kanan -->
                <aside class="stack">
                    <div class="card">
                        <div class="card-head"><h2 class="card-title">Cara kerja otomatis</h2></div>
                        <ul class="info-list">
                            <li>Status diperiksa berdasarkan zona waktu <strong><?php echo $esc($timezone); ?></strong>.</li>
                            <li>Warga hanya bisa masuk dan mencoblos saat status <strong>Dibuka</strong>.</li>
                            <li>Setelah waktu selesai, bilik suara warga terkunci otomatis.</li>
                            <li>Perpanjang waktu jika masih ada antrean warga di lokasi.</li>
                        </ul>
                    </div>

                    <div class="card">
                        <div class="card-head"><h2 class="card-title">Riwayat kontrol sesi</h2></div>
                        <?php if ($recent_logs->isEmpty()) : ?>
                            <p class="empty">Belum ada catatan kontrol sesi.</p>
                        <?php else : ?>
                            <div class="log-list">
                                <?php foreach ($recent_logs as $log) : ?>
                                    <div class="log-item">
                                        <strong><?php echo $esc($log->description); ?></strong>
                                        <small><?php echo $esc($log->created_at?->diffForHumans()); ?> &bull; oleh <?php echo $esc($log->user?->name ?? 'Admin'); ?></small>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </aside>
            </div>
        </main>
    </div>

    <!-- Modal perpanjang waktu -->
    <div class="modal-backdrop" id="modal-extend">
        <div class="modal" role="dialog" aria-modal="true" aria-labelledby="modal-extend-title">
            <div class="modal-head">
                <h3 id="modal-extend-title">Perpanjang waktu pemungutan suara</h3>
                <button type="button" class="modal-close" data-close-modal aria-label="Tutup">&times;</button>
            </div>
            <form method="post" action="<?php echo route('admin.kelola-pemilihan.extend-time'); ?>">
                <?php echo csrf_field(); ?>
                <div class="modal-body">
                    <p class="hint" style="margin:0 0 14px;">Tambahkan waktu jika ada antrean pemilih atau kendala teknis.</p>
                    <div class="choices">
                        <?php foreach ($extendOptions as $value => $label) : ?>
                            <label class="choice">
                                <input type="radio" class="check" name="minutes" value="<?php echo $value; ?>" <?php echo $value === '60' ? 'checked' : ''; ?>>
                                <?php echo $esc($label); ?>
                            </label>
                        <?php endforeach; ?>
                    </div>

                    <div class="field" id="custom-minutes-wrap" style="margin:14px 0 0;" hidden>
                        <label class="label" for="custom_minutes">Jumlah menit</label>
                        <input type="number" id="custom_minutes" name="custom_minutes" class="input" min="1" max="1440" placeholder="cth: 45">
                    </div>

                    <label class="choice-inline">
                        <input type="checkbox" class="check" name="reopen" value="1" checked>
                        Buka kembali voting otomatis jika sedang dikunci
                    </label>
                </div>
                <div class="modal-foot">
                    <button type="button" class="btn btn-ghost" data-close-modal>Batal</button>
                    <button type="submit" class="btn btn-green">Terapkan perpanjangan</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        (() => {
            const startAt = new Date(<?php echo json_encode($start_at->toIso8601String()); ?>).getTime();
            const endAt = new Date(<?php echo json_encode($end_at->toIso8601String()); ?>).getTime();
            const status = <?php echo json_encode($status); ?>;
            const $ = (id) => document.getElementById(id);
            const pad = (n) => String(n).padStart(2, '0');

            function setBoxes(d, h, m, s) {
                $('cd-days').textContent = pad(d);
                $('cd-hours').textContent = pad(h);
                $('cd-minutes').textContent = pad(m);
                $('cd-seconds').textContent = pad(s);
            }

            function tick() {
                const now = Date.now();
                let target = null;
                if (status === 'scheduled') target = startAt;
                else if (status === 'dibuka') target = endAt;

                const diff = target === null ? 0 : target - now;
                if (diff <= 0) {
                    setBoxes(0, 0, 0, 0);
                    // Waktu habis saat halaman terbuka: muat ulang sekali agar status mengikuti server
                    if (target !== null && !sessionStorage.getItem('kp-reloaded-' + target)) {
                        sessionStorage.setItem('kp-reloaded-' + target, '1');
                        setTimeout(() => location.reload(), 1500);
                    }
                    return;
                }
                setBoxes(
                    Math.floor(diff / 864e5),
                    Math.floor(diff % 864e5 / 36e5),
                    Math.floor(diff % 36e5 / 6e4),
                    Math.floor(diff % 6e4 / 1e3)
                );
            }
            tick();
            setInterval(tick, 1000);

            // Konfirmasi sebelum aksi cepat dijalankan
            document.querySelectorAll('form[data-confirm]').forEach((form) => {
                form.addEventListener('submit', (e) => {
                    if (!confirm(form.dataset.confirm)) e.preventDefault();
                });
            });

            // Modal
            const modal = $('modal-extend');
            const openModal = () => modal.classList.add('is-open');
            const closeModal = () => modal.classList.remove('is-open');
            document.querySelectorAll('[data-open-modal]').forEach((b) => b.addEventListener('click', openModal));
            document.querySelectorAll('[data-close-modal]').forEach((b) => b.addEventListener('click', closeModal));
            modal.addEventListener('click', (e) => { if (e.target === modal) closeModal(); });
            document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeModal(); });

            // Durasi kustom
            const customWrap = $('custom-minutes-wrap');
            const customInput = $('custom_minutes');
            modal.querySelectorAll('input[name="minutes"]').forEach((radio) => {
                radio.addEventListener('change', () => {
                    const isCustom = radio.value === 'custom' && radio.checked;
                    customWrap.hidden = !isCustom;
                    customInput.required = isCustom;
                    if (isCustom) customInput.focus();
                });
            });

            // Input RT/RW tampil hanya untuk wilayah kustom
            const scope = $('target_scope');
            scope.addEventListener('change', () => {
                $('wrap-scope').hidden = scope.value !== 'rt_rw';
            });
        })();
    </script>
</body>
</html>