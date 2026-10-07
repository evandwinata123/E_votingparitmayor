<?php

use App\Models\Kandidat;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;

/**
 * Halaman Kelola Calon (Kandidat Pemilihan)
 * E-Voting Kelurahan Parit Mayor
 *
 * @var Collection<int, Kandidat> $kandidats
 * @var array<string, mixed> $stats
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
    <title>Kelola Pasangan Calon - E-Voting Kelurahan Parit Mayor</title>
    <style>
        :root {
            --kc-primary: #1a5c3a;
            --kc-primary-hover: #14482e;
            --kc-primary-soft: #eaf4ed;
            --kc-amber: #c8862d;
            --kc-amber-hover: #b27524;
            --kc-amber-soft: #fef7ed;
            --kc-bg: #f4f7f3;
            --kc-card-bg: #ffffff;
            --kc-border: #e4e9e5;
            --kc-text: #17251d;
            --kc-text-muted: #667085;
            --kc-danger: #d92d20;
            --kc-danger-soft: #fef3f2;
            --kc-success: #12b76a;
            --kc-success-soft: #ecfdf3;
            --kc-blue: #0284c7;
            --kc-blue-soft: #f0f9ff;
        }

        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: "Segoe UI", system-ui, -apple-system, BlinkMacSystemFont, "Roboto", sans-serif;
            background: var(--kc-bg);
            color: var(--kc-text);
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
        .kc-topbar {
            position: sticky;
            top: 0;
            z-index: 40;
            display: flex;
            align-items: center;
            gap: 16px;
            padding: 14px 28px;
            background: #ffffff;
            border-bottom: 1px solid var(--kc-border);
            box-shadow: 0 1px 8px rgba(15, 40, 30, 0.05);
        }

        .kc-brand {
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 0;
        }

        .kc-logo {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: var(--kc-primary);
            color: #fff;
            font-size: 15px;
            font-weight: 700;
            letter-spacing: 0.5px;
            flex-shrink: 0;
        }

        .kc-brand-text {
            display: flex;
            flex-direction: column;
            line-height: 1.25;
            white-space: nowrap;
        }

        .kc-brand-text strong { font-size: 15px; color: var(--kc-text); }
        .kc-brand-text span { font-size: 11.5px; color: var(--kc-text-muted); }

        .kc-topbar-right {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-left: auto;
        }

        .kc-pill {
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

        .kc-dot { width: 7px; height: 7px; border-radius: 50%; background: #16a34a; }

        /* Profile Menu Dropdown */
        .kc-profile { position: relative; }
        .kc-profile-btn {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 4px 10px 4px 4px;
            border: 1px solid var(--kc-border);
            border-radius: 999px;
            background: #fff;
            cursor: pointer;
            font: inherit;
        }
        .kc-avatar {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: var(--kc-amber);
            color: #fff;
            font-size: 12.5px;
            font-weight: 700;
        }
        .kc-profile-meta { display: flex; flex-direction: column; align-items: flex-start; line-height: 1.2; text-align: left; }
        .kc-profile-meta strong { font-size: 13px; color: var(--kc-text); max-width: 140px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .kc-profile-meta small { font-size: 11px; color: var(--kc-text-muted); }
        .kc-profile-menu {
            position: absolute;
            right: 0;
            top: calc(100% + 8px);
            width: 230px;
            background: #fff;
            border: 1px solid var(--kc-border);
            border-radius: 12px;
            box-shadow: 0 12px 30px rgba(15, 40, 30, 0.16);
            padding: 8px;
            z-index: 60;
        }
        .kc-profile-card { padding: 8px 10px; border-bottom: 1px solid #eef2ef; margin-bottom: 6px; }
        .kc-profile-card strong { display: block; font-size: 13.5px; }
        .kc-profile-card span { font-size: 11.5px; color: var(--kc-text-muted); }
        .kc-logout-btn {
            display: flex;
            align-items: center;
            gap: 8px;
            width: 100%;
            padding: 8px 10px;
            border: 0;
            border-radius: 8px;
            background: transparent;
            color: var(--kc-danger);
            font: inherit;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
        }
        .kc-logout-btn:hover { background: var(--kc-danger-soft); }

        /* ------------------------------------------------------------------ */
        /* Main Layout                                                        */
        /* ------------------------------------------------------------------ */
        .kc-main {
            display: block;
            padding: 26px 28px 48px;
            max-width: 1440px;
            margin: 0 auto;
            width: 100%;
        }

        .kc-breadcrumb {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 12.5px;
            color: var(--kc-text-muted);
            margin-bottom: 12px;
        }
        .kc-breadcrumb a { color: var(--kc-text-muted); text-decoration: none; }
        .kc-breadcrumb a:hover { color: var(--kc-primary); }
        .kc-breadcrumb svg { width: 12px; height: 12px; stroke: currentColor; stroke-width: 2; fill: none; }
        .kc-breadcrumb span.current { color: var(--kc-primary); font-weight: 600; }

        .kc-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 16px;
            margin-bottom: 22px;
        }

        .kc-heading-group h1 {
            margin: 0;
            font-size: 24px;
            font-weight: 700;
            color: var(--kc-text);
            letter-spacing: -0.01em;
        }
        .kc-heading-group p {
            margin: 4px 0 0;
            font-size: 13.5px;
            color: var(--kc-text-muted);
        }

        .kc-actions-top {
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
            background: var(--kc-primary);
            color: #fff;
            border-color: var(--kc-primary);
            box-shadow: 0 2px 6px rgba(26, 92, 58, 0.2);
        }
        .btn-primary:hover { background: var(--kc-primary-hover); border-color: var(--kc-primary-hover); transform: translateY(-1px); }

        .btn-outline {
            background: #fff;
            color: #344054;
            border-color: #d0d5dd;
        }
        .btn-outline:hover { background: #f9fafb; border-color: #98a2b3; }

        .btn-sm {
            padding: 6px 12px;
            font-size: 12.5px;
            border-radius: 8px;
        }
        .btn-sm svg { width: 14px; height: 14px; }

        .btn-danger {
            background: var(--kc-danger);
            color: #fff;
        }
        .btn-danger:hover { background: #b42318; }

        /* View Mode Switcher */
        .kc-view-switch {
            display: inline-flex;
            padding: 3px;
            background: #eef2ef;
            border-radius: 9px;
            border: 1px solid #dce2dd;
        }
        .kc-view-btn {
            border: 0;
            background: transparent;
            padding: 6px 12px;
            border-radius: 7px;
            cursor: pointer;
            font-size: 12.5px;
            font-weight: 600;
            font-family: inherit;
            color: #475467;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.15s;
        }
        .kc-view-btn.is-active {
            background: #fff;
            color: var(--kc-primary);
            box-shadow: 0 1px 4px rgba(0,0,0,0.08);
        }
        .kc-view-btn svg { width: 14px; height: 14px; stroke: currentColor; fill: none; stroke-width: 2.2; }

        /* ------------------------------------------------------------------ */
        /* Alerts & Toast                                                     */
        /* ------------------------------------------------------------------ */
        .kc-alert {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 13.5px;
            line-height: 1.4;
        }
        .kc-alert svg { width: 20px; height: 20px; flex-shrink: 0; fill: none; stroke: currentColor; stroke-width: 2; }
        .kc-alert-success { background: var(--kc-success-soft); border: 1px solid #a6f4c5; color: #027a48; }
        .kc-alert-error { background: var(--kc-danger-soft); border: 1px solid #fecdca; color: #b42318; }

        /* ------------------------------------------------------------------ */
        /* Stat Cards Grid                                                    */
        /* ------------------------------------------------------------------ */
        .kc-stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
            margin-bottom: 24px;
        }

        .kc-card {
            background: var(--kc-card-bg);
            border: 1px solid var(--kc-border);
            border-radius: 14px;
            padding: 18px 20px;
            box-shadow: 0 1px 4px rgba(15, 40, 30, 0.04);
            position: relative;
        }

        .kc-stat-card {
            position: relative;
            overflow: hidden;
        }
        .kc-stat-card::after {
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
        .kc-stat-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 10px;
        }
        .kc-stat-title {
            font-size: 13px;
            font-weight: 600;
            color: var(--kc-text-muted);
            letter-spacing: 0.01em;
        }
        .kc-stat-ico {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 36px;
            border-radius: 10px;
            background: var(--card-ico-bg, var(--kc-primary-soft));
            color: var(--card-ico-color, var(--kc-primary));
        }
        .kc-stat-ico svg { width: 18px; height: 18px; fill: none; stroke: currentColor; stroke-width: 2; }
        
        .kc-stat-val {
            font-size: 26px;
            font-weight: 800;
            color: var(--kc-text);
            line-height: 1.1;
        }
        .kc-stat-sub {
            display: flex;
            align-items: center;
            gap: 6px;
            margin-top: 8px;
            font-size: 12px;
            color: var(--kc-text-muted);
        }
        .kc-stat-sub strong { color: var(--kc-text); }

        /* ------------------------------------------------------------------ */
        /* Candidates Grid Cards                                              */
        /* ------------------------------------------------------------------ */
        .kc-grid-cards {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(360px, 1fr));
            gap: 22px;
            margin-bottom: 30px;
        }

        .kc-paslon-card {
            background: #fff;
            border: 1px solid var(--kc-border);
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(15, 40, 30, 0.05);
            display: flex;
            flex-direction: column;
            transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
            position: relative;
        }
        .kc-paslon-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 24px rgba(15, 40, 30, 0.1);
            border-color: #c4d4c8;
        }

        .kc-paslon-card.is-leader {
            border-color: #f5d99a;
            box-shadow: 0 4px 14px rgba(200, 134, 45, 0.15);
        }

        /* Banner Card Head & Number Badge */
        .kc-card-top-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 14px 18px;
            background: linear-gradient(135deg, #f9faf9, #f1f5f2);
            border-bottom: 1px solid var(--kc-border);
        }

        .kc-no-urut-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 14px;
            border-radius: 999px;
            background: var(--kc-primary);
            color: #fff;
            font-size: 14px;
            font-weight: 800;
            letter-spacing: 0.5px;
            box-shadow: 0 2px 6px rgba(26, 92, 58, 0.25);
        }
        .kc-no-urut-badge.is-amber {
            background: linear-gradient(135deg, #c8862d, #a2691b);
            box-shadow: 0 2px 6px rgba(200, 134, 45, 0.3);
        }

        .kc-leader-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 10px;
            border-radius: 999px;
            background: var(--kc-amber-soft);
            color: #b54708;
            border: 1px solid #fedf89;
            font-size: 11.5px;
            font-weight: 700;
        }
        .kc-leader-badge svg { width: 13px; height: 13px; stroke: currentColor; fill: none; stroke-width: 2.2; }

        /* Media Frame Foto Paslon */
        .kc-media-frame {
            position: relative;
            width: 100%;
            height: 220px;
            background: #eef2ef;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .kc-media-frame img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center 20%;
            transition: transform 0.3s ease;
        }
        .kc-paslon-card:hover .kc-media-frame img {
            transform: scale(1.03);
        }

        .kc-photo-placeholder {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, #e6eee8, #d6e4d9);
            color: #4b6353;
            text-align: center;
            padding: 20px;
        }
        .kc-photo-placeholder svg {
            width: 52px;
            height: 52px;
            stroke: currentColor;
            fill: none;
            stroke-width: 1.5;
            margin-bottom: 8px;
            opacity: 0.7;
        }
        .kc-photo-placeholder span {
            font-size: 13px;
            font-weight: 600;
        }

        /* Card Content Body */
        .kc-card-content {
            padding: 18px 20px;
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        .kc-names-box {
            margin-bottom: 14px;
        }
        .kc-person-row {
            display: flex;
            flex-direction: column;
            margin-bottom: 8px;
        }
        .kc-person-role {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--kc-text-muted);
        }
        .kc-person-name {
            font-size: 15.5px;
            font-weight: 700;
            color: var(--kc-text);
            line-height: 1.3;
        }

        /* Visi Misi Quote Box */
        .kc-visimisi-box {
            background: #fbfdfb;
            border: 1px solid #edf2ed;
            border-left: 3px solid var(--kc-primary);
            border-radius: 8px;
            padding: 10px 14px;
            margin-bottom: 16px;
            font-size: 12.5px;
            line-height: 1.5;
            color: #344054;
            max-height: 90px;
            overflow: hidden;
            position: relative;
        }
        .kc-visimisi-label {
            display: block;
            font-size: 11px;
            font-weight: 700;
            color: var(--kc-primary);
            text-transform: uppercase;
            margin-bottom: 4px;
        }

        /* Vote Tally Section on Card */
        .kc-vote-tally {
            margin-top: auto;
            padding-top: 14px;
            border-top: 1px solid #eef2ef;
        }
        .kc-tally-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 12.5px;
            margin-bottom: 6px;
        }
        .kc-tally-count { font-weight: 800; font-size: 15px; color: var(--kc-text); }
        .kc-tally-pct { font-weight: 700; color: var(--kc-primary); }
        .kc-tally-bar {
            height: 6px;
            background: #eef2ef;
            border-radius: 999px;
            overflow: hidden;
        }
        .kc-tally-fill {
            height: 100%;
            background: var(--kc-primary);
            border-radius: inherit;
            transition: width 0.5s ease;
        }

        /* Card Actions Footer */
        .kc-card-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 12px 18px;
            background: #fafcfa;
            border-top: 1px solid var(--kc-border);
        }
        .kc-card-actions .btn { flex: 1; }

        /* ------------------------------------------------------------------ */
        /* Table View Mode                                                    */
        /* ------------------------------------------------------------------ */
        .kc-table-card {
            padding: 0;
            overflow: hidden;
            margin-bottom: 24px;
            display: none;
        }
        .kc-table-card.is-active { display: block; }

        .kc-table-responsive {
            width: 100%;
            overflow-x: auto;
        }

        .kc-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
            font-size: 13.5px;
        }

        .kc-table th {
            background: #f8faf8;
            color: #475467;
            font-weight: 600;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            padding: 13px 16px;
            border-bottom: 1px solid var(--kc-border);
            white-space: nowrap;
        }

        .kc-table td {
            padding: 14px 16px;
            border-bottom: 1px solid #f0f3f1;
            color: var(--kc-text);
            vertical-align: middle;
        }

        .kc-table tbody tr:hover { background: #fbfdfb; }

        .kc-thumb {
            width: 52px;
            height: 52px;
            border-radius: 10px;
            object-fit: cover;
            border: 1px solid var(--kc-border);
            background: #eef2ef;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            font-weight: 800;
            color: var(--kc-primary);
            flex-shrink: 0;
        }

        /* ------------------------------------------------------------------ */
        /* Modals                                                             */
        /* ------------------------------------------------------------------ */
        .kc-modal-backdrop {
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
        .kc-modal-backdrop.is-open {
            display: flex;
            opacity: 1;
        }

        .kc-modal {
            background: #fff;
            border-radius: 16px;
            width: 100%;
            max-width: 560px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
            overflow: hidden;
            transform: scale(0.96);
            transition: transform 0.2s cubic-bezier(0.16, 1, 0.3, 1);
            max-height: 90vh;
            display: flex;
            flex-direction: column;
        }
        .kc-modal-backdrop.is-open .kc-modal { transform: scale(1); }

        .kc-modal-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 18px 24px;
            border-bottom: 1px solid var(--kc-border);
            background: #fafcfa;
        }
        .kc-modal-head h3 { margin: 0; font-size: 17px; font-weight: 700; color: var(--kc-text); }
        .kc-modal-close {
            background: transparent;
            border: 0;
            cursor: pointer;
            color: #667085;
            padding: 4px;
            border-radius: 6px;
            display: flex;
        }
        .kc-modal-close:hover { background: #eef2ef; color: var(--kc-text); }
        .kc-modal-close svg { width: 18px; height: 18px; stroke: currentColor; fill: none; stroke-width: 2.2; }

        .kc-modal-body {
            padding: 22px 24px;
            overflow-y: auto;
            flex: 1;
        }

        .kc-modal-footer {
            padding: 14px 24px;
            border-top: 1px solid var(--kc-border);
            background: #fafcfa;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }

        .kc-form-field { margin-bottom: 16px; }
        .kc-label { display: block; font-size: 12.5px; font-weight: 600; color: #344054; margin-bottom: 6px; }
        .kc-input, .kc-textarea {
            width: 100%;
            padding: 9px 12px;
            background: #fff;
            border: 1px solid #d0d5dd;
            border-radius: 8px;
            font-size: 13.5px;
            font-family: inherit;
            color: var(--kc-text);
            outline: none;
            transition: border-color 0.15s, box-shadow 0.15s;
        }
        .kc-input:focus, .kc-textarea:focus {
            border-color: var(--kc-primary);
            box-shadow: 0 0 0 3px rgba(26, 92, 58, 0.12);
        }
        .kc-textarea { min-height: 110px; resize: vertical; line-height: 1.5; }

        .kc-file-upload-box {
            border: 2px dashed #d0d5dd;
            border-radius: 10px;
            padding: 18px;
            text-align: center;
            background: #fbfdfb;
            cursor: pointer;
            transition: border-color 0.15s, background 0.15s;
            position: relative;
        }
        .kc-file-upload-box:hover {
            border-color: var(--kc-primary);
            background: var(--kc-primary-soft);
        }
        .kc-file-upload-box input[type="file"] {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            cursor: pointer;
        }
        .kc-file-upload-ico {
            width: 36px;
            height: 36px;
            margin: 0 auto 8px;
            color: var(--kc-primary);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .kc-file-upload-ico svg { width: 28px; height: 28px; stroke: currentColor; fill: none; stroke-width: 1.8; }
        .kc-file-upload-text { font-size: 13px; font-weight: 600; color: #344054; margin: 0; }
        .kc-file-upload-hint { font-size: 11.5px; color: var(--kc-text-muted); margin-top: 4px; }

        /* Detail Modal Specs */
        .kc-detail-hero {
            display: flex;
            gap: 18px;
            margin-bottom: 20px;
            padding-bottom: 18px;
            border-bottom: 1px solid var(--kc-border);
        }
        .kc-detail-photo {
            width: 140px;
            height: 170px;
            border-radius: 12px;
            object-fit: cover;
            border: 1px solid var(--kc-border);
            flex-shrink: 0;
            background: #eef2ef;
        }
        .kc-detail-header-info {
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        /* ------------------------------------------------------------------ */
        /* Official Municipal Print View                                      */
        /* ------------------------------------------------------------------ */
        .kc-print-header { display: none; }
        @media print {
            body { background: #fff !important; color: #000 !important; font-size: 11pt; }
            .sb-sidebar, .sb-hamburger, .sb-backdrop, .kc-topbar, .kc-breadcrumb,
            .kc-actions-top, .kc-card-actions, .kc-modal-backdrop, .kc-view-switch {
                display: none !important;
            }
            .sb-shell { margin: 0 !important; }
            .kc-main { padding: 0 !important; max-width: none !important; }
            .kc-stats-grid { display: none !important; }
            
            .kc-print-header {
                display: block !important;
                text-align: center;
                margin-bottom: 22px;
                padding-bottom: 12px;
                border-bottom: 3px double #000;
            }
            .kc-print-header h2 { margin: 0; font-size: 15pt; font-weight: 800; letter-spacing: 1px; }
            .kc-print-header h3 { margin: 2px 0; font-size: 13pt; font-weight: 700; }
            .kc-print-header p { margin: 2px 0 0; font-size: 9.5pt; }

            .kc-grid-cards {
                display: grid !important;
                grid-template-columns: repeat(2, 1fr) !important;
                gap: 16px !important;
            }
            .kc-paslon-card {
                break-inside: avoid;
                border: 1px solid #333 !important;
                box-shadow: none !important;
            }
            .kc-table-card { display: none !important; }
            .kc-media-frame { height: 160px !important; }

            .kc-print-footer {
                display: flex !important;
                justify-content: flex-end;
                margin-top: 40px;
                page-break-inside: avoid;
            }
            .kc-sign-box {
                text-align: center;
                width: 250px;
                font-size: 10.5pt;
            }
            .kc-sign-space { height: 70px; }
        }

        /* Responsive Breakpoints */
        @media (max-width: 1024px) {
            .kc-stats-grid { grid-template-columns: repeat(2, 1fr); }
            .kc-grid-cards { grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); }
        }
        @media (max-width: 768px) {
            .kc-topbar { padding: 12px 16px; }
            .kc-main { padding: 18px 16px 36px; }
            .kc-stats-grid { grid-template-columns: 1fr; }
            .kc-grid-cards { grid-template-columns: 1fr; }
            .kc-header { flex-direction: column; align-items: flex-start; }
            .kc-actions-top { width: 100%; justify-content: stretch; }
            .kc-actions-top .btn { flex: 1; }
            .kc-profile-meta, .kc-pill--desktop { display: none; }
            .kc-detail-hero { flex-direction: column; align-items: center; text-align: center; }
            .kc-detail-photo { width: 100%; max-width: 200px; height: 220px; }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <?php echo view('sidebar', ['role' => $currentRole])->render(); ?>

    <div class="sb-shell">
        <!-- Sticky Topbar -->
        <header class="kc-topbar">
            <div class="kc-brand">
                <span class="kc-logo" aria-hidden="true">EV</span>
                <span class="kc-brand-text">
                    <strong>Kelola Pasangan Calon</strong>
                    <span>E-Voting Kelurahan Parit Mayor</span>
                </span>
            </div>

            <div class="kc-topbar-right">
                <span class="kc-pill kc-pill--desktop" title="Sesi pemilihan saat ini">
                    <span class="kc-dot" aria-hidden="true"></span>
                    Sesi: <?php echo $esc($stats['sesi_label']); ?>
                </span>

                <span class="kc-pill kc-pill--desktop" title="Jumlah calon terdaftar">
                    <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                    <?php echo $fmt($stats['total_kandidat']); ?> Paslon Terdaftar
                </span>

                <div class="kc-profile">
                    <button type="button" class="kc-profile-btn" id="kc-profile-btn" aria-expanded="false">
                        <span class="kc-avatar" aria-hidden="true"><?php echo $esc(mb_strtoupper(mb_substr((string) $currentUser?->name, 0, 2))); ?></span>
                        <span class="kc-profile-meta">
                            <strong><?php echo $esc($currentUser?->name); ?></strong>
                            <small><?php echo $esc($roleLabel); ?></small>
                        </span>
                        <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="#667085" stroke-width="2.2" stroke-linecap="round"><path d="M6 9.5l6 6 6-6"/></svg>
                    </button>

                    <div class="kc-profile-menu" id="kc-profile-menu" hidden>
                        <div class="kc-profile-card">
                            <strong><?php echo $esc($currentUser?->name); ?></strong>
                            <span><?php echo $esc($roleLabel); ?> &middot; Kelurahan Parit Mayor</span>
                        </div>
                        <form method="post" action="<?php echo url('/logout'); ?>">
                            <?php echo csrf_field(); ?>
                            <button type="submit" class="kc-logout-btn">
                                <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 5H6a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h3"/><path d="M15 16l4-4-4-4"/><path d="M19 12H9"/></svg>
                                Logout
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <!-- Main Workspace -->
        <main class="kc-main">
            <!-- Breadcrumbs -->
            <nav class="kc-breadcrumb" aria-label="Breadcrumb">
                <a href="<?php echo route($currentRole === 'superadmin' ? 'superadmin.dashboard' : 'admin.dashboard'); ?>">Beranda</a>
                <svg viewBox="0 0 24 24"><path d="M9 18l6-6-6-6"/></svg>
                <span class="current">Kelola Calon</span>
            </nav>

            <!-- Page Header -->
            <div class="kc-header">
                <div class="kc-heading-group">
                    <h1>Manajemen Pasangan Calon (Kandidat)</h1>
                    <p>Kelola data pasangan calon ketua dan wakil, nomor urut, foto resmi kampanye, serta visi & misi pemilihan.</p>
                </div>

                <div class="kc-actions-top">
                    <!-- View Switcher -->
                    <div class="kc-view-switch" role="group" aria-label="Pilih Mode Tampilan">
                        <button type="button" class="kc-view-btn is-active" id="view-card-btn" onclick="setViewMode('card')">
                            <svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                            Kartu
                        </button>
                        <button type="button" class="kc-view-btn" id="view-table-btn" onclick="setViewMode('table')">
                            <svg viewBox="0 0 24 24"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>
                            Tabel
                        </button>
                    </div>

                    <!-- Cetak Poster / Profil Button -->
                    <button
                        type="button"
                        class="btn btn-outline"
                        onclick="window.print()"
                        title="Cetak lembar profil pasangan calon atau simpan sebagai PDF"
                    >
                        <svg viewBox="0 0 24 24"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                        Cetak Profil Paslon
                    </button>

                    <!-- Add Candidate Trigger -->
                    <button
                        type="button"
                        class="btn btn-primary"
                        onclick="openAddModal()"
                    >
                        <svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                        + Tambah Paslon
                    </button>
                </div>
            </div>

            <!-- Print Header (Hanya tampil saat dicetak) -->
            <div class="kc-print-header">
                <h2>PEMERINTAH KOTA PONTIANAK</h2>
                <h3>KECAMATAN PONTIANAK TIMUR &mdash; KELURAHAN PARIT MAYOR</h3>
                <p>Alamat: Jl. Parit Mayor No. 01, Pontianak Timur, Kota Pontianak, Kalimantan Barat</p>
                <h3 style="margin-top: 14px; text-decoration: underline;">PROFIL PASANGAN CALON PEMILIHAN ELEKTRONIK</h3>
            </div>

            <!-- Flash Session Messages -->
            <?php if (session('success')) { ?>
                <div class="kc-alert kc-alert-success" role="alert">
                    <svg viewBox="0 0 24 24"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                    <span><?php echo $esc(session('success')); ?></span>
                </div>
            <?php } ?>

            <?php if (session('error')) { ?>
                <div class="kc-alert kc-alert-error" role="alert">
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                    <span><?php echo $esc(session('error')); ?></span>
                </div>
            <?php } ?>

            <?php if (isset($errors) && $errors->any()) { ?>
                <div class="kc-alert kc-alert-error" role="alert">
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

            <!-- Stat Cards Grid -->
            <div class="kc-stats-grid">
                <!-- Total Calon -->
                <div class="kc-card kc-stat-card">
                    <div class="kc-stat-head">
                        <span class="kc-stat-title">Total Pasangan Calon</span>
                        <div class="kc-stat-ico" style="--card-ico-bg: var(--kc-primary-soft); --card-ico-color: var(--kc-primary);">
                            <svg viewBox="0 0 24 24"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                        </div>
                    </div>
                    <div class="kc-stat-val"><?php echo $fmt($stats['total_kandidat']); ?></div>
                    <div class="kc-stat-sub">
                        <span>Paslon resmi berkompetisi</span>
                    </div>
                </div>

                <!-- Total Suara Masuk -->
                <div class="kc-card kc-stat-card" style="--card-glow: rgba(2, 132, 199, 0.08);">
                    <div class="kc-stat-head">
                        <span class="kc-stat-title">Total Suara Masuk</span>
                        <div class="kc-stat-ico" style="--card-ico-bg: var(--kc-blue-soft); --card-ico-color: var(--kc-blue);">
                            <svg viewBox="0 0 24 24"><polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                        </div>
                    </div>
                    <div class="kc-stat-val" style="color: #0284c7;"><?php echo $fmt($stats['total_suara']); ?></div>
                    <div class="kc-stat-sub">
                        <span>Suara sah dari seluruh pemilih</span>
                    </div>
                </div>

                <!-- Status Sesi Pemilihan -->
                <div class="kc-card kc-stat-card" style="--card-glow: rgba(200, 134, 45, 0.08);">
                    <div class="kc-stat-head">
                        <span class="kc-stat-title">Status Sesi Pemilihan</span>
                        <div class="kc-stat-ico" style="--card-ico-bg: var(--kc-amber-soft); --card-ico-color: var(--kc-amber);">
                            <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                        </div>
                    </div>
                    <div class="kc-stat-val" style="font-size: 21px; color: #b54708;">
                        <?php echo $esc($stats['sesi_label']); ?>
                    </div>
                    <div class="kc-stat-sub">
                        <span>Status sesi pemungutan suara</span>
                    </div>
                </div>

                <!-- Pemimpin Suara Sementara -->
                <div class="kc-card kc-stat-card" style="--card-glow: rgba(18, 183, 106, 0.08);">
                    <div class="kc-stat-head">
                        <span class="kc-stat-title">Perolehan Tertinggi</span>
                        <div class="kc-stat-ico" style="--card-ico-bg: var(--kc-success-soft); --card-ico-color: var(--kc-success);">
                            <svg viewBox="0 0 24 24"><path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M4 22h16"/><path d="M10 14.66V17c0 .55-.45 1-1 1H7c-.55 0-1-.45-1-1v-2.34"/><path d="M14 14.66V17c0 .55.45 1 1 1h2c.55 0 1-.45 1-1v-2.34"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/></svg>
                        </div>
                    </div>
                    <div class="kc-stat-val" style="font-size: 20px; color: #027a48;">
                        <?php if ($stats['leader']) { ?>
                            No. <?php echo $stats['leader']->no_urut; ?> <small style="font-size: 13px; font-weight:600; color:#667085;">(<?php echo $fmt($stats['leader']->votes_count); ?> suara)</small>
                        <?php } else { ?>
                            -
                        <?php } ?>
                    </div>
                    <div class="kc-stat-sub">
                        <span><?php echo $stats['leader'] ? $esc(mb_strimwidth($stats['leader']->nama_ketua, 0, 24, '...')) : 'Belum ada suara masuk'; ?></span>
                    </div>
                </div>
            </div>

            <!-- View Mode 1: GRID KARTU PASLON -->
            <div id="view-card-container" class="kc-grid-cards">
                <?php if ($kandidats->isEmpty()) { ?>
                    <div class="kc-card" style="grid-column: 1 / -1; text-align: center; padding: 48px 20px;">
                        <div style="width: 60px; height: 60px; border-radius: 50%; background: #f0f4f1; color: #667085; display: flex; align-items: center; justify-content: center; margin: 0 auto 16px;">
                            <svg viewBox="0 0 24 24" width="30" height="30" fill="none" stroke="currentColor" stroke-width="1.8"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                        </div>
                        <h3 style="margin: 0 0 8px; font-size: 17px;">Belum Ada Pasangan Calon</h3>
                        <p style="margin: 0 0 18px; color: var(--kc-text-muted); font-size: 13.5px;">Daftarkan pasangan calon pertama untuk memulai pemilihan di Kelurahan Parit Mayor.</p>
                        <button type="button" class="btn btn-primary btn-sm" onclick="openAddModal()">+ Daftarkan Paslon Pertama</button>
                    </div>
                <?php } else { ?>
                    <?php foreach ($kandidats as $kandidat) {
                        $isLeader = $stats['leader'] && $stats['leader']->id === $kandidat->id;
                        $fotoUrl = $kandidat->foto_url;
                        $jsonPayload = htmlspecialchars(json_encode([
                            'id' => $kandidat->id,
                            'no_urut' => $kandidat->no_urut,
                            'nama_ketua' => $kandidat->nama_ketua,
                            'nama_wakil' => $kandidat->nama_wakil,
                            'visi_misi' => $kandidat->visi_misi,
                            'foto_url' => $fotoUrl,
                            'votes_count' => $kandidat->votes_count,
                            'persentase' => $kandidat->persentase,
                            'update_url' => route('admin.kelola-calon.update', $kandidat),
                            'delete_url' => route('admin.kelola-calon.destroy', $kandidat),
                        ]), ENT_QUOTES, 'UTF-8');
                        ?>
                        <div class="kc-paslon-card<?php echo $isLeader ? ' is-leader' : ''; ?>">
                            <!-- Top Bar Nomor Urut -->
                            <div class="kc-card-top-bar">
                                <span class="kc-no-urut-badge<?php echo $isLeader ? ' is-amber' : ''; ?>">
                                    No. Urut <?php echo str_pad((string) $kandidat->no_urut, 2, '0', STR_PAD_LEFT); ?>
                                </span>
                                <?php if ($isLeader) { ?>
                                    <span class="kc-leader-badge" title="Memperoleh suara terbanyak sementara">
                                        <svg viewBox="0 0 24 24"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                                        Unggul Sementara
                                    </span>
                                <?php } ?>
                            </div>

                            <!-- Foto Paslon -->
                            <div class="kc-media-frame">
                                <?php if ($fotoUrl) { ?>
                                    <img src="<?php echo $esc($fotoUrl); ?>" alt="Paslon <?php echo $kandidat->no_urut; ?>">
                                <?php } else { ?>
                                    <div class="kc-photo-placeholder">
                                        <svg viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                        <span>Foto Resmi Paslon No. <?php echo $kandidat->no_urut; ?></span>
                                    </div>
                                <?php } ?>
                            </div>

                            <!-- Body Content -->
                            <div class="kc-card-content">
                                <div class="kc-names-box">
                                    <div class="kc-person-row">
                                        <span class="kc-person-role">Calon Ketua</span>
                                        <span class="kc-person-name"><?php echo $esc($kandidat->nama_ketua); ?></span>
                                    </div>
                                    <div class="kc-person-row" style="margin-bottom: 0;">
                                        <span class="kc-person-role">Calon Wakil</span>
                                        <span class="kc-person-name"><?php echo $esc($kandidat->nama_wakil); ?></span>
                                    </div>
                                </div>

                                <!-- Visi Misi -->
                                <div class="kc-visimisi-box">
                                    <span class="kc-visimisi-label">Visi &amp; Misi:</span>
                                    <p style="margin: 0;">
                                        <?php echo $esc($kandidat->visi_misi ?: 'Visi dan misi belum diisi oleh panitia.'); ?>
                                    </p>
                                </div>

                                <!-- Vote Tally -->
                                <div class="kc-vote-tally">
                                    <div class="kc-tally-row">
                                        <span>Perolehan Suara</span>
                                        <div>
                                            <span class="kc-tally-count"><?php echo $fmt($kandidat->votes_count); ?> Suara</span>
                                            <span class="kc-tally-pct">(<?php echo $pct($kandidat->persentase); ?>%)</span>
                                        </div>
                                    </div>
                                    <div class="kc-tally-bar">
                                        <div class="kc-tally-fill" style="width: <?php echo $kandidat->persentase; ?>%;"></div>
                                    </div>
                                </div>
                            </div>

                            <!-- Card Actions -->
                            <div class="kc-card-actions">
                                <button
                                    type="button"
                                    class="btn btn-outline btn-sm"
                                    onclick="openDetailModal(<?php echo $jsonPayload; ?>)"
                                    title="Lihat Detail Paslon"
                                >
                                    <svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                    Detail
                                </button>
                                <button
                                    type="button"
                                    class="btn btn-outline btn-sm"
                                    onclick="openEditModal(<?php echo $jsonPayload; ?>)"
                                    title="Ubah Data Paslon"
                                >
                                    <svg viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                    Edit
                                </button>
                                <button
                                    type="button"
                                    class="btn btn-outline btn-sm"
                                    style="color: var(--kc-danger); border-color: #fecdca;"
                                    onclick="openDeleteModal(<?php echo $jsonPayload; ?>)"
                                    title="Hapus Paslon"
                                >
                                    <svg viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                                    Hapus
                                </button>
                            </div>
                        </div>
                    <?php } ?>
                <?php } ?>
            </div>

            <!-- View Mode 2: TABEL DATA PASLON -->
            <div id="view-table-container" class="kc-card kc-table-card">
                <div class="kc-table-responsive">
                    <table class="kc-table">
                        <thead>
                            <tr>
                                <th style="width: 70px; text-align: center;">No. Urut</th>
                                <th style="width: 80px;">Foto</th>
                                <th>Pasangan Calon</th>
                                <th>Visi &amp; Misi</th>
                                <th style="width: 140px;">Perolehan Suara</th>
                                <th style="width: 140px; text-align: center;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($kandidats->isEmpty()) { ?>
                                <tr>
                                    <td colspan="6" style="text-align: center; padding: 30px; color: var(--kc-text-muted);">
                                        Belum ada data calon terdaftar.
                                    </td>
                                </tr>
                            <?php } else { ?>
                                <?php foreach ($kandidats as $kandidat) {
                                    $fotoUrl = $kandidat->foto_url;
                                    $jsonPayload = htmlspecialchars(json_encode([
                                        'id' => $kandidat->id,
                                        'no_urut' => $kandidat->no_urut,
                                        'nama_ketua' => $kandidat->nama_ketua,
                                        'nama_wakil' => $kandidat->nama_wakil,
                                        'visi_misi' => $kandidat->visi_misi,
                                        'foto_url' => $fotoUrl,
                                        'votes_count' => $kandidat->votes_count,
                                        'persentase' => $kandidat->persentase,
                                        'update_url' => route('admin.kelola-calon.update', $kandidat),
                                        'delete_url' => route('admin.kelola-calon.destroy', $kandidat),
                                    ]), ENT_QUOTES, 'UTF-8');
                                    ?>
                                    <tr>
                                        <td style="text-align: center;">
                                            <span style="display: inline-block; padding: 4px 10px; border-radius: 999px; background: var(--kc-primary-soft); color: var(--kc-primary); font-weight: 800;">
                                                <?php echo $kandidat->no_urut; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($fotoUrl) { ?>
                                                <img src="<?php echo $esc($fotoUrl); ?>" alt="Paslon <?php echo $kandidat->no_urut; ?>" class="kc-thumb">
                                            <?php } else { ?>
                                                <div class="kc-thumb">No.<?php echo $kandidat->no_urut; ?></div>
                                            <?php } ?>
                                        </td>
                                        <td>
                                            <strong style="display: block; font-size: 14px;"><?php echo $esc($kandidat->nama_ketua); ?></strong>
                                            <span style="font-size: 12.5px; color: var(--kc-text-muted);">Wakil: <?php echo $esc($kandidat->nama_wakil); ?></span>
                                        </td>
                                        <td style="max-width: 320px; font-size: 12.5px; color: #475467;">
                                            <?php echo $esc(mb_strimwidth($kandidat->visi_misi ?: '-', 0, 100, '...')); ?>
                                        </td>
                                        <td>
                                            <strong style="color: var(--kc-text); font-size: 14px;"><?php echo $fmt($kandidat->votes_count); ?></strong>
                                            <span style="font-size: 12px; color: var(--kc-primary); font-weight: 600;">(<?php echo $pct($kandidat->persentase); ?>%)</span>
                                        </td>
                                        <td style="text-align: center;">
                                            <div style="display: inline-flex; gap: 6px;">
                                                <button type="button" class="btn btn-outline btn-sm" onclick="openDetailModal(<?php echo $jsonPayload; ?>)" title="Detail">
                                                    <svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                                </button>
                                                <button type="button" class="btn btn-outline btn-sm" onclick="openEditModal(<?php echo $jsonPayload; ?>)" title="Edit">
                                                    <svg viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                                </button>
                                                <button type="button" class="btn btn-outline btn-sm" style="color: var(--kc-danger); border-color: #fecdca;" onclick="openDeleteModal(<?php echo $jsonPayload; ?>)" title="Hapus">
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
            </div>

            <!-- Print Footer Tanda Tangan (Hanya muncul saat print) -->
            <div class="kc-print-footer">
                <div class="kc-sign-box">
                    <p>Pontianak, <?php echo date('d F Y'); ?><br>Ketua Panitia E-Voting Kelurahan</p>
                    <div class="kc-sign-space"></div>
                    <p><strong>( .................................................. )</strong><br>NIP. .........................................</p>
                </div>
            </div>
        </main>
    </div>

    <!-- ============================================================== -->
    <!-- MODAL: Tambah Paslon Baru                                      -->
    <!-- ============================================================== -->
    <div class="kc-modal-backdrop" id="modal-tambah">
        <div class="kc-modal" role="dialog" aria-labelledby="modal-tambah-title" aria-modal="true">
            <div class="kc-modal-head">
                <h3 id="modal-tambah-title">+ Tambah Pasangan Calon Baru</h3>
                <button type="button" class="kc-modal-close" onclick="closeModal('modal-tambah')">
                    <svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>
            <form method="post" action="<?php echo route('admin.kelola-calon.store'); ?>" enctype="multipart/form-data">
                <?php echo csrf_field(); ?>
                <div class="kc-modal-body">
                    <div class="kc-form-field">
                        <label class="kc-label" for="add-no-urut">Nomor Urut Paslon <span style="color:var(--kc-danger);">*</span></label>
                        <input type="number" id="add-no-urut" name="no_urut" class="kc-input" value="<?php echo $stats['next_no_urut']; ?>" min="1" required>
                        <small style="color: var(--kc-text-muted); font-size: 11.5px; display:block; margin-top:4px;">Urutan nomor pada surat suara elektronik.</small>
                    </div>

                    <div class="kc-form-field">
                        <label class="kc-label" for="add-nama-ketua">Nama Lengkap Calon Ketua <span style="color:var(--kc-danger);">*</span></label>
                        <input type="text" id="add-nama-ketua" name="nama_ketua" class="kc-input" placeholder="cth: Ahmad Fauzi, S.Kom" required>
                    </div>

                    <div class="kc-form-field">
                        <label class="kc-label" for="add-nama-wakil">Nama Lengkap Calon Wakil <span style="color:var(--kc-danger);">*</span></label>
                        <input type="text" id="add-nama-wakil" name="nama_wakil" class="kc-input" placeholder="cth: Siti Rahmawati, S.E" required>
                    </div>

                    <div class="kc-form-field">
                        <label class="kc-label" for="add-foto">Foto Resmi Pasangan Calon</label>
                        <div class="kc-file-upload-box">
                            <input type="file" id="add-foto" name="foto" accept="image/jpeg,image/png,image/jpg,image/webp" onchange="previewUpload(this, 'add-preview-text')">
                            <div class="kc-file-upload-ico">
                                <svg viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                            </div>
                            <p class="kc-file-upload-text" id="add-preview-text">Klik atau seret foto paslon ke sini</p>
                            <span class="kc-file-upload-hint">Format JPG, PNG, WEBP (Maksimal 2MB)</span>
                        </div>
                    </div>

                    <div class="kc-form-field">
                        <label class="kc-label" for="add-visi-misi">Visi &amp; Misi Calon</label>
                        <textarea id="add-visi-misi" name="visi_misi" class="kc-textarea" placeholder="Tuliskan visi, misi, dan program kerja unggulan pasangan calon..."></textarea>
                    </div>
                </div>
                <div class="kc-modal-footer">
                    <button type="button" class="btn btn-outline" onclick="closeModal('modal-tambah')">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Paslon</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ============================================================== -->
    <!-- MODAL: Edit Paslon                                             -->
    <!-- ============================================================== -->
    <div class="kc-modal-backdrop" id="modal-edit">
        <div class="kc-modal" role="dialog" aria-labelledby="modal-edit-title" aria-modal="true">
            <div class="kc-modal-head">
                <h3 id="modal-edit-title">Ubah Data Pasangan Calon</h3>
                <button type="button" class="kc-modal-close" onclick="closeModal('modal-edit')">
                    <svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>
            <form id="form-edit" method="post" action="" enctype="multipart/form-data">
                <?php echo csrf_field(); ?>
                <?php echo method_field('PUT'); ?>
                <div class="kc-modal-body">
                    <div class="kc-form-field">
                        <label class="kc-label" for="edit-no-urut">Nomor Urut Paslon <span style="color:var(--kc-danger);">*</span></label>
                        <input type="number" id="edit-no-urut" name="no_urut" class="kc-input" min="1" required>
                    </div>

                    <div class="kc-form-field">
                        <label class="kc-label" for="edit-nama-ketua">Nama Lengkap Calon Ketua <span style="color:var(--kc-danger);">*</span></label>
                        <input type="text" id="edit-nama-ketua" name="nama_ketua" class="kc-input" required>
                    </div>

                    <div class="kc-form-field">
                        <label class="kc-label" for="edit-nama-wakil">Nama Lengkap Calon Wakil <span style="color:var(--kc-danger);">*</span></label>
                        <input type="text" id="edit-nama-wakil" name="nama_wakil" class="kc-input" required>
                    </div>

                    <div class="kc-form-field">
                        <label class="kc-label" for="edit-foto">Ganti Foto Resmi</label>
                        <div id="edit-current-photo-container" style="display: none; align-items: center; gap: 12px; margin-bottom: 10px; padding: 8px 12px; background: #fbfdfb; border: 1px solid var(--kc-border); border-radius: 8px;">
                            <img id="edit-current-photo" src="" alt="Foto saat ini" style="width: 44px; height: 44px; border-radius: 6px; object-fit: cover;">
                            <div style="flex: 1;">
                                <span style="font-size: 12px; font-weight: 600; display: block;">Foto saat ini terpasang</span>
                                <label style="display: flex; align-items: center; gap: 6px; font-size: 12px; color: var(--kc-danger); cursor: pointer; margin-top: 2px;">
                                    <input type="checkbox" name="hapus_foto" value="1">
                                    Hapus foto saat ini
                                </label>
                            </div>
                        </div>

                        <div class="kc-file-upload-box">
                            <input type="file" id="edit-foto" name="foto" accept="image/jpeg,image/png,image/jpg,image/webp" onchange="previewUpload(this, 'edit-preview-text')">
                            <div class="kc-file-upload-ico">
                                <svg viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                            </div>
                            <p class="kc-file-upload-text" id="edit-preview-text">Klik atau seret foto baru untuk mengganti</p>
                            <span class="kc-file-upload-hint">Format JPG, PNG, WEBP (Maksimal 2MB)</span>
                        </div>
                    </div>

                    <div class="kc-form-field">
                        <label class="kc-label" for="edit-visi-misi">Visi &amp; Misi Calon</label>
                        <textarea id="edit-visi-misi" name="visi_misi" class="kc-textarea"></textarea>
                    </div>
                </div>
                <div class="kc-modal-footer">
                    <button type="button" class="btn btn-outline" onclick="closeModal('modal-edit')">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ============================================================== -->
    <!-- MODAL: Detail Paslon                                           -->
    <!-- ============================================================== -->
    <div class="kc-modal-backdrop" id="modal-detail">
        <div class="kc-modal" role="dialog" aria-labelledby="modal-detail-title" aria-modal="true" style="max-width: 620px;">
            <div class="kc-modal-head">
                <h3 id="modal-detail-title">Detail Profil Pasangan Calon</h3>
                <button type="button" class="kc-modal-close" onclick="closeModal('modal-detail')">
                    <svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>
            <div class="kc-modal-body">
                <div class="kc-detail-hero">
                    <img id="detail-photo" src="" alt="Foto Paslon" class="kc-detail-photo">
                    <div class="kc-detail-header-info">
                        <span id="detail-no-badge" class="kc-no-urut-badge" style="align-self: flex-start; margin-bottom: 8px;"></span>
                        <div style="margin-bottom: 6px;">
                            <span style="font-size: 11px; font-weight: 700; text-transform: uppercase; color: var(--kc-text-muted);">Calon Ketua</span>
                            <h4 id="detail-nama-ketua" style="margin: 0; font-size: 17px; font-weight: 700; color: var(--kc-text);"></h4>
                        </div>
                        <div>
                            <span style="font-size: 11px; font-weight: 700; text-transform: uppercase; color: var(--kc-text-muted);">Calon Wakil</span>
                            <h4 id="detail-nama-wakil" style="margin: 0; font-size: 17px; font-weight: 700; color: var(--kc-text);"></h4>
                        </div>
                    </div>
                </div>

                <div style="margin-bottom: 18px;">
                    <h5 style="margin: 0 0 8px; font-size: 13.5px; font-weight: 700; color: var(--kc-text);">Visi &amp; Misi Pasangan Calon:</h5>
                    <div id="detail-visi-misi" style="background: #fbfdfb; border: 1px solid #edf2ed; border-radius: 10px; padding: 14px; font-size: 13px; line-height: 1.6; color: #344054; white-space: pre-line;"></div>
                </div>

                <div style="background: #f8faf8; border: 1px solid var(--kc-border); border-radius: 10px; padding: 14px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                        <strong style="font-size: 13px;">Statistik Perolehan Suara:</strong>
                        <span id="detail-vote-summary" style="font-size: 13.5px; font-weight: 700; color: var(--kc-primary);"></span>
                    </div>
                    <div class="kc-tally-bar" style="height: 8px;">
                        <div id="detail-vote-fill" class="kc-tally-fill" style="width: 0%;"></div>
                    </div>
                </div>
            </div>
            <div class="kc-modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('modal-detail')">Tutup</button>
            </div>
        </div>
    </div>

    <!-- ============================================================== -->
    <!-- MODAL: Hapus Paslon                                            -->
    <!-- ============================================================== -->
    <div class="kc-modal-backdrop" id="modal-delete">
        <div class="kc-modal" role="dialog" aria-labelledby="modal-delete-title" aria-modal="true">
            <div class="kc-modal-head">
                <h3 id="modal-delete-title" style="color: var(--kc-danger);">Konfirmasi Hapus Paslon</h3>
                <button type="button" class="kc-modal-close" onclick="closeModal('modal-delete')">
                    <svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>
            <form id="form-delete" method="post" action="">
                <?php echo csrf_field(); ?>
                <?php echo method_field('DELETE'); ?>
                <div class="kc-modal-body">
                    <p style="margin: 0 0 12px; font-size: 14px; line-height: 1.5;">
                        Apakah Anda yakin ingin menghapus pasangan calon nomor urut <strong id="delete-no-urut"></strong>: <strong id="delete-paslon-names"></strong>?
                    </p>
                    
                    <div id="delete-votes-warning" style="display: none; padding: 12px 14px; background: var(--kc-danger-soft); border: 1px solid #fecdca; border-radius: 8px; font-size: 12.5px; color: #b42318; margin-bottom: 14px;">
                        <strong>Peringatan Integritas Pemilu:</strong>
                        <p style="margin: 4px 0 0;">Pasangan calon ini tercatat telah memperoleh <strong id="delete-votes-count">0</strong> suara sah. Menghapus paslon ini akan membatalkan suara terkait.</p>
                        <label style="display: flex; align-items: center; gap: 8px; margin-top: 10px; cursor: pointer;">
                            <input type="checkbox" name="force" value="1" style="accent-color: var(--kc-danger);">
                            <span style="color: #b42318; font-weight: 700;">Saya memahami risiko dan tetap ingin menghapus</span>
                        </label>
                    </div>

                    <p style="margin: 0; font-size: 12.5px; color: #667085;">Tindakan ini akan menghapus data dan foto paslon secara permanen serta dicatat dalam Log Aktivitas Sistem.</p>
                </div>
                <div class="kc-modal-footer">
                    <button type="button" class="btn btn-outline" onclick="closeModal('modal-delete')">Batal</button>
                    <button type="submit" class="btn btn-danger">Hapus Permanen</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Scripts -->
    <script>
    (function () {
        'use strict';

        // Profile Menu Toggle
        const profileBtn = document.getElementById('kc-profile-btn');
        const profileMenu = document.getElementById('kc-profile-menu');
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

        // Close modal on Escape
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                document.querySelectorAll('.kc-modal-backdrop.is-open').forEach(function (m) {
                    m.classList.remove('is-open');
                });
            }
        });

        // Close modal on backdrop click
        document.querySelectorAll('.kc-modal-backdrop').forEach(function (backdrop) {
            backdrop.addEventListener('click', function (e) {
                if (e.target === backdrop) {
                    backdrop.classList.remove('is-open');
                }
            });
        });
    })();

    // View Mode Switcher
    function setViewMode(mode) {
        const cardContainer = document.getElementById('view-card-container');
        const tableContainer = document.getElementById('view-table-container');
        const cardBtn = document.getElementById('view-card-btn');
        const tableBtn = document.getElementById('view-table-btn');

        if (mode === 'table') {
            cardContainer.style.display = 'none';
            tableContainer.classList.add('is-active');
            cardBtn.classList.remove('is-active');
            tableBtn.classList.add('is-active');
        } else {
            cardContainer.style.display = 'grid';
            tableContainer.classList.remove('is-active');
            cardBtn.classList.add('is-active');
            tableBtn.classList.remove('is-active');
        }
    }

    // Modal helpers
    function openModal(id) {
        const modal = document.getElementById(id);
        if (modal) modal.classList.add('is-open');
    }

    function closeModal(id) {
        const modal = document.getElementById(id);
        if (modal) modal.classList.remove('is-open');
    }

    function openAddModal() {
        openModal('modal-tambah');
    }

    function previewUpload(input, labelId) {
        const label = document.getElementById(labelId);
        if (input.files && input.files[0]) {
            label.textContent = 'Berkas dipilih: ' + input.files[0].name;
        }
    }

    function openEditModal(data) {
        const form = document.getElementById('form-edit');
        if (form) form.action = data.update_url;

        document.getElementById('edit-no-urut').value = data.no_urut;
        document.getElementById('edit-nama-ketua').value = data.nama_ketua;
        document.getElementById('edit-nama-wakil').value = data.nama_wakil;
        document.getElementById('edit-visi-misi').value = data.visi_misi || '';
        document.getElementById('edit-preview-text').textContent = 'Klik atau seret foto baru untuk mengganti';

        const photoContainer = document.getElementById('edit-current-photo-container');
        const currentPhoto = document.getElementById('edit-current-photo');
        if (data.foto_url) {
            currentPhoto.src = data.foto_url;
            photoContainer.style.display = 'flex';
        } else {
            photoContainer.style.display = 'none';
        }

        openModal('modal-edit');
    }

    function openDetailModal(data) {
        document.getElementById('detail-no-badge').textContent = 'No. Urut ' + (data.no_urut < 10 ? '0' + data.no_urut : data.no_urut);
        document.getElementById('detail-nama-ketua').textContent = data.nama_ketua;
        document.getElementById('detail-nama-wakil').textContent = data.nama_wakil;
        document.getElementById('detail-visi-misi').textContent = data.visi_misi || 'Visi dan misi belum diisi.';

        const photo = document.getElementById('detail-photo');
        if (data.foto_url) {
            photo.src = data.foto_url;
            photo.style.display = 'block';
        } else {
            photo.src = 'data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="140" height="170" fill="%23d6e4d9" viewBox="0 0 140 170"><rect width="140" height="170" fill="%23e6eee8"/><text x="50%" y="50%" dominant-baseline="middle" text-anchor="middle" font-family="sans-serif" font-size="14" fill="%234b6353">No. ' + data.no_urut + '</text></svg>';
        }

        document.getElementById('detail-vote-summary').textContent = data.votes_count + ' Suara (' + data.persentase + '%)';
        document.getElementById('detail-vote-fill').style.width = data.persentase + '%';

        openModal('modal-detail');
    }

    function openDeleteModal(data) {
        const form = document.getElementById('form-delete');
        if (form) form.action = data.delete_url;

        document.getElementById('delete-no-urut').textContent = data.no_urut;
        document.getElementById('delete-paslon-names').textContent = data.nama_ketua + ' & ' + data.nama_wakil;

        const warning = document.getElementById('delete-votes-warning');
        const votesCount = document.getElementById('delete-votes-count');
        if (data.votes_count > 0) {
            votesCount.textContent = data.votes_count;
            warning.style.display = 'block';
        } else {
            warning.style.display = 'none';
        }

        openModal('modal-delete');
    }
    </script>
</body>
</html>
