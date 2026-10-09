<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/**
 * Konten beranda bersama untuk dashboard Admin dan Super Admin.
 *
 * @var array<string, mixed> $stats Agregat dari DashboardController::berandaStats()
 * @var string              $role  Peran pengguna ('admin' atau 'superadmin')
 */

/* ------------------------------------------------------------------ */
/* Pengguna                                                            */
/* ------------------------------------------------------------------ */
$currentUser = Auth::user();
$roleLabel = $role === 'superadmin' ? 'Super Admin' : 'Admin';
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
$canManageWarga = Route::has('admin.kelola-warga');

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

$sesiButtons = [
    'dibuka' => 'Dibuka',
    'ditutup' => 'Ditutup Sementara',
    'selesai' => 'Selesai',
];
?>
<style>
    :root {
        --br-green: #1f9d55;
        --br-green-dark: #146c3a;
        --br-green-soft: #e7f6ec;
        --br-yellow: #f5c518;
        --br-yellow-dark: #8a6a00;
        --br-yellow-soft: #fff6d6;
        --br-red: #d64545;
        --br-red-soft: #fef2f2;
        --br-ink: #16241b;
        --br-muted: #62726a;
        --br-faint: #98a2b3;
        --br-line: #e2ebe5;
        --br-line-soft: #eef3ef;
        --br-bg: #f5f8f4;
        --br-surface: #ffffff;
        --br-radius: 16px;
        --br-radius-sm: 11px;
        --br-shadow: 0 4px 16px rgba(20, 108, 58, 0.07);
    }

    .br-topbar [hidden],
    .br-main [hidden] { display: none !important; }

    .br-topbar :focus-visible,
    .br-main :focus-visible {
        outline: 3px solid rgba(245, 197, 24, 0.7);
        outline-offset: 2px;
    }

    @keyframes br-pulse {
        0%   { box-shadow: 0 0 0 0 currentColor; }
        70%  { box-shadow: 0 0 0 7px transparent; }
        100% { box-shadow: 0 0 0 0 transparent; }
    }

    /* ================================================================ */
    /* Topbar                                                            */
    /* ================================================================ */
    .br-topbar {
        position: sticky;
        top: 0;
        z-index: 40;
        display: flex;
        align-items: center;
        gap: 16px;
        padding: 12px 28px;
        background: var(--br-surface);
        border-bottom: 1px solid var(--br-line);
        box-shadow: 0 2px 10px rgba(20, 108, 58, 0.05);
    }

    .br-brand { display: flex; align-items: center; gap: 10px; min-width: 0; }

    .br-logo {
        position: relative;
        display: grid;
        place-items: center;
        flex-shrink: 0;
        width: 38px;
        height: 38px;
        border-radius: 11px;
        background: linear-gradient(135deg, var(--br-green), var(--br-green-dark));
        color: #fff;
        font-size: 14px;
        font-weight: 800;
        letter-spacing: 0.5px;
        box-shadow: 0 3px 8px rgba(31, 157, 85, 0.3);
    }

    .br-logo::after {
        content: "";
        position: absolute;
        right: -3px;
        top: -3px;
        width: 11px;
        height: 11px;
        border-radius: 50%;
        background: var(--br-yellow);
        border: 2px solid #fff;
    }

    .br-brand-text { display: flex; flex-direction: column; line-height: 1.25; white-space: nowrap; }
    .br-brand-text strong { font-size: 15px; color: var(--br-ink); }
    .br-brand-text span { font-size: 11.5px; color: var(--br-muted); }

    .br-search {
        display: flex;
        align-items: center;
        gap: 8px;
        flex: 1 1 320px;
        max-width: 420px;
        padding: 6px 6px 6px 12px;
        background: var(--br-bg);
        border: 1px solid var(--br-line);
        border-radius: 999px;
        transition: border-color 0.15s, box-shadow 0.15s, background 0.15s;
    }

    .br-search:focus-within {
        background: #fff;
        border-color: var(--br-green);
        box-shadow: 0 0 0 3px rgba(31, 157, 85, 0.14);
    }

    .br-search > svg { width: 16px; height: 16px; flex-shrink: 0; color: var(--br-muted); }

    .br-search input {
        flex: 1;
        min-width: 0;
        border: 0;
        outline: 0;
        background: transparent;
        font: inherit;
        font-size: 13.5px;
        color: var(--br-ink);
    }

    .br-search button {
        border: 0;
        border-radius: 999px;
        padding: 6px 16px;
        background: var(--br-green);
        color: #fff;
        font: inherit;
        font-size: 12.5px;
        font-weight: 700;
        cursor: pointer;
    }

    .br-search button:hover { background: var(--br-green-dark); }

    .br-topbar-right { display: flex; align-items: center; gap: 10px; margin-left: auto; }

    .br-pill {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 6px 12px;
        border-radius: 999px;
        background: var(--br-bg);
        border: 1px solid var(--br-line);
        color: #3d4a42;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
    }

    .br-pill svg { width: 13px; height: 13px; }
    .br-pill--ok { background: var(--br-green-soft); border-color: #bfe3cc; color: var(--br-green-dark); }

    .br-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: var(--br-green);
        color: rgba(31, 157, 85, 0.5);
        animation: br-pulse 2s infinite;
    }

    /* Profil ---------------------------------------------------------- */
    .br-profile { position: relative; }

    .br-profile-btn {
        display: flex;
        align-items: center;
        gap: 9px;
        padding: 4px 10px 4px 4px;
        border: 1px solid var(--br-line);
        border-radius: 999px;
        background: #fff;
        font: inherit;
        cursor: pointer;
    }

    .br-profile-btn:hover { background: var(--br-bg); }

    .br-avatar {
        display: grid;
        place-items: center;
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background: var(--br-yellow);
        color: #3d2e00;
        font-size: 12.5px;
        font-weight: 800;
    }

    .br-profile-meta { display: flex; flex-direction: column; align-items: flex-start; line-height: 1.2; }
    .br-profile-meta strong { max-width: 150px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: 13px; color: var(--br-ink); }
    .br-profile-meta small { font-size: 11px; color: var(--br-muted); }

    .br-profile-btn > svg { width: 14px; height: 14px; color: var(--br-muted); transition: transform 0.2s; }
    .br-profile-btn[aria-expanded="true"] > svg { transform: rotate(180deg); }

    .br-profile-menu {
        position: absolute;
        right: 0;
        top: calc(100% + 8px);
        z-index: 60;
        width: 240px;
        padding: 8px;
        background: #fff;
        border: 1px solid var(--br-line);
        border-radius: 14px;
        box-shadow: 0 14px 34px rgba(20, 60, 40, 0.16);
    }

    .br-profile-card { margin-bottom: 6px; padding: 6px 8px 10px; border-bottom: 1px solid var(--br-line-soft); }
    .br-profile-card strong { display: block; font-size: 13.5px; color: var(--br-ink); }
    .br-profile-card span { font-size: 12px; color: var(--br-muted); }

    .br-profile-menu form { margin: 0; }

    .br-profile-menu button {
        display: flex;
        align-items: center;
        gap: 8px;
        width: 100%;
        padding: 9px 10px;
        border: 0;
        border-radius: 9px;
        background: transparent;
        color: #b42318;
        font: inherit;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
    }

    .br-profile-menu button:hover { background: var(--br-red-soft); }
    .br-profile-menu svg { width: 15px; height: 15px; }

    /* ================================================================ */
    /* Halaman                                                           */
    /* ================================================================ */
    .br-main { display: block; max-width: 1440px; margin: 0 auto; padding: 24px 28px 48px; }

    .br-heading { display: flex; align-items: flex-end; justify-content: space-between; flex-wrap: wrap; gap: 8px 16px; }
    .br-heading h1 { margin: 0; font-size: 24px; font-weight: 800; color: var(--br-ink); }
    .br-heading p { margin: 4px 0 0; font-size: 13.5px; color: var(--br-muted); }

    .br-date {
        padding: 6px 14px;
        border-radius: 999px;
        background: var(--br-yellow-soft);
        border: 1px solid #f3dc86;
        color: var(--br-yellow-dark);
        font-size: 12.5px;
        font-weight: 700;
    }

    /* ---- Kartu dasar & kepala kartu ---- */
    .br-card {
        background: var(--br-surface);
        border: 1px solid var(--br-line);
        border-radius: var(--br-radius);
        padding: 20px;
        box-shadow: var(--br-shadow);
    }

    .br-card-head { display: flex; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 16px; }

    .br-card-head h2 {
        display: flex;
        align-items: center;
        gap: 9px;
        margin: 0;
        font-size: 15.5px;
        font-weight: 700;
        color: var(--br-ink);
    }

    .br-card-head h2::before {
        content: "";
        width: 4px;
        height: 16px;
        border-radius: 3px;
        background: var(--br-yellow);
    }

    .br-hint { margin-left: auto; font-size: 11.5px; color: var(--br-muted); }

    .br-live {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        margin-left: auto;
        padding: 4px 10px;
        border-radius: 999px;
        background: var(--br-green-soft);
        border: 1px solid #bfe3cc;
        color: var(--br-green-dark);
        font-size: 11px;
        font-weight: 800;
        letter-spacing: 0.06em;
        text-transform: uppercase;
    }

    .br-live::before {
        content: "";
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: var(--br-green);
        color: rgba(31, 157, 85, 0.5);
        animation: br-pulse 2s infinite;
    }

    .br-empty { padding: 14px 6px; font-size: 13px; color: var(--br-faint); text-align: center; }

    /* ---- Hasil cek NIK ---- */
    .br-nik-result { margin-top: 18px; }

    .br-nik-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 12px; margin: 0; }
    .br-nik-grid div { padding: 10px 12px; background: var(--br-bg); border: 1px solid var(--br-line-soft); border-radius: 10px; }
    .br-nik-grid dt { margin: 0 0 4px; font-size: 11px; font-weight: 700; letter-spacing: 0.06em; text-transform: uppercase; color: var(--br-faint); }
    .br-nik-grid dd { margin: 0; font-size: 13.5px; font-weight: 600; color: var(--br-ink); }
    .br-nik-empty { margin: 0; font-size: 13px; color: var(--br-muted); }
    .br-nik-error { margin: 0; font-size: 13px; font-weight: 600; color: #b42318; }

    .br-link-btn { border: 0; background: none; font: inherit; font-size: 12.5px; font-weight: 700; color: var(--br-green); cursor: pointer; }

    /* ================================================================ */
    /* Banner sesi                                                       */
    /* ================================================================ */
    .br-banner {
        --br-fg: #fff;
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 16px 24px;
        margin: 20px 0;
        padding: 20px 24px;
        border-radius: 20px;
        color: var(--br-fg);
        box-shadow: 0 8px 24px rgba(20, 108, 58, 0.16);
    }

    .br-banner.is-dibuka    { background: linear-gradient(120deg, #146c3a 0%, #1f9d55 60%, #5fbf4e 100%); }
    .br-banner.is-scheduled { background: linear-gradient(120deg, #2f6f55 0%, #4a9374 100%); }
    .br-banner.is-ditutup   { --br-fg: #3d2e00; background: linear-gradient(120deg, #f5c518 0%, #ffdf5c 100%); box-shadow: 0 8px 24px rgba(245, 197, 24, 0.3); }
    .br-banner.is-selesai   { background: linear-gradient(120deg, #3a4750 0%, #55636e 100%); box-shadow: 0 8px 24px rgba(58, 71, 80, 0.2); }

    .br-banner-info { flex: 1 1 320px; min-width: 0; }

    .br-banner-status {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 11.5px;
        font-weight: 800;
        letter-spacing: 0.1em;
        text-transform: uppercase;
        opacity: 0.92;
    }

    .br-banner-status::before {
        content: "";
        width: 9px;
        height: 9px;
        border-radius: 50%;
        background: currentColor;
        animation: br-pulse 2s infinite;
    }

    .br-banner-title { margin: 6px 0 4px; font-size: 20px; font-weight: 800; line-height: 1.25; }
    .br-banner-info p { margin: 0; font-size: 13.5px; line-height: 1.5; opacity: 0.95; }

    .br-banner-switch {
        display: inline-flex;
        gap: 4px;
        margin-left: auto;
        padding: 4px;
        border-radius: 999px;
        background: rgba(255, 255, 255, 0.16);
        border: 1px solid rgba(255, 255, 255, 0.3);
    }

    .br-banner.is-ditutup .br-banner-switch { background: rgba(0, 0, 0, 0.07); border-color: rgba(0, 0, 0, 0.12); }

    .br-banner-switch button {
        border: 0;
        border-radius: 999px;
        padding: 8px 16px;
        background: transparent;
        color: inherit;
        font: inherit;
        font-size: 12.5px;
        font-weight: 700;
        opacity: 0.9;
        cursor: pointer;
        transition: background 0.15s, opacity 0.15s;
    }

    .br-banner-switch button:hover { background: rgba(255, 255, 255, 0.22); opacity: 1; }
    .br-banner-switch button:disabled { cursor: wait; opacity: 0.6; }

    .br-banner-switch button.is-active {
        background: var(--br-yellow);
        color: #3d2e00;
        opacity: 1;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.16);
    }

    .br-banner.is-ditutup .br-banner-switch button.is-active { background: #fff; }

    /* ================================================================ */
    /* Statistik                                                         */
    /* ================================================================ */
    .br-stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 20px; }

    .br-stat { position: relative; overflow: hidden; padding: 18px 20px; }

    .br-stat::after {
        content: "";
        position: absolute;
        right: -30px;
        top: -30px;
        width: 110px;
        height: 110px;
        border-radius: 50%;
        background: var(--br-soft);
    }

    .br-stat > * { position: relative; z-index: 1; }

    .br-stat-head { display: flex; align-items: center; gap: 10px; }

    .br-stat-ico {
        display: grid;
        place-items: center;
        flex-shrink: 0;
        width: 38px;
        height: 38px;
        border-radius: 11px;
        background: var(--br-soft);
        color: var(--br-accent);
    }

    .br-stat-ico svg { width: 19px; height: 19px; }
    .br-stat-label { font-size: 12.5px; font-weight: 700; color: var(--br-muted); }
    .br-stat-value { margin: 12px 0 2px; font-size: 30px; font-weight: 800; line-height: 1.1; color: var(--br-ink); }
    .br-stat-value small { margin-left: 4px; font-size: 14px; font-weight: 600; color: var(--br-muted); }
    .br-stat-sub { margin: 4px 0 0; font-size: 12.5px; color: var(--br-muted); }

    .br-progress { margin-top: 12px; height: 7px; border-radius: 999px; background: var(--br-line-soft); overflow: hidden; }
    .br-progress span { display: block; height: 100%; border-radius: inherit; transition: width 0.6s ease; }

    /* ================================================================ */
    /* Aksi cepat                                                        */
    /* ================================================================ */
    .br-quick { margin-bottom: 20px; }

    .br-actions { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 12px; }

    .br-action {
        display: flex;
        align-items: center;
        gap: 12px;
        width: 100%;
        padding: 12px 14px;
        border: 1px solid var(--br-line);
        border-radius: var(--br-radius-sm);
        background: #fff;
        color: var(--br-ink);
        font: inherit;
        text-align: left;
        text-decoration: none;
        cursor: pointer;
        transition: border-color 0.15s, background 0.15s, transform 0.1s;
    }

    .br-action:hover { border-color: var(--br-green); background: var(--br-green-soft); transform: translateY(-1px); }
    .br-action:active { transform: translateY(0); }
    .br-action:disabled { opacity: 0.5; cursor: not-allowed; transform: none; background: var(--br-bg); border-color: var(--br-line); }

    .br-action-ico {
        display: grid;
        place-items: center;
        flex-shrink: 0;
        width: 36px;
        height: 36px;
        border-radius: 10px;
        background: var(--br-yellow-soft);
        color: var(--br-yellow-dark);
    }

    .br-action:hover .br-action-ico { background: var(--br-yellow); color: #3d2e00; }
    .br-action-ico svg { width: 18px; height: 18px; }
    .br-action-text strong { display: block; font-size: 13.5px; font-weight: 700; }
    .br-action-text small { display: block; margin-top: 1px; font-size: 11.5px; color: var(--br-muted); }

    /* ================================================================ */
    /* Grid, grafik, legenda                                             */
    /* ================================================================ */
    .br-grid { display: grid; grid-template-columns: repeat(12, 1fr); gap: 16px; align-items: start; }
    .br-grid + .br-grid { margin-top: 16px; }
    .br-col-4 { grid-column: span 4; }
    .br-col-6 { grid-column: span 6; }
    .br-col-8 { grid-column: span 8; }

    .br-chart-wrap { position: relative; }

    .br-doughnut-center {
        position: absolute;
        inset: 0;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        pointer-events: none;
    }

    .br-doughnut-center strong { font-size: 26px; font-weight: 800; line-height: 1.1; color: var(--br-ink); }
    .br-doughnut-center span { font-size: 11px; color: var(--br-muted); }

    .br-legend { display: flex; flex-direction: column; gap: 9px; margin: 14px 0 0; padding: 0; list-style: none; }

    .br-legend li {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 10px 12px;
        border: 1px solid var(--br-line-soft);
        border-radius: 10px;
        background: #fbfdfb;
    }

    .br-legend-dot { width: 11px; height: 11px; flex-shrink: 0; border-radius: 4px; }
    .br-legend-name { flex: 1; min-width: 0; }

    .br-legend-name strong,
    .br-legend-name span { display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

    .br-legend-name strong { font-size: 13.5px; color: var(--br-ink); }
    .br-legend-name span { font-size: 11.5px; color: var(--br-muted); }
    .br-legend-value { flex-shrink: 0; text-align: right; }
    .br-legend-value strong { display: block; font-size: 14px; color: var(--br-ink); }
    .br-legend-value span { font-size: 11.5px; color: var(--br-muted); }

    .br-key { display: inline-flex; align-items: center; gap: 10px; margin-left: auto; font-size: 11.5px; color: var(--br-muted); }
    .br-key i { display: inline-block; width: 9px; height: 9px; margin-right: 4px; border-radius: 3px; vertical-align: -1px; }

    /* ================================================================ */
    /* Feed, tabel, status sistem                                        */
    /* ================================================================ */
    .br-feed { display: flex; flex-direction: column; gap: 4px; max-height: 430px; margin: 0; padding: 0; overflow-y: auto; list-style: none; }
    .br-feed-item { display: flex; gap: 11px; padding: 9px 8px; border-radius: 10px; }
    .br-feed-item:hover { background: var(--br-bg); }

    .br-feed-ico { display: grid; place-items: center; flex-shrink: 0; width: 32px; height: 32px; border-radius: 50%; }
    .br-feed-ico svg { width: 15px; height: 15px; }
    .br-feed-ico.is-suara { background: var(--br-green-soft); color: var(--br-green-dark); }
    .br-feed-ico.is-log { background: var(--br-yellow-soft); color: var(--br-yellow-dark); }
    .br-feed-ico.is-sesi { background: #ffe9c2; color: #9a5b00; }

    .br-feed-body { flex: 1; min-width: 0; }
    .br-feed-title { margin: 0; font-size: 13px; line-height: 1.45; color: var(--br-ink); }
    .br-feed-meta { margin: 2px 0 0; font-size: 11.5px; color: var(--br-faint); }
    .br-feed-meta time { font-variant-numeric: tabular-nums; }

    .br-table-wrap { overflow-x: auto; }
    .br-table { width: 100%; border-collapse: collapse; font-size: 13.25px; }

    .br-table th {
        padding: 10px 12px;
        background: var(--br-green-soft);
        border-bottom: 1px solid var(--br-line);
        color: var(--br-green-dark);
        font-size: 11.5px;
        font-weight: 800;
        letter-spacing: 0.06em;
        text-align: left;
        text-transform: uppercase;
        white-space: nowrap;
    }

    .br-table th:first-child { border-radius: 10px 0 0 10px; }
    .br-table th:last-child { border-radius: 0 10px 10px 0; }
    .br-table td { padding: 11px 12px; border-bottom: 1px solid var(--br-line-soft); color: #344054; }
    .br-table tbody tr:last-child td { border-bottom: 0; }
    .br-table tbody tr:hover { background: #fbfdfb; }

    .br-nik {
        padding: 3px 7px;
        border-radius: 6px;
        background: var(--br-bg);
        font-family: Consolas, "Courier New", monospace;
        font-size: 12.75px;
        letter-spacing: 0.03em;
        color: var(--br-ink);
    }

    .br-badge { display: inline-flex; align-items: center; padding: 4px 10px; border: 1px solid; border-radius: 999px; font-size: 11.5px; font-weight: 700; }
    .br-badge--sudah { background: var(--br-green-soft); border-color: #bfe3cc; color: var(--br-green-dark); }
    .br-badge--belum { background: var(--br-yellow-soft); border-color: #f3dc86; color: var(--br-yellow-dark); }

    .br-sistem { display: flex; flex-direction: column; gap: 8px; margin: 0; padding: 0; list-style: none; }

    .br-sistem li {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 10px 12px;
        border: 1px solid var(--br-line-soft);
        border-radius: 10px;
        background: #fbfdfb;
        font-size: 12.75px;
    }

    .br-sistem-label { color: #475467; }
    .br-sistem-value { display: inline-flex; align-items: center; gap: 6px; font-weight: 700; color: var(--br-green-dark); }
    .br-sistem-value::before { content: ""; width: 7px; height: 7px; border-radius: 50%; background: currentColor; }
    .br-sistem-value.is-bad { color: #b42318; }

    /* ================================================================ */
    /* Toast                                                             */
    /* ================================================================ */
    .br-toast {
        position: fixed;
        right: 24px;
        bottom: 24px;
        z-index: 90;
        display: flex;
        align-items: center;
        gap: 10px;
        max-width: 340px;
        padding: 13px 16px;
        border-radius: 14px;
        background: var(--br-ink);
        color: #fff;
        font-size: 13px;
        box-shadow: 0 14px 34px rgba(20, 60, 40, 0.32);
        opacity: 0;
        transform: translateY(140%);
        transition: transform 0.3s ease, opacity 0.3s ease;
    }

    .br-toast.is-visible { opacity: 1; transform: translateY(0); }
    .br-toast svg { width: 17px; height: 17px; flex-shrink: 0; color: var(--br-yellow); }

    /* ================================================================ */
    /* Responsif                                                         */
    /* ================================================================ */
    @media (max-width: 1180px) {
        .br-stats { grid-template-columns: repeat(2, 1fr); }
        .br-col-4, .br-col-6, .br-col-8 { grid-column: span 12; }
        .br-feed { max-height: none; }
    }

    @media (max-width: 768px) {
        .br-topbar { flex-wrap: wrap; gap: 10px; padding: 12px 16px; }
        .br-search { order: 3; flex: 1 1 100%; max-width: none; }
        .br-profile-meta, .br-pill--desktop { display: none; }
        .br-brand-text span { display: none; }
        .br-main { padding: 18px 16px 36px; }
        .br-banner { padding: 18px; }
        .br-banner-switch { width: 100%; margin-left: 0; justify-content: center; flex-wrap: wrap; }
        .br-key { display: none; }
    }

    @media (max-width: 480px) {
        .br-stats { gap: 10px; }
        .br-stat { padding: 14px; }
        .br-stat-ico { width: 32px; height: 32px; }
        .br-stat-label { font-size: 12px; }
        .br-stat-value { margin-top: 10px; font-size: 24px; }
        .br-stat-value small { display: block; margin: 2px 0 0; font-size: 12px; }
        .br-stat-sub { font-size: 11.5px; }
    }

    /* ================================================================ */
    /* Cetak (laporan / export PDF)                                      */
    /* ================================================================ */
    @media print {
        .sb-sidebar, .sb-hamburger, .sb-backdrop, .br-topbar, .br-banner-switch,
        .br-quick, .br-live, #br-toast, #br-nik-panel { display: none !important; }
        .sb-shell { margin-left: 0 !important; }
        .br-main { max-width: none; padding: 0; }
        .br-card { break-inside: avoid; box-shadow: none; }
        body { background: #fff; }
    }
</style>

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
            <h2 class="br-banner-title"><?= $esc($sesi['judul']) ?></h2>
            <p>
                Sesi pemilihan <?= $esc(mb_strtolower($sesi['label'])) ?> s/d jam
                <strong><?= $esc($sesi['end_time']) ?> WIB</strong>
                &mdash; <span id="br-countdown">memuat&hellip;</span>
            </p>
        </div>

        <form class="br-banner-switch" id="br-sesi-form" method="post" action="<?= route('admin.dashboard.sesi') ?>">
            <?= csrf_field() ?>
            <?php foreach ($sesiButtons as $value => $label): ?>
                <button type="submit" name="status" value="<?= $value ?>" class="<?= $sesi['status'] === $value ? 'is-active' : '' ?>"><?= $label ?></button>
            <?php endforeach; ?>
        </form>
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
            <div class="br-chart-wrap">
                <canvas id="chart-suara" height="210" aria-label="Grafik perolehan suara paslon" role="img"></canvas>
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
            <div class="br-chart-wrap">
                <canvas id="chart-partisipasi" height="330" aria-label="Diagram batang partisipasi per RT/RW" role="img"></canvas>
            </div>
        </article>

        <!-- Aktivitas per jam -->
        <article class="br-card br-col-6">
            <div class="br-card-head">
                <h2>Aktivitas Jam Pemilihan</h2>
                <span class="br-hint" id="jam-hint"><?= $esc($peakText) ?></span>
            </div>
            <div class="br-chart-wrap">
                <canvas id="chart-jam" height="240" aria-label="Tren waktu voting per jam" role="img"></canvas>
            </div>
        </article>

        <!-- Log aktivitas & keamanan -->
        <article class="br-card br-col-6">
            <div class="br-card-head">
                <h2>Log Aktivitas &amp; Keamanan</h2>
                <span class="br-live">Live</span>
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