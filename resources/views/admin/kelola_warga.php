<?php

use App\Models\User;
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
$roleLabel = $currentRole === 'superadmin' ? 'Super Admin' : 'Admin';

$esc = fn ($v) => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
$fmt = fn ($v) => number_format((float) ($v ?? 0), 0, ',', '.');
$pct = fn ($v) => number_format((float) ($v ?? 0), 1, ',', '.');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kelola Data Warga (DPT) - E-Voting Kelurahan Parit Mayor</title>
    <style>
        :root {
            --kw-primary: #1a5c3a;
            --kw-primary-hover: #14482e;
            --kw-primary-soft: #eaf4ed;
            --kw-amber: #c8862d;
            --kw-amber-soft: #fef7ed;
            --kw-bg: #f4f7f3;
            --kw-card-bg: #ffffff;
            --kw-border: #e4e9e5;
            --kw-text: #17251d;
            --kw-text-muted: #667085;
            --kw-danger: #d92d20;
            --kw-danger-soft: #fef3f2;
            --kw-success: #12b76a;
            --kw-success-soft: #ecfdf3;
            --kw-blue: #0284c7;
            --kw-blue-soft: #f0f9ff;
        }

        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: "Segoe UI", system-ui, -apple-system, BlinkMacSystemFont, "Roboto", sans-serif;
            background: var(--kw-bg);
            color: var(--kw-text);
            -webkit-font-smoothing: antialiased;
        }

        .sb-shell {
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        /* ------------------------------------------------------------------ */
        /* Topbar                                                             */
        /* ------------------------------------------------------------------ */
        .kw-topbar {
            position: sticky;
            top: 0;
            z-index: 40;
            display: flex;
            align-items: center;
            gap: 16px;
            padding: 14px 28px;
            background: #ffffff;
            border-bottom: 1px solid var(--kw-border);
            box-shadow: 0 1px 8px rgba(15, 40, 30, 0.05);
        }

        .kw-brand {
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 0;
        }

        .kw-logo {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: var(--kw-primary);
            color: #fff;
            font-size: 15px;
            font-weight: 700;
            letter-spacing: 0.5px;
            flex-shrink: 0;
        }

        .kw-brand-text {
            display: flex;
            flex-direction: column;
            line-height: 1.25;
            white-space: nowrap;
        }

        .kw-brand-text strong { font-size: 15px; color: var(--kw-text); }
        .kw-brand-text span { font-size: 11.5px; color: var(--kw-text-muted); }

        .kw-topbar-right {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-left: auto;
        }

        .kw-pill {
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

        .kw-dot { width: 7px; height: 7px; border-radius: 50%; background: #16a34a; }

        /* Profile Menu Dropdown */
        .kw-profile { position: relative; }
        .kw-profile-btn {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 4px 10px 4px 4px;
            border: 1px solid var(--kw-border);
            border-radius: 999px;
            background: #fff;
            cursor: pointer;
            font: inherit;
        }
        .kw-avatar {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: var(--kw-amber);
            color: #fff;
            font-size: 12.5px;
            font-weight: 700;
        }
        .kw-profile-meta { display: flex; flex-direction: column; align-items: flex-start; line-height: 1.2; text-align: left; }
        .kw-profile-meta strong { font-size: 13px; color: var(--kw-text); max-width: 140px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .kw-profile-meta small { font-size: 11px; color: var(--kw-text-muted); }
        .kw-profile-menu {
            position: absolute;
            right: 0;
            top: calc(100% + 8px);
            width: 230px;
            background: #fff;
            border: 1px solid var(--kw-border);
            border-radius: 12px;
            box-shadow: 0 12px 30px rgba(15, 40, 30, 0.16);
            padding: 8px;
            z-index: 60;
        }
        .kw-profile-card { padding: 8px 10px; border-bottom: 1px solid #eef2ef; margin-bottom: 6px; }
        .kw-profile-card strong { display: block; font-size: 13.5px; }
        .kw-profile-card span { font-size: 11.5px; color: var(--kw-text-muted); }
        .kw-logout-btn {
            display: flex;
            align-items: center;
            gap: 8px;
            width: 100%;
            padding: 8px 10px;
            border: 0;
            border-radius: 8px;
            background: transparent;
            color: var(--kw-danger);
            font: inherit;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
        }
        .kw-logout-btn:hover { background: var(--kw-danger-soft); }

        /* ------------------------------------------------------------------ */
        /* Main Layout                                                        */
        /* ------------------------------------------------------------------ */
        .kw-main {
            display: block;
            padding: 26px 28px 48px;
            max-width: 1440px;
            margin: 0 auto;
            width: 100%;
        }

        .kw-breadcrumb {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 12.5px;
            color: var(--kw-text-muted);
            margin-bottom: 12px;
        }
        .kw-breadcrumb a { color: var(--kw-text-muted); text-decoration: none; }
        .kw-breadcrumb a:hover { color: var(--kw-primary); }
        .kw-breadcrumb svg { width: 12px; height: 12px; stroke: currentColor; stroke-width: 2; fill: none; }
        .kw-breadcrumb span.current { color: var(--kw-primary); font-weight: 600; }

        .kw-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 16px;
            margin-bottom: 22px;
        }

        .kw-heading-group h1 {
            margin: 0;
            font-size: 24px;
            font-weight: 700;
            color: var(--kw-text);
            letter-spacing: -0.01em;
        }
        .kw-heading-group p {
            margin: 4px 0 0;
            font-size: 13.5px;
            color: var(--kw-text-muted);
        }

        .kw-actions-top {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        /* Buttons */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 9px 16px;
            border-radius: 10px;
            font-size: 13.5px;
            font-weight: 600;
            font-family: inherit;
            cursor: pointer;
            transition: all 0.15s ease;
            text-decoration: none;
            border: 1px solid transparent;
            line-height: 1.25;
        }
        .btn svg { width: 16px; height: 16px; fill: none; stroke: currentColor; stroke-width: 2.2; flex-shrink: 0; }
        
        .btn-primary {
            background: var(--kw-primary);
            color: #fff;
            border-color: var(--kw-primary);
            box-shadow: 0 2px 6px rgba(26, 92, 58, 0.2);
        }
        .btn-primary:hover { background: var(--kw-primary-hover); border-color: var(--kw-primary-hover); transform: translateY(-1px); }

        .btn-outline {
            background: #fff;
            color: #344054;
            border-color: #d0d5dd;
        }
        .btn-outline:hover { background: #f9fafb; border-color: #98a2b3; }

        .btn-sm {
            padding: 6px 11px;
            font-size: 12px;
            border-radius: 8px;
        }
        .btn-sm svg { width: 13px; height: 13px; }

        .btn-danger {
            background: var(--kw-danger);
            color: #fff;
        }
        .btn-danger:hover { background: #b42318; }

        /* ------------------------------------------------------------------ */
        /* Alerts & Toast                                                     */
        /* ------------------------------------------------------------------ */
        .kw-alert {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 13.5px;
            line-height: 1.4;
        }
        .kw-alert svg { width: 20px; height: 20px; flex-shrink: 0; fill: none; stroke: currentColor; stroke-width: 2; }
        .kw-alert-success { background: var(--kw-success-soft); border: 1px solid #a6f4c5; color: #027a48; }
        .kw-alert-error { background: var(--kw-danger-soft); border: 1px solid #fecdca; color: #b42318; }

        /* ------------------------------------------------------------------ */
        /* Stat Cards Grid                                                    */
        /* ------------------------------------------------------------------ */
        .kw-stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
            margin-bottom: 22px;
        }

        .kw-card {
            background: var(--kw-card-bg);
            border: 1px solid var(--kw-border);
            border-radius: 14px;
            padding: 18px 20px;
            box-shadow: 0 1px 4px rgba(15, 40, 30, 0.04);
            position: relative;
        }

        .kw-stat-card {
            position: relative;
            overflow: hidden;
        }
        .kw-stat-card::after {
            content: "";
            position: absolute;
            right: -25px;
            top: -25px;
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: var(--card-glow, rgba(26, 92, 58, 0.06));
            pointer-events: none;
        }
        .kw-stat-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 10px;
        }
        .kw-stat-title {
            font-size: 13px;
            font-weight: 600;
            color: var(--kw-text-muted);
            letter-spacing: 0.01em;
        }
        .kw-stat-ico {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 36px;
            border-radius: 10px;
            background: var(--card-ico-bg, var(--kw-primary-soft));
            color: var(--card-ico-color, var(--kw-primary));
        }
        .kw-stat-ico svg { width: 18px; height: 18px; fill: none; stroke: currentColor; stroke-width: 2; }
        
        .kw-stat-val {
            font-size: 28px;
            font-weight: 800;
            color: var(--kw-text);
            line-height: 1.1;
        }
        .kw-stat-sub {
            display: flex;
            align-items: center;
            gap: 6px;
            margin-top: 8px;
            font-size: 12px;
            color: var(--kw-text-muted);
        }
        .kw-stat-sub strong { color: var(--kw-text); }
        .kw-progress {
            margin-top: 10px;
            height: 6px;
            background: #eef2ef;
            border-radius: 999px;
            overflow: hidden;
        }
        .kw-progress span {
            display: block;
            height: 100%;
            background: var(--kw-primary);
            border-radius: inherit;
        }

        /* ------------------------------------------------------------------ */
        /* Filter Section                                                     */
        /* ------------------------------------------------------------------ */
        .kw-filter-card {
            margin-bottom: 20px;
            padding: 16px 20px;
        }

        .kw-filter-form {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            align-items: flex-end;
        }

        .kw-form-group {
            display: flex;
            flex-direction: column;
            gap: 5px;
            min-width: 140px;
            flex: 1 1 auto;
        }
        .kw-form-group.search-group {
            flex: 2 1 260px;
        }
        .kw-form-group.sm-group {
            flex: 0 1 110px;
            min-width: 90px;
        }

        .kw-label {
            font-size: 12px;
            font-weight: 600;
            color: #344054;
        }

        .kw-input, .kw-select {
            width: 100%;
            height: 38px;
            padding: 0 12px;
            background: #fff;
            border: 1px solid #d0d5dd;
            border-radius: 8px;
            font-size: 13.5px;
            font-family: inherit;
            color: var(--kw-text);
            outline: none;
            transition: border-color 0.15s, box-shadow 0.15s;
        }
        .kw-input:focus, .kw-select:focus {
            border-color: var(--kw-primary);
            box-shadow: 0 0 0 3px rgba(26, 92, 58, 0.12);
        }

        .kw-input-with-icon {
            position: relative;
            display: flex;
            align-items: center;
        }
        .kw-input-with-icon svg {
            position: absolute;
            left: 12px;
            width: 16px;
            height: 16px;
            stroke: #98a2b3;
            pointer-events: none;
        }
        .kw-input-with-icon .kw-input {
            padding-left: 36px;
        }

        .kw-filter-actions {
            display: flex;
            gap: 8px;
            margin-left: auto;
            flex-shrink: 0;
        }

        /* ------------------------------------------------------------------ */
        /* Bulk Action Bar                                                    */
        /* ------------------------------------------------------------------ */
        .kw-bulk-bar {
            display: none;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            padding: 12px 18px;
            background: #17251d;
            color: #fff;
            border-radius: 10px;
            margin-bottom: 16px;
            box-shadow: 0 4px 14px rgba(0,0,0,0.15);
            animation: slideDown 0.2s ease-out;
        }
        .kw-bulk-bar.is-active { display: flex; }
        @keyframes slideDown { from { transform: translateY(-8px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }

        .kw-bulk-left {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 13.5px;
            font-weight: 600;
        }
        .kw-bulk-actions {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .kw-bulk-btn {
            padding: 6px 12px;
            font-size: 12px;
            border-radius: 7px;
            border: 1px solid rgba(255,255,255,0.25);
            background: rgba(255,255,255,0.1);
            color: #fff;
            cursor: pointer;
            font-family: inherit;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .kw-bulk-btn:hover { background: rgba(255,255,255,0.2); }
        .kw-bulk-btn-danger { background: #b42318; border-color: #b42318; }
        .kw-bulk-btn-danger:hover { background: #912018; }

        /* ------------------------------------------------------------------ */
        /* Table Styles                                                       */
        /* ------------------------------------------------------------------ */
        .kw-table-card {
            padding: 0;
            overflow: hidden;
            margin-bottom: 24px;
        }

        .kw-table-responsive {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        .kw-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
            font-size: 13.5px;
        }

        .kw-table th {
            background: #f8faf8;
            color: #475467;
            font-weight: 600;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            padding: 13px 16px;
            border-bottom: 1px solid var(--kw-border);
            white-space: nowrap;
        }

        .kw-table td {
            padding: 13px 16px;
            border-bottom: 1px solid #f0f3f1;
            color: var(--kw-text);
            vertical-align: middle;
        }

        .kw-table tbody tr:hover {
            background: #fbfdfb;
        }

        .kw-table tbody tr.is-selected {
            background: #f0f7f2;
        }

        /* Checkbox */
        .kw-cb {
            width: 17px;
            height: 17px;
            border-radius: 4px;
            cursor: pointer;
            accent-color: var(--kw-primary);
        }

        /* Citizen profile in table */
        .kw-user-cell {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 220px;
        }
        .kw-avatar-init {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: var(--kw-primary-soft);
            color: var(--kw-primary);
            font-weight: 700;
            font-size: 13px;
            flex-shrink: 0;
            border: 1px solid rgba(26, 92, 58, 0.15);
        }
        .kw-user-name {
            font-weight: 600;
            color: var(--kw-text);
            display: block;
        }
        .kw-user-email {
            font-size: 12px;
            color: var(--kw-text-muted);
            display: block;
        }

        /* NIK pill & unmask */
        .kw-nik-cell {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 13px;
            font-weight: 600;
            color: #344054;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #f4f6f5;
            padding: 4px 8px;
            border-radius: 6px;
            border: 1px solid #e2e7e4;
        }
        .kw-copy-btn {
            background: transparent;
            border: 0;
            padding: 2px;
            cursor: pointer;
            color: #667085;
            display: inline-flex;
            align-items: center;
            border-radius: 4px;
        }
        .kw-copy-btn:hover { color: var(--kw-primary); background: #eef2ef; }
        .kw-copy-btn svg { width: 14px; height: 14px; stroke: currentColor; fill: none; stroke-width: 2; }

        /* Region badge */
        .kw-badge-wilayah {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 4px 8px;
            border-radius: 6px;
            background: #f0f4f1;
            border: 1px solid #d9e2db;
            font-size: 12px;
            font-weight: 600;
            color: #2b3930;
            white-space: nowrap;
        }

        /* Badges status */
        .badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 9px;
            border-radius: 999px;
            font-size: 11.5px;
            font-weight: 700;
            border: 1px solid transparent;
            white-space: nowrap;
        }
        .badge svg { width: 12px; height: 12px; stroke: currentColor; stroke-width: 2.2; fill: none; }
        
        .badge-verified {
            background: var(--kw-success-soft);
            color: #027a48;
            border-color: #a6f4c5;
        }
        .badge-unverified {
            background: var(--kw-amber-soft);
            color: #b54708;
            border-color: #fedf89;
        }
        .badge-voted {
            background: #eff8ff;
            color: #175cd3;
            border-color: #b2ddff;
        }
        .badge-not-voted {
            background: #f8faf9;
            color: #667085;
            border-color: #e4e9e5;
        }

        /* Action buttons column */
        .kw-actions-cell {
            display: flex;
            align-items: center;
            gap: 6px;
            white-space: nowrap;
        }
        .kw-icon-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 30px;
            height: 30px;
            border-radius: 7px;
            background: #fff;
            border: 1px solid #d0d5dd;
            color: #475467;
            cursor: pointer;
            transition: all 0.15s;
        }
        .kw-icon-btn svg { width: 14px; height: 14px; stroke: currentColor; fill: none; stroke-width: 2; }
        .kw-icon-btn:hover { background: #f4f6f4; color: var(--kw-primary); border-color: #b0bdba; }
        .kw-icon-btn.btn-delete:hover { background: var(--kw-danger-soft); color: var(--kw-danger); border-color: #fecdca; }

        /* Pagination bar */
        .kw-pagination-wrap {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 14px;
            padding: 16px 20px;
            border-top: 1px solid var(--kw-border);
            background: #fcfdfc;
        }
        .kw-pagination-info { font-size: 13px; color: var(--kw-text-muted); }
        .kw-pagination-info strong { color: var(--kw-text); }
        
        /* Custom styled pagination links */
        .kw-pager {
            display: flex;
            align-items: center;
            gap: 4px;
            list-style: none;
            margin: 0;
            padding: 0;
        }
        .kw-pager li a, .kw-pager li span {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 32px;
            height: 32px;
            padding: 0 8px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            border: 1px solid #d0d5dd;
            background: #fff;
            color: #344054;
            transition: all 0.15s;
        }
        .kw-pager li a:hover { background: #f4f7f4; border-color: var(--kw-primary); color: var(--kw-primary); }
        .kw-pager li.active span { background: var(--kw-primary); border-color: var(--kw-primary); color: #fff; }
        .kw-pager li.disabled span { opacity: 0.5; cursor: not-allowed; }

        /* Empty state */
        .kw-empty-state {
            padding: 48px 20px;
            text-align: center;
            color: var(--kw-text-muted);
        }
        .kw-empty-ico {
            width: 56px;
            height: 56px;
            border-radius: 50%;
            background: #f0f4f1;
            color: #667085;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 14px;
        }
        .kw-empty-ico svg { width: 28px; height: 28px; stroke: currentColor; fill: none; stroke-width: 1.8; }
        .kw-empty-state h3 { margin: 0 0 6px; font-size: 16px; color: var(--kw-text); }
        .kw-empty-state p { margin: 0 0 16px; font-size: 13.5px; }

        /* ------------------------------------------------------------------ */
        /* Modal Dialogs                                                      */
        /* ------------------------------------------------------------------ */
        .kw-modal-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(15, 32, 24, 0.55);
            backdrop-filter: blur(2px);
            z-index: 90;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 16px;
            opacity: 0;
            transition: opacity 0.2s ease;
        }
        .kw-modal-backdrop.is-open {
            display: flex;
            opacity: 1;
        }

        .kw-modal {
            background: #fff;
            border-radius: 16px;
            width: 100%;
            max-width: 520px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
            overflow: hidden;
            transform: scale(0.96);
            transition: transform 0.2s cubic-bezier(0.16, 1, 0.3, 1);
            max-height: 90vh;
            display: flex;
            flex-direction: column;
        }
        .kw-modal-backdrop.is-open .kw-modal { transform: scale(1); }

        .kw-modal-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 18px 24px;
            border-bottom: 1px solid var(--kw-border);
            background: #fafcfa;
        }
        .kw-modal-head h3 { margin: 0; font-size: 17px; font-weight: 700; color: var(--kw-text); }
        .kw-modal-close {
            background: transparent;
            border: 0;
            cursor: pointer;
            color: #667085;
            padding: 4px;
            border-radius: 6px;
            display: flex;
        }
        .kw-modal-close:hover { background: #eef2ef; color: var(--kw-text); }
        .kw-modal-close svg { width: 18px; height: 18px; stroke: currentColor; fill: none; stroke-width: 2.2; }

        .kw-modal-body {
            padding: 22px 24px;
            overflow-y: auto;
            flex: 1;
        }

        .kw-modal-footer {
            padding: 14px 24px;
            border-top: 1px solid var(--kw-border);
            background: #fafcfa;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }

        .kw-form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
        }
        .kw-form-field {
            margin-bottom: 16px;
        }
        .kw-form-field .kw-label {
            display: block;
            margin-bottom: 6px;
        }
        .kw-form-field small {
            display: block;
            margin-top: 4px;
            font-size: 11.5px;
            color: var(--kw-text-muted);
        }
        .kw-checkbox-field {
            display: flex;
            align-items: center;
            gap: 9px;
            cursor: pointer;
            user-select: none;
            margin-top: 6px;
        }

        /* Detail Card in Modal */
        .kw-detail-box {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .kw-detail-item {
            display: flex;
            justify-content: space-between;
            padding: 9px 12px;
            background: #fbfcfb;
            border: 1px solid #edf2ed;
            border-radius: 8px;
            font-size: 13px;
        }
        .kw-detail-label { color: #667085; }
        .kw-detail-val { font-weight: 600; color: var(--kw-text); text-align: right; }

        /* Toast notification */
        .kw-toast {
            position: fixed;
            bottom: 24px;
            right: 24px;
            z-index: 100;
            background: #17251d;
            color: #fff;
            padding: 12px 18px;
            border-radius: 10px;
            font-size: 13.5px;
            font-weight: 600;
            box-shadow: 0 10px 25px rgba(0,0,0,0.25);
            display: flex;
            align-items: center;
            gap: 10px;
            transform: translateY(30px);
            opacity: 0;
            pointer-events: none;
            transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .kw-toast.is-show { transform: translateY(0); opacity: 1; pointer-events: auto; }
        .kw-toast svg { width: 18px; height: 18px; stroke: #48d689; fill: none; stroke-width: 2.2; }

        /* ------------------------------------------------------------------ */
        /* Official Municipal Print View                                      */
        /* ------------------------------------------------------------------ */
        .kw-print-header { display: none; }
        @media print {
            body { background: #fff !important; color: #000 !important; font-size: 11pt; }
            .sb-sidebar, .sb-hamburger, .sb-backdrop, .kw-topbar, .kw-breadcrumb,
            .kw-actions-top, .kw-filter-card, .kw-bulk-bar, .kw-pagination-wrap,
            .kw-actions-cell, .kw-cb, th:first-child, td:first-child,
            th:last-child, td:last-child, .kw-copy-btn,
            .kw-modal-backdrop, .kw-toast {
                display: none !important;
            }
            .sb-shell { margin: 0 !important; }
            .kw-main { padding: 0 !important; max-width: none !important; }
            .kw-stats-grid { display: none !important; }
            .kw-card { border: none !important; box-shadow: none !important; padding: 0 !important; }
            
            .kw-print-header {
                display: block !important;
                text-align: center;
                margin-bottom: 20px;
                padding-bottom: 12px;
                border-bottom: 3px double #000;
            }
            .kw-print-header h2 { margin: 0; font-size: 15pt; font-weight: 800; letter-spacing: 1px; }
            .kw-print-header h3 { margin: 2px 0; font-size: 13pt; font-weight: 700; }
            .kw-print-header p { margin: 2px 0 0; font-size: 9.5pt; }

            .kw-print-meta {
                display: flex;
                justify-content: space-between;
                margin-bottom: 12px;
                font-size: 10pt;
            }

            .kw-table { font-size: 9.5pt; width: 100%; border: 1px solid #333; }
            .kw-table th { background: #f0f0f0 !important; color: #000 !important; border: 1px solid #333; padding: 6px 8px; }
            .kw-table td { border: 1px solid #444; padding: 6px 8px; }
            .kw-avatar-init { display: none !important; }
            .badge { border: none; padding: 0; color: #000 !important; background: transparent !important; }

            .kw-print-footer {
                display: flex !important;
                justify-content: flex-end;
                margin-top: 35px;
                page-break-inside: avoid;
            }
            .kw-sign-box {
                text-align: center;
                width: 240px;
                font-size: 10.5pt;
            }
            .kw-sign-space { height: 65px; }
        }

        /* Responsive Breakpoints */
        @media (max-width: 1024px) {
            .kw-stats-grid { grid-template-columns: repeat(2, 1fr); }
        }
        @media (max-width: 768px) {
            .kw-topbar { padding: 12px 16px; }
            .kw-main { padding: 18px 16px 36px; }
            .kw-stats-grid { grid-template-columns: 1fr; }
            .kw-header { flex-direction: column; align-items: flex-start; }
            .kw-actions-top { width: 100%; justify-content: stretch; }
            .kw-actions-top .btn { flex: 1; }
            .kw-form-row { grid-template-columns: 1fr; }
            .kw-profile-meta, .kw-pill--desktop { display: none; }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <?php echo view('sidebar', ['role' => $currentRole])->render(); ?>

    <div class="sb-shell">
        <!-- Sticky Topbar -->
        <header class="kw-topbar">
            <div class="kw-brand">
                <span class="kw-logo" aria-hidden="true">EV</span>
                <span class="kw-brand-text">
                    <strong>Kelola Warga (DPT)</strong>
                    <span>E-Voting Kelurahan Parit Mayor</span>
                </span>
            </div>

            <div class="kw-topbar-right">
                <span class="kw-pill kw-pill--desktop" title="Sistem terhubung aktif">
                    <span class="kw-dot" aria-hidden="true"></span>
                    Server Normal
                </span>

                <span class="kw-pill kw-pill--desktop" title="Keamanan data pemilih terenkripsi">
                    <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="4.5" y="10.5" width="15" height="10" rx="2"/><path d="M8 10.5V7.5a4 4 0 0 1 8 0v3"/></svg>
                    DPT Terproteksi
                </span>

                <div class="kw-profile">
                    <button type="button" class="kw-profile-btn" id="kw-profile-btn" aria-expanded="false">
                        <span class="kw-avatar" aria-hidden="true"><?php echo $esc(mb_strtoupper(mb_substr((string) $currentUser?->name, 0, 2))); ?></span>
                        <span class="kw-profile-meta">
                            <strong><?php echo $esc($currentUser?->name); ?></strong>
                            <small><?php echo $esc($roleLabel); ?></small>
                        </span>
                        <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="#667085" stroke-width="2.2" stroke-linecap="round"><path d="M6 9.5l6 6 6-6"/></svg>
                    </button>

                    <div class="kw-profile-menu" id="kw-profile-menu" hidden>
                        <div class="kw-profile-card">
                            <strong><?php echo $esc($currentUser?->name); ?></strong>
                            <span><?php echo $esc($roleLabel); ?> &middot; Kelurahan Parit Mayor</span>
                        </div>
                        <form method="post" action="<?php echo url('/logout'); ?>">
                            <?php echo csrf_field(); ?>
                            <button type="submit" class="kw-logout-btn">
                                <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 5H6a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h3"/><path d="M15 16l4-4-4-4"/><path d="M19 12H9"/></svg>
                                Logout
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <!-- Main Workspace -->
        <main class="kw-main">
            <!-- Breadcrumbs -->
            <nav class="kw-breadcrumb" aria-label="Breadcrumb">
                <a href="<?php echo route($currentRole === 'superadmin' ? 'superadmin.dashboard' : 'admin.dashboard'); ?>">Beranda</a>
                <svg viewBox="0 0 24 24"><path d="M9 18l6-6-6-6"/></svg>
                <span class="current">Kelola Warga</span>
            </nav>

            <!-- Page Header -->
            <div class="kw-header">
                <div class="kw-heading-group">
                    <h1>Daftar Pemilih Tetap (DPT)</h1>
                    <p>Kelola data kependudukan warga pemilih, verifikasi berkas KTP/hak suara, dan pantau status partisipasi.</p>
                </div>

                <div class="kw-actions-top">
                    <!-- Export CSV Link -->
                    <a
                        href="<?php echo route('admin.kelola-warga.export', request()->query()); ?>"
                        class="btn btn-outline"
                        title="Unduh data DPT sesuai filter dalam format CSV/Excel"
                    >
                        <svg viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                        Ekspor CSV
                    </a>

                    <!-- Cetak DPT Button -->
                    <button
                        type="button"
                        class="btn btn-outline"
                        onclick="window.print()"
                        title="Cetak formulir DPT resmi kelurahan atau simpan sebagai PDF"
                    >
                        <svg viewBox="0 0 24 24"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                        Cetak DPT
                    </button>

                    <!-- Add Citizen Modal Trigger -->
                    <button
                        type="button"
                        class="btn btn-primary"
                        id="btn-tambah-warga"
                    >
                        <svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                        + Tambah Warga
                    </button>
                </div>
            </div>

            <!-- Print Header (Hanya tampil saat dicetak) -->
            <div class="kw-print-header">
                <h2>PEMERINTAH KOTA PONTIANAK</h2>
                <h3>KECAMATAN PONTIANAK TIMUR &mdash; KELURAHAN PARIT MAYOR</h3>
                <p>Alamat: Jl. Parit Mayor No. 01, Pontianak Timur, Kota Pontianak, Kalimantan Barat</p>
                <h3 style="margin-top: 14px; text-decoration: underline;">DAFTAR PEMILIH TETAP (DPT) ELEKTRONIK</h3>
            </div>

            <!-- Flash Session Messages -->
            <?php if (session('success')) { ?>
                <div class="kw-alert kw-alert-success" role="alert">
                    <svg viewBox="0 0 24 24"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                    <span><?php echo $esc(session('success')); ?></span>
                </div>
            <?php } ?>

            <?php if (session('error')) { ?>
                <div class="kw-alert kw-alert-error" role="alert">
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                    <span><?php echo $esc(session('error')); ?></span>
                </div>
            <?php } ?>

            <?php if (isset($errors) && $errors->any()) { ?>
                <div class="kw-alert kw-alert-error" role="alert">
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    <div>
                        <strong>Terjadi kesalahan input:</strong>
                        <ul style="margin: 4px 0 0; padding-left: 18px;">
                            <?php foreach ($errors->all() as $err) { ?>
                                <li><?php echo $esc($err); ?></li>
                            <?php } ?>
                        </ul>
                    </div>
                </div>
            <?php } ?>

            <!-- Summary Stat Cards -->
            <div class="kw-stats-grid">
                <!-- Total DPT -->
                <div class="kw-card kw-stat-card">
                    <div class="kw-stat-head">
                        <span class="kw-stat-title">Total Pemilih (DPT)</span>
                        <div class="kw-stat-ico" style="--card-ico-bg: var(--kw-primary-soft); --card-ico-color: var(--kw-primary);">
                            <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        </div>
                    </div>
                    <div class="kw-stat-val"><?php echo $fmt($stats['total']); ?></div>
                    <div class="kw-stat-sub">
                        <span>Tersebar di 12 RT / 4 RW</span>
                    </div>
                </div>

                <!-- Terverifikasi -->
                <div class="kw-card kw-stat-card" style="--card-glow: rgba(18, 183, 106, 0.08);">
                    <div class="kw-stat-head">
                        <span class="kw-stat-title">Terverifikasi</span>
                        <div class="kw-stat-ico" style="--card-ico-bg: var(--kw-success-soft); --card-ico-color: var(--kw-success);">
                            <svg viewBox="0 0 24 24"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                        </div>
                    </div>
                    <div class="kw-stat-val" style="color: #027a48;"><?php echo $fmt($stats['terverifikasi']); ?></div>
                    <div class="kw-stat-sub">
                        <span><?php echo $stats['total'] > 0 ? $pct(($stats['terverifikasi'] / $stats['total']) * 100) : 0; ?>% dari total DPT</span>
                    </div>
                    <div class="kw-progress">
                        <span style="width: <?php echo $stats['total'] > 0 ? ($stats['terverifikasi'] / $stats['total']) * 100 : 0; ?>%; background: #12b76a;"></span>
                    </div>
                </div>

                <!-- Belum Verifikasi -->
                <div class="kw-card kw-stat-card" style="--card-glow: rgba(200, 134, 45, 0.08);">
                    <div class="kw-stat-head">
                        <span class="kw-stat-title">Belum Diverifikasi</span>
                        <div class="kw-stat-ico" style="--card-ico-bg: var(--kw-amber-soft); --card-ico-color: var(--kw-amber);">
                            <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                        </div>
                    </div>
                    <div class="kw-stat-val" style="color: #b54708;"><?php echo $fmt($stats['belum_verifikasi']); ?></div>
                    <div class="kw-stat-sub">
                        <span>Menunggu verifikasi fisik/KTP</span>
                    </div>
                    <div class="kw-progress">
                        <span style="width: <?php echo $stats['total'] > 0 ? ($stats['belum_verifikasi'] / $stats['total']) * 100 : 0; ?>%; background: #f79009;"></span>
                    </div>
                </div>

                <!-- Hak Suara / Partisipasi -->
                <div class="kw-card kw-stat-card" style="--card-glow: rgba(2, 132, 199, 0.08);">
                    <div class="kw-stat-head">
                        <span class="kw-stat-title">Hak Suara Digunakan</span>
                        <div class="kw-stat-ico" style="--card-ico-bg: var(--kw-blue-soft); --card-ico-color: var(--kw-blue);">
                            <svg viewBox="0 0 24 24"><polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                        </div>
                    </div>
                    <div class="kw-stat-val" style="color: #0284c7;"><?php echo $fmt($stats['sudah_memilih']); ?> <span style="font-size: 15px; font-weight: 600; color: #667085;">/ <?php echo $pct($stats['partisipasi']); ?>%</span></div>
                    <div class="kw-stat-sub">
                        <span><strong><?php echo $fmt($stats['belum_memilih']); ?></strong> belum memilih</span>
                    </div>
                    <div class="kw-progress">
                        <span style="width: <?php echo $stats['partisipasi']; ?>%; background: #0284c7;"></span>
                    </div>
                </div>
            </div>

            <!-- Filter Card -->
            <div class="kw-card kw-filter-card">
                <form method="get" action="<?php echo route('admin.kelola-warga'); ?>" class="kw-filter-form" id="filter-form">
                    <!-- Search Input -->
                    <div class="kw-form-group search-group">
                        <label class="kw-label" for="filter-q">Pencarian Warga</label>
                        <div class="kw-input-with-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                            <input
                                type="text"
                                id="filter-q"
                                name="q"
                                class="kw-input"
                                placeholder="Cari NIK, Nama, atau Email..."
                                value="<?php echo $esc($filters['q']); ?>"
                            >
                        </div>
                    </div>

                    <!-- Filter RT -->
                    <div class="kw-form-group sm-group">
                        <label class="kw-label" for="filter-rt">RT</label>
                        <select id="filter-rt" name="rt" class="kw-select">
                            <option value="semua">Semua RT</option>
                            <?php foreach ($availableRts as $rtOption) { ?>
                                <option value="<?php echo $esc($rtOption); ?>" <?php echo ($filters['rt'] !== null && (string) $filters['rt'] === (string) $rtOption) ? 'selected' : ''; ?>>
                                    RT <?php echo $esc($rtOption); ?>
                                </option>
                            <?php } ?>
                        </select>
                    </div>

                    <!-- Filter RW -->
                    <div class="kw-form-group sm-group">
                        <label class="kw-label" for="filter-rw">RW</label>
                        <select id="filter-rw" name="rw" class="kw-select">
                            <option value="semua">Semua RW</option>
                            <?php foreach ($availableRws as $rwOption) { ?>
                                <option value="<?php echo $esc($rwOption); ?>" <?php echo ($filters['rw'] !== null && (string) $filters['rw'] === (string) $rwOption) ? 'selected' : ''; ?>>
                                    RW <?php echo $esc($rwOption); ?>
                                </option>
                            <?php } ?>
                        </select>
                    </div>

                    <!-- Filter Status Verifikasi -->
                    <div class="kw-form-group">
                        <label class="kw-label" for="filter-verifikasi">Verifikasi</label>
                        <select id="filter-verifikasi" name="verifikasi" class="kw-select">
                            <option value="semua">Semua Status</option>
                            <option value="terverifikasi" <?php echo $filters['verifikasi'] === 'terverifikasi' ? 'selected' : ''; ?>>Terverifikasi</option>
                            <option value="belum" <?php echo $filters['verifikasi'] === 'belum' ? 'selected' : ''; ?>>Belum Verifikasi</option>
                        </select>
                    </div>

                    <!-- Filter Status Voting -->
                    <div class="kw-form-group">
                        <label class="kw-label" for="filter-voting">Hak Suara</label>
                        <select id="filter-voting" name="voting" class="kw-select">
                            <option value="semua">Semua Status</option>
                            <option value="sudah" <?php echo $filters['voting'] === 'sudah' ? 'selected' : ''; ?>>Sudah Memilih</option>
                            <option value="belum" <?php echo $filters['voting'] === 'belum' ? 'selected' : ''; ?>>Belum Memilih</option>
                        </select>
                    </div>

                    <!-- Filter Per Page -->
                    <div class="kw-form-group sm-group">
                        <label class="kw-label" for="filter-per-page">Tampil</label>
                        <select id="filter-per-page" name="per_page" class="kw-select">
                            <option value="15" <?php echo $filters['per_page'] === 15 ? 'selected' : ''; ?>>15 data</option>
                            <option value="25" <?php echo $filters['per_page'] === 25 ? 'selected' : ''; ?>>25 data</option>
                            <option value="50" <?php echo $filters['per_page'] === 50 ? 'selected' : ''; ?>>50 data</option>
                            <option value="100" <?php echo $filters['per_page'] === 100 ? 'selected' : ''; ?>>100 data</option>
                        </select>
                    </div>

                    <!-- Action buttons -->
                    <div class="kw-filter-actions">
                        <button type="submit" class="btn btn-primary btn-sm">
                            <svg viewBox="0 0 24 24"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
                            Filter
                        </button>
                        <a href="<?php echo route('admin.kelola-warga'); ?>" class="btn btn-outline btn-sm" title="Hapus semua filter">
                            Reset
                        </a>
                    </div>
                </form>
            </div>

            <!-- Bulk Action Floating Bar -->
            <form id="bulk-form" method="post" action="<?php echo route('admin.kelola-warga.bulk'); ?>">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" id="bulk-action-input" value="">
                
                <div class="kw-bulk-bar" id="bulk-bar">
                    <div class="kw-bulk-left">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                        <span><strong id="bulk-count">0</strong> warga terpilih</span>
                    </div>
                    <div class="kw-bulk-actions">
                        <button type="button" class="kw-bulk-btn" onclick="submitBulk('verifikasi')">
                            <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
                            Verifikasi Massal
                        </button>
                        <button type="button" class="kw-bulk-btn" onclick="submitBulk('batal_verifikasi')">
                            <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                            Batalkan Verifikasi
                        </button>
                        <button type="button" class="kw-bulk-btn kw-bulk-btn-danger" onclick="submitBulk('hapus')">
                            <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                            Hapus Terpilih
                        </button>
                    </div>
                </div>

                <!-- Citizen Data Table -->
                <div class="kw-card kw-table-card">
                    <div class="kw-table-responsive">
                        <table class="kw-table">
                            <thead>
                                <tr>
                                    <th style="width: 40px; text-align: center;">
                                        <input type="checkbox" id="check-all" class="kw-cb" title="Pilih Semua Warga di Halaman Ini">
                                    </th>
                                    <th style="width: 50px;">No</th>
                                    <th>Data Diri Warga</th>
                                    <th>NIK (16 Digit)</th>
                                    <th>Wilayah</th>
                                    <th>Status Verifikasi</th>
                                    <th>Hak Suara</th>
                                    <th>Terakhir Aktif</th>
                                    <th style="width: 140px; text-align: center;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($wargas->isEmpty()) { ?>
                                    <tr>
                                        <td colspan="9">
                                            <div class="kw-empty-state">
                                                <div class="kw-empty-ico">
                                                    <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                                                </div>
                                                <h3>Data Warga Tidak Ditemukan</h3>
                                                <p>Tidak ada data pemilih yang sesuai dengan kriteria pencarian atau filter saat ini.</p>
                                                <a href="<?php echo route('admin.kelola-warga'); ?>" class="btn btn-primary btn-sm">Reset Pencarian</a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php } else { ?>
                                    <?php
                                    $startIndex = ($wargas->currentPage() - 1) * $wargas->perPage();
                                    foreach ($wargas as $idx => $warga) {
                                        $rowNum = $startIndex + $idx + 1;
                                        $isVerified = $warga->isVerified();
                                        $hasVoted = $warga->hasVoted();
                                        $initials = mb_strtoupper(mb_substr($warga->name, 0, 2));
                                        $maskedNik = User::maskNik($warga->nik);
                                        ?>
                                        <tr id="row-<?php echo $warga->id; ?>">
                                            <td style="text-align: center;">
                                                <input
                                                    type="checkbox"
                                                    name="ids[]"
                                                    value="<?php echo $warga->id; ?>"
                                                    class="kw-cb row-cb"
                                                    form="bulk-form"
                                                >
                                            </td>
                                            <td style="color: #667085; font-weight: 600;"><?php echo $rowNum; ?></td>
                                            <td>
                                                <div class="kw-user-cell">
                                                    <div class="kw-avatar-init" aria-hidden="true"><?php echo $esc($initials); ?></div>
                                                    <div>
                                                        <strong class="kw-user-name"><?php echo $esc($warga->name); ?></strong>
                                                        <span class="kw-user-email"><?php echo $esc($warga->email); ?></span>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="kw-nik-cell">
                                                    <span class="nik-text">
                                                        <?php echo $esc($warga->nik); ?>
                                                    </span>
                                                    <button type="button" class="kw-copy-btn" title="Salin NIK ke clipboard" onclick="copyNik('<?php echo $esc($warga->nik); ?>')">
                                                        <svg viewBox="0 0 24 24"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                                                    </button>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="kw-badge-wilayah">
                                                    <?php echo $esc($warga->wilayah); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($isVerified) { ?>
                                                    <span class="badge badge-verified" title="Diverifikasi pada: <?php echo $warga->verified_at ? $warga->verified_at->format('d/m/Y H:i') : '-'; ?>">
                                                        <svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
                                                        Terverifikasi
                                                    </span>
                                                <?php } else { ?>
                                                    <span class="badge badge-unverified">
                                                        <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                                                        Belum Verifikasi
                                                    </span>
                                                <?php } ?>
                                            </td>
                                            <td>
                                                <?php if ($hasVoted) { ?>
                                                    <span class="badge badge-voted" title="Sudah mencoblos pada: <?php echo $warga->vote?->created_at ? $warga->vote->created_at->format('d/m/Y H:i') : ''; ?>">
                                                        <svg viewBox="0 0 24 24"><polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                                                        Sudah Memilih
                                                    </span>
                                                <?php } else { ?>
                                                    <span class="badge badge-not-voted">
                                                        Belum Memilih
                                                    </span>
                                                <?php } ?>
                                            </td>
                                            <td style="font-size: 12.5px; color: #667085;">
                                                <?php echo $warga->last_active_at ? $warga->last_active_at->diffForHumans() : ($warga->verified_at ? $warga->verified_at->diffForHumans() : '-'); ?>
                                            </td>
                                            <td>
                                                <div class="kw-actions-cell">
                                                    <!-- Detail Button -->
                                                    <button
                                                        type="button"
                                                        class="kw-icon-btn"
                                                        title="Lihat Detail Warga"
                                                        onclick="openDetailModal(<?php echo htmlspecialchars(json_encode([
                                                                'id' => $warga->id,
                                                                'name' => $warga->name,
                                                                'nik' => $warga->nik,
                                                                'masked_nik' => $maskedNik,
                                                                'email' => $warga->email,
                                                                'rt' => $warga->rt,
                                                                'rw' => $warga->rw,
                                                                'wilayah' => $warga->wilayah,
                                                                'is_verified' => $isVerified,
                                                                'verified_at' => $warga->verified_at ? $warga->verified_at->translatedFormat('d F Y, H:i') : null,
                                                                'has_voted' => $hasVoted,
                                                                'voted_at' => $warga->vote?->created_at ? $warga->vote->created_at->translatedFormat('d F Y, H:i') : null,
                                                                'last_active' => $warga->last_active_at ? $warga->last_active_at->translatedFormat('d F Y, H:i') : null,
                                                                'created_at' => $warga->created_at ? $warga->created_at->translatedFormat('d F Y, H:i') : '-',
                                                            ]), ENT_QUOTES, 'UTF-8'); ?>)"
                                                    >
                                                        <svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                                    </button>

                                                    <!-- Edit Button -->
                                                    <button
                                                        type="button"
                                                        class="kw-icon-btn"
                                                        title="Ubah Data Warga"
                                                        onclick="openEditModal(<?php echo htmlspecialchars(json_encode([
                                                                'id' => $warga->id,
                                                                'name' => $warga->name,
                                                                'nik' => $warga->nik,
                                                                'email' => $warga->email,
                                                                'rt' => $warga->rt,
                                                                'rw' => $warga->rw,
                                                                'is_verified' => $isVerified,
                                                                'update_url' => route('admin.kelola-warga.update', $warga),
                                                            ]), ENT_QUOTES, 'UTF-8'); ?>)"
                                                    >
                                                        <svg viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                                    </button>

                                                    <!-- Quick Toggle Verification Form -->
                                                    <form method="post" action="<?php echo route('admin.kelola-warga.toggle-verifikasi', $warga); ?>" style="display:inline;">
                                                        <?php echo csrf_field(); ?>
                                                        <button
                                                            type="submit"
                                                            class="kw-icon-btn"
                                                            title="<?php echo $isVerified ? 'Batalkan Verifikasi' : 'Verifikasi Hak Suara Warga'; ?>"
                                                            style="<?php echo $isVerified ? 'color: #027a48;' : 'color: #b54708;'; ?>"
                                                        >
                                                            <?php if ($isVerified) { ?>
                                                                <svg viewBox="0 0 24 24"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                                                            <?php } else { ?>
                                                                <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                                                            <?php } ?>
                                                        </button>
                                                    </form>

                                                    <!-- Reset Password Modal Trigger -->
                                                    <button
                                                        type="button"
                                                        class="kw-icon-btn"
                                                        title="Reset Password Warga"
                                                        onclick="openResetPasswordModal(<?php echo $warga->id; ?>, '<?php echo $esc($warga->name); ?>', '<?php echo route('admin.kelola-warga.reset-password', $warga); ?>')"
                                                    >
                                                        <svg viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                                    </button>

                                                    <!-- Delete Button -->
                                                    <button
                                                        type="button"
                                                        class="kw-icon-btn btn-delete"
                                                        title="Hapus Data Warga"
                                                        onclick="openDeleteModal(<?php echo $warga->id; ?>, '<?php echo $esc($warga->name); ?>', <?php echo $hasVoted ? 'true' : 'false'; ?>, '<?php echo route('admin.kelola-warga.destroy', $warga); ?>')"
                                                    >
                                                        <svg viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php } ?>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <?php if ($wargas->total() > 0) { ?>
                        <div class="kw-pagination-wrap">
                            <div class="kw-pagination-info">
                                Menampilkan <strong><?php echo $fmt($wargas->firstItem()); ?></strong> - <strong><?php echo $fmt($wargas->lastItem()); ?></strong> dari <strong><?php echo $fmt($wargas->total()); ?></strong> warga DPT
                            </div>

                            <nav aria-label="Navigasi Halaman">
                                <ul class="kw-pager">
                                    <!-- Previous Page Link -->
                                    <?php if ($wargas->onFirstPage()) { ?>
                                        <li class="disabled" aria-disabled="true"><span>&laquo; Prev</span></li>
                                    <?php } else { ?>
                                        <li><a href="<?php echo $wargas->previousPageUrl(); ?>" rel="prev">&laquo; Prev</a></li>
                                    <?php } ?>

                                    <!-- Pagination Elements -->
                                    <?php
                                        $currentPage = $wargas->currentPage();
                        $lastPage = $wargas->lastPage();
                        $start = max(1, $currentPage - 2);
                        $end = min($lastPage, $currentPage + 2);

                        if ($start > 1) {
                            echo '<li><a href="'.$wargas->url(1).'">1</a></li>';
                            if ($start > 2) {
                                echo '<li class="disabled"><span>...</span></li>';
                            }
                        }

                        for ($page = $start; $page <= $end; $page++) {
                            if ($page == $currentPage) {
                                echo '<li class="active" aria-current="page"><span>'.$page.'</span></li>';
                            } else {
                                echo '<li><a href="'.$wargas->url($page).'">'.$page.'</a></li>';
                            }
                        }

                        if ($end < $lastPage) {
                            if ($end < $lastPage - 1) {
                                echo '<li class="disabled"><span>...</span></li>';
                            }
                            echo '<li><a href="'.$wargas->url($lastPage).'">'.$lastPage.'</a></li>';
                        }
                        ?>

                                    <!-- Next Page Link -->
                                    <?php if ($wargas->hasMorePages()) { ?>
                                        <li><a href="<?php echo $wargas->nextPageUrl(); ?>" rel="next">Next &raquo;</a></li>
                                    <?php } else { ?>
                                        <li class="disabled" aria-disabled="true"><span>Next &raquo;</span></li>
                                    <?php } ?>
                                </ul>
                            </nav>
                        </div>
                    <?php } ?>
                </div>
            </form>

            <!-- Print Footer Tanda Tangan (Hanya muncul saat print) -->
            
        </main>
    </div>

    <!-- ============================================================== -->
    <!-- MODAL: Tambah Warga Baru                                       -->
    <!-- ============================================================== -->
    <div class="kw-modal-backdrop" id="modal-tambah">
        <div class="kw-modal" role="dialog" aria-labelledby="modal-tambah-title" aria-modal="true">
            <div class="kw-modal-head">
                <h3 id="modal-tambah-title">+ Tambah Warga Baru (DPT)</h3>
                <button type="button" class="kw-modal-close" onclick="closeModal('modal-tambah')">
                    <svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>
            <form method="post" action="<?php echo route('admin.kelola-warga.store'); ?>">
                <?php echo csrf_field(); ?>
                <div class="kw-modal-body">
                    <div class="kw-form-field">
                        <label class="kw-label" for="add-name">Nama Lengkap Sesuai KTP <span style="color:var(--kw-danger);">*</span></label>
                        <input type="text" id="add-name" name="name" class="kw-input" placeholder="cth: Bambang Sutrisno" required>
                    </div>

                    <div class="kw-form-field">
                        <label class="kw-label" for="add-nik">Nomor Induk Kependudukan (NIK) <span style="color:var(--kw-danger);">*</span></label>
                        <input type="text" id="add-nik" name="nik" class="kw-input" placeholder="16 digit angka KTP (cth: 6171010101010001)" maxlength="16" minlength="16" inputmode="numeric" required>
                        <small>NIK digunakan sebagai username untuk login pemungutan suara.</small>
                    </div>

                    <div class="kw-form-field">
                        <label class="kw-label" for="add-email">Alamat Email <span style="color:var(--kw-danger);">*</span></label>
                        <input type="email" id="add-email" name="email" class="kw-input" placeholder="cth: bambang@paritmayor.test" required>
                    </div>

                    <div class="kw-form-row">
                        <div class="kw-form-field">
                            <label class="kw-label" for="add-rt">RT <span style="color:var(--kw-danger);">*</span></label>
                            <select id="add-rt" name="rt" class="kw-select" required>
                                <?php for ($i = 1; $i <= 12; $i++) {
                                    $val = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
                                    ?>
                                    <option value="<?php echo $val; ?>">RT <?php echo $val; ?></option>
                                <?php } ?>
                            </select>
                        </div>
                        <div class="kw-form-field">
                            <label class="kw-label" for="add-rw">RW <span style="color:var(--kw-danger);">*</span></label>
                            <select id="add-rw" name="rw" class="kw-select" required>
                                <?php for ($i = 1; $i <= 4; $i++) {
                                    $val = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
                                    ?>
                                    <option value="<?php echo $val; ?>">RW <?php echo $val; ?></option>
                                <?php } ?>
                            </select>
                        </div>
                    </div>

                    <div class="kw-form-field">
                        <label class="kw-label" for="add-password">Password Akun (Opsional)</label>
                        <input type="text" id="add-password" name="password" class="kw-input" placeholder="Kosongkan untuk default: password">
                        <small>Jika dikosongkan, kata sandi awal default adalah <code>password</code>.</small>
                    </div>

                    <label class="kw-checkbox-field">
                        <input type="checkbox" name="verifikasi_langsung" value="1" class="kw-cb" checked>
                        <span style="font-size: 13px; font-weight: 600; color: #344054;">
                            Langsung tandai terverifikasi (Siap menggunakan hak suara)
                        </span>
                    </label>
                </div>
                <div class="kw-modal-footer">
                    <button type="button" class="btn btn-outline" onclick="closeModal('modal-tambah')">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Warga</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ============================================================== -->
    <!-- MODAL: Edit Data Warga                                         -->
    <!-- ============================================================== -->
    <div class="kw-modal-backdrop" id="modal-edit">
        <div class="kw-modal" role="dialog" aria-labelledby="modal-edit-title" aria-modal="true">
            <div class="kw-modal-head">
                <h3 id="modal-edit-title">Ubah Data Warga</h3>
                <button type="button" class="kw-modal-close" onclick="closeModal('modal-edit')">
                    <svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>
            <form id="form-edit" method="post" action="">
                <?php echo csrf_field(); ?>
                <?php echo method_field('PUT'); ?>
                <div class="kw-modal-body">
                    <div class="kw-form-field">
                        <label class="kw-label" for="edit-name">Nama Lengkap <span style="color:var(--kw-danger);">*</span></label>
                        <input type="text" id="edit-name" name="name" class="kw-input" required>
                    </div>

                    <div class="kw-form-field">
                        <label class="kw-label" for="edit-nik">Nomor Induk Kependudukan (NIK) <span style="color:var(--kw-danger);">*</span></label>
                        <input type="text" id="edit-nik" name="nik" class="kw-input" maxlength="16" minlength="16" inputmode="numeric" required>
                    </div>

                    <div class="kw-form-field">
                        <label class="kw-label" for="edit-email">Alamat Email <span style="color:var(--kw-danger);">*</span></label>
                        <input type="email" id="edit-email" name="email" class="kw-input" required>
                    </div>

                    <div class="kw-form-row">
                        <div class="kw-form-field">
                            <label class="kw-label" for="edit-rt">RT <span style="color:var(--kw-danger);">*</span></label>
                            <select id="edit-rt" name="rt" class="kw-select" required>
                                <?php for ($i = 1; $i <= 12; $i++) {
                                    $val = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
                                    ?>
                                    <option value="<?php echo $val; ?>">RT <?php echo $val; ?></option>
                                <?php } ?>
                            </select>
                        </div>
                        <div class="kw-form-field">
                            <label class="kw-label" for="edit-rw">RW <span style="color:var(--kw-danger);">*</span></label>
                            <select id="edit-rw" name="rw" class="kw-select" required>
                                <?php for ($i = 1; $i <= 4; $i++) {
                                    $val = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
                                    ?>
                                    <option value="<?php echo $val; ?>">RW <?php echo $val; ?></option>
                                <?php } ?>
                            </select>
                        </div>
                    </div>

                    <div class="kw-form-field">
                        <label class="kw-label" for="edit-password">Ganti Password (Opsional)</label>
                        <input type="text" id="edit-password" name="password" class="kw-input" placeholder="Biarkan kosong jika tidak ingin mengganti">
                    </div>

                    <label class="kw-checkbox-field">
                        <input type="checkbox" id="edit-verified" name="status_verifikasi" value="1" class="kw-cb">
                        <span style="font-size: 13px; font-weight: 600; color: #344054;">
                            Status Terverifikasi (DPT Sah)
                        </span>
                    </label>
                </div>
                <div class="kw-modal-footer">
                    <button type="button" class="btn btn-outline" onclick="closeModal('modal-edit')">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ============================================================== -->
    <!-- MODAL: Detail Warga                                            -->
    <!-- ============================================================== -->
    <div class="kw-modal-backdrop" id="modal-detail">
        <div class="kw-modal" role="dialog" aria-labelledby="modal-detail-title" aria-modal="true">
            <div class="kw-modal-head">
                <h3 id="modal-detail-title">Detail Informasi Warga</h3>
                <button type="button" class="kw-modal-close" onclick="closeModal('modal-detail')">
                    <svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>
            <div class="kw-modal-body">
                <div style="display: flex; align-items: center; gap: 14px; margin-bottom: 18px; padding-bottom: 14px; border-bottom: 1px solid var(--kw-border);">
                    <div id="detail-avatar" class="kw-avatar-init" style="width: 48px; height: 48px; font-size: 18px;"></div>
                    <div>
                        <h4 id="detail-name" style="margin: 0; font-size: 16px; font-weight: 700; color: var(--kw-text);"></h4>
                        <span id="detail-email" style="font-size: 12.5px; color: var(--kw-text-muted);"></span>
                    </div>
                </div>

                <div class="kw-detail-box">
                    <div class="kw-detail-item">
                        <span class="kw-detail-label">Nomor Induk Kependudukan (NIK)</span>
                        <span class="kw-detail-val" id="detail-nik"></span>
                    </div>
                    <div class="kw-detail-item">
                        <span class="kw-detail-label">Wilayah Domisili</span>
                        <span class="kw-detail-val" id="detail-wilayah"></span>
                    </div>
                    <div class="kw-detail-item">
                        <span class="kw-detail-label">Kelurahan / Kecamatan</span>
                        <span class="kw-detail-val">Parit Mayor / Pontianak Timur</span>
                    </div>
                    <div class="kw-detail-item">
                        <span class="kw-detail-label">Status Verifikasi</span>
                        <span class="kw-detail-val" id="detail-status-verifikasi"></span>
                    </div>
                    <div class="kw-detail-item">
                        <span class="kw-detail-label">Waktu Verifikasi</span>
                        <span class="kw-detail-val" id="detail-verified-at">-</span>
                    </div>
                    <div class="kw-detail-item">
                        <span class="kw-detail-label">Status Hak Suara</span>
                        <span class="kw-detail-val" id="detail-status-voting"></span>
                    </div>
                    <div class="kw-detail-item">
                        <span class="kw-detail-label">Waktu Pencoblosan</span>
                        <span class="kw-detail-val" id="detail-voted-at">-</span>
                    </div>
                    <div class="kw-detail-item">
                        <span class="kw-detail-label">Terakhir Login / Aktif</span>
                        <span class="kw-detail-val" id="detail-last-active">-</span>
                    </div>
                    <div class="kw-detail-item">
                        <span class="kw-detail-label">Tanggal Terdaftar Sistem</span>
                        <span class="kw-detail-val" id="detail-created-at">-</span>
                    </div>
                </div>
            </div>
            <div class="kw-modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('modal-detail')">Tutup</button>
            </div>
        </div>
    </div>

    <!-- ============================================================== -->
    <!-- MODAL: Reset Password Warga                                    -->
    <!-- ============================================================== -->
    <div class="kw-modal-backdrop" id="modal-reset">
        <div class="kw-modal" role="dialog" aria-labelledby="modal-reset-title" aria-modal="true">
            <div class="kw-modal-head">
                <h3 id="modal-reset-title">Reset Password Warga</h3>
                <button type="button" class="kw-modal-close" onclick="closeModal('modal-reset')">
                    <svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>
            <form id="form-reset" method="post" action="">
                <?php echo csrf_field(); ?>
                <div class="kw-modal-body">
                    <p style="margin: 0 0 14px; font-size: 13.5px; line-height: 1.5;">
                        Anda akan mereset kata sandi akun untuk warga: <strong id="reset-user-name"></strong>.
                    </p>
                    <div class="kw-form-field">
                        <label class="kw-label" for="reset-password-input">Password Baru</label>
                        <input type="text" id="reset-password-input" name="new_password" class="kw-input" value="password" required>
                        <small>Default password adalah <code>password</code>. Warga dapat login kembali dengan NIK dan kata sandi baru ini.</small>
                    </div>
                </div>
                <div class="kw-modal-footer">
                    <button type="button" class="btn btn-outline" onclick="closeModal('modal-reset')">Batal</button>
                    <button type="submit" class="btn btn-primary">Konfirmasi Reset</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ============================================================== -->
    <!-- MODAL: Konfirmasi Hapus Warga                                  -->
    <!-- ============================================================== -->
    <div class="kw-modal-backdrop" id="modal-delete">
        <div class="kw-modal" role="dialog" aria-labelledby="modal-delete-title" aria-modal="true">
            <div class="kw-modal-head">
                <h3 id="modal-delete-title" style="color: var(--kw-danger);">Konfirmasi Hapus Warga</h3>
                <button type="button" class="kw-modal-close" onclick="closeModal('modal-delete')">
                    <svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>
            <form id="form-delete" method="post" action="">
                <?php echo csrf_field(); ?>
                <?php echo method_field('DELETE'); ?>
                <div class="kw-modal-body">
                    <p style="margin: 0 0 12px; font-size: 14px; line-height: 1.5;">
                        Apakah Anda yakin ingin menghapus data warga <strong id="delete-user-name"></strong> dari Daftar Pemilih Tetap?
                    </p>
                    
                    <div id="delete-voted-warning" style="display: none; padding: 10px 14px; background: var(--kw-danger-soft); border: 1px solid #fecdca; border-radius: 8px; font-size: 12.5px; color: #b42318; margin-bottom: 14px;">
                        <strong>Peringatan Integritas Pemilu:</strong>
                        <p style="margin: 4px 0 0;">Warga ini tercatat <u>telah memberikan suara</u>. Menghapus warga ini akan membatalkan suara yang telah dimasukkan.</p>
                        <label class="kw-checkbox-field" style="margin-top: 8px;">
                            <input type="checkbox" name="force" value="1" class="kw-cb">
                            <span style="color: #b42318; font-weight: 700;">Saya memahami risiko dan tetap ingin menghapus</span>
                        </label>
                    </div>

                    <p style="margin: 0; font-size: 12.5px; color: #667085;">Tindakan ini tidak dapat dibatalkan dan akan dicatat dalam Log Audit Sistem.</p>
                </div>
                <div class="kw-modal-footer">
                    <button type="button" class="btn btn-outline" onclick="closeModal('modal-delete')">Batal</button>
                    <button type="submit" class="btn btn-danger">Hapus Permanen</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Toast Component -->
    <div class="kw-toast" id="kw-toast" role="status" aria-live="polite">
        <svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
        <span id="kw-toast-text">Tersalin ke papan klip!</span>
    </div>

    <!-- Scripts -->
    <script>
    (function () {
        'use strict';

        // Profile Menu Toggle
        const profileBtn = document.getElementById('kw-profile-btn');
        const profileMenu = document.getElementById('kw-profile-menu');
        if (profileBtn && profileMenu) {
            profileBtn.addEventListener('click', function (e) {
                e.stopPropagation();
                const isOpen = !profileMenu.hidden;
                profileMenu.hidden = isOpen;
                profileBtn.setAttribute('aria-expanded', String(!isOpen));
            });
            document.addEventListener('click', function (e) {
                if (!profileMenu.hidden && !profileMenu.contains(e.target)) {
                    profileMenu.hidden = true;
                    profileBtn.setAttribute('aria-expanded', 'false');
                }
            });
        }

        // Add citizen button
        const btnTambah = document.getElementById('btn-tambah-warga');
        if (btnTambah) {
            btnTambah.addEventListener('click', function () {
                openModal('modal-tambah');
            });
        }

        // Bulk selection logic
        const checkAll = document.getElementById('check-all');
        const rowCheckboxes = document.querySelectorAll('.row-cb');
        const bulkBar = document.getElementById('bulk-bar');
        const bulkCount = document.getElementById('bulk-count');

        function updateBulkState() {
            const checkedBoxes = document.querySelectorAll('.row-cb:checked');
            const count = checkedBoxes.length;

            if (bulkCount) bulkCount.textContent = count;
            if (bulkBar) {
                if (count > 0) {
                    bulkBar.classList.add('is-active');
                } else {
                    bulkBar.classList.remove('is-active');
                }
            }

            rowCheckboxes.forEach(function (cb) {
                const tr = cb.closest('tr');
                if (tr) {
                    if (cb.checked) {
                        tr.classList.add('is-selected');
                    } else {
                        tr.classList.remove('is-selected');
                    }
                }
            });

            if (checkAll) {
                checkAll.checked = count > 0 && count === rowCheckboxes.length;
                checkAll.indeterminate = count > 0 && count < rowCheckboxes.length;
            }
        }

        if (checkAll) {
            checkAll.addEventListener('change', function () {
                rowCheckboxes.forEach(function (cb) {
                    cb.checked = checkAll.checked;
                });
                updateBulkState();
            });
        }

        rowCheckboxes.forEach(function (cb) {
            cb.addEventListener('change', updateBulkState);
        });

        // Close modal on escape key
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                const openModals = document.querySelectorAll('.kw-modal-backdrop.is-open');
                openModals.forEach(function (m) {
                    m.classList.remove('is-open');
                });
            }
        });

        // Close on backdrop click
        document.querySelectorAll('.kw-modal-backdrop').forEach(function (backdrop) {
            backdrop.addEventListener('click', function (e) {
                if (e.target === backdrop) {
                    backdrop.classList.remove('is-open');
                }
            });
        });

    })();

    // Modal Helper functions
    function openModal(id) {
        const modal = document.getElementById(id);
        if (modal) {
            modal.classList.add('is-open');
        }
    }

    function closeModal(id) {
        const modal = document.getElementById(id);
        if (modal) {
            modal.classList.remove('is-open');
        }
    }


    // Copy NIK to clipboard
    function copyNik(nik) {
        if (!navigator.clipboard) {
            const temp = document.createElement('textarea');
            temp.value = nik;
            document.body.appendChild(temp);
            temp.select();
            document.execCommand('copy');
            document.body.removeChild(temp);
            showToast('NIK tersalin: ' + nik);
            return;
        }

        navigator.clipboard.writeText(nik).then(function () {
            showToast('NIK tersalin: ' + nik);
        });
    }

    // Toast helper
    let toastTimer = null;
    function showToast(msg) {
        const toast = document.getElementById('kw-toast');
        const text = document.getElementById('kw-toast-text');
        if (!toast || !text) return;

        text.textContent = msg;
        toast.classList.add('is-show');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function () {
            toast.classList.remove('is-show');
        }, 3200);
    }

    // Open Edit Modal
    function openEditModal(data) {
        const form = document.getElementById('form-edit');
        if (form) form.action = data.update_url;

        document.getElementById('edit-name').value = data.name;
        document.getElementById('edit-nik').value = data.nik;
        document.getElementById('edit-email').value = data.email;
        document.getElementById('edit-rt').value = data.rt;
        document.getElementById('edit-rw').value = data.rw;
        document.getElementById('edit-password').value = '';
        document.getElementById('edit-verified').checked = !!data.is_verified;

        openModal('modal-edit');
    }

    // Open Detail Modal
    function openDetailModal(data) {
        document.getElementById('detail-avatar').textContent = data.name.substring(0, 2).toUpperCase();
        document.getElementById('detail-name').textContent = data.name;
        document.getElementById('detail-email').textContent = data.email;
        document.getElementById('detail-nik').textContent = data.nik;
        document.getElementById('detail-wilayah').textContent = data.wilayah;
        
        const statusVerifikasiEl = document.getElementById('detail-status-verifikasi');
        if (data.is_verified) {
            statusVerifikasiEl.innerHTML = '<span class="badge badge-verified">Terverifikasi (Sah)</span>';
        } else {
            statusVerifikasiEl.innerHTML = '<span class="badge badge-unverified">Belum Diverifikasi</span>';
        }
        document.getElementById('detail-verified-at').textContent = data.verified_at || '-';

        const statusVotingEl = document.getElementById('detail-status-voting');
        if (data.has_voted) {
            statusVotingEl.innerHTML = '<span class="badge badge-voted">Sudah Memilih</span>';
        } else {
            statusVotingEl.innerHTML = '<span class="badge badge-not-voted">Belum Memilih</span>';
        }
        document.getElementById('detail-voted-at').textContent = data.voted_at || '-';
        document.getElementById('detail-last-active').textContent = data.last_active || '-';
        document.getElementById('detail-created-at').textContent = data.created_at || '-';

        openModal('modal-detail');
    }

    // Open Reset Password Modal
    function openResetPasswordModal(id, name, actionUrl) {
        const form = document.getElementById('form-reset');
        if (form) form.action = actionUrl;
        document.getElementById('reset-user-name').textContent = name;
        document.getElementById('reset-password-input').value = 'password';
        openModal('modal-reset');
    }

    // Open Delete Modal
    function openDeleteModal(id, name, hasVoted, actionUrl) {
        const form = document.getElementById('form-delete');
        if (form) form.action = actionUrl;
        document.getElementById('delete-user-name').textContent = name;
        
        const warning = document.getElementById('delete-voted-warning');
        if (warning) {
            warning.style.display = hasVoted ? 'block' : 'none';
        }

        openModal('modal-delete');
    }

    // Submit Bulk Action
    function submitBulk(action) {
        const input = document.getElementById('bulk-action-input');
        const form = document.getElementById('bulk-form');
        if (!input || !form) return;

        input.value = action;
        let confirmMsg = 'Jalankan aksi massal ini?';
        if (action === 'verifikasi') confirmMsg = 'Verifikasi semua warga yang dipilih?';
        if (action === 'batal_verifikasi') confirmMsg = 'Batalkan verifikasi semua warga yang dipilih?';
        if (action === 'hapus') confirmMsg = 'Hapus semua warga yang dipilih? Warga yang telah memilih akan dilewati.';

        if (confirm(confirmMsg)) {
            form.submit();
        }
    }
    </script>
</body>
</html>
