<?php
use Illuminate\Support\Facades\Auth;

/** @var \App\Models\User $user */
/** @var \App\Models\Vote|null $vote */
/** @var bool $has_voted */
/** @var \Illuminate\Database\Eloquent\Collection|\App\Models\Kandidat[] $kandidat */
/** @var \Illuminate\Support\Collection $perolehan */
/** @var array $sesi */
/** @var int $dpt_count */
/** @var int $vote_count */

$fmt = fn ($val) => number_format((float) $val, 0, ',', '.');
$pct = fn ($val) => number_format((float) $val, 1, ',', '.');
$esc = fn ($val) => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');

$currentUser = $user ?? Auth::user();
$isVerified = $currentUser?->isVerified() ?? false;
$hasVoted = $has_voted ?? ($currentUser?->hasVoted() ?? false);
$userVote = $vote ?? $currentUser?->vote;
$isEligible = $is_eligible ?? true;
$targetScopeLabel = $target_scope_label ?? 'Seluruh Kelurahan Parit Mayor';

$activeTab = request()->query('tab', 'beranda');
if (!in_array($activeTab, ['beranda', 'bukti', 'hasil'], true)) {
    $activeTab = 'beranda';
}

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
    <meta name="theme-color" content="#1f9d55">
    <title>Beranda Warga - E-Voting Kelurahan Parit Mayor</title>
    <style>
        :root {
            --green: #1f9d55;
            --green-dark: #146c3a;
            --green-soft: #e7f6ec;
            --yellow: #f5c518;
            --yellow-soft: #fff6d6;
            --white: #ffffff;
            --bg: #f5f8f4;
            --text: #16241b;
            --muted: #62726a;
            --line: #e2ebe5;
            --shadow: 0 6px 20px rgba(20, 108, 58, .09);
            --r-lg: 20px;
            --r-md: 14px;
            --r-sm: 10px;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; -webkit-tap-highlight-color: transparent; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            background: #e9efe9;
            color: var(--text);
            line-height: 1.5;
        }
        .app {
            max-width: 480px;
            min-height: 100vh;
            margin: 0 auto;
            background: var(--bg);
            position: relative;
            padding-bottom: 92px;
            box-shadow: 0 0 40px rgba(0,0,0,.08);
        }

        /* ---------- HERO HEADER ---------- */
        .hero {
            background: linear-gradient(160deg, #3fbf6f 0%, #8fd66a 55%, #f5e26a 100%);
            padding: 16px 18px 70px;
            border-radius: 0 0 32px 32px;
            position: relative;
            overflow: hidden;
        }
        .hero::after {
            content: ''; position: absolute; right: -50px; top: -50px;
            width: 180px; height: 180px; border-radius: 50%;
            background: rgba(255,255,255,.18);
        }
        .hero-top { display: flex; align-items: center; justify-content: space-between; position: relative; z-index: 1; }
        .brand { 
    display: flex; 
    align-items: center; 
    gap: 8px; 
    font-weight: 800; 
    font-size: 16px; 
    color: var(--green-dark); 
}

/* Mengatur ukuran wadah logo tanpa bingkai & shadow */
.brand-logo {
    width: 40px; 
    height: 40px;
    display: flex; 
    align-items: center; 
    justify-content: center;
}

/* Memastikan gambar logo pas & proporsional */
.brand-logo img {
    width: 100%;
    height: 100%;
    object-fit: contain;
}
        .hero-actions { display: flex; align-items: center; gap: 8px; }
        .icon-chip {
            width: 36px; height: 36px; border-radius: 50%; background: rgba(255,255,255,.75);
            display: flex; align-items: center; justify-content: center; border: none; color: var(--green-dark);
        }
        .icon-chip button, button.icon-chip { cursor: pointer; }
        .logout-btn {
            display: inline-flex; align-items: center; gap: 6px; height: 36px; padding: 0 14px;
            border-radius: 999px; background: rgba(255,255,255,.9); border: 1px solid rgba(31,157,85,.25);
            color: var(--green-dark); font: inherit; font-weight: 700; font-size: 13px; cursor: pointer;
            box-shadow: 0 2px 8px rgba(0,0,0,.08); transition: background .15s ease, transform .1s ease;
        }
        .logout-btn:hover { background: #fff; }
        .logout-btn:active { transform: scale(.97); }
        .logout-btn svg { width: 17px; height: 17px; }
        .hero-title { margin-top: 22px; font-size: 24px; font-weight: 800; color: var(--text); line-height: 1.2; position: relative; z-index: 1; }
        .hero-sub { font-size: 13.5px; color: #274533; margin-top: 2px; position: relative; z-index: 1; }
        .hero-meta { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 12px; position: relative; z-index: 1; }
        .pill {
            background: rgba(255,255,255,.8); color: var(--green-dark);
            padding: 4px 11px; border-radius: 999px; font-size: 11.5px; font-weight: 600;
        }

        /* ---------- LAYOUT ---------- */
        .content { padding: 0 16px; }
        .lift { margin-top: -48px; position: relative; z-index: 2; }
        .section { margin-top: 22px; }
        .section-head { display: flex; align-items: baseline; justify-content: space-between; margin-bottom: 12px; }
        .section-title { font-size: 17px; font-weight: 800; }
        .section-sub { font-size: 12px; color: var(--muted); }
        .link-btn { background: none; border: none; color: var(--green); font-size: 12.5px; font-weight: 700; cursor: pointer; }

        .card {
            background: var(--white); border: 1px solid var(--line);
            border-radius: var(--r-lg); padding: 16px; box-shadow: var(--shadow);
        }

        /* ---------- ACTIVE ELECTION CARD ---------- */
        .election-card { padding: 18px; position: relative; overflow: hidden; }
        .election-card::after {
            content: '🗳️'; position: absolute; right: 14px; top: 10px; font-size: 44px; opacity: .9;
        }
        .tag {
            display: inline-block; font-size: 11px; font-weight: 700; padding: 3px 10px; border-radius: 999px;
            background: var(--yellow-soft); color: #8a6a00; margin-bottom: 8px;
        }
        .tag.green { background: var(--green-soft); color: var(--green-dark); }
        .tag.gray { background: #eef1ef; color: #51605a; }
        .election-title { font-size: 20px; font-weight: 800; line-height: 1.25; padding-right: 56px; }
        .election-desc { font-size: 12.5px; color: var(--muted); margin: 6px 0 14px; }

        .btn {
            width: 100%; min-height: 48px; border: none; border-radius: 999px; cursor: pointer;
            font-size: 15px; font-weight: 700; color: #fff;
            background: linear-gradient(90deg, #1f9d55, #6cc24a);
            box-shadow: 0 6px 14px rgba(31,157,85,.28);
            display: flex; align-items: center; justify-content: center; gap: 8px;
            transition: transform .1s;
        }
        .btn:active { transform: scale(.98); }
        .btn:disabled { background: #cfd8d3; color: #6c7a73; box-shadow: none; cursor: not-allowed; }
        .btn.yellow { background: linear-gradient(90deg, #f5c518, #ffdf5c); color: #4a3a00; box-shadow: 0 6px 14px rgba(245,197,24,.35); }
        .btn.dark { background: #334155; box-shadow: none; }
        .btn.small { min-height: 40px; font-size: 13.5px; }
        .btn.ghost {
            background: #fff; color: var(--green-dark); border: 1.5px solid #bfe3cc; box-shadow: none;
        }

        /* ---------- STATS ---------- */
        .stats { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        .stat { padding: 14px; }
        .stat-label { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .5px; color: var(--muted); }
        .stat-value { font-size: 15px; font-weight: 800; margin-top: 6px; line-height: 1.25; }
        .stat-desc { font-size: 11.5px; color: var(--muted); margin-top: 2px; }
        .c-green { color: #16a34a; } .c-orange { color: #ea580c; } .c-red { color: #dc2626; } .c-gray { color: #64748b; }

        /* ---------- HORIZONTAL CANDIDATES (Beranda) ---------- */
        .hscroll { display: flex; gap: 12px; overflow-x: auto; padding: 4px 16px 10px; margin: 0 -16px; scroll-snap-type: x mandatory; scrollbar-width: none; }
        .hscroll::-webkit-scrollbar { display: none; }
        .mini-cand {
            flex: 0 0 168px; scroll-snap-align: start; background: #fff; border: 1px solid var(--line);
            border-radius: var(--r-lg); padding: 14px 12px; text-align: center; box-shadow: var(--shadow);
        }
        .avatar-pair { display: flex; justify-content: center; margin-bottom: 10px; }
        .avatar {
            width: 52px; height: 52px; border-radius: 50%; border: 3px solid var(--yellow);
            background: var(--green-soft); color: var(--green); display: flex; align-items: center; justify-content: center;
            overflow: hidden; font-size: 22px;
        }
        .avatar + .avatar { margin-left: -12px; border-color: var(--green); background: var(--yellow-soft); color: #b58900; }
        .avatar img { width: 100%; height: 100%; object-fit: cover; }
        .mini-name { font-size: 13px; font-weight: 700; line-height: 1.3; min-height: 34px; }

        /* ---------- PROGRESS RING ---------- */
        .ring-row { display: flex; align-items: center; gap: 16px; }
        .ring {
            --p: 0; width: 76px; height: 76px; border-radius: 50%; flex-shrink: 0;
            background: conic-gradient(var(--green) calc(var(--p) * 1%), #e5ede8 0);
            display: flex; align-items: center; justify-content: center;
        }
        .ring span {
            width: 58px; height: 58px; border-radius: 50%; background: #fff;
            display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 14px; color: var(--green-dark);
        }
        .bar-bg { height: 10px; background: #e5ede8; border-radius: 999px; overflow: hidden; }
        .bar { height: 100%; border-radius: 999px; background: linear-gradient(90deg, var(--green), #b9d93a, var(--yellow)); transition: width .6s; }

        /* ---------- STEPS ---------- */
        .steps { display: flex; flex-direction: column; gap: 10px; }
        .step { display: flex; gap: 12px; align-items: flex-start; }
        .step-no {
            width: 28px; height: 28px; border-radius: 50%; flex-shrink: 0;
            background: var(--yellow); color: #4a3a00; font-weight: 800; font-size: 13px;
            display: flex; align-items: center; justify-content: center;
        }
        .step b { font-size: 13.5px; display: block; }
        .step p { font-size: 12.5px; color: var(--muted); }

        /* ---------- CANDIDATE CARD (Bilik) ---------- */
        .cand-list { display: flex; flex-direction: column; gap: 16px; }
        .cand-card { background: #fff; border: 1.5px solid var(--line); border-radius: var(--r-lg); padding: 14px; box-shadow: var(--shadow); position: relative; }
        .cand-badge {
            position: absolute; top: 22px; left: 22px; z-index: 2;
            background: var(--yellow); color: #4a3a00; font-weight: 800; font-size: 13px;
            padding: 4px 12px; border-radius: 999px; box-shadow: 0 2px 6px rgba(0,0,0,.15);
        }
        .cand-photo {
            height: 190px; border-radius: var(--r-md); overflow: hidden; margin-bottom: 12px;
            background: linear-gradient(135deg, var(--green-soft), var(--yellow-soft));
            display: flex; align-items: center; justify-content: center; color: #7fa68e;
        }
        .cand-photo img { width: 100%; height: 100%; object-fit: cover; }
        .cand-name { font-size: 16.5px; font-weight: 800; line-height: 1.3; }
        .cand-wakil { font-size: 13.5px; color: var(--muted); }
        .cand-addr { font-size: 11.5px; color: var(--muted); margin: 8px 0 12px; padding-top: 8px; border-top: 1px dashed var(--line); }
        .cand-actions { display: grid; grid-template-columns: 1fr; gap: 8px; }

        /* ---------- COMPACT CANDIDATE ROW ---------- */
        #pilih { scroll-margin-top: 12px; }
        .cand-stack { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
        .cand-row {
            display: flex; flex-direction: column; gap: 10px; background: #fff;
            border: 1.5px solid var(--line); border-radius: var(--r-md); padding: 10px; box-shadow: var(--shadow);
        }
        .cand-row.picked { border-color: var(--green); background: #f6fcf8; }
        .cand-thumb {
            width: 100%; aspect-ratio: 1 / 1; border-radius: 12px; position: relative;
            background: linear-gradient(135deg, var(--green-soft), var(--yellow-soft));
            display: flex; align-items: center; justify-content: center; font-size: 40px; color: #7fa68e;
        }
        .cand-thumb img { width: 100%; height: 100%; object-fit: cover; border-radius: 12px; }
        .cand-no {
            position: absolute; left: 6px; top: 6px; background: var(--yellow); color: #4a3a00;
            font-size: 11px; font-weight: 800; padding: 2px 9px; border-radius: 999px; box-shadow: 0 2px 5px rgba(0,0,0,.15);
        }
        .cand-info { flex: 1; min-width: 0; display: flex; flex-direction: column; }
        .cand-row-name { font-size: 13.5px; font-weight: 800; line-height: 1.25; }
        .cand-row-wakil { font-size: 12px; color: var(--muted); line-height: 1.25; }
        .cand-row-wil { font-size: 11px; color: var(--muted); margin: 3px 0 8px; }
        .cand-btns { display: flex; flex-direction: column; gap: 6px; margin-top: auto; }
        .btn.xs { min-height: 34px; font-size: 12px; padding: 0 8px; box-shadow: none; }

        /* ---------- ALERT ---------- */
        .alert { display: flex; gap: 10px; padding: 12px 14px; border-radius: var(--r-md); font-size: 13px; font-weight: 600; margin-bottom: 14px; }
        .alert-success { background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; }
        .alert-error { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }
        .alert-warn { background: var(--yellow-soft); color: #7a5b00; border: 1px solid #f3dc86; }

        /* ---------- RECEIPT ---------- */
        .ticket { background: #fff; border: 2px dashed #a8d9b9; border-radius: var(--r-lg); padding: 22px 18px; box-shadow: var(--shadow); }
        .ticket-head { text-align: center; padding-bottom: 14px; margin-bottom: 14px; border-bottom: 2px dashed var(--line); }
        .ticket-title { font-size: 16px; font-weight: 800; color: var(--green-dark); text-transform: uppercase; }
        .ticket-row { display: flex; justify-content: space-between; gap: 12px; padding: 8px 0; border-bottom: 1px solid #f0f4f1; font-size: 13px; }
        .ticket-row span:first-child { color: var(--muted); }
        .ticket-row span:last-child { font-weight: 700; text-align: right; }
        .qr { width: 110px; height: 110px; margin: 16px auto 8px; background: var(--bg); border: 2px solid var(--line); border-radius: var(--r-sm); display: flex; align-items: center; justify-content: center; text-align: center; font-size: 10px; font-weight: 700; color: var(--muted); padding: 6px; }

        /* ---------- RESULT ---------- */
        .result { margin-bottom: 12px; }
        .result-head { display: flex; justify-content: space-between; gap: 10px; margin-bottom: 8px; font-size: 13.5px; }
        .result-name { font-weight: 700; }
        .result-score { font-weight: 800; color: var(--green-dark); white-space: nowrap; }

        .empty { text-align: center; padding: 34px 18px; }
        .empty .big { font-size: 42px; margin-bottom: 8px; }
        .empty h3 { font-size: 16px; margin-bottom: 4px; }
        .empty p { font-size: 13px; color: var(--muted); margin-bottom: 14px; }

        /* ---------- BOTTOM NAV ---------- */
        .bottom-nav {
            position: fixed; bottom: 0; left: 50%; transform: translateX(-50%);
            width: 100%; max-width: 480px; z-index: 60;
            background: #fff; border-top: 1px solid var(--line);
            border-radius: 22px 22px 0 0; box-shadow: 0 -6px 20px rgba(0,0,0,.06);
            display: grid; grid-template-columns: repeat(3, 1fr);
            padding: 8px 6px calc(8px + env(safe-area-inset-bottom));
        }
        .nav-btn {
            background: none; border: none; cursor: pointer; display: flex; flex-direction: column; align-items: center; gap: 3px;
            font-size: 11px; font-weight: 600; color: #7b8a82; padding: 6px 0; border-radius: 14px;
        }
        .nav-btn svg { width: 24px; height: 24px; }
        .nav-btn.active { color: var(--green); }
        .nav-btn.active .nav-ic { background: var(--green-soft); }
        .nav-ic { padding: 4px 16px; border-radius: 999px; display: flex; }

        /* ---------- MODALS / SHEET ---------- */
        .overlay {
            position: fixed; inset: 0; background: rgba(12, 34, 24, .6); backdrop-filter: blur(3px);
            z-index: 100; display: flex; align-items: flex-end; justify-content: center;
            opacity: 0; pointer-events: none; transition: opacity .2s;
        }
        .overlay.open { opacity: 1; pointer-events: auto; }
        .overlay.center { align-items: center; padding: 16px; }
        .sheet {
            background: #fff; width: 100%; max-width: 480px; max-height: 82vh; overflow-y: auto;
            border-radius: 24px 24px 0 0; padding: 12px 18px 24px; transform: translateY(40px); transition: transform .25s;
        }
        .overlay.open .sheet { transform: translateY(0); }
        .grab { width: 44px; height: 4px; border-radius: 4px; background: #d3ddd7; margin: 0 auto 14px; }
        .sheet h3 { font-size: 17px; font-weight: 800; }
        .sheet .visi { margin: 12px 0 16px; font-size: 13.5px; color: #33443a; white-space: pre-line; background: var(--bg); border-radius: var(--r-md); padding: 14px; border: 1px solid var(--line); }
        .dialog { background: #fff; border-radius: 22px; width: 100%; max-width: 400px; padding: 24px 18px; text-align: center; transform: translateY(20px); transition: transform .2s; }
        .overlay.open .dialog { transform: translateY(0); }
        .dialog-ic { width: 58px; height: 58px; border-radius: 50%; background: var(--yellow-soft); display: flex; align-items: center; justify-content: center; margin: 0 auto 12px; font-size: 28px; }
        .dialog h3 { font-size: 17px; margin-bottom: 6px; }
        .dialog p { font-size: 13px; color: var(--muted); margin-bottom: 18px; }
        .dialog-actions { display: flex; gap: 10px; }
        .dialog-actions .btn { min-height: 46px; font-size: 14px; }

        @media print {
            .hero, .bottom-nav, .no-print { display: none !important; }
            body, .app { background: #fff; box-shadow: none; padding: 0; }
            .ticket { border: 2px solid #000; box-shadow: none; }
        }
    </style>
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
        <p class="hero-sub">Mari gunakan hak suaramu hari ini</p>
        <div class="hero-meta">
            <span class="pill">🆔 <?php echo $esc(\App\Models\User::maskNik($currentUser?->nik)); ?></span>
            <span class="pill inline-flex items-center gap-2">
                <img src="/images/location.png"
                alt="Lokasi" 
                style="width: 16px; height: 16px; object-fit: contain;">

                <?php echo $esc($currentUser?->wilayah ?? 'RT - / RW -'); ?>
            </span>
        </div>
    </header>

    <main class="content">

        <?php if (session('success')): ?>
            <div class="alert alert-success lift"><span>✅</span><span><?php echo $esc(session('success')); ?></span></div>
        <?php endif; ?>
        <?php if (session('error')): ?>
            <div class="alert alert-error lift"><span>⚠️</span><span><?php echo $esc(session('error')); ?></span></div>
        <?php endif; ?>

        <!-- ================= TAB: BERANDA ================= -->
        <div id="tab-beranda" class="tab-content" style="display: <?php echo $activeTab === 'beranda' ? 'block' : 'none'; ?>;">

            <!-- Kartu pemilihan aktif -->
            <div class="card election-card lift">
                <?php if ($hasVoted): ?>
                    <span class="tag green">Suara Tercatat</span>
                <?php elseif ($sesiDibuka): ?>
                    <span class="tag">Pemilihan Aktif</span>
                <?php else: ?>
                    <span class="tag gray"><?php echo $esc($sesi['label']); ?></span>
                <?php endif; ?>

                <h2 class="election-title"><?php echo $esc($sesi['judul']); ?></h2>
                <p class="election-desc">
                    <?php if ($hasVoted): ?>
                        Terima kasih sudah berpartisipasi. Simpan bukti voting digital Anda.
                    <?php elseif ($sesiDibuka): ?>
                        Pilih pasangan calon sebelum sesi pemilihan berakhir.
                    <?php else: ?>
                        Sesi pemungutan suara saat ini: <?php echo $esc(strtolower($sesi['label'])); ?>.
                    <?php endif; ?>
                </p>

                <?php if ($hasVoted): ?>
                    <button type="button" class="btn yellow" onclick="switchTab('bukti')">📄 Lihat Bukti Voting</button>
                <?php elseif ($sesiDibuka): ?>
                    <button type="button" class="btn" onclick="goVote()">Mulai Memilih</button>
                <?php else: ?>
                    <button type="button" class="btn" disabled>Belum Tersedia</button>
                <?php endif; ?>
            </div>

            <!-- Status -->
            <section class="section">
                <div class="stats">
                    <div class="card stat">
                        <div class="stat-label">Status DPT</div>
                        <div class="stat-value <?php echo $isVerified ? 'c-green' : 'c-orange'; ?>">
                            <?php echo $isVerified ? '✓ Terverifikasi' : '⏳ Menunggu'; ?>
                        </div>
                        <div class="stat-desc">Daftar Pemilih Tetap</div>
                    </div>
                    <div class="card stat">
                        <div class="stat-label">Hak Pilih</div>
                        <div class="stat-value <?php echo $hasVoted ? 'c-green' : 'c-red'; ?>">
                            <?php echo $hasVoted ? '✅ Sudah Memilih' : '⚠️ Belum Memilih'; ?>
                        </div>
                        <div class="stat-desc"><?php echo $hasVoted ? 'Suara tercatat' : 'Gunakan hak suara Anda'; ?></div>
                    </div>
                </div>
            </section>

            <!-- Pilih kandidat (ringkas) -->
            <section class="section" id="pilih">
                <div class="section-head">
                    <h2 class="section-title">🗳️ Pilih Pasangan Calon</h2>
                    <span class="section-sub"><?php echo count($kandidat); ?> paslon</span>
                </div>

                <?php if (!$isEligible): ?>
                    <div class="alert alert-error"><span>⚠️</span><span>Alamat Anda (<?php echo $esc($currentUser?->wilayah); ?>) berada di luar cakupan pemilih pemilihan ini (<?php echo $esc($targetScopeLabel); ?>).</span></div>
                <?php endif; ?>
                <?php if ($hasVoted): ?>
                    <div class="alert alert-success"><span>✅</span><span>Anda telah memberikan suara. Hak suara tersimpan dengan aman.</span></div>
                <?php elseif ($isEligible && !$isVerified): ?>
                    <div class="alert alert-warn"><span>⏳</span><span>Akun Anda menunggu verifikasi DPT sebelum bisa memilih.</span></div>
                <?php endif; ?>

                <?php if ($kandidat->isEmpty()): ?>
                    <div class="card empty" style="padding:22px;">
                        <div class="big">🗳️</div>
                        <h3>Tidak Ada Pasangan Calon</h3>
                        <p style="margin:0;">Belum ada paslon untuk wilayah Anda (<?php echo $esc($currentUser?->wilayah); ?>).</p>
                    </div>
                <?php else: ?>
                    <div class="cand-stack">
                        <?php foreach ($kandidat as $k): ?>
                            <div class="cand-row <?php echo ($hasVoted && $userVote?->kandidat_id === $k->id) ? 'picked' : ''; ?>">
                                <div class="cand-thumb">
                                    <?php if ($k->foto_url): ?>
                                        <img src="<?php echo $esc($k->foto_url); ?>" alt="Foto Paslon <?php echo $esc($k->no_urut); ?>" loading="lazy">
                                    <?php else: ?>👤<?php endif; ?>
                                    <span class="cand-no">0<?php echo $esc($k->no_urut); ?></span>
                                </div>
                                <div class="cand-info">
                                    <div class="cand-row-name"><?php echo $esc($k->nama_ketua); ?></div>
                                    <div class="cand-row-wakil">&amp; <?php echo $esc($k->nama_wakil); ?></div>
                                    <div class="cand-row-wil">📍 <?php echo $esc($k->wilayah); ?></div>
                                    <div class="cand-btns">
                                        <button type="button" class="btn ghost xs"
                                            data-no="0<?php echo $esc($k->no_urut); ?>"
                                            data-nama="<?php echo $esc($k->nama_ketua); ?> &amp; <?php echo $esc($k->nama_wakil); ?>"
                                            data-visi="<?php echo $esc($k->visi_misi ?? 'Visi & Misi belum diunggah oleh pasangan calon.'); ?>"
                                            onclick="openVisi(this)">Visi Misi</button>

                                        <?php if (!$isEligible): ?>
                                            <button type="button" class="btn xs" disabled>⛔ Tidak Sesuai</button>
                                        <?php elseif (!$hasVoted && $sesiDibuka && $isVerified): ?>
                                            <button type="button" class="btn xs"
                                                data-id="<?php echo $k->id; ?>"
                                                data-no="0<?php echo $esc($k->no_urut); ?>"
                                                data-nama="<?php echo $esc($k->nama_ketua); ?> &amp; <?php echo $esc($k->nama_wakil); ?>"
                                                onclick="openVoteModal(this)">✨ Coblos</button>
                                        <?php elseif ($hasVoted && $userVote?->kandidat_id === $k->id): ?>
                                            <button type="button" class="btn xs" disabled style="background:#16a34a; color:#fff;">✓ Pilihan Anda</button>
                                        <?php elseif ($hasVoted): ?>
                                            <button type="button" class="btn xs" disabled>Sudah Memilih</button>
                                        <?php elseif (!$isVerified): ?>
                                            <button type="button" class="btn xs" disabled>⏳ Verifikasi</button>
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
                        <div style="font-size:20px; font-weight:800; color: var(--green-dark);">
                            <?php echo $fmt($vote_count); ?> <span style="font-size:13px; color: var(--muted); font-weight:600;">/ <?php echo $fmt($dpt_count); ?> pemilih</span>
                        </div>
                        <button type="button" class="link-btn" style="padding:0;" onclick="switchTab('hasil')">Lihat hasil suara →</button>
                    </div>
                </div>
            </section>

            <!-- Tata cara -->
            <section class="section">
                <div class="section-head"><h2 class="section-title">Tata Cara Memilih</h2></div>
                <div class="card steps">
                    <div class="step"><div class="step-no">1</div><div><b>Lihat Pasangan Calon</b><p>Pelajari visi &amp; misi setiap paslon di halaman Beranda.</p></div></div>
                    <div class="step"><div class="step-no">2</div><div><b>Tentukan Pilihan</b><p>Tekan "Coblos Paslon" lalu konfirmasi pada dialog keamanan.</p></div></div>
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
                            <div style="font-size:30px;">🏛️</div>
                            <div class="ticket-title">Kelurahan Parit Mayor</div>
                            <div class="section-sub">Kecamatan Pontianak Timur • Kota Pontianak</div>
                            <div style="font-size:11px; font-weight:700; color: var(--green); margin-top:6px;">BUKTI KEABSAHAN HAK PILIH (DIGITAL VOTE RECEIPT)</div>
                        </div>

                        <div class="ticket-row"><span>No. Referensi</span><span style="font-family:monospace;">E-VOTE-PM-<?php echo strtoupper(substr(md5($userVote->id . $currentUser->id), 0, 8)); ?></span></div>
                        <div class="ticket-row"><span>Nama Pemilih</span><span><?php echo $esc($currentUser->name); ?></span></div>
                        <div class="ticket-row"><span>NIK Warga</span><span><?php echo $esc(\App\Models\User::maskNik($currentUser->nik)); ?></span></div>
                        <div class="ticket-row"><span>Wilayah DPT</span><span><?php echo $esc($currentUser->wilayah); ?></span></div>
                        <div class="ticket-row"><span>Waktu Pencoblosan</span><span><?php echo $userVote->created_at ? $userVote->created_at->format('d M Y, H:i') . ' WIB' : 'Hari ini'; ?></span></div>
                        <div class="ticket-row" style="border-bottom:none;"><span>Status</span><span class="c-green">SAH &amp; TERENKRIPSI ✓</span></div>

                        <div class="qr">[ QR VERIFIKASI RESMI ]<br>E-VOTING PARIT MAYOR</div>
                        <p class="section-sub" style="text-align:center;">Pilihan Anda tersimpan rahasia &amp; aman sesuai asas LUBER JURDIL.</p>

                        <div class="no-print" style="margin-top:16px;">
                            <button type="button" class="btn dark" onclick="window.print()">🖨️ Cetak / Simpan Bukti</button>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="card empty">
                        <div class="big">📋</div>
                        <h3>Bukti Voting Belum Tersedia</h3>
                        <p>Resit digital terbit otomatis setelah Anda memberikan suara di Bilik Voting.</p>
                        <button type="button" class="btn" onclick="switchTab('beranda'); setTimeout(goVote, 150);">Ke Halaman Pemilihan</button>
                    </div>
                <?php endif; ?>

                <form method="POST" action="<?php echo route('logout'); ?>" class="no-print" style="margin-top:16px;"
                      onsubmit="return confirm('Yakin ingin keluar dari akun? Pastikan Anda sudah menyelesaikan pilihan Anda.');">
                    <?php echo csrf_field(); ?>
                    <button type="submit" class="btn ghost" style="width:100%;">Keluar dari Akun</button>
                </form>
            </section>
        </div>

        <!-- ================= TAB: HASIL ================= -->
        <div id="tab-hasil" class="tab-content" style="display: <?php echo $activeTab === 'hasil' ? 'block' : 'none'; ?>;">
            <section class="section lift">
                <div class="card" style="margin-bottom:14px; background: linear-gradient(135deg, #f1faf3, #fffbe6);">
                    <div class="ring-row">
                        <div class="ring" style="--p: <?php echo $partisipasi; ?>;"><span><?php echo $pct($partisipasi); ?>%</span></div>
                        <div>
                            <div class="stat-label">Real-Time Quick Count</div>
                            <div style="font-size:20px; font-weight:800; color: var(--green-dark);"><?php echo $fmt($vote_count); ?> / <?php echo $fmt($dpt_count); ?></div>
                            <div class="stat-desc">Suara masuk dari total DPT</div>
                        </div>
                    </div>
                </div>

                <?php foreach ($perolehan as $p): ?>
                    <div class="card result">
                        <div class="result-head">
                            <div class="result-name">0<?php echo $esc($p['no_urut']); ?>. <?php echo $esc($p['ketua']); ?> &amp; <?php echo $esc($p['wakil']); ?></div>
                            <div class="result-score"><?php echo $fmt($p['suara']); ?> (<?php echo $pct($p['pct']); ?>%)</div>
                        </div>
                        <div class="bar-bg"><div class="bar" style="width: <?php echo $p['pct']; ?>%;"></div></div>
                    </div>
                <?php endforeach; ?>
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
        <div class="dialog-ic">🗳️</div>
        <h3>Konfirmasi Coblos Kandidat</h3>
        <p>
            Yakin memberikan suara untuk <strong id="modalCandName" style="color: var(--green-dark);"></strong>?<br><br>
            <span style="color:#dc2626; font-weight:700; font-size:12px;">⚠️ Pilihan bersifat FINAL dan tidak dapat diubah setelah dikonfirmasi.</span>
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
</script>
</body>
</html>