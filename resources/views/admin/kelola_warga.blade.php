<?php

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;

/**
 * Halaman Kelola Warga (Daftar Pemilih Tetap / DPT)
 * E-Voting Kelurahan Parit Mayor
 *
 * @var LengthAwarePaginator $wargas
 * @var array<string, mixed> $filters
 * @var array<string, mixed> $stats
 * @var array<string> $availableRts
 * @var array<string> $availableRws
 */
$currentUser = Auth::user();
$currentRole = $currentUser?->role ?? 'admin';
$roleLabel   = $currentRole === 'superadmin' ? 'Super Admin' : 'Admin';
$userName    = (string) ($currentUser?->name ?? '');

$esc = fn ($v) => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
$fmt = fn ($v) => number_format((float) ($v ?? 0), 0, ',', '.');
$pct = fn ($v) => number_format((float) ($v ?? 0), 1, ',', '.');
$initials = fn ($v) => mb_strtoupper(mb_substr((string) $v, 0, 2));
$dt  = fn ($v, $f = 'd/m/Y H:i') => $v ? $v->format($f) : '-';

// Statistik (aman dari pembagian nol)
$total = (int) ($stats['total'] ?? 0);
$share = fn ($n) => $total > 0 ? min(100, ($n / $total) * 100) : 0;
$verified   = (int) ($stats['terverifikasi'] ?? 0);
$unverified = (int) ($stats['belum_verifikasi'] ?? 0);
$voted      = (int) ($stats['sudah_memilih'] ?? 0);
$notVoted   = (int) ($stats['belum_memilih'] ?? 0);
$turnout    = (float) ($stats['partisipasi'] ?? 0);

// Filter (dengan nilai bawaan)
$f = $filters + ['q' => '', 'rt' => null, 'rw' => null, 'verifikasi' => 'semua', 'voting' => 'semua', 'per_page' => 15];
$selected = fn ($a, $b) => (string) $a === (string) $b ? 'selected' : '';

// Ikon (SVG path) yang dipakai berulang
$ico = [
    'check'  => '<polyline points="20 6 9 17 4 12"/>',
    'x'      => '<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>',
    'alert'  => '<circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>',
    'ok'     => '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>',
    'undo'   => '<path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/>',
    'edit'   => '<path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>',
    'trash'  => '<polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>',
    'copy'   => '<rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>',
    'box'    => '<polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>',
    'users'  => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
    'search' => '<circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>',
    'plus'   => '<line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>',
];
$svg = fn ($name, $class = 'i') => '<svg class="' . $class . '" viewBox="0 0 24 24" aria-hidden="true">' . $ico[$name] . '</svg>';

// Aksi massal
$bulkActions = [
    ['verifikasi',       'Verifikasi massal',       'check', ''],
    ['batal_verifikasi', 'Batalkan verifikasi',     'x',     ''],
    ['batal_voting',     'Batalkan voting massal',  'undo',  'is-warn'],
    ['hapus',            'Hapus terpilih',          'trash', 'is-danger'],
];
$bulkConfirm = [
    'verifikasi'       => 'Verifikasi semua warga yang dipilih?',
    'batal_verifikasi' => 'Batalkan verifikasi semua warga yang dipilih?',
    'batal_voting'     => 'Batalkan hasil voting semua warga yang dipilih? Status hak suara akan kembali menjadi Belum Memilih.',
    'hapus'            => 'Hapus semua warga yang dipilih? Warga yang telah memilih akan dilewati.',
];

// Isian form tambah/ubah warga (satu sumber untuk dua modal)
$wargaFields = function (string $p, bool $isAdd) {
    $req = '<span class="req">*</span>';
    ?>
    <div class="field">
        <label class="label" for="<?php echo $p; ?>-no_kk">No. Kartu Keluarga (KK) <?php echo $req; ?></label>
        <input type="text" id="<?php echo $p; ?>-no_kk" name="no_kk" class="input" maxlength="16" minlength="16" inputmode="numeric" required
               <?php echo $isAdd ? 'placeholder="16 digit angka"' : ''; ?>>
    </div>
    <div class="field">
        <label class="label" for="<?php echo $p; ?>-nik">NIK <?php echo $req; ?></label>
        <input type="text" id="<?php echo $p; ?>-nik" name="nik" class="input" maxlength="16" minlength="16" inputmode="numeric" required
               <?php echo $isAdd ? 'placeholder="16 digit angka"' : ''; ?>>
        <?php if ($isAdd) : ?><span class="hint">NIK dipakai sebagai username untuk masuk ke bilik suara.</span><?php endif; ?>
    </div>
    <div class="field">
        <label class="label" for="<?php echo $p; ?>-name">Nama lengkap sesuai KTP <?php echo $req; ?></label>
        <input type="text" id="<?php echo $p; ?>-name" name="name" class="input" required <?php echo $isAdd ? 'placeholder="cth: Bambang Sutrisno"' : ''; ?>>
    </div>
    <div class="field">
        <label class="label" for="<?php echo $p; ?>-alamat">Alamat lengkap <?php echo $req; ?></label>
        <textarea id="<?php echo $p; ?>-alamat" name="alamat" class="input" rows="2" required <?php echo $isAdd ? 'placeholder="cth: Jl. Parit Mayor No. 12"' : ''; ?>></textarea>
    </div>
    <div class="row-2">
        <div class="field">
            <label class="label" for="<?php echo $p; ?>-rt">RT <?php echo $req; ?></label>
            <input type="text" id="<?php echo $p; ?>-rt" name="rt" class="input" maxlength="20" required
                   <?php echo $isAdd ? 'placeholder="cth: 01"' : ''; ?>>
        </div>
        <div class="field">
            <label class="label" for="<?php echo $p; ?>-rw">RW <?php echo $req; ?></label>
            <input type="text" id="<?php echo $p; ?>-rw" name="rw" class="input" maxlength="20" required
                   <?php echo $isAdd ? 'placeholder="cth: 03"' : ''; ?>>
        </div>
    </div>
    <div class="field">
        <label class="label" for="<?php echo $p; ?>-email">Email (opsional)</label>
        <input type="email" id="<?php echo $p; ?>-email" name="email" class="input" <?php echo $isAdd ? 'placeholder="cth: bambang@paritmayor.test"' : ''; ?>>
    </div>
    <div class="field">
        <label class="label" for="<?php echo $p; ?>-password"><?php echo $isAdd ? 'Password awal (opsional)' : 'Ganti password (opsional)'; ?></label>
        <input type="text" id="<?php echo $p; ?>-password" name="password" class="input" autocomplete="off"
               placeholder="<?php echo $isAdd ? 'Kosongkan untuk memakai default' : 'Kosongkan jika tidak diganti'; ?>">
        <?php if ($isAdd) : ?><span class="hint">Jika kosong, password awal adalah <code>password</code>.</span><?php endif; ?>
    </div>
    <label class="check-line">
        <input type="checkbox" class="cb" id="<?php echo $p; ?>-verified"
               name="<?php echo $isAdd ? 'verifikasi_langsung' : 'status_verifikasi'; ?>" value="1" <?php echo $isAdd ? 'checked' : ''; ?>>
        <span><?php echo $isAdd ? 'Langsung tandai terverifikasi (siap memilih)' : 'Status terverifikasi (DPT sah)'; ?></span>
    </label>
    <?php
};
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kelola Data Warga (DPT) - E-Voting Kelurahan Parit Mayor</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <style>
        :root {
            --green: #1a5c3a; --green-dark: #11422a; --green-soft: #eaf4ed;
            --yellow: #f5b82e; --yellow-dark: #d99a12; --yellow-soft: #fff8e1;
            --bg: #f6f8f4; --card: #fff; --border: #e3e9e4;
            --text: #17251d; --muted: #667085;
            --danger: #d92d20; --danger-soft: #fef3f2;
            --success: #027a48; --success-soft: #ecfdf3;
            --warn: #b54708; --radius: 14px;
        }
        * { box-sizing: border-box; }
        body { margin: 0; font: 14px/1.5 "Segoe UI", system-ui, -apple-system, Roboto, sans-serif; background: var(--bg); color: var(--text); -webkit-font-smoothing: antialiased; }
        :focus-visible { outline: 3px solid var(--yellow); outline-offset: 2px; }
        [hidden] { display: none !important; }
        svg.i { width: 16px; height: 16px; flex: none; stroke: currentColor; fill: none; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }
        code { background: var(--green-soft); padding: 1px 5px; border-radius: 4px; }

        /* Layout */
        .sb-shell { display: flex; flex-direction: column; min-height: 100vh; }
        .topbar { position: sticky; top: 0; z-index: 40; display: flex; align-items: center; gap: 16px; padding: 12px 28px; background: #fff; border-bottom: 3px solid var(--yellow); }
        .brand { display: flex; align-items: center; gap: 10px; }
        .logo { width: 38px; height: 38px; display: grid; place-items: center; border-radius: 10px; background: var(--green); color: var(--yellow); font-weight: 800; }
        .brand strong { display: block; line-height: 1.2; }
        .brand small { color: var(--muted); font-size: 11.5px; }
        .topbar-right { margin-left: auto; display: flex; align-items: center; gap: 10px; }
        .pill { display: inline-flex; align-items: center; gap: 7px; padding: 5px 12px; border-radius: 999px; background: var(--green-soft); border: 1px solid #cfe3d5; color: var(--green); font-size: 12px; font-weight: 600; }
        .dot { width: 7px; height: 7px; border-radius: 50%; background: #16a34a; }
        .profile { position: relative; }
        .profile-btn { display: flex; align-items: center; gap: 10px; padding: 4px 12px 4px 4px; border: 1px solid var(--border); border-radius: 999px; background: #fff; cursor: pointer; font: inherit; text-align: left; }
        .avatar { width: 32px; height: 32px; display: grid; place-items: center; border-radius: 50%; background: var(--yellow); color: #3b2a00; font-size: 12.5px; font-weight: 700; }
        .profile-btn strong { display: block; max-width: 140px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: 13px; line-height: 1.2; }
        .profile-btn small { color: var(--muted); font-size: 11px; }
        .profile-menu { position: absolute; right: 0; top: calc(100% + 8px); width: 220px; padding: 8px; background: #fff; border: 1px solid var(--border); border-radius: 12px; box-shadow: 0 12px 30px rgba(15,40,30,.16); z-index: 60; }
        .profile-menu p { margin: 0 0 6px; padding: 6px 10px 10px; border-bottom: 1px solid var(--border); font-size: 12px; color: var(--muted); }
        .profile-menu p strong { display: block; color: var(--text); font-size: 13.5px; }
        .logout { display: flex; align-items: center; gap: 8px; width: 100%; padding: 8px 10px; border: 0; border-radius: 8px; background: none; color: var(--danger); font: inherit; font-weight: 600; cursor: pointer; }
        .logout:hover { background: var(--danger-soft); }

        .main { width: 100%; max-width: 1440px; margin: 0 auto; padding: 22px 28px 48px; }
        .breadcrumb { display: flex; align-items: center; gap: 8px; margin-bottom: 10px; font-size: 12.5px; color: var(--muted); }
        .breadcrumb a { color: inherit; text-decoration: none; }
        .breadcrumb a:hover { color: var(--green); }
        .breadcrumb strong { color: var(--green); }
        .page-head { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 16px; margin-bottom: 20px; }
        .page-head h1 { margin: 0; font-size: 24px; letter-spacing: -.01em; }
        .page-head p { margin: 4px 0 0; color: var(--muted); max-width: 640px; }
        .head-actions { display: flex; gap: 10px; flex-wrap: wrap; }

        /* Buttons */
        .btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; padding: 9px 16px; border: 1px solid transparent; border-radius: 10px; font: inherit; font-weight: 600; line-height: 1.25; cursor: pointer; text-decoration: none; transition: background .15s; }
        .btn-green { background: var(--green); color: #fff; }
        .btn-green:hover { background: var(--green-dark); }
        .btn-yellow { background: var(--yellow); color: #3b2a00; }
        .btn-yellow:hover { background: var(--yellow-dark); }
        .btn-outline { background: #fff; color: #344054; border-color: #d0d5dd; }
        .btn-outline:hover { background: var(--yellow-soft); border-color: var(--yellow); }
        .btn-danger { background: var(--danger); color: #fff; }
        .btn-danger:hover { background: #b42318; }
        .btn-sm { padding: 7px 12px; font-size: 12.5px; }

        /* Alerts */
        .alert { display: flex; gap: 12px; align-items: flex-start; padding: 12px 16px; margin-bottom: 16px; border-radius: 10px; }
        .alert svg { margin-top: 2px; }
        .alert ul { margin: 4px 0 0; padding-left: 18px; }
        .alert-success { background: var(--success-soft); border: 1px solid #a6f4c5; color: var(--success); }
        .alert-error { background: var(--danger-soft); border: 1px solid #fecdca; color: #b42318; }

        /* Cards & stats */
        .card { background: var(--card); border: 1px solid var(--border); border-radius: var(--radius); }
        .stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 20px; }
        .stat { padding: 18px 20px; border-top: 4px solid var(--tone, var(--green)); }
        .stat-head { display: flex; align-items: center; justify-content: space-between; color: var(--muted); font-weight: 600; font-size: 13px; }
        .stat-ico { width: 36px; height: 36px; display: grid; place-items: center; border-radius: 10px; background: var(--tone-soft, var(--green-soft)); color: var(--tone, var(--green)); }
        .stat-ico svg { width: 18px; height: 18px; }
        .stat-val { margin: 8px 0 2px; font-size: 28px; font-weight: 800; line-height: 1.1; }
        .stat-val small { font-size: 15px; font-weight: 600; color: var(--muted); }
        .stat-sub { color: var(--muted); font-size: 12px; }
        .bar { height: 6px; margin-top: 10px; border-radius: 999px; background: #eef2ef; overflow: hidden; }
        .bar span { display: block; height: 100%; border-radius: inherit; background: var(--tone, var(--green)); }
        .tone-green { --tone: var(--green); --tone-soft: var(--green-soft); }
        .tone-ok { --tone: #12b76a; --tone-soft: var(--success-soft); }
        .tone-yellow { --tone: var(--yellow-dark); --tone-soft: var(--yellow-soft); }
        .tone-dark { --tone: #344054; --tone-soft: #f2f4f7; }

        /* Filter */
        .filter { padding: 16px 20px; margin-bottom: 16px; }
        .filter form { display: grid; grid-template-columns: 2fr repeat(5, 1fr) auto; gap: 12px; align-items: end; }
        .field { margin-bottom: 16px; }
        .filter .field { margin: 0; }
        .label { display: block; margin-bottom: 5px; font-size: 12px; font-weight: 600; color: #344054; }
        .req { color: var(--danger); }
        .input { width: 100%; min-height: 38px; padding: 8px 12px; border: 1px solid #d0d5dd; border-radius: 8px; background: #fff; color: var(--text); font: inherit; }
        textarea.input { resize: vertical; }
        .input:focus { outline: none; border-color: var(--green); box-shadow: 0 0 0 3px rgba(245,184,46,.35); }
        .search { position: relative; }
        .search svg { position: absolute; left: 12px; top: 11px; color: #98a2b3; }
        .search .input { padding-left: 36px; }
        .filter-actions { display: flex; gap: 8px; }
        .hint { display: block; margin-top: 4px; color: var(--muted); font-size: 11.5px; }
        @media (max-width: 1180px) { .filter form { grid-template-columns: repeat(3, 1fr); } .filter .search-field { grid-column: 1 / -1; } .filter-actions { grid-column: 1 / -1; } }
        @media (max-width: 560px) { .filter form { grid-template-columns: 1fr 1fr; } }

        /* Bulk bar */
        .bulk { display: none; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px; padding: 12px 18px; margin-bottom: 16px; background: var(--green); color: #fff; border-radius: 10px; border-bottom: 3px solid var(--yellow); position: sticky; top: 72px; z-index: 30; }
        .bulk.is-active { display: flex; }
        .bulk-left { display: flex; align-items: center; gap: 10px; font-weight: 600; }
        .bulk-left b { color: var(--yellow); }
        .bulk-actions { display: flex; flex-wrap: wrap; gap: 8px; }
        .bulk-btn { display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border: 1px solid rgba(255,255,255,.3); border-radius: 7px; background: rgba(255,255,255,.12); color: #fff; font: inherit; font-size: 12px; font-weight: 600; cursor: pointer; }
        .bulk-btn:hover { background: rgba(255,255,255,.22); }
        .bulk-btn.is-warn { background: var(--yellow); border-color: var(--yellow); color: #3b2a00; }
        .bulk-btn.is-danger { background: #b42318; border-color: #b42318; }
        .bulk-btn svg { width: 14px; height: 14px; }

        /* Table */
        .table-card { overflow: hidden; margin-bottom: 24px; }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; text-align: left; }
        th { padding: 12px 16px; background: var(--green-soft); color: var(--green); font-size: 12px; font-weight: 700; white-space: nowrap; border-bottom: 2px solid var(--yellow); }
        td { padding: 12px 16px; border-bottom: 1px solid #f0f3f1; vertical-align: middle; }
        tbody tr:hover { background: #fffdf5; }
        tbody tr.is-selected { background: var(--yellow-soft); }
        .col-center { text-align: center; }
        .cb { width: 17px; height: 17px; accent-color: var(--green); cursor: pointer; }
        .person { display: flex; align-items: center; gap: 12px; min-width: 240px; }
        .person-av { width: 36px; height: 36px; display: grid; place-items: center; flex: none; border-radius: 50%; background: var(--green-soft); border: 1px solid #cfe3d5; color: var(--green); font-size: 13px; font-weight: 700; }
        .person strong { display: block; }
        .person small { display: block; color: var(--muted); font-size: 12px; }
        .ids { display: flex; flex-direction: column; gap: 4px; font-size: 12px; }
        .nik { display: inline-flex; align-items: center; gap: 6px; padding: 3px 8px; border-radius: 6px; background: #f4f6f5; border: 1px solid var(--border); font: 600 12.5px ui-monospace, Menlo, Consolas, monospace; width: fit-content; }
        .copy { display: inline-flex; padding: 2px; border: 0; border-radius: 4px; background: none; color: var(--muted); cursor: pointer; }
        .copy:hover { color: var(--green); background: var(--yellow-soft); }
        .copy svg { width: 14px; height: 14px; }
        .wilayah { display: inline-block; padding: 3px 9px; border-radius: 6px; background: var(--yellow-soft); border: 1px solid #fde7a4; color: #6b4a00; font-size: 12px; font-weight: 600; white-space: nowrap; }
        .badge { display: inline-flex; align-items: center; gap: 5px; padding: 3px 10px; border: 1px solid transparent; border-radius: 999px; font-size: 11.5px; font-weight: 700; white-space: nowrap; }
        .badge svg { width: 12px; height: 12px; }
        .badge-ok { background: var(--success-soft); color: var(--success); border-color: #a6f4c5; }
        .badge-pending { background: var(--yellow-soft); color: var(--warn); border-color: #fedf89; }
        .badge-voted { background: var(--green); color: #fff; }
        .badge-none { background: #f8faf9; color: var(--muted); border-color: var(--border); }
        .muted { color: var(--muted); font-size: 12.5px; }
        .row-actions { display: flex; justify-content: center; gap: 6px; }
        .icon-btn { width: 32px; height: 32px; display: inline-grid; place-items: center; border: 1px solid #d0d5dd; border-radius: 7px; background: #fff; color: #475467; cursor: pointer; }
        .icon-btn:hover { background: var(--green-soft); color: var(--green); border-color: var(--green); }
        .icon-btn.is-warn:hover { background: var(--yellow-soft); color: var(--warn); border-color: var(--yellow); }
        .icon-btn.is-danger:hover { background: var(--danger-soft); color: var(--danger); border-color: #fecdca; }

        .pager-bar { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 14px; padding: 14px 20px; border-top: 1px solid var(--border); background: #fcfdfc; }
        .pager-bar .muted strong { color: var(--text); }
        .pager { display: flex; gap: 4px; margin: 0; padding: 0; list-style: none; }
        .pager a, .pager span { min-width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center; padding: 0 8px; border: 1px solid #d0d5dd; border-radius: 8px; background: #fff; color: #344054; font-size: 13px; font-weight: 600; text-decoration: none; }
        .pager a:hover { border-color: var(--green); color: var(--green); background: var(--yellow-soft); }
        .pager .active span { background: var(--green); border-color: var(--green); color: #fff; }
        .pager .disabled span { opacity: .5; }

        .empty { padding: 48px 20px; text-align: center; color: var(--muted); }
        .empty-ico { width: 56px; height: 56px; display: grid; place-items: center; margin: 0 auto 14px; border-radius: 50%; background: var(--yellow-soft); color: var(--yellow-dark); }
        .empty-ico svg { width: 28px; height: 28px; }
        .empty h3 { margin: 0 0 6px; color: var(--text); }
        .empty p { margin: 0 0 16px; }

        body.modal-open { overflow: hidden; }

        /* Modal */
        .modal-backdrop { position: fixed; inset: 0; z-index: 100; display: none; align-items: center; justify-content: center; padding: 16px; background: rgba(15,32,24,.6); backdrop-filter: blur(2px); overflow-y: auto; }
        .modal-backdrop.is-open { display: flex; }
        .modal { width: 100%; max-width: 540px; max-height: calc(100vh - 32px); max-height: calc(100dvh - 32px); display: flex; flex-direction: column; background: #fff; border-radius: 16px; border-top: 5px solid var(--yellow); box-shadow: 0 20px 40px rgba(0,0,0,.25); overflow: hidden; margin: auto; }
        .modal > form { display: flex; flex-direction: column; flex: 1 1 auto; min-height: 0; overflow: hidden; margin: 0; }
        .modal-head, .modal-foot { flex: none; display: flex; align-items: center; padding: 16px 24px; }
        .modal-head { justify-content: space-between; border-bottom: 1px solid var(--border); }
        .modal-head h3 { margin: 0; font-size: 17px; }
        .modal-close { display: grid; padding: 4px; border: 0; border-radius: 6px; background: none; color: var(--muted); cursor: pointer; }
        .modal-close:hover { background: var(--yellow-soft); }
        .modal-body { flex: 1 1 auto; min-height: 0; max-height: calc(100vh - 150px); max-height: calc(100dvh - 150px); padding: 20px 24px; overflow-y: auto; overscroll-behavior: contain; -webkit-overflow-scrolling: touch; }
        .modal-body::-webkit-scrollbar { width: 6px; }
        .modal-body::-webkit-scrollbar-track { background: #f1f5f2; border-radius: 8px; }
        .modal-body::-webkit-scrollbar-thumb { background: #c2cfc5; border-radius: 8px; }
        .modal-body::-webkit-scrollbar-thumb:hover { background: #8b9d90; }
        .modal-foot { justify-content: flex-end; gap: 10px; background: #fafcfa; border-top: 1px solid var(--border); }
        .row-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
        .check-line { display: flex; align-items: center; gap: 9px; margin-top: 6px; font-weight: 600; color: #344054; cursor: pointer; }
        .notice { padding: 10px 14px; margin-bottom: 14px; border-radius: 8px; font-size: 12.5px; }
        .notice p, .notice ul { margin: 4px 0 0; }
        .notice ul { padding-left: 18px; }
        .notice-danger { background: var(--danger-soft); border: 1px solid #fecdca; color: #b42318; }
        .notice-warn { background: var(--yellow-soft); border: 1px solid #fde7a4; color: #7a4f00; }

        /* Toast */
        .toast { position: fixed; right: 24px; bottom: 24px; z-index: 100; display: flex; align-items: center; gap: 10px; padding: 12px 18px; border-radius: 10px; background: var(--green); color: #fff; font-weight: 600; border-left: 4px solid var(--yellow); box-shadow: 0 10px 25px rgba(0,0,0,.25); opacity: 0; transform: translateY(30px); pointer-events: none; transition: .25s; }
        .toast.is-show { opacity: 1; transform: none; }

        /* Cetak */
        .print-head { display: none; }
        @media print {
            body { background: #fff !important; color: #000 !important; font-size: 11pt; }
            .sb-sidebar, .sb-hamburger, .sb-backdrop, .topbar, .breadcrumb, .head-actions, .filter, .bulk, .pager-bar, .row-actions, .cb, .copy, .modal-backdrop, .toast, .stats, .person-av,
            th:first-child, td:first-child, th:last-child, td:last-child { display: none !important; }
            .sb-shell { margin: 0 !important; }
            .main { padding: 0 !important; max-width: none !important; }
            .card { border: 0 !important; }
            .print-head { display: block !important; margin-bottom: 20px; padding-bottom: 12px; text-align: center; border-bottom: 3px double #000; }
            .print-head h2, .print-head h3, .print-head p { margin: 2px 0; }
            table { border: 1px solid #333; font-size: 9.5pt; }
            th { background: #f0f0f0 !important; color: #000 !important; border: 1px solid #333; }
            td { border: 1px solid #444; }
            .badge, .wilayah { border: 0; padding: 0; background: none !important; color: #000 !important; }
        }
        @media (max-width: 1024px) { .stats { grid-template-columns: repeat(2, 1fr); } }
        @media (max-width: 768px) {
            .topbar { padding: 12px 16px; } .main { padding: 18px 14px 36px; }
            .stats { grid-template-columns: 1fr; } .pill, .profile-btn span.meta { display: none; }
            .head-actions { width: 100%; } .head-actions .btn { flex: 1; } .row-2 { grid-template-columns: 1fr; }
            .bulk { top: 64px; }
        }
        @media (prefers-reduced-motion: reduce) { * { transition: none !important; } }
    </style>
</head>
<body>
    <?php echo view('sidebar', ['role' => $currentRole])->render(); ?>

    <div class="sb-shell">
        <header class="topbar">
            <div class="brand">
                <span class="logo" aria-hidden="true">EV</span>
                <span><strong>Kelola Warga (DPT)</strong><small>E-Voting Kelurahan Parit Mayor</small></span>
            </div>

            <div class="topbar-right">
                <span class="pill"><span class="dot" aria-hidden="true"></span>Server normal</span>
                <div class="profile">
                    <button type="button" class="profile-btn" id="profile-btn" aria-expanded="false" aria-controls="profile-menu">
                        <span class="avatar" aria-hidden="true"><?php echo $esc($initials($userName)); ?></span>
                        <span class="meta"><strong><?php echo $esc($userName); ?></strong><small><?php echo $esc($roleLabel); ?></small></span>
                    </button>
                    <div class="profile-menu" id="profile-menu" hidden>
                        <p><strong><?php echo $esc($userName); ?></strong><?php echo $esc($roleLabel); ?> &middot; Kelurahan Parit Mayor</p>
                        <form method="post" action="<?php echo url('/logout'); ?>">
                            <?php echo csrf_field(); ?>
                            <button type="submit" class="logout">
                                <svg class="i" viewBox="0 0 24 24"><path d="M9 5H6a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h3"/><path d="M15 16l4-4-4-4"/><path d="M19 12H9"/></svg>
                                Keluar
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <main class="main">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <a href="<?php echo route($currentRole === 'superadmin' ? 'superadmin.dashboard' : 'admin.dashboard'); ?>">Beranda</a>
                <span>/</span>
                <strong>Kelola Warga</strong>
            </nav>

            <div class="page-head">
                <div>
                    <h1>Daftar Pemilih Tetap (DPT)</h1>
                    <p>Kelola data warga pemilih, verifikasi KTP, dan pantau status hak suara.</p>
                </div>
                <div class="head-actions">
                    <a href="<?php echo route('admin.kelola-warga.export', request()->query()); ?>" class="btn btn-outline" title="Unduh data sesuai filter (CSV)">
                        <svg class="i" viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                        Ekspor CSV
                    </a>
                    <button type="button" class="btn btn-outline" data-print title="Cetak DPT atau simpan sebagai PDF">
                        <svg class="i" viewBox="0 0 24 24"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                        Cetak DPT
                    </button>
                    <button type="button" class="btn btn-yellow" data-modal-open="modal-tambah">
                        <?php echo $svg('plus'); ?> Tambah warga
                    </button>
                </div>
            </div>

            <div class="print-head">
                <h2>PEMERINTAH KOTA PONTIANAK</h2>
                <h3>KECAMATAN PONTIANAK TIMUR &mdash; KELURAHAN PARIT MAYOR</h3>
                <p>Jl. Parit Mayor No. 01, Pontianak Timur, Kota Pontianak, Kalimantan Barat</p>
                <h3 style="margin-top:14px;text-decoration:underline;">DAFTAR PEMILIH TETAP (DPT) ELEKTRONIK</h3>
            </div>

            <?php if (session('success')) : ?>
                <div class="alert alert-success" role="status"><?php echo $svg('ok'); ?><span><?php echo $esc(session('success')); ?></span></div>
            <?php endif; ?>
            <?php if (session('error')) : ?>
                <div class="alert alert-error" role="alert"><?php echo $svg('alert'); ?><span><?php echo $esc(session('error')); ?></span></div>
            <?php endif; ?>
            <?php if (isset($errors) && $errors->any()) : ?>
                <div class="alert alert-error" role="alert">
                    <?php echo $svg('alert'); ?>
                    <div>
                        <strong>Periksa kembali isian Anda:</strong>
                        <ul><?php foreach ($errors->all() as $err) : ?><li><?php echo $esc($err); ?></li><?php endforeach; ?></ul>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Ringkasan -->
            <section class="stats" aria-label="Ringkasan DPT">
                <div class="card stat tone-green">
                    <div class="stat-head">Total pemilih <span class="stat-ico"><?php echo $svg('users'); ?></span></div>
                    <div class="stat-val"><?php echo $fmt($total); ?></div>
                    <div class="stat-sub">Tersebar di <?php echo count($availableRts); ?> RT / <?php echo count($availableRws); ?> RW</div>
                </div>
                <div class="card stat tone-ok">
                    <div class="stat-head">Terverifikasi <span class="stat-ico"><?php echo $svg('ok'); ?></span></div>
                    <div class="stat-val"><?php echo $fmt($verified); ?></div>
                    <div class="stat-sub"><?php echo $pct($share($verified)); ?>% dari total DPT</div>
                    <div class="bar"><span style="width:<?php echo round($share($verified), 1); ?>%"></span></div>
                </div>
                <div class="card stat tone-yellow">
                    <div class="stat-head">Belum diverifikasi <span class="stat-ico"><?php echo $svg('alert'); ?></span></div>
                    <div class="stat-val"><?php echo $fmt($unverified); ?></div>
                    <div class="stat-sub">Menunggu pengecekan KTP</div>
                    <div class="bar"><span style="width:<?php echo round($share($unverified), 1); ?>%"></span></div>
                </div>
                <div class="card stat tone-dark">
                    <div class="stat-head">Hak suara digunakan <span class="stat-ico"><?php echo $svg('box'); ?></span></div>
                    <div class="stat-val"><?php echo $fmt($voted); ?> <small>/ <?php echo $pct($turnout); ?>%</small></div>
                    <div class="stat-sub"><strong><?php echo $fmt($notVoted); ?></strong> belum memilih</div>
                    <div class="bar"><span style="width:<?php echo round(min(100, $turnout), 1); ?>%"></span></div>
                </div>
            </section>

            <!-- Filter -->
            <section class="card filter">
                <form method="get" action="<?php echo route('admin.kelola-warga'); ?>">
                    <div class="field search-field">
                        <label class="label" for="filter-q">Cari warga</label>
                        <div class="search">
                            <?php echo $svg('search'); ?>
                            <input type="text" id="filter-q" name="q" class="input" placeholder="NIK, nama, atau email" value="<?php echo $esc($f['q']); ?>">
                        </div>
                    </div>
                    <div class="field">
                        <label class="label" for="filter-rt">RT</label>
                        <select id="filter-rt" name="rt" class="input">
                            <option value="semua">Semua RT</option>
                            <?php foreach ($availableRts as $o) : ?>
                                <option value="<?php echo $esc($o); ?>" <?php echo $selected($f['rt'], $o); ?>>RT <?php echo $esc($o); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field">
                        <label class="label" for="filter-rw">RW</label>
                        <select id="filter-rw" name="rw" class="input">
                            <option value="semua">Semua RW</option>
                            <?php foreach ($availableRws as $o) : ?>
                                <option value="<?php echo $esc($o); ?>" <?php echo $selected($f['rw'], $o); ?>>RW <?php echo $esc($o); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field">
                        <label class="label" for="filter-verifikasi">Verifikasi</label>
                        <select id="filter-verifikasi" name="verifikasi" class="input">
                            <option value="semua">Semua</option>
                            <option value="terverifikasi" <?php echo $selected($f['verifikasi'], 'terverifikasi'); ?>>Terverifikasi</option>
                            <option value="belum" <?php echo $selected($f['verifikasi'], 'belum'); ?>>Belum verifikasi</option>
                        </select>
                    </div>
                    <div class="field">
                        <label class="label" for="filter-voting">Hak suara</label>
                        <select id="filter-voting" name="voting" class="input">
                            <option value="semua">Semua</option>
                            <option value="sudah" <?php echo $selected($f['voting'], 'sudah'); ?>>Sudah memilih</option>
                            <option value="belum" <?php echo $selected($f['voting'], 'belum'); ?>>Belum memilih</option>
                        </select>
                    </div>
                    <div class="field">
                        <label class="label" for="filter-per-page">Tampil</label>
                        <select id="filter-per-page" name="per_page" class="input">
                            <?php foreach ([15, 25, 50, 100] as $n) : ?>
                                <option value="<?php echo $n; ?>" <?php echo $selected($f['per_page'], $n); ?>><?php echo $n; ?> data</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-actions">
                        <button type="submit" class="btn btn-green">Terapkan</button>
                        <a href="<?php echo route('admin.kelola-warga'); ?>" class="btn btn-outline">Reset</a>
                    </div>
                </form>
            </section>

            <!-- Tabel + aksi massal -->
            <form id="bulk-form" method="post" action="<?php echo route('admin.kelola-warga.bulk'); ?>">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" id="bulk-action-input" value="">

                <div class="bulk" id="bulk-bar" role="region" aria-label="Aksi massal">
                    <div class="bulk-left"><?php echo $svg('box'); ?><span><b id="bulk-count">0</b> warga dipilih</span></div>
                    <div class="bulk-actions">
                        <?php foreach ($bulkActions as [$action, $label, $icon, $tone]) : ?>
                            <button type="button" class="bulk-btn <?php echo $tone; ?>" data-bulk="<?php echo $action; ?>"
                                    data-confirm="<?php echo $esc($bulkConfirm[$action]); ?>">
                                <?php echo $svg($icon); ?><?php echo $esc($label); ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="card table-card">
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th class="col-center" style="width:40px;"><input type="checkbox" id="check-all" class="cb" aria-label="Pilih semua warga di halaman ini"></th>
                                    <th style="width:50px;">No</th>
                                    <th>Data warga</th>
                                    <th>No. KK &amp; NIK</th>
                                    <th>Wilayah</th>
                                    <th>Verifikasi</th>
                                    <th>Hak suara</th>
                                    <th>Terakhir aktif</th>
                                    <th class="col-center" style="width:110px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php if ($wargas->isEmpty()) : ?>
                                <tr><td colspan="9">
                                    <div class="empty">
                                        <div class="empty-ico"><?php echo $svg('search'); ?></div>
                                        <h3>Data warga tidak ditemukan</h3>
                                        <p>Tidak ada pemilih yang cocok dengan pencarian atau filter ini.</p>
                                        <a href="<?php echo route('admin.kelola-warga'); ?>" class="btn btn-green btn-sm">Reset pencarian</a>
                                    </div>
                                </td></tr>
                            <?php else : ?>
                                <?php foreach ($wargas as $idx => $warga) :
                                    $isVerified = $warga->isVerified();
                                    $hasVoted   = $warga->hasVoted();
                                    $editData   = [
                                        'name' => $warga->name, 'no_kk' => $warga->no_kk, 'nik' => $warga->nik,
                                        'alamat' => $warga->alamat, 'email' => $warga->email,
                                        'rt' => $warga->rt, 'rw' => $warga->rw, 'is_verified' => $isVerified,
                                        'url' => route('admin.kelola-warga.update', $warga),
                                    ];
                                ?>
                                <tr id="row-<?php echo (int) $warga->id; ?>">
                                    <td class="col-center"><input type="checkbox" name="ids[]" value="<?php echo (int) $warga->id; ?>" class="cb row-cb" aria-label="Pilih <?php echo $esc($warga->name); ?>"></td>
                                    <td class="muted"><?php echo $wargas->firstItem() + $idx; ?></td>
                                    <td>
                                        <div class="person">
                                            <span class="person-av" aria-hidden="true"><?php echo $esc($initials($warga->name)); ?></span>
                                            <div>
                                                <strong><?php echo $esc($warga->name); ?></strong>
                                                <small><?php echo $esc($warga->alamat ?? 'Alamat belum diisi'); ?></small>
                                                <small><?php echo $esc($warga->email); ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="ids">
                                            <span class="muted">KK: <strong style="color:var(--text);"><?php echo $esc($warga->no_kk ?? '-'); ?></strong></span>
                                            <span class="nik">
                                                <?php echo $esc($warga->nik); ?>
                                                <button type="button" class="copy" data-copy="<?php echo $esc($warga->nik); ?>" title="Salin NIK" aria-label="Salin NIK"><?php echo $svg('copy'); ?></button>
                                            </span>
                                        </div>
                                    </td>
                                    <td><span class="wilayah"><?php echo $esc($warga->wilayah); ?></span></td>
                                    <td>
                                        <?php if ($isVerified) : ?>
                                            <span class="badge badge-ok" title="Diverifikasi: <?php echo $esc($dt($warga->verified_at)); ?>"><?php echo $svg('check'); ?>Terverifikasi</span>
                                        <?php else : ?>
                                            <span class="badge badge-pending"><?php echo $svg('alert'); ?>Belum verifikasi</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($hasVoted) : ?>
                                            <span class="badge badge-voted" title="Mencoblos: <?php echo $esc($dt($warga->vote?->created_at)); ?>"><?php echo $svg('box'); ?>Sudah memilih</span>
                                        <?php else : ?>
                                            <span class="badge badge-none">Belum memilih</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="muted"><?php echo $esc(($warga->last_active_at ?? $warga->verified_at)?->diffForHumans() ?? '-'); ?></td>
                                    <td>
                                        <div class="row-actions">
                                            <?php if ($hasVoted) : ?>
                                                <button type="button" class="icon-btn is-warn" title="Batalkan voting warga ini" aria-label="Batalkan voting"
                                                        data-reset-vote data-name="<?php echo $esc($warga->name); ?>" data-url="<?php echo $esc(route('admin.kelola-warga.reset-vote', $warga)); ?>">
                                                    <?php echo $svg('undo'); ?>
                                                </button>
                                            <?php endif; ?>
                                            <button type="button" class="icon-btn" title="Ubah data" aria-label="Ubah data"
                                                    data-edit="<?php echo $esc(json_encode($editData)); ?>"><?php echo $svg('edit'); ?></button>
                                            <button type="button" class="icon-btn is-danger" title="Hapus data" aria-label="Hapus data"
                                                    data-delete data-name="<?php echo $esc($warga->name); ?>" data-voted="<?php echo $hasVoted ? '1' : '0'; ?>"
                                                    data-url="<?php echo $esc(route('admin.kelola-warga.destroy', $warga)); ?>"><?php echo $svg('trash'); ?></button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <?php if ($wargas->total() > 0) :
                        $current = $wargas->currentPage();
                        $last    = $wargas->lastPage();
                        $from    = max(1, $current - 2);
                        $to      = min($last, $current + 2);
                    ?>
                        <div class="pager-bar">
                            <div class="muted">
                                Menampilkan <strong><?php echo $fmt($wargas->firstItem()); ?></strong>&ndash;<strong><?php echo $fmt($wargas->lastItem()); ?></strong>
                                dari <strong><?php echo $fmt($wargas->total()); ?></strong> warga
                            </div>
                            <nav aria-label="Navigasi halaman">
                                <ul class="pager">
                                    <?php if ($wargas->onFirstPage()) : ?>
                                        <li class="disabled"><span>&laquo; Sebelumnya</span></li>
                                    <?php else : ?>
                                        <li><a href="<?php echo $esc($wargas->previousPageUrl()); ?>" rel="prev">&laquo; Sebelumnya</a></li>
                                    <?php endif; ?>

                                    <?php if ($from > 1) : ?>
                                        <li><a href="<?php echo $esc($wargas->url(1)); ?>">1</a></li>
                                        <?php if ($from > 2) : ?><li class="disabled"><span>&hellip;</span></li><?php endif; ?>
                                    <?php endif; ?>

                                    <?php for ($p = $from; $p <= $to; $p++) : ?>
                                        <?php if ($p === $current) : ?>
                                            <li class="active" aria-current="page"><span><?php echo $p; ?></span></li>
                                        <?php else : ?>
                                            <li><a href="<?php echo $esc($wargas->url($p)); ?>"><?php echo $p; ?></a></li>
                                        <?php endif; ?>
                                    <?php endfor; ?>

                                    <?php if ($to < $last) : ?>
                                        <?php if ($to < $last - 1) : ?><li class="disabled"><span>&hellip;</span></li><?php endif; ?>
                                        <li><a href="<?php echo $esc($wargas->url($last)); ?>"><?php echo $last; ?></a></li>
                                    <?php endif; ?>

                                    <?php if ($wargas->hasMorePages()) : ?>
                                        <li><a href="<?php echo $esc($wargas->nextPageUrl()); ?>" rel="next">Berikutnya &raquo;</a></li>
                                    <?php else : ?>
                                        <li class="disabled"><span>Berikutnya &raquo;</span></li>
                                    <?php endif; ?>
                                </ul>
                            </nav>
                        </div>
                    <?php endif; ?>
                </div>
            </form>
        </main>
    </div>

    <!-- Modal: tambah warga -->
    <div class="modal-backdrop" id="modal-tambah">
        <div class="modal" role="dialog" aria-modal="true" aria-labelledby="modal-tambah-title">
            <div class="modal-head">
                <h3 id="modal-tambah-title">Tambah warga baru</h3>
                <button type="button" class="modal-close" data-modal-close aria-label="Tutup"><?php echo $svg('x'); ?></button>
            </div>
            <form method="post" action="<?php echo route('admin.kelola-warga.store'); ?>" enctype="multipart/form-data">
                <?php echo csrf_field(); ?>
                <div class="modal-body"><?php $wargaFields('add', true); ?></div>
                <div class="modal-foot">
                    <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                    <button type="submit" class="btn btn-green">Simpan warga</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: ubah data warga -->
    <div class="modal-backdrop" id="modal-edit">
        <div class="modal" role="dialog" aria-modal="true" aria-labelledby="modal-edit-title">
            <div class="modal-head">
                <h3 id="modal-edit-title">Ubah data warga</h3>
                <button type="button" class="modal-close" data-modal-close aria-label="Tutup"><?php echo $svg('x'); ?></button>
            </div>
            <form id="form-edit" method="post" action="" enctype="multipart/form-data">
                <?php echo csrf_field(); ?>
                <?php echo method_field('PUT'); ?>
                <div class="modal-body"><?php $wargaFields('edit', false); ?></div>
                <div class="modal-foot">
                    <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                    <button type="submit" class="btn btn-green">Simpan perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: hapus warga -->
    <div class="modal-backdrop" id="modal-delete">
        <div class="modal" role="dialog" aria-modal="true" aria-labelledby="modal-delete-title">
            <div class="modal-head">
                <h3 id="modal-delete-title" style="color:var(--danger);">Hapus warga</h3>
                <button type="button" class="modal-close" data-modal-close aria-label="Tutup"><?php echo $svg('x'); ?></button>
            </div>
            <form id="form-delete" method="post" action="">
                <?php echo csrf_field(); ?>
                <?php echo method_field('DELETE'); ?>
                <div class="modal-body">
                    <p style="margin-top:0;">Hapus data <strong id="delete-name"></strong> dari Daftar Pemilih Tetap?</p>
                    <div class="notice notice-danger" id="delete-voted-warning" hidden>
                        <strong>Warga ini sudah memberikan suara.</strong>
                        <p>Menghapusnya akan membatalkan suara yang sudah masuk.</p>
                        <label class="check-line" style="color:#b42318;">
                            <input type="checkbox" name="force" value="1" class="cb" id="delete-force">
                            <span>Saya paham risikonya dan tetap ingin menghapus</span>
                        </label>
                    </div>
                    <p class="muted" style="margin:0;">Tindakan ini tidak bisa dibatalkan dan dicatat di Log Audit.</p>
                </div>
                <div class="modal-foot">
                    <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                    <button type="submit" class="btn btn-danger">Hapus permanen</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: batalkan voting -->
    <div class="modal-backdrop" id="modal-reset-vote">
        <div class="modal" role="dialog" aria-modal="true" aria-labelledby="modal-reset-title">
            <div class="modal-head">
                <h3 id="modal-reset-title">Batalkan voting warga</h3>
                <button type="button" class="modal-close" data-modal-close aria-label="Tutup"><?php echo $svg('x'); ?></button>
            </div>
            <form id="form-reset-vote" method="post" action="">
                <?php echo csrf_field(); ?>
                <div class="modal-body">
                    <p style="margin-top:0;">Batalkan hasil voting <strong id="reset-name"></strong>?</p>
                    <div class="notice notice-warn">
                        <strong>Dampak pembatalan:</strong>
                        <ul>
                            <li>Suara warga ini dihapus dari rekapitulasi kandidat.</li>
                            <li>Status hak suara kembali menjadi <strong>Belum memilih</strong>.</li>
                            <li>Warga dapat memilih ulang di bilik voting.</li>
                        </ul>
                    </div>
                    <p class="muted" style="margin:0;">Tindakan ini dicatat di Log Audit.</p>
                </div>
                <div class="modal-foot">
                    <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                    <button type="submit" class="btn btn-yellow">Ya, batalkan voting</button>
                </div>
            </form>
        </div>
    </div>

    <div class="toast" id="toast" role="status" aria-live="polite">
        <svg class="i" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
        <span id="toast-text"></span>
    </div>

    <script>
    (() => {
        'use strict';
        const $ = (id) => document.getElementById(id);
        const $$ = (sel, root = document) => Array.from(root.querySelectorAll(sel));

        /* Modal */
        const openModal = (id) => {
            $(id)?.classList.add('is-open');
            document.body.classList.add('modal-open');
        };
        const closeModals = () => {
            $$('.modal-backdrop.is-open').forEach((m) => m.classList.remove('is-open'));
            document.body.classList.remove('modal-open');
        };
        document.addEventListener('click', (e) => {
            const opener = e.target.closest('[data-modal-open]');
            if (opener) return openModal(opener.dataset.modalOpen);
            if (e.target.closest('[data-modal-close]') || e.target.classList.contains('modal-backdrop')) closeModals();
        });
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeModals(); });

        /* Menu profil */
        const pBtn = $('profile-btn'), pMenu = $('profile-menu');
        const setMenu = (open) => { pMenu.hidden = !open; pBtn.setAttribute('aria-expanded', String(open)); };
        pBtn.addEventListener('click', (e) => { e.stopPropagation(); setMenu(pMenu.hidden); });
        document.addEventListener('click', (e) => { if (!pMenu.hidden && !pMenu.contains(e.target)) setMenu(false); });

        /* Cetak */
        document.querySelector('[data-print]')?.addEventListener('click', () => window.print());

        /* Toast & salin NIK */
        let toastTimer;
        const toast = (msg) => {
            $('toast-text').textContent = msg;
            $('toast').classList.add('is-show');
            clearTimeout(toastTimer);
            toastTimer = setTimeout(() => $('toast').classList.remove('is-show'), 3200);
        };
        const copyText = async (text) => {
            try { await navigator.clipboard.writeText(text); }
            catch {
                const t = Object.assign(document.createElement('textarea'), { value: text });
                document.body.appendChild(t); t.select(); document.execCommand('copy'); t.remove();
            }
            toast('NIK tersalin: ' + text);
        };

        /* Pilihan massal */
        const checkAll = $('check-all'), bar = $('bulk-bar'), rows = $$('.row-cb');
        const syncBulk = () => {
            const n = rows.filter((c) => c.checked).length;
            $('bulk-count').textContent = n;
            bar.classList.toggle('is-active', n > 0);
            rows.forEach((c) => c.closest('tr')?.classList.toggle('is-selected', c.checked));
            if (checkAll) {
                checkAll.checked = n > 0 && n === rows.length;
                checkAll.indeterminate = n > 0 && n < rows.length;
            }
        };
        checkAll?.addEventListener('change', () => { rows.forEach((c) => { c.checked = checkAll.checked; }); syncBulk(); });
        rows.forEach((c) => c.addEventListener('change', syncBulk));

        /* Aksi per baris (delegasi klik) */
        const setText = (id, v) => { $(id).textContent = v; };
        document.addEventListener('click', (e) => {
            const btn = e.target.closest('button');
            if (!btn) return;

            if (btn.dataset.copy) return copyText(btn.dataset.copy);

            if (btn.dataset.bulk) {
                if (confirm(btn.dataset.confirm)) {
                    $('bulk-action-input').value = btn.dataset.bulk;
                    $('bulk-form').submit();
                }
                return;
            }

            if (btn.dataset.edit) {
                const d = JSON.parse(btn.dataset.edit);
                $('form-edit').action = d.url;
                ['no_kk', 'nik', 'name', 'alamat', 'email'].forEach((k) => { $('edit-' + k).value = d[k] || ''; });
                $('edit-rt').value = d.rt || '01';
                $('edit-rw').value = d.rw || '01';
                $('edit-password').value = '';
                $('edit-verified').checked = !!d.is_verified;
                return openModal('modal-edit');
            }

            if ('delete' in btn.dataset) {
                $('form-delete').action = btn.dataset.url;
                setText('delete-name', btn.dataset.name);
                $('delete-voted-warning').hidden = btn.dataset.voted !== '1';
                $('delete-force').checked = false;
                return openModal('modal-delete');
            }

            if ('resetVote' in btn.dataset) {
                $('form-reset-vote').action = btn.dataset.url;
                setText('reset-name', btn.dataset.name);
                return openModal('modal-reset-vote');
            }
        });
    })();
    </script>
</body>
</html>