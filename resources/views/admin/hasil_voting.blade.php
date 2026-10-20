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
    <title>Hasil Perhitungan Suara (E-Voting) - Kelurahan Parit Mayor</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <style>
        :root {
            --hv-primary: #1a5c3a;
            --hv-primary-hover: #14482e;
            --hv-primary-soft: #eaf4ed;
            --hv-amber: #c8862d;
            --hv-amber-soft: #fef7ed;
            --hv-gold: #d97706;
            --hv-gold-soft: #fffbeb;
            --hv-bg: #f4f7f3;
            --hv-card-bg: #ffffff;
            --hv-border: #e2e8e3;
            --hv-border-light: #f0f4f1;
            --hv-text: #17251d;
            --hv-text-muted: #667085;
            --hv-danger: #d92d20;
            --hv-danger-soft: #fef3f2;
            --hv-success: #12b76a;
            --hv-success-soft: #ecfdf3;
            --hv-blue: #0284c7;
            --hv-blue-soft: #f0f9ff;
            --hv-purple: #7c3aed;
            --hv-purple-soft: #f5f3ff;
            --sb-width: 260px;
        }

        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: "Segoe UI", system-ui, -apple-system, BlinkMacSystemFont, "Roboto", sans-serif;
            background: var(--hv-bg);
            color: var(--hv-text);
            -webkit-font-smoothing: antialiased;
        }

        .sb-shell {
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            margin-left: 0;
            transition: margin-left 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        }

        @media (min-width: 769px) {
            .sb-shell { margin-left: var(--sb-width); }
            html.sb-collapsed .sb-shell { margin-left: 72px; }
        }

        /* Top Bar */
        .hv-topbar {
            position: sticky;
            top: 0;
            z-index: 40;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding: 14px 28px;
            background: #ffffff;
            border-bottom: 1px solid var(--hv-border);
            box-shadow: 0 1px 3px rgba(16, 24, 40, 0.04);
        }

        .hv-topbar-left {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .hv-breadcrumb {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            color: var(--hv-text-muted);
        }
        .hv-breadcrumb a {
            color: var(--hv-text-muted);
            text-decoration: none;
        }
        .hv-breadcrumb a:hover { color: var(--hv-primary); }
        .hv-breadcrumb-cur {
            color: var(--hv-primary);
            font-weight: 600;
        }

        .hv-topbar-right {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .hv-user-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 14px;
            background: #f8faf8;
            border: 1px solid var(--hv-border);
            border-radius: 999px;
            font-size: 13px;
            font-weight: 600;
            color: var(--hv-text);
        }
        .hv-user-role {
            padding: 2px 8px;
            background: var(--hv-primary-soft);
            color: var(--hv-primary);
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
        }

        /* Main Container */
        .hv-main {
            padding: 28px;
            max-width: 1400px;
            width: 100%;
            margin: 0 auto;
        }

        /* Header Hero & Executive Summary */
        .hv-hero {
            background: linear-gradient(135deg, #1a5c3a 0%, #12432b 100%);
            border-radius: 18px;
            padding: 30px 32px;
            color: #ffffff;
            margin-bottom: 24px;
            box-shadow: 0 8px 24px rgba(26, 92, 58, 0.16);
            position: relative;
            overflow: hidden;
        }
        .hv-hero::after {
            content: "";
            position: absolute;
            right: -60px;
            bottom: -60px;
            width: 260px;
            height: 260px;
            background: radial-gradient(circle, rgba(200, 134, 45, 0.25) 0%, rgba(255,255,255,0) 70%);
            border-radius: 50%;
            pointer-events: none;
        }

        .hv-hero-top {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 20px;
            margin-bottom: 24px;
        }

        .hv-hero-title h1 {
            margin: 0 0 6px 0;
            font-size: 26px;
            font-weight: 800;
            letter-spacing: -0.5px;
            color: #ffffff;
        }
        .hv-hero-title p {
            margin: 0;
            font-size: 14px;
            color: rgba(255, 255, 255, 0.85);
        }

        .hv-hero-status-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 7px 16px;
            border-radius: 999px;
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 0.3px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.12);
        }
        .status-live {
            background: #027a48;
            color: #ffffff;
            border: 1px solid rgba(255,255,255,0.3);
        }
        .status-live .pulse-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #32d583;
            box-shadow: 0 0 0 0 rgba(50, 213, 131, 0.7);
            animation: pulse 1.6s infinite;
        }
        .status-closed {
            background: #b54708;
            color: #ffffff;
        }
        .status-finished {
            background: #175cd3;
            color: #ffffff;
        }
        .status-scheduled {
            background: #6941c6;
            color: #ffffff;
        }
        /* Ringkasan multi-sesi di hero header */
        .hv-hero-sesi {
            display: inline-flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
            margin-left: 12px;
            vertical-align: middle;
        }
        .hv-sesi-chip {
            display: inline-flex;
            align-items: baseline;
            gap: 5px;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 11.5px;
            font-weight: 700;
            background: rgba(255, 255, 255, 0.14);
            border: 1px solid rgba(255, 255, 255, 0.28);
            color: #ffffff;
        }
        .hv-sesi-chip strong { font-size: 13px; }
        .hv-sesi-chip.is-aktif strong { color: #8ff0a8; }
        .hv-sesi-chip.is-terjadwal strong { color: #d6bbfb; }
        .hv-sesi-chip.is-selesai strong { color: #b2ddff; }
        .hv-sesi-manage {
            display: inline-flex;
            align-items: center;
            padding: 5px 12px;
            border-radius: 999px;
            background: #f5c518;
            color: #3d2e00;
            font-size: 11.5px;
            font-weight: 800;
            text-decoration: none;
        }
        .hv-sesi-manage:hover { filter: brightness(0.95); }

        @keyframes pulse {
            0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(50, 213, 131, 0.7); }
            70% { transform: scale(1); box-shadow: 0 0 0 8px rgba(50, 213, 131, 0); }
            100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(50, 213, 131, 0); }
        }

        /* Action Toolbar */
        .hv-hero-actions {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .hv-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 9px 16px;
            font-size: 13.5px;
            font-weight: 600;
            border-radius: 10px;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.15s ease;
            border: none;
            line-height: 1.2;
        }
        .hv-btn svg { width: 16px; height: 16px; stroke: currentColor; fill: none; stroke-width: 2; flex-shrink: 0; }

        .hv-btn-white {
            background: #ffffff;
            color: var(--hv-primary);
        }
        .hv-btn-white:hover {
            background: #f0fdf4;
            transform: translateY(-1px);
        }

        .hv-btn-ghost {
            background: rgba(255, 255, 255, 0.14);
            color: #ffffff;
            border: 1px solid rgba(255, 255, 255, 0.25);
        }
        .hv-btn-ghost:hover {
            background: rgba(255, 255, 255, 0.22);
            transform: translateY(-1px);
        }

        .hv-toggle-refresh {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 6px 14px;
            background: rgba(0, 0, 0, 0.2);
            border-radius: 999px;
            font-size: 12.5px;
            color: rgba(255, 255, 255, 0.95);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        .hv-switch {
            position: relative;
            display: inline-block;
            width: 36px;
            height: 20px;
            margin: 0;
        }
        .hv-switch input { opacity: 0; width: 0; height: 0; }
        .hv-slider {
            position: absolute;
            cursor: pointer;
            top: 0; left: 0; right: 0; bottom: 0;
            background-color: rgba(255,255,255,0.3);
            transition: .2s;
            border-radius: 20px;
        }
        .hv-slider:before {
            position: absolute;
            content: "";
            height: 14px;
            width: 14px;
            left: 3px;
            bottom: 3px;
            background-color: white;
            transition: .2s;
            border-radius: 50%;
        }
        .hv-switch input:checked + .hv-slider {
            background-color: #32d583;
        }
        .hv-switch input:checked + .hv-slider:before {
            transform: translateX(16px);
        }

        /* 4 Stat Summary Cards */
        .hv-stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 16px;
            margin-top: 20px;
        }

        .hv-stat-card {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(255, 255, 255, 0.18);
            border-radius: 14px;
            padding: 18px 20px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .hv-stat-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 8px;
        }
        .hv-stat-label {
            font-size: 13px;
            font-weight: 600;
            color: rgba(255, 255, 255, 0.85);
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }
        .hv-stat-icon {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            background: rgba(255, 255, 255, 0.16);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .hv-stat-icon svg { width: 18px; height: 18px; stroke: #fff; fill: none; stroke-width: 2; }
        .hv-stat-val {
            font-size: 28px;
            font-weight: 800;
            line-height: 1.1;
            color: #ffffff;
            margin-bottom: 6px;
        }
        .hv-stat-sub {
            font-size: 12px;
            color: rgba(255, 255, 255, 0.75);
            display: flex;
            align-items: center;
            gap: 6px;
        }

        /* Mini progress bar inside stat card */
        .hv-stat-progress-bar {
            width: 100%;
            height: 6px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 999px;
            overflow: hidden;
            margin-top: 6px;
        }
        .hv-stat-progress-fill {
            height: 100%;
            background: #32d583;
            border-radius: 999px;
            transition: width 0.4s ease;
        }

        /* Grid Content Sections */
        .hv-section {
            margin-bottom: 28px;
        }
        .hv-section-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 16px;
        }
        .hv-section-title {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 18px;
            font-weight: 700;
            color: var(--hv-text);
            margin: 0;
        }
        .hv-section-title svg {
            width: 22px;
            height: 22px;
            stroke: var(--hv-primary);
            fill: none;
            stroke-width: 2;
        }
        .hv-section-desc {
            font-size: 13px;
            color: var(--hv-text-muted);
            margin: 2px 0 0 0;
        }

        /* Candidate Cards Grid */
        .hv-kandidat-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(360px, 1fr));
            gap: 20px;
            margin-bottom: 24px;
        }

        .hv-kandidat-card {
            background: var(--hv-card-bg);
            border: 2px solid var(--hv-border);
            border-radius: 16px;
            padding: 24px;
            position: relative;
            box-shadow: 0 2px 6px rgba(0,0,0,0.03);
            transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .hv-kandidat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.06);
        }

        /* Highlight winner card */
        .hv-kandidat-card.is-winner {
            border-color: #f59e0b;
            box-shadow: 0 6px 20px rgba(245, 158, 11, 0.15);
            background: linear-gradient(180deg, #fffdfa 0%, #ffffff 100%);
        }

        .hv-winner-badge {
            position: absolute;
            top: -12px;
            right: 20px;
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            color: #ffffff;
            font-size: 11.5px;
            font-weight: 700;
            padding: 4px 14px;
            border-radius: 999px;
            box-shadow: 0 3px 8px rgba(217, 119, 6, 0.35);
            display: flex;
            align-items: center;
            gap: 6px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .hv-kandidat-head {
            display: flex;
            align-items: center;
            gap: 16px;
            margin-bottom: 18px;
        }

        .hv-no-urut-badge {
            flex-shrink: 0;
            width: 54px;
            height: 54px;
            border-radius: 14px;
            background: var(--hv-primary-soft);
            color: var(--hv-primary);
            border: 2px solid rgba(26, 92, 58, 0.2);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            line-height: 1;
        }
        .is-winner .hv-no-urut-badge {
            background: #fef3c7;
            color: #b45309;
            border-color: #f59e0b;
        }
        .hv-no-urut-num { font-size: 20px; }
        .hv-no-urut-label { font-size: 9px; text-transform: uppercase; letter-spacing: 0.5px; }

        .hv-kandidat-avatar {
            width: 58px;
            height: 58px;
            border-radius: 14px;
            object-fit: cover;
            border: 2px solid var(--hv-border);
            background: #eef2ef;
            flex-shrink: 0;
        }
        .hv-kandidat-avatar-placeholder {
            width: 58px;
            height: 58px;
            border-radius: 14px;
            background: #eef2ef;
            border: 2px solid var(--hv-border);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--hv-primary);
            font-weight: 700;
            font-size: 18px;
            flex-shrink: 0;
        }

        .hv-kandidat-names {
            flex: 1;
            min-width: 0;
        }
        .hv-kandidat-ketua {
            font-size: 16px;
            font-weight: 700;
            color: var(--hv-text);
            margin: 0 0 2px 0;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .hv-kandidat-wakil {
            font-size: 13.5px;
            color: var(--hv-text-muted);
            margin: 0;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* Voting percentage metrics */
        .hv-kandidat-metric {
            background: #f8faf8;
            border: 1px solid var(--hv-border);
            border-radius: 12px;
            padding: 14px 16px;
            margin-bottom: 14px;
        }
        .hv-metric-top {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            margin-bottom: 8px;
        }
        .hv-metric-votes {
            font-size: 24px;
            font-weight: 800;
            color: var(--hv-text);
        }
        .hv-metric-votes small {
            font-size: 13px;
            font-weight: 600;
            color: var(--hv-text-muted);
            margin-left: 4px;
        }
        .hv-metric-pct {
            font-size: 22px;
            font-weight: 800;
            color: var(--hv-primary);
        }
        .is-winner .hv-metric-pct {
            color: #d97706;
        }

        .hv-progress-wrap {
            width: 100%;
            height: 10px;
            background: #e2e8e3;
            border-radius: 999px;
            overflow: hidden;
        }
        .hv-progress-fill {
            height: 100%;
            background: var(--hv-primary);
            border-radius: 999px;
            transition: width 0.6s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .is-winner .hv-progress-fill {
            background: linear-gradient(90deg, #f59e0b 0%, #d97706 100%);
        }

        /* Visi misi accordion */
        .hv-kandidat-footer {
            border-top: 1px solid var(--hv-border-light);
            padding-top: 12px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .hv-btn-visimisi {
            background: transparent;
            border: none;
            color: var(--hv-primary);
            font-size: 12.5px;
            font-weight: 600;
            cursor: pointer;
            padding: 4px 6px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        .hv-btn-visimisi:hover { text-decoration: underline; }
        .hv-visimisi-panel {
            display: none;
            padding: 12px;
            background: #fcfdfc;
            border-radius: 8px;
            border: 1px dashed var(--hv-border);
            font-size: 12px;
            color: #475467;
            margin-top: 10px;
            line-height: 1.5;
            white-space: pre-line;
        }

        /* Visual Bar Chart & Comparison Section */
        .hv-chart-card {
            background: var(--hv-card-bg);
            border: 1px solid var(--hv-border);
            border-radius: 16px;
            padding: 24px;
            margin-bottom: 24px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.02);
        }

        .hv-bars-list {
            display: flex;
            flex-direction: column;
            gap: 18px;
            margin-top: 16px;
        }
        .hv-bar-item {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        .hv-bar-label-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 13.5px;
        }
        .hv-bar-title {
            font-weight: 700;
            color: var(--hv-text);
        }
        .hv-bar-score {
            font-weight: 700;
            color: var(--hv-text);
        }
        .hv-bar-track {
            position: relative;
            height: 28px;
            background: #eef2ef;
            border-radius: 8px;
            overflow: hidden;
            display: flex;
            align-items: center;
        }
        .hv-bar-fill {
            height: 100%;
            background: var(--hv-primary);
            border-radius: 8px 0 0 8px;
            display: flex;
            align-items: center;
            justify-content: flex-end;
            padding-right: 12px;
            color: #ffffff;
            font-size: 12px;
            font-weight: 700;
            transition: width 0.6s ease;
        }
        .hv-bar-fill.gold {
            background: linear-gradient(90deg, #f59e0b 0%, #d97706 100%);
        }
        .hv-bar-fill.blue {
            background: linear-gradient(90deg, #0ea5e9 0%, #0284c7 100%);
        }
        .hv-bar-fill.purple {
            background: linear-gradient(90deg, #8b5cf6 0%, #7c3aed 100%);
        }

        /* Table & Breakdown Wilayah */
        .hv-table-card {
            background: var(--hv-card-bg);
            border: 1px solid var(--hv-border);
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0,0,0,0.02);
            margin-bottom: 24px;
        }

        .hv-table-toolbar {
            padding: 16px 22px;
            background: #ffffff;
            border-bottom: 1px solid var(--hv-border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
        }

        .hv-filter-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .hv-filter-label {
            font-size: 13px;
            font-weight: 600;
            color: var(--hv-text-muted);
        }
        .hv-select {
            padding: 7px 12px;
            border-radius: 8px;
            border: 1px solid var(--hv-border);
            font-size: 13px;
            background: #fff;
            color: var(--hv-text);
            cursor: pointer;
        }

        .hv-table-responsive {
            width: 100%;
            overflow-x: auto;
        }

        .hv-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
            text-align: left;
        }
        .hv-table th {
            background: #f8faf8;
            color: #475467;
            font-weight: 700;
            padding: 12px 18px;
            border-bottom: 1px solid var(--hv-border);
            white-space: nowrap;
        }
        .hv-table td {
            padding: 13px 18px;
            border-bottom: 1px solid var(--hv-border-light);
            color: var(--hv-text);
            vertical-align: middle;
        }
        .hv-table tr:hover td {
            background: #fbfdfb;
        }
        .hv-table tr:last-child td {
            border-bottom: none;
        }

        .hv-badge-lead {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 4px 10px;
            background: var(--hv-amber-soft);
            color: #b45309;
            border: 1px solid rgba(217, 119, 6, 0.2);
            border-radius: 999px;
            font-size: 11.5px;
            font-weight: 700;
        }

        /* Hourly Activity & RW Summary Grid */
        .hv-two-col {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(420px, 1fr));
            gap: 20px;
            margin-bottom: 24px;
        }

        /* Hourly timeline chart */
        .hv-hourly-chart {
            display: flex;
            align-items: flex-end;
            gap: 8px;
            height: 160px;
            padding-top: 24px;
            border-bottom: 2px solid var(--hv-border);
            margin-top: 14px;
        }
        .hv-hourly-col {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            height: 100%;
            justify-content: flex-end;
            position: relative;
        }
        .hv-hourly-bar {
            width: 100%;
            background: var(--hv-primary);
            border-radius: 4px 4px 0 0;
            min-height: 4px;
            transition: height 0.4s ease;
        }
        .hv-hourly-bar:hover {
            background: var(--hv-amber);
        }
        .hv-hourly-val {
            font-size: 10.5px;
            font-weight: 700;
            color: var(--hv-text);
            margin-bottom: 4px;
        }
        .hv-hourly-label {
            font-size: 11px;
            color: var(--hv-text-muted);
            margin-top: 6px;
        }

        /* Audit & Cryptographic Transparency Box */
        .hv-audit-card {
            background: #111827;
            color: #f9fafb;
            border-radius: 16px;
            padding: 24px;
            margin-bottom: 30px;
            box-shadow: 0 4px 16px rgba(17, 24, 39, 0.12);
        }
        .hv-audit-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 18px;
            border-bottom: 1px solid rgba(255,255,255,0.12);
            padding-bottom: 14px;
        }
        .hv-audit-title {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 16px;
            font-weight: 700;
            color: #f9fafb;
        }
        .hv-audit-title svg { width: 20px; height: 20px; stroke: #34d399; fill: none; stroke-width: 2; }
        .hv-audit-verified-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 12px;
            background: rgba(16, 185, 129, 0.15);
            border: 1px solid #10b981;
            color: #34d399;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
        }

        .hv-audit-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 18px;
        }
        .hv-audit-item label {
            display: block;
            font-size: 11.5px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #9ca3af;
            margin-bottom: 4px;
        }
        .hv-hash-box {
            display: flex;
            align-items: center;
            gap: 8px;
            background: #1f2937;
            padding: 8px 12px;
            border-radius: 8px;
            border: 1px solid #374151;
            font-family: monospace;
            font-size: 12px;
            color: #6ee7b7;
            word-break: break-all;
        }
        .hv-btn-copy-hash {
            background: transparent;
            border: none;
            color: #9ca3af;
            cursor: pointer;
            padding: 4px;
            display: inline-flex;
            align-items: center;
            flex-shrink: 0;
        }
        .hv-btn-copy-hash:hover { color: #ffffff; }

        /* Toast notification */
        .hv-toast {
            position: fixed;
            bottom: 24px;
            right: 24px;
            background: #111827;
            color: #fff;
            padding: 12px 20px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
            box-shadow: 0 6px 20px rgba(0,0,0,0.25);
            z-index: 1000;
            display: none;
            align-items: center;
            gap: 10px;
        }
        .hv-toast.show { display: flex; animation: toastIn 0.3s ease; }
        @keyframes toastIn { from { transform: translateY(20px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }

        /* Print Header & Berita Acara Footer */
        .hv-print-header, .hv-print-footer { display: none; }

        /* Print Media Styles */
        @media print {
            body { background: #ffffff !important; color: #000000 !important; font-size: 11pt; }
            .sb-sidebar, .sb-hamburger, .sb-backdrop, .hv-topbar, .hv-hero-actions, .hv-table-toolbar,
            .hv-btn-visimisi, .hv-toast, .hv-btn-copy-hash, .hv-toggle-refresh, .hv-btn {
                display: none !important;
            }
            .sb-shell { margin: 0 !important; }
            .hv-main { padding: 0 !important; max-width: none !important; }
            .hv-hero {
                background: none !important;
                color: #000 !important;
                padding: 0 !important;
                margin-bottom: 16px !important;
                box-shadow: none !important;
            }
            .hv-hero h1 { color: #000 !important; font-size: 18pt !important; text-align: center; }
            .hv-hero p { color: #333 !important; text-align: center; }
            .hv-stat-card {
                background: none !important;
                border: 1px solid #ccc !important;
                color: #000 !important;
            }
            .hv-stat-label, .hv-stat-val, .hv-stat-sub { color: #000 !important; }
            .hv-stat-icon { display: none !important; }
            .hv-kandidat-card {
                border: 1px solid #000 !important;
                box-shadow: none !important;
                page-break-inside: avoid;
            }
            .hv-audit-card {
                background: #f9f9f9 !important;
                color: #000 !important;
                border: 1px solid #ccc !important;
            }
            .hv-audit-title, .hv-audit-item label, .hv-hash-box { color: #000 !important; background: none !important; }
            .hv-table th { background: #f0f0f0 !important; color: #000 !important; border: 1px solid #000 !important; }
            .hv-table td { border: 1px solid #000 !important; color: #000 !important; }
            
            /* Print Official Kop Surat */
            .hv-print-header {
                display: block !important;
                text-align: center;
                border-bottom: 3px double #000;
                padding-bottom: 14px;
                margin-bottom: 20px;
            }
            .hv-print-header h2 { margin: 0; font-size: 14pt; font-weight: 800; text-transform: uppercase; }
            .hv-print-header h3 { margin: 2px 0; font-size: 13pt; font-weight: 700; text-transform: uppercase; }
            .hv-print-header p { margin: 2px 0; font-size: 9pt; }

            /* Print Signature Footer */
            .hv-print-footer {
                display: block !important;
                margin-top: 40px;
                page-break-inside: avoid;
            }
            .hv-sign-grid {
                display: grid;
                grid-template-columns: 1fr 1fr 1fr;
                gap: 20px;
                text-align: center;
                margin-top: 30px;
            }
            .hv-sign-box {
                display: flex;
                flex-direction: column;
                justify-content: space-between;
                min-height: 140px;
            }
            .hv-sign-role { font-weight: 600; font-size: 10pt; }
            .hv-sign-name { font-weight: 700; text-decoration: underline; font-size: 10pt; }
            .hv-sign-nip { font-size: 9pt; color: #555; }
        }
    </style>
</head>
<body>
    <!-- Sidebar Partial -->
    <?php echo view('sidebar', ['role' => $currentRole])->render(); ?>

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

