<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/**
 * Shared beranda (homepage) content for the admin and super admin dashboards.
 *
 * @var array<string, mixed> $stats Aggregates built by DashboardController::berandaStats()
 * @var string $role Current viewer role ('admin' or 'superadmin')
 */
$currentUser = Auth::user();
$roleLabel = $role === 'superadmin' ? 'Super Admin' : 'Admin';

$fmt = fn ($value) => number_format((float) $value, 0, ',', '.');
$pct = fn ($value) => number_format((float) $value, 1, ',', '.');
$esc = fn ($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');

$palettes = ['#1a5c3a', '#c8862d', '#2f6fb0', '#a03b3b', '#7c4dbe'];

$sesi = $stats['sesi'];
$sesiClass = 'is-'.$sesi['status'];

$canManageWarga = Route::has('admin.kelola-warga');
?>
<style>
    .br-main {
        display: block;
        padding: 26px 28px 44px;
        max-width: 1440px;
        margin: 0 auto;
    }

    .br-heading {
        margin: 0;
        font-size: 23px;
        font-weight: 700;
        color: #17251d;
    }

    .br-heading small {
        display: block;
        margin-top: 4px;
        font-size: 13px;
        font-weight: 500;
        color: #667085;
    }

    /* ---------------------------------------------------------------- */
    /* Topbar                                                            */
    /* ---------------------------------------------------------------- */
    .br-topbar {
        position: sticky;
        top: 0;
        z-index: 40;
        display: flex;
        align-items: center;
        gap: 18px;
        padding: 14px 28px;
        background: #ffffff;
        border-bottom: 1px solid #e4e9e5;
        box-shadow: 0 1px 8px rgba(15, 40, 30, 0.06);
    }

    .br-brand {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 0;
    }

    .br-logo {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 38px;
        height: 38px;
        border-radius: 10px;
        background: #1a5c3a;
        color: #fff;
        font-size: 15px;
        font-weight: 700;
        letter-spacing: 0.5px;
        flex-shrink: 0;
    }

    .br-brand-text {
        display: flex;
        flex-direction: column;
        line-height: 1.25;
        white-space: nowrap;
    }

    .br-brand-text strong { font-size: 15px; color: #17251d; }
    .br-brand-text span { font-size: 11.5px; color: #667085; }

    .br-search {
        display: flex;
        align-items: center;
        gap: 6px;
        flex: 1 1 320px;
        max-width: 420px;
        padding: 7px 12px;
        background: #f4f7f3;
        border: 1px solid #d0d5dd;
        border-radius: 10px;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .br-search:focus-within {
        border-color: #1a5c3a;
        box-shadow: 0 0 0 3px rgba(26, 92, 58, 0.12);
        background: #fff;
    }

    .br-search svg { width: 16px; height: 16px; stroke: #667085; flex-shrink: 0; }

    .br-search input {
        flex: 1;
        min-width: 0;
        border: 0;
        outline: 0;
        background: transparent;
        font: inherit;
        font-size: 13.5px;
        color: #1f2933;
    }

    .br-search button {
        border: 0;
        border-radius: 7px;
        background: #1a5c3a;
        color: #fff;
        font-size: 12.5px;
        font-weight: 600;
        padding: 5px 12px;
        cursor: pointer;
    }

    .br-search button:hover { background: #14482e; }

    .br-topbar-right {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-left: auto;
    }
    .br-pill {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 6px 12px;
        border-radius: 999px;
        background: #f0f4f1;
        border: 1px solid #d9e2db;
        font-size: 12px;
        font-weight: 600;
        color: #3d4a42;
        white-space: nowrap;
    }

    .br-pill--ok { background: #ecfdf3; border-color: #b7e3c6; color: #14532d; }
    .br-pill svg { width: 13px; height: 13px; stroke: currentColor; }

    .br-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: #16a34a;
        box-shadow: 0 0 0 0 rgba(22, 163, 74, 0.5);
        animation: br-pulse 2s infinite;
    }

    @keyframes br-pulse {
        0% { box-shadow: 0 0 0 0 rgba(22, 163, 74, 0.45); }
        70% { box-shadow: 0 0 0 7px rgba(22, 163, 74, 0); }
        100% { box-shadow: 0 0 0 0 rgba(22, 163, 74, 0); }
    }

    .br-profile { position: relative; }

    .br-profile-btn {
        display: flex;
        align-items: center;
        gap: 9px;
        padding: 5px 10px 5px 5px;
        border: 1px solid #d9e2db;
        border-radius: 999px;
        background: #fff;
        cursor: pointer;
        font: inherit;
    }

    .br-profile-btn:hover { background: #f4f7f3; }

    .br-avatar {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background: #c8862d;
        color: #fff;
        font-size: 12.5px;
        font-weight: 700;
    }

    .br-profile-meta { display: flex; flex-direction: column; align-items: flex-start; line-height: 1.2; }
    .br-profile-meta strong { font-size: 13px; color: #17251d; max-width: 150px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .br-profile-meta small { font-size: 11px; color: #667085; }

    .br-profile-btn > svg { width: 14px; height: 14px; stroke: #667085; transition: transform 0.2s ease; }
    .br-profile-btn[aria-expanded="true"] > svg { transform: rotate(180deg); }

    .br-profile-menu {
        position: absolute;
        right: 0;
        top: calc(100% + 8px);
        width: 240px;
        background: #fff;
        border: 1px solid #e4e9e5;
        border-radius: 12px;
        box-shadow: 0 12px 30px rgba(15, 40, 30, 0.16);
        padding: 8px;
        z-index: 60;
    }

    .br-profile-menu .br-profile-card { padding: 6px 8px 8px; border-bottom: 1px solid #eef2ef; margin-bottom: 6px; }
    .br-profile-menu .br-profile-card strong { display: block; color: #17251d; font-size: 13.5px; }
    .br-profile-menu .br-profile-card span { font-size: 12px; color: #667085; }

    .br-profile-menu button {
        display: flex;
        align-items: center;
        gap: 8px;
        width: 100%;
        padding: 9px 10px;
        border: 0;
        border-radius: 8px;
        background: transparent;
        color: #b42318;
        font: inherit;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
    }

    .br-profile-menu button:hover { background: #fef3f2; }
    .br-profile-menu form { margin: 0; }
    .br-profile-menu svg { width: 15px; height: 15px; stroke: currentColor; }
    /* ---------------------------------------------------------------- */
    /* Session banner + stat cards                                       */
    /* ---------------------------------------------------------------- */
    .br-banner {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 16px;
        margin: 22px 0 20px;
        padding: 16px 20px;
        border-radius: 14px;
        border: 1px solid;
        color: #fff;
    }

    .br-banner.is-dibuka { background: linear-gradient(120deg, #1a5c3a, #24774d); border-color: #14482e; }
    .br-banner.is-ditutup { background: linear-gradient(120deg, #8a5a12, #c8862d); border-color: #7a4f10; }
    .br-banner.is-selesai { background: linear-gradient(120deg, #3a4750, #55636e); border-color: #2f3a41; }

    .br-banner-info { min-width: 0; }

    .br-banner-status {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 12px;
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
        box-shadow: 0 0 0 0 rgba(255, 255, 255, 0.6);
        animation: br-pulse 2s infinite;
    }

    .br-banner-info p { margin: 6px 0 0; font-size: 14px; line-height: 1.5; opacity: 0.96; }
    .br-banner-info strong { font-weight: 700; }

    .br-banner-switch {
        display: inline-flex;
        gap: 6px;
        margin-left: auto;
        padding: 5px;
        border-radius: 999px;
        background: rgba(255, 255, 255, 0.14);
        border: 1px solid rgba(255, 255, 255, 0.28);
    }

    .br-banner-switch button {
        border: 0;
        border-radius: 999px;
        padding: 7px 15px;
        background: transparent;
        color: rgba(255, 255, 255, 0.85);
        font: inherit;
        font-size: 12.5px;
        font-weight: 600;
        cursor: pointer;
        transition: background 0.15s ease, color 0.15s ease;
    }

    .br-banner-switch button:hover { background: rgba(255, 255, 255, 0.18); color: #fff; }

    .br-banner-switch button.is-active {
        background: #fff;
        color: #17251d;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.14);
    }

    .br-stats {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 16px;
        margin-bottom: 18px;
    }

    .br-card {
        background: #fff;
        border: 1px solid #e4e9e5;
        border-radius: 14px;
        padding: 18px 20px;
        box-shadow: 0 1px 4px rgba(15, 40, 30, 0.05);
    }

    .br-stat { position: relative; overflow: hidden; }

    .br-stat::after {
        content: "";
        position: absolute;
        right: -30px;
        top: -30px;
        width: 110px;
        height: 110px;
        border-radius: 50%;
        background: var(--br-accent-soft, rgba(26, 92, 58, 0.07));
    }

    .br-stat-head {
        display: flex;
        align-items: center;
        gap: 10px;
        position: relative;
        z-index: 1;
    }

    .br-stat-ico {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 36px;
        height: 36px;
        border-radius: 10px;
        background: var(--br-accent-soft, rgba(26, 92, 58, 0.1));
        color: var(--br-accent, #1a5c3a);
        flex-shrink: 0;
    }

    .br-stat-ico svg { width: 18px; height: 18px; stroke: currentColor; }
    .br-stat-label { font-size: 12.5px; font-weight: 600; color: #667085; letter-spacing: 0.02em; }

    .br-stat-value {
        position: relative;
        z-index: 1;
        margin: 12px 0 2px;
        font-size: 30px;
        font-weight: 800;
        color: #17251d;
        line-height: 1.1;
    }

    .br-stat-value small { font-size: 14px; font-weight: 600; color: #667085; margin-left: 4px; }
    .br-stat-sub { position: relative; z-index: 1; margin: 4px 0 0; font-size: 12.5px; color: #667085; }

    .br-progress {
        position: relative;
        z-index: 1;
        margin-top: 12px;
        height: 6px;
        border-radius: 999px;
        background: #eef2ef;
        overflow: hidden;
    }

    .br-progress span { display: block; height: 100%; border-radius: inherit; transition: width 0.6s ease; }
    /* ---------------------------------------------------------------- */
    /* Chart grid + legends                                              */
    /* ---------------------------------------------------------------- */
    .br-grid {
        display: grid;
        grid-template-columns: repeat(12, 1fr);
        gap: 16px;
        align-items: start;
    }

    .br-col-4 { grid-column: span 4; }
    .br-col-6 { grid-column: span 6; }
    .br-col-8 { grid-column: span 8; }

    .br-stack { display: flex; flex-direction: column; gap: 16px; }

    .br-card-head {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 14px;
    }

    .br-card-head h2 { margin: 0; font-size: 15.5px; font-weight: 700; color: #17251d; }

    .br-live {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        margin-left: auto;
        padding: 4px 10px;
        border-radius: 999px;
        background: #ecfdf3;
        border: 1px solid #b7e3c6;
        color: #14532d;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.06em;
        text-transform: uppercase;
    }

    .br-live::before { content: ""; width: 7px; height: 7px; border-radius: 50%; background: #16a34a; animation: br-pulse 2s infinite; }

    .br-hint { margin-left: auto; font-size: 11.5px; color: #98a2b3; }

    .br-chart-wrap { position: relative; }

    .br-doughnut-center {
        position: absolute;
        inset: 0;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        pointer-events: none;
        text-align: center;
    }

    .br-doughnut-center strong { font-size: 26px; font-weight: 800; color: #17251d; line-height: 1.1; }
    .br-doughnut-center span { font-size: 11px; color: #667085; }

    .br-legend { list-style: none; margin: 14px 0 0; padding: 0; display: flex; flex-direction: column; gap: 9px; }

    .br-legend li {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 9px 12px;
        border: 1px solid #eef2ef;
        border-radius: 10px;
        background: #fbfcfb;
    }

    .br-legend-dot { width: 10px; height: 10px; border-radius: 3px; flex-shrink: 0; }

    .br-legend-name { flex: 1; min-width: 0; font-size: 13px; color: #344054; }
    .br-legend-name strong { display: block; color: #17251d; font-size: 13.5px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .br-legend-name span { font-size: 11.5px; color: #667085; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; display: block; }

    .br-legend-value { text-align: right; flex-shrink: 0; }
    .br-legend-value strong { display: block; font-size: 14px; color: #17251d; }
    .br-legend-value span { font-size: 11.5px; color: #667085; }
    /* ---------------------------------------------------------------- */
    /* Table, feed, system status, quick actions                         */
    /* ---------------------------------------------------------------- */
    .br-table-wrap { overflow-x: auto; }

    .br-table { width: 100%; border-collapse: collapse; font-size: 13.25px; }

    .br-table th {
        text-align: left;
        padding: 10px 12px;
        background: #f4f7f3;
        border-bottom: 1px solid #e4e9e5;
        color: #475467;
        font-size: 11.5px;
        font-weight: 700;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        white-space: nowrap;
    }

    .br-table th:first-child { border-radius: 9px 0 0 9px; }
    .br-table th:last-child { border-radius: 0 9px 9px 0; }

    .br-table td { padding: 11px 12px; border-bottom: 1px solid #f0f3f1; color: #344054; }

    .br-table tbody tr:last-child td { border-bottom: 0; }
    .br-table tbody tr:hover { background: #fbfcfb; }

    .br-nik { font-family: "Consolas", "Courier New", monospace; font-size: 12.75px; letter-spacing: 0.03em; color: #17251d; background: #f4f7f3; padding: 3px 7px; border-radius: 6px; }

    .br-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 10px;
        border-radius: 999px;
        font-size: 11.5px;
        font-weight: 700;
        border: 1px solid;
    }

    .br-badge--sudah { background: #ecfdf3; border-color: #b7e3c6; color: #14532d; }
    .br-badge--belum { background: #fffaeb; border-color: #f5d99a; color: #92400e; }

    .br-feed { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: 4px; max-height: 430px; overflow-y: auto; }

    .br-feed-item { display: flex; gap: 11px; padding: 9px 8px; border-radius: 10px; }
    .br-feed-item:hover { background: #f8faf8; }

    .br-feed-ico {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 32px;
        border-radius: 50%;
        flex-shrink: 0;
    }

    .br-feed-ico svg { width: 15px; height: 15px; stroke: currentColor; }
    .br-feed-ico.is-suara { background: #ecfdf3; color: #15803d; }
    .br-feed-ico.is-log { background: #eff6ff; color: #1d4ed8; }
    .br-feed-ico.is-sesi { background: #fffaeb; color: #b45309; }

    .br-feed-body { min-width: 0; flex: 1; }
    .br-feed-title { margin: 0; font-size: 13px; color: #1f2933; line-height: 1.45; }
    .br-feed-title strong { font-weight: 700; }
    .br-feed-meta { margin: 2px 0 0; font-size: 11.5px; color: #98a2b3; }
    .br-feed-meta time { font-variant-numeric: tabular-nums; }

    .br-sistem { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: 8px; }

    .br-sistem li {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 9px 12px;
        border: 1px solid #eef2ef;
        border-radius: 10px;
        background: #fbfcfb;
        font-size: 12.75px;
    }

    .br-sistem-label { color: #475467; }

    .br-sistem-value {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-weight: 700;
        color: #14532d;
    }

    .br-sistem-value.is-warn { color: #92400e; }
    .br-sistem-value.is-bad { color: #b42318; }
    .br-sistem-value::before { content: ""; width: 7px; height: 7px; border-radius: 50%; background: currentColor; }
    .br-actions { display: flex; flex-direction: column; gap: 9px; }

    .br-action {
        display: flex;
        align-items: center;
        gap: 11px;
        width: 100%;
        padding: 12px 14px;
        border: 1px solid #e4e9e5;
        border-radius: 11px;
        background: #fff;
        font: inherit;
        font-size: 13.25px;
        font-weight: 600;
        color: #17251d;
        text-align: left;
        cursor: pointer;
        transition: border-color 0.15s ease, background 0.15s ease, transform 0.1s ease;
        text-decoration: none;
    }

    .br-action:hover { border-color: #1a5c3a; background: #f4f7f3; transform: translateY(-1px); }
    .br-action:active { transform: translateY(0); }
    .br-action[disabled], .br-action.is-disabled { opacity: 0.55; cursor: not-allowed; }

    .br-action-ico {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 30px;
        height: 30px;
        border-radius: 8px;
        background: rgba(26, 92, 58, 0.1);
        color: #1a5c3a;
        flex-shrink: 0;
    }

    .br-action-ico svg { width: 16px; height: 16px; stroke: currentColor; }
    .br-action small { display: block; font-size: 11px; font-weight: 500; color: #98a2b3; }

    /* NIK checker result --------------------------------------------- */
    .br-nik-result { margin-bottom: 18px; }

    .br-nik-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
        gap: 12px;
        margin-top: 12px;
    }

    .br-nik-grid div { padding: 10px 12px; background: #f8faf8; border: 1px solid #eef2ef; border-radius: 10px; }
    .br-nik-grid dt { font-size: 11px; text-transform: uppercase; letter-spacing: 0.06em; color: #98a2b3; font-weight: 700; margin: 0 0 4px; }
    .br-nik-grid dd { margin: 0; font-size: 13.5px; font-weight: 600; color: #17251d; }

    .br-nik-empty { margin: 10px 0 0; font-size: 13px; color: #667085; }
    .br-nik-error { margin: 10px 0 0; font-size: 13px; color: #b42318; font-weight: 600; }

    /* Toast ----------------------------------------------------------- */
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
        border-radius: 12px;
        background: #17251d;
        color: #fff;
        font-size: 13px;
        box-shadow: 0 14px 34px rgba(15, 40, 30, 0.32);
        transform: translateY(140%);
        opacity: 0;
        transition: transform 0.3s ease, opacity 0.3s ease;
    }

    .br-toast.is-visible { transform: translateY(0); opacity: 1; }
    .br-toast svg { width: 17px; height: 17px; stroke: #6ee7a2; flex-shrink: 0; }

    .br-empty { padding: 14px 6px; font-size: 13px; color: #98a2b3; text-align: center; }

    /* Responsive ------------------------------------------------------- */
    @media (max-width: 1180px) {
        .br-stats { grid-template-columns: repeat(2, 1fr); }
        .br-col-4, .br-col-6, .br-col-8 { grid-column: span 12; }
        .br-feed { max-height: none; }
    }

    @media (max-width: 768px) {
        .br-topbar { flex-wrap: wrap; gap: 10px; padding: 12px 16px; }
        .br-search { order: 3; flex: 1 1 100%; max-width: none; }
        .br-topbar-right { margin-left: auto; }
        .br-profile-meta, .br-pill--desktop { display: none; }
        .br-main { padding: 18px 16px 36px; }
        .br-stats { grid-template-columns: 1fr; }
        .br-banner-switch { margin-left: 0; width: 100%; justify-content: center; flex-wrap: wrap; }
        .br-brand-text span { display: none; }
    }

    /* Print (laporan / export PDF) ------------------------------------- */
    @media print {
        .sb-sidebar, .sb-hamburger, .sb-backdrop, .br-topbar, .br-banner-switch,
        .br-actions, .br-live, #br-toast, #br-nik-panel { display: none !important; }
        .sb-shell { margin-left: 0 !important; }
        .br-main { padding: 0; max-width: none; }
        .br-card { break-inside: avoid; box-shadow: none; }
        body { background: #fff; }
    }
</style>

<header class="br-topbar">
    <div class="br-brand">
        <span class="br-logo" aria-hidden="true">EV</span>
        <span class="br-brand-text">
            <strong>Beranda</strong>
            <span>E-Voting Kelurahan Parit Mayor</span>
        </span>
    </div>

    <form class="br-search" id="br-search-form" method="get" action="<?php echo route('admin.dashboard.cek-nik'); ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
        <input
            type="text"
            id="br-search-nik"
            name="nik"
            inputmode="numeric"
            maxlength="16"
            autocomplete="off"
            placeholder="Cari NIK warga..."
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
            <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4.5" y="10.5" width="15" height="10" rx="2"/><path d="M8 10.5V7.5a4 4 0 0 1 8 0v3"/></svg>
            Enkripsi AES-256
        </span>

        <div class="br-profile">
            <button type="button" class="br-profile-btn" id="br-profile-btn" aria-expanded="false" aria-controls="br-profile-menu">
                <span class="br-avatar" aria-hidden="true"><?php echo $esc(mb_strtoupper(mb_substr((string) $currentUser?->name, 0, 2))); ?></span>
                <span class="br-profile-meta">
                    <strong><?php echo $esc($currentUser?->name); ?></strong>
                    <small><?php echo $esc($roleLabel); ?></small>
                </span>
                <svg viewBox="0 0 24 24" fill="none" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9.5l6 6 6-6"/></svg>
            </button>

            <div class="br-profile-menu" id="br-profile-menu" hidden>
                <div class="br-profile-card">
                    <strong><?php echo $esc($currentUser?->name); ?></strong>
                    <span><?php echo $esc($roleLabel); ?> &middot; NIK <?php echo $esc(User::maskNik($currentUser?->nik)); ?></span>
                </div>
                <form method="post" action="<?php echo url('/logout'); ?>">
                    <?php echo csrf_field(); ?>
                    <button type="submit">
                        <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 5H6a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h3"/><path d="M15 16l4-4-4-4"/><path d="M19 12H9"/></svg>
                        Logout
                    </button>
                </form>
            </div>
        </div>
    </div>
</header>

<main class="br-main">
    <h1 class="br-heading">
        Dashboard <?php echo $esc($roleLabel); ?>
        <small>Selamat datang, <?php echo $esc($currentUser?->name); ?> &mdash; Kantor Kelurahan Parit Mayor</small>
    </h1>
    <!-- Hasil pencarian NIK (diisi oleh JS) -->
    <section class="br-card br-nik-result" id="br-nik-panel" hidden aria-live="polite">
        <div class="br-card-head">
            <h2>Hasil Cek NIK</h2>
            <button type="button" class="br-hint" id="br-nik-close" style="border:0;background:none;cursor:pointer;">Tutup &times;</button>
        </div>
        <div id="br-nik-body">
            <p class="br-nik-empty">Masukkan 16 digit NIK pada kolom pencarian di atas.</p>
        </div>
    </section>

    <!-- Banner status sesi pemilihan -->
    <section class="br-banner <?php echo $sesiClass; ?>" id="br-banner" aria-label="Status sesi pemilihan">
        <div class="br-banner-info">
            <span class="br-banner-status" id="br-banner-status">Sesi Pemilihan <?php echo $esc($sesi['label']); ?></span>
            <p>
                <strong><?php echo $esc($sesi['judul']); ?></strong><br>
                Sesi pemilihan <?php echo $esc(mb_strtolower($sesi['label'])); ?> s/d jam
                <strong><?php echo $esc($sesi['end_time']); ?> WIB</strong>
                &mdash; <span id="br-countdown">memuat&hellip;</span>
            </p>
        </div>

        <form class="br-banner-switch" id="br-sesi-form" method="post" action="<?php echo route('admin.dashboard.sesi'); ?>">
            <?php echo csrf_field(); ?>
            <button type="submit" name="status" value="dibuka" class="<?php echo $sesi['status'] === 'dibuka' ? 'is-active' : ''; ?>">Dibuka</button>
            <button type="submit" name="status" value="ditutup" class="<?php echo $sesi['status'] === 'ditutup' ? 'is-active' : ''; ?>">Ditutup Sementara</button>
            <button type="submit" name="status" value="selesai" class="<?php echo $sesi['status'] === 'selesai' ? 'is-active' : ''; ?>">Selesai</button>
        </form>
    </section>

    <!-- Kartu ringkasan statistik -->
    <section class="br-stats" aria-label="Ringkasan statistik">
        <article class="br-card br-stat" style="--br-accent:#1a5c3a; --br-accent-soft:rgba(26,92,58,0.09);">
            <div class="br-stat-head">
                <span class="br-stat-ico"><svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 19v-1.5a3.5 3.5 0 0 0-3.5-3.5h-5A3.5 3.5 0 0 0 4 17.5V19"/><circle cx="10" cy="8" r="3.2"/><path d="M20 19v-1.5a3.5 3.5 0 0 0-2.6-3.4"/><path d="M15.5 5.2a3.2 3.2 0 0 1 0 5.6"/></svg></span>
                <span class="br-stat-label">Total DPT</span>
            </div>
            <p class="br-stat-value" id="stat-dpt"><?php echo $fmt($stats['dpt']); ?><small>Warga</small></p>
            <p class="br-stat-sub">Daftar Pemilih Tetap terdaftar di sistem</p>
        </article>

        <article class="br-card br-stat" style="--br-accent:#15803d; --br-accent-soft:rgba(21,128,61,0.09);">
            <div class="br-stat-head">
                <span class="br-stat-ico"><svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="4" width="16" height="16" rx="4"/><path d="M8.5 12.2l2.4 2.4 4.6-5"/></svg></span>
                <span class="br-stat-label">Sudah Memilih</span>
            </div>
            <p class="br-stat-value" id="stat-sudah"><?php echo $fmt($stats['sudah']); ?><small id="stat-sudah-pct">(<?php echo $pct($stats['sudah_pct']); ?>%)</small></p>
            <p class="br-stat-sub">Warga yang telah menggunakan hak pilih</p>
            <div class="br-progress"><span id="bar-sudah" style="width:<?php echo $pct($stats['sudah_pct']); ?>%; background:#15803d;"></span></div>
        </article>

        <article class="br-card br-stat" style="--br-accent:#c8862d; --br-accent-soft:rgba(200,134,45,0.1);">
            <div class="br-stat-head">
                <span class="br-stat-ico"><svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 1.8"/></svg></span>
                <span class="br-stat-label">Belum Memilih</span>
            </div>
            <p class="br-stat-value" id="stat-belum"><?php echo $fmt($stats['belum']); ?><small id="stat-belum-pct">(<?php echo $pct($stats['belum_pct']); ?>%)</small></p>
            <p class="br-stat-sub">Warga yang belum menggunakan hak pilih</p>
            <div class="br-progress"><span id="bar-belum" style="width:<?php echo $pct($stats['belum_pct']); ?>%; background:#c8862d;"></span></div>
        </article>

        <article class="br-card br-stat" style="--br-accent:#2f6fb0; --br-accent-soft:rgba(47,111,176,0.09);">
            <div class="br-stat-head">
                <span class="br-stat-ico"><svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 4l2.4 4.9 5.4.8-3.9 3.8.9 5.4-4.8-2.5-4.8 2.5.9-5.4-3.9-3.8 5.4-.8z"/></svg></span>
                <span class="br-stat-label">Total Paslon</span>
            </div>
            <p class="br-stat-value" id="stat-paslon"><?php echo $fmt($stats['paslon_total']); ?><small>Paslon</small></p>
            <p class="br-stat-sub">Calon bersaing pada periode ini</p>
        </article>
    </section>
    <!-- Grafik & panel monitoring -->
    <section class="br-grid" aria-label="Monitoring dan grafik">
        <!-- Grafik perolehan suara -->
        <article class="br-card br-col-6">
            <div class="br-card-head">
                <h2>Grafik Perolehan Suara Paslon</h2>
                <span class="br-live">Real-Time</span>
            </div>
            <div class="br-chart-wrap">
                <canvas id="chart-suara" height="210" aria-label="Grafik perolehan suara paslon" role="img"></canvas>
                <div class="br-doughnut-center">
                    <strong id="chart-suara-total"><?php echo $fmt($stats['sudah']); ?></strong>
                    <span>Suara Masuk</span>
                </div>
            </div>
            <ul class="br-legend" id="perolehan-list">
                <?php foreach ($stats['perolehan'] as $index => $paslon) { ?>
                    <li data-kandidat="<?php echo (int) $paslon['id']; ?>">
                        <span class="br-legend-dot" style="background:<?php echo $palettes[$index % count($palettes)]; ?>;"></span>
                        <span class="br-legend-name">
                            <strong>No. <?php echo (int) $paslon['no_urut']; ?> &mdash; <?php echo $esc($paslon['ketua']); ?></strong>
                            <span><?php echo $esc($paslon['wakil']); ?></span>
                        </span>
                        <span class="br-legend-value">
                            <strong><?php echo $fmt($paslon['suara']); ?> suara</strong>
                            <span><?php echo $pct($paslon['pct']); ?>%</span>
                        </span>
                    </li>
                <?php } ?>
                <?php if (count($stats['perolehan']) === 0) { ?>
                    <li class="br-empty">Belum ada data paslon.</li>
                <?php } ?>
            </ul>
        </article>

        <!-- Grafik partisipasi per RT/RW -->
        <article class="br-card br-col-6">
            <div class="br-card-head">
                <h2>Partisipasi Suara per RT/RW</h2>
                <span class="br-hint">&ge;70% hijau &middot; 50&ndash;69% kuning &middot; &lt;50% merah</span>
            </div>
            <div class="br-chart-wrap">
                <canvas id="chart-partisipasi" height="330" aria-label="Diagram batang partisipasi per RT/RW" role="img"></canvas>
            </div>
        </article>

        <!-- Grafik aktivitas jam pemilihan -->
        <article class="br-card br-col-6">
            <div class="br-card-head">
                <h2>Aktivitas Jam Pemilihan</h2>
                <span class="br-hint">Puncak aktivitas 08.00&ndash;11.00 WIB</span>
            </div>
            <div class="br-chart-wrap">
                <canvas id="chart-jam" height="240" aria-label="Tren waktu voting per jam" role="img"></canvas>
            </div>
        </article>

        <!-- Log aktivitas & keamanan -->
        <article class="br-card br-col-6">
            <div class="br-card-head">
                <h2>Log Aktivitas &amp; Keamanan Terakhir</h2>
                <span class="br-live">Live</span>
            </div>
            <ul class="br-feed" id="feed-list">
                <?php foreach ($stats['feed'] as $item) { ?>
                    <li class="br-feed-item" data-waktu="<?php echo $esc($item['waktu']); ?>">
                        <?php if ($item['tipe'] === 'suara') { ?>
                            <span class="br-feed-ico is-suara"><svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4.5 12.5l5 5L19.5 7"/></svg></span>
                            <div class="br-feed-body">
                                <p class="br-feed-title">Suara baru masuk dari <strong><?php echo $esc($item['wilayah']); ?></strong></p>
                                <p class="br-feed-meta">Tanpa identitas pemilih &middot; <time datetime="<?php echo $esc($item['waktu']); ?>"><?php echo $esc($item['waktu_relatif']); ?></time></p>
                            </div>
                        <?php } else { ?>
                            <span class="br-feed-ico <?php echo $item['aksi'] === 'sesi' ? 'is-sesi' : 'is-log'; ?>">
                                <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3.5l7 2.7v5.2c0 4.1-2.8 7.7-7 8.9-4.2-1.2-7-4.8-7-8.9V6.2z"/><path d="M9.3 12l1.9 1.9 3.5-3.7"/></svg>
                            </span>
                            <div class="br-feed-body">
                                <p class="br-feed-title"><?php echo $esc($item['deskripsi']); ?></p>
                                <p class="br-feed-meta"><?php echo $esc($item['pelaku']); ?> &middot; <time datetime="<?php echo $esc($item['waktu']); ?>"><?php echo $esc($item['waktu_relatif']); ?></time></p>
                            </div>
                        <?php } ?>
                    </li>
                <?php } ?>
                <?php if (count($stats['feed']) === 0) { ?>
                    <li class="br-empty">Belum ada aktivitas tercatat.</li>
                <?php } ?>
            </ul>
        </article>
    </section>
    <!-- Tabel verifikasi + aksi cepat -->
    <section class="br-grid" style="margin-top:16px;" aria-label="Verifikasi pemilih dan aksi cepat">
        <article class="br-card br-col-8">
            <div class="br-card-head">
                <h2>Tabel Verifikasi Pemilih Terbaru</h2>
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
                        <?php foreach ($stats['terverifikasi'] as $warga) { ?>
                            <tr>
                                <td><code class="br-nik"><?php echo $esc($warga['nik']); ?></code></td>
                                <td><?php echo $esc($warga['nama']); ?></td>
                                <td><?php echo $esc($warga['wilayah']); ?></td>
                                <td>
                                    <span class="br-badge <?php echo $warga['status_voting'] === 'Sudah' ? 'br-badge--sudah' : 'br-badge--belum'; ?>">
                                        <?php echo $esc($warga['status_voting']); ?>
                                    </span>
                                </td>
                                <td class="br-time" data-waktu="<?php echo $esc($warga['aktif_pada']); ?>"><?php echo $esc($warga['waktu_aktif']); ?></td>
                            </tr>
                        <?php } ?>
                        <?php if (count($stats['terverifikasi']) === 0) { ?>
                            <tr><td colspan="5" class="br-empty">Belum ada warga terverifikasi.</td></tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </article>

        <div class="br-col-4 br-stack">
            <article class="br-card">
                <div class="br-card-head"><h2>Alert Status Sistem</h2></div>
                <ul class="br-sistem" id="sistem-list">
                    <?php foreach ($stats['sistem'] as $item) { ?>
                        <li>
                            <span class="br-sistem-label"><?php echo $esc($item['label']); ?></span>
                            <span class="br-sistem-value <?php echo $item['ok'] ? '' : 'is-bad'; ?>"><?php echo $esc($item['nilai']); ?></span>
                        </li>
                    <?php } ?>
                </ul>
            </article>
            <article class="br-card">
                <div class="br-card-head"><h2>Aksi Cepat</h2></div>
                <div class="br-actions">
                    <?php if ($canManageWarga) { ?>
                        <a class="br-action" href="<?php echo route('admin.kelola-warga'); ?>">
                            <span class="br-action-ico"><svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round"><path d="M12 5v14"/><path d="M5 12h14"/></svg></span>
                            <span>Tambah Warga / Pemilih Baru<small>Daftarkan warga ke DPT</small></span>
                        </a>
                    <?php } else { ?>
                        <button type="button" class="br-action" disabled title="Halaman belum tersedia">
                            <span class="br-action-ico"><svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round"><path d="M12 5v14"/><path d="M5 12h14"/></svg></span>
                            <span>Tambah Warga / Pemilih Baru<small>Daftarkan warga ke DPT</small></span>
                        </button>
                    <?php } ?>

                    <button type="button" class="br-action" id="br-action-cek-nik">
                        <span class="br-action-ico"><svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="6.5"/><path d="M20 20l-4-4"/></svg></span>
                        <span>Cek NIK Warga<small>Verifikasi data pemilih by NIK</small></span>
                    </button>

                    <button type="button" class="br-action" id="br-action-print">
                        <span class="br-action-ico"><svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7 9V4.5h10V9"/><rect x="4.5" y="9" width="15" height="7" rx="1.5"/><path d="M7 14h10v5.5H7z"/></svg></span>
                        <span>Cetak Laporan / Export PDF<small>Simpan sebagai PDF via dialog cetak</small></span>
                    </button>

                    <button type="button" class="br-action" id="br-action-export">
                        <span class="br-action-ico"><svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 4v10"/><path d="M8 10.5l4 4 4-4"/><path d="M5 19.5h14"/></svg></span>
                        <span>Export Data (Excel/CSV)<small>Unduh rekap suara &amp; partisipasi</small></span>
                    </button>

                    <button type="button" class="br-action" disabled title="Halaman belum tersedia">
                        <span class="br-action-ico"><svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 10.5v3l11 4V6.5z"/><path d="M15 8.5a3.5 3.5 0 0 1 0 7"/><path d="M6.5 14.5v3.8a1.7 1.7 0 0 0 3.4 0V15"/></svg></span>
                        <span>Kirim Pengumuman / Broadcast<small>WhatsApp / SMS ke warga</small></span>
                    </button>
                </div>
            </article>
        </div>
    </section>
</main>

<div class="br-toast" id="br-toast" role="status" aria-live="polite">
    <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4.5 12.5l5 5L19.5 7"/></svg>
    <span id="br-toast-text"></span>
</div>

<?php echo view('beranda_scripts', [
    'stats' => $stats,
    'palettes' => $palettes,
])->render(); ?>
