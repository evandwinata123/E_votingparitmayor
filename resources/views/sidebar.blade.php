<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/**
 * Shared collapsible sidebar for the admin and super admin dashboards.
 *
 * @var string|null $role The role whose menu should be rendered ('admin' or 'superadmin').
 */
$sidebarRole = $role ?? Auth::user()?->role ?? 'admin';

if (! in_array($sidebarRole, ['admin', 'superadmin'], true)) {
    $sidebarRole = 'admin';
}

$isSuperAdmin = $sidebarRole === 'superadmin';
$sidebarRoleLabel = $isSuperAdmin ? 'Super Admin' : 'Admin';
$currentPath = request()->path();

/**
 * Logo gambar. Letakkan file di: public/images/logo.png
 * (ganti nama/ekstensi di sini jika berbeda, misalnya logo.svg).
 * Jika file tidak ditemukan, tampil inisial "EV" sebagai cadangan.
 */
$logoPath = 'images/logoparma.png';
$hasLogo = file_exists(public_path($logoPath));

$sidebarUser = Auth::user();
$sidebarUserName = $sidebarUser->name ?? $sidebarUser->nama ?? 'Pengguna';
$sidebarUserInitial = mb_strtoupper(mb_substr($sidebarUserName, 0, 1));

/**
 * Menu entries for each sidebar role.
 *
 * @var array<string, array<int, array{label: string, icon: string, route: string, path: string}>>
 */
$sidebarMenus = [
    'admin' => [
        ['label' => 'Dashboard', 'icon' => 'grid', 'route' => 'admin.dashboard', 'path' => 'admin/dashboard'],
        ['label' => 'Kelola Pemilihan', 'icon' => 'clock', 'route' => 'admin.kelola-pemilihan', 'path' => 'admin/kelola-pemilihan'],
        ['label' => 'Kelola Warga', 'icon' => 'users', 'route' => 'admin.kelola-warga', 'path' => 'admin/kelola-warga'],
        ['label' => 'Kelola Calon', 'icon' => 'star', 'route' => 'admin.kelola-calon', 'path' => 'admin/kelola-calon'],
        ['label' => 'Hasil Voting', 'icon' => 'check', 'route' => 'admin.hasil-voting', 'path' => 'admin/hasil-voting'],
        ['label' => 'Profil Saya', 'icon' => 'user', 'route' => 'admin.profile', 'path' => 'admin/profile'],
    ],
    'superadmin' => [
        ['label' => 'Dashboard', 'icon' => 'grid', 'route' => 'superadmin.dashboard', 'path' => 'superadmin/dashboard'],
        ['label' => 'Kelola Admin', 'icon' => 'shield', 'route' => 'superadmin.kelola-admin', 'path' => 'superadmin/kelola-admin'],
        ['label' => 'Kelola Pemilihan', 'icon' => 'clock', 'route' => 'admin.kelola-pemilihan', 'path' => 'admin/kelola-pemilihan'],
        ['label' => 'Hasil Voting', 'icon' => 'check', 'route' => 'admin.hasil-voting', 'path' => 'admin/hasil-voting'],
        ['label' => 'Verifikasi', 'icon' => 'verify', 'route' => 'superadmin.verifikasi', 'path' => 'superadmin/verifikasi'],
        ['label' => 'Profil Saya', 'icon' => 'user', 'route' => 'superadmin.profile', 'path' => 'superadmin/profile'],
    ],
];

/**
 * Inner SVG markup for each menu icon.
 *
 * @var array<string, string>
 */
$sidebarIcons = [
    'grid' => '<rect x="3.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="3.5" width="7" height="7" rx="1.5"/>'
        .'<rect x="3.5" y="13.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="13.5" width="7" height="7" rx="1.5"/>',
    'clock' => '<circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 15 15"/>',
    'users' => '<path d="M15.5 19.5v-1.5a3.5 3.5 0 0 0-3.5-3.5h-4a3.5 3.5 0 0 0-3.5 3.5v1.5"/>'
        .'<circle cx="10" cy="7.5" r="3.5"/><path d="M17 14.6a3.5 3.5 0 0 1 3 3.4v1.5"/>'
        .'<path d="M15.5 4.4a3.5 3.5 0 0 1 0 6.2"/>',
    'star' => '<path d="M12 3.8l2.5 5 5.6.8-4 4 .9 5.6-5-2.6-5 2.6.9-5.6-4-4 5.6-.8z"/>',
    'chart' => '<path d="M3.5 20.5h17"/><rect x="5.5" y="11.5" width="3.5" height="9" rx="1"/>'
        .'<rect x="11" y="7" width="3.5" height="13.5" rx="1"/><rect x="16.5" y="14.5" width="3.5" height="6" rx="1"/>',
    'check' => '<rect x="4" y="4" width="16" height="16" rx="3.5"/><path d="M8.2 12.2l2.6 2.6 5.2-5.4"/>',
    'shield' => '<path d="M12 3.6l7 2.7v5.1c0 4.2-2.8 7.8-7 9-4.2-1.2-7-4.8-7-9V6.3z"/>'
        .'<path d="M9.2 11.9l2 2 3.6-3.8"/>',
    'verify' => '<circle cx="12" cy="12" r="8.5"/><path d="M8.5 12.2l2.4 2.4 4.6-5"/>',
    'user' => '<circle cx="12" cy="8" r="3.6"/><path d="M5 19.5v-1a6.5 6.5 0 0 1 13 0v1"/>',
    'logout' => '<path d="M9 20H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h3"/><path d="M16 16l4-4-4-4"/><path d="M20 12H9"/>',
];
?>
<script>
    (function () {
        try {
            if (window.matchMedia('(min-width: 769px)').matches
                && window.localStorage.getItem('evoting.sidebar.collapsed') === '1') {
                document.documentElement.classList.add('sb-collapsed');
            }
        } catch (error) {}
    })();
</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
    :root {
        --sb-width: 264px;
        --sb-width-collapsed: 78px;
        --sb-gold: #e0a93f;
        --sb-gold-soft: rgba(224, 169, 63, 0.2);
        --sb-text: rgba(255, 255, 255, 0.78);
    }

    .sb-sidebar {
        position: fixed;
        top: 0;
        left: 0;
        bottom: 0;
        z-index: 50;
        display: flex;
        flex-direction: column;
        width: var(--sb-width);
        overflow: visible;
        color: #fff;
        font-family: "Plus Jakarta Sans", "Segoe UI", system-ui, sans-serif;
        background:
            radial-gradient(120% 60% at 0% 0%, rgba(224, 169, 63, 0.14), transparent 55%),
            linear-gradient(180deg, #1b6b44 0%, #14513a 55%, #0f3d2b 100%);
        box-shadow: 4px 0 24px rgba(10, 35, 24, 0.22);
        transform: translateX(-100%);
        transition: transform 0.25s cubic-bezier(0.4, 0, 0.2, 1), width 0.25s cubic-bezier(0.4, 0, 0.2, 1);
    }

    /* Pola garis halus di dasar sidebar */
    .sb-sidebar::before {
        content: "";
        position: absolute;
        inset: 0;
        pointer-events: none;
        background-image: repeating-linear-gradient(135deg, rgba(255, 255, 255, 0.035) 0 1px, transparent 1px 14px);
        mask-image: linear-gradient(180deg, transparent 0%, #000 60%);
        -webkit-mask-image: linear-gradient(180deg, transparent 0%, #000 60%);
    }

    .sb-sidebar.sb--superadmin {
        background:
            radial-gradient(120% 60% at 0% 0%, rgba(224, 169, 63, 0.16), transparent 55%),
            linear-gradient(180deg, #145236 0%, #0f3f2b 55%, #0a2c1e 100%);
    }

    .sb-sidebar > * {
        position: relative;
    }

    html.sb-open .sb-sidebar {
        transform: translateX(0);
    }

    /* ---------- Brand ---------- */
    .sb-brand {
        display: flex;
        align-items: center;
        gap: 12px;
        height: 84px;
        padding: 0 18px;
        border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        overflow: hidden;
        flex-shrink: 0;
    }

    .sb-logo {
        display: flex;
        flex: 0 0 46px;
        align-items: center;
        justify-content: center;
        width: 46px;
        height: 46px;
        border-radius: 50%;
        
        color: #14513a;
        font-size: 15px;
        font-weight: 700;
        overflow: hidden;
        box-shadow: 0 0 0 2px var(--sb-gold), 0 4px 12px rgba(0, 0, 0, 0.25);
    }

    .sb-logo img {
        display: block;
        width: 100%;
        height: 100%;
        
        object-fit: contain;
    }

    .sb-brand-text {
        display: flex;
        flex-direction: column;
        min-width: 0;
        line-height: 1.3;
        white-space: nowrap;
    }

    .sb-brand-text strong {
        font-size: 16px;
        font-weight: 700;
        letter-spacing: 0.2px;
    }

    .sb-brand-text span {
        font-size: 11.5px;
        color: rgba(255, 255, 255, 0.68);
    }

    /* ---------- Toggle (desktop) ---------- */
    .sb-toggle {
        position: absolute;
        top: 29px;
        right: -13px;
        z-index: 100;
        display: flex;
        align-items: center;
        justify-content: center;
        width: 26px;
        height: 26px;
        padding: 0;
        border: 2px solid var(--sb-gold);
        border-radius: 50%;
        background: #fff;
        color: #14513a;
        cursor: pointer;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.22);
        transition: background 0.15s ease, transform 0.2s ease;
    }

    .sb-toggle:hover {
        background: #fff7e6;
        transform: scale(1.1);
    }

    .sb-toggle svg {
        width: 14px;
        height: 14px;
        fill: none;
        stroke: currentColor;
        stroke-width: 2.5;
        stroke-linecap: round;
        stroke-linejoin: round;
        transition: transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
    }

    /* ---------- Menu ---------- */
    .sb-menu {
        flex: 1;
        padding: 20px 12px;
        overflow-y: auto;
        overflow-x: hidden;
        scrollbar-width: thin;
        scrollbar-color: rgba(255, 255, 255, 0.25) transparent;
    }

    .sb-section {
        margin: 0 12px 12px;
        font-size: 11px;
        font-weight: 600;
        letter-spacing: 0.06em;
        color: rgba(255, 255, 255, 0.5);
        white-space: nowrap;
    }

    .sb-nav {
        display: flex;
        flex-direction: column;
        gap: 4px;
        margin: 0;
        padding: 0;
        list-style: none;
    }

    .sb-link {
        position: relative;
        display: flex;
        align-items: center;
        gap: 13px;
        height: 46px;
        padding: 0 14px;
        border-radius: 12px;
        color: var(--sb-text);
        font-size: 14px;
        font-weight: 500;
        text-decoration: none;
        white-space: nowrap;
        transition: background 0.18s ease, color 0.18s ease, padding-left 0.18s ease;
    }

    .sb-link:hover {
        background: rgba(255, 255, 255, 0.09);
        color: #fff;
        padding-left: 17px;
    }

    .sb-link:focus-visible,
    .sb-toggle:focus-visible,
    .sb-hamburger:focus-visible,
    .sb-logout:focus-visible {
        outline: 2px solid var(--sb-gold);
        outline-offset: 2px;
    }

    .sb-link.is-active {
        background: linear-gradient(90deg, var(--sb-gold-soft), rgba(255, 255, 255, 0.05));
        color: #fff;
        font-weight: 600;
        padding-left: 14px;
    }

    /* Penanda aktif di tepi kiri sidebar */
    .sb-link.is-active::before {
        content: "";
        position: absolute;
        left: -12px;
        top: 9px;
        bottom: 9px;
        width: 4px;
        border-radius: 0 4px 4px 0;
        background: var(--sb-gold);
    }

    .sb-link.is-active .sb-icon {
        color: var(--sb-gold);
    }

    .sb-link.is-disabled {
        opacity: 0.45;
        cursor: not-allowed;
    }

    .sb-link.is-disabled:hover {
        background: transparent;
        padding-left: 14px;
    }

    .sb-icon {
        display: flex;
        flex: 0 0 22px;
        align-items: center;
        justify-content: center;
        transition: color 0.18s ease;
    }

    .sb-icon svg {
        width: 21px;
        height: 21px;
        fill: none;
        stroke: currentColor;
        stroke-width: 1.8;
        stroke-linecap: round;
        stroke-linejoin: round;
    }

    .sb-label {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    /* ---------- Footer (profil pengguna) ---------- */
    .sb-footer {
        display: flex;
        align-items: center;
        gap: 11px;
        margin: 0 12px 14px;
        padding: 12px;
        border: 1px solid rgba(255, 255, 255, 0.1);
        border-radius: 14px;
        background: rgba(0, 0, 0, 0.16);
        flex-shrink: 0;
    }

    .sb-avatar {
        display: flex;
        flex: 0 0 38px;
        align-items: center;
        justify-content: center;
        width: 38px;
        height: 38px;
        border-radius: 50%;
        background: var(--sb-gold);
        color: #14301f;
        font-size: 15px;
        font-weight: 700;
    }

    .sb-user {
        display: flex;
        flex-direction: column;
        flex: 1;
        min-width: 0;
        line-height: 1.3;
    }

    .sb-user strong {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        font-size: 13px;
        font-weight: 600;
    }

    .sb-user span {
        font-size: 11.5px;
        color: var(--sb-gold);
    }

    .sb-logout-form {
        margin: 0;
    }

    .sb-logout {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 34px;
        height: 34px;
        padding: 0;
        border: 0;
        border-radius: 9px;
        background: transparent;
        color: rgba(255, 255, 255, 0.7);
        cursor: pointer;
        transition: background 0.15s ease, color 0.15s ease;
    }

    .sb-logout:hover {
        background: rgba(255, 255, 255, 0.12);
        color: #fff;
    }

    .sb-logout svg {
        width: 19px;
        height: 19px;
        fill: none;
        stroke: currentColor;
        stroke-width: 1.8;
        stroke-linecap: round;
        stroke-linejoin: round;
    }

    /* ---------- Shell & backdrop ---------- */
    .sb-shell {
        min-height: 100vh;
        transition: margin-left 0.25s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .sb-backdrop {
        position: fixed;
        inset: 0;
        z-index: 45;
        background: rgba(10, 28, 20, 0.55);
        backdrop-filter: blur(2px);
        opacity: 0;
        visibility: hidden;
        transition: opacity 0.2s ease, visibility 0.2s ease;
    }

    html.sb-open .sb-backdrop {
        opacity: 1;
        visibility: visible;
    }

    /* Tombol hamburger untuk HP.
       z-index di atas topbar halaman (40) dan backdrop (45), di bawah sidebar (50). */
    .sb-hamburger {
        position: fixed;
        top: 14px;
        left: 12px;
        z-index: 48;
        display: none;
        align-items: center;
        justify-content: center;
        width: 40px;
        height: 40px;
        padding: 0;
        border: 1px solid #d0d5dd;
        border-radius: 12px;
        background: #fff;
        color: #14513a;
        cursor: pointer;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.18);
        transition: transform 0.2s ease, opacity 0.2s ease;
    }

    .sb-hamburger svg {
        width: 20px;
        height: 20px;
        fill: none;
        stroke: currentColor;
        stroke-width: 2;
        stroke-linecap: round;
        stroke-linejoin: round;
    }

    /* ---------- HP (<= 768px) ---------- */
    @media (max-width: 768px) {
        .sb-hamburger {
            display: flex;
        }

        .sb-toggle {
            display: none !important;
        }

        html.sb-open .sb-hamburger {
            opacity: 0;
            pointer-events: none;
        }

        .sb-shell header {
            padding-left: 60px;
        }
    }

    /* ---------- Desktop (>= 769px) ---------- */
    @media (min-width: 769px) {
        html.sb-collapsed {
            --sb-width: var(--sb-width-collapsed);
        }

        .sb-sidebar {
            width: var(--sb-width);
            transform: none;
        }

        .sb-shell {
            margin-left: var(--sb-width);
        }

        .sb-backdrop,
        .sb-hamburger {
            display: none !important;
        }

        html.sb-collapsed .sb-brand {
            padding: 0;
            justify-content: center;
        }

        html.sb-collapsed .sb-brand-text,
        html.sb-collapsed .sb-section,
        html.sb-collapsed .sb-label,
        html.sb-collapsed .sb-user,
        html.sb-collapsed .sb-logout-form {
            display: none;
        }

        /* overflow dibuka agar tooltip tidak terpotong */
        html.sb-collapsed .sb-menu {
            padding: 20px 10px;
            overflow: visible;
        }

        html.sb-collapsed .sb-link {
            justify-content: center;
            padding: 0;
            gap: 0;
        }

        html.sb-collapsed .sb-link:hover {
            padding-left: 0;
        }

        html.sb-collapsed .sb-link.is-active::before {
            left: -10px;
        }

        html.sb-collapsed .sb-footer {
            justify-content: center;
            margin: 0 10px 14px;
            padding: 8px 0;
        }

        html.sb-collapsed .sb-toggle svg {
            transform: rotate(180deg);
        }

        /* Tooltip nama menu saat sidebar diperkecil */
        html.sb-collapsed .sb-link::after {
            content: attr(data-label);
            position: absolute;
            left: calc(100% + 16px);
            top: 50%;
            padding: 6px 11px;
            border-radius: 8px;
            background: #0c2a1c;
            color: #fff;
            font-size: 12.5px;
            font-weight: 500;
            pointer-events: none;
            opacity: 0;
            transform: translate(-6px, -50%);
            transition: opacity 0.15s ease, transform 0.15s ease;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.25);
        }

        html.sb-collapsed .sb-link:hover::after,
        html.sb-collapsed .sb-link:focus-visible::after {
            opacity: 1;
            transform: translate(0, -50%);
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .sb-sidebar,
        .sb-shell,
        .sb-link,
        .sb-toggle,
        .sb-toggle svg,
        .sb-backdrop {
            transition: none;
        }
    }
</style>

<div class="sb-backdrop" id="sb-backdrop"></div>

<button
    type="button"
    class="sb-hamburger"
    id="sb-hamburger"
    aria-label="Buka menu navigasi"
    aria-controls="sb-sidebar"
    aria-expanded="false"
>
    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16"/><path d="M4 12h16"/><path d="M4 17h16"/></svg>
</button>

<aside class="sb-sidebar<?php echo $isSuperAdmin ? ' sb--superadmin' : ''; ?>" id="sb-sidebar">
    <div class="sb-brand">
        <span class="sb-logo" aria-hidden="true">
    <?php if ($hasLogo) { ?>
        <img src="<?php echo asset($logoPath); ?>" alt="Logo E-Voting">
    <?php } else { ?>
        EV
    <?php } ?>
</span>
        <span class="sb-brand-text">
            <strong>E-Voting</strong>
            <span>Kelurahan Parit Mayor</span>
        </span>
    </div>

    <button
        type="button"
        class="sb-toggle"
        id="sb-collapse"
        aria-expanded="true"
        aria-label="Perkecil sidebar"
        title="Perkecil sidebar"
    >
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14.5 6.5L9 12l5.5 5.5"/></svg>
    </button>

    <div class="sb-menu">
        <p class="sb-section">Menu <?php echo htmlspecialchars($sidebarRoleLabel); ?></p>
        <nav aria-label="Menu <?php echo htmlspecialchars($sidebarRoleLabel); ?>">
            <ul class="sb-nav">
                <?php foreach ($sidebarMenus[$sidebarRole] as $sidebarItem) {
                    $isActiveItem = $currentPath === $sidebarItem['path'];
                    $itemHref = Route::has($sidebarItem['route']) ? route($sidebarItem['route']) : null;
                    $itemLabel = htmlspecialchars($sidebarItem['label']);
                    ?>
                    <li>
                        <?php if ($itemHref !== null) { ?>
                            <a
                                class="sb-link<?php echo $isActiveItem ? ' is-active' : ''; ?>"
                                href="<?php echo $itemHref; ?>"
                                data-label="<?php echo $itemLabel; ?>"
                                aria-label="<?php echo $itemLabel; ?>"
                                <?php echo $isActiveItem ? 'aria-current="page"' : ''; ?>
                            >
                                <span class="sb-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><?php echo $sidebarIcons[$sidebarItem['icon']]; ?></svg></span>
                                <span class="sb-label"><?php echo $itemLabel; ?></span>
                            </a>
                        <?php } else { ?>
                            <span class="sb-link is-disabled" data-label="<?php echo $itemLabel; ?>" title="Halaman belum tersedia" aria-disabled="true">
                                <span class="sb-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><?php echo $sidebarIcons[$sidebarItem['icon']]; ?></svg></span>
                                <span class="sb-label"><?php echo $itemLabel; ?></span>
                            </span>
                        <?php } ?>
                    </li>
                <?php } ?>
            </ul>
        </nav>
    </div>

    <?php if ($sidebarUser) { ?>
        <div class="sb-footer">
            <span class="sb-avatar" aria-hidden="true"><?php echo htmlspecialchars($sidebarUserInitial); ?></span>
            <span class="sb-user">
                <strong><?php echo htmlspecialchars($sidebarUserName); ?></strong>
                <span><?php echo htmlspecialchars($sidebarRoleLabel); ?></span>
            </span>
            <?php if (Route::has('logout')) { ?>
                <form class="sb-logout-form" method="POST" action="<?php echo route('logout'); ?>">
                    <?php echo csrf_field(); ?>
                    <button type="submit" class="sb-logout" aria-label="Keluar" title="Keluar">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><?php echo $sidebarIcons['logout']; ?></svg>
                    </button>
                </form>
            <?php } ?>
        </div>
    <?php } ?>
</aside>

<script>
    (function () {
        var root = document.documentElement;
        var collapseButton = document.getElementById('sb-collapse');
        var menuButton = document.getElementById('sb-hamburger');
        var backdrop = document.getElementById('sb-backdrop');
        var storageKey = 'evoting.sidebar.collapsed';

        var isDesktop = function () {
            return window.matchMedia('(min-width: 769px)').matches;
        };

        var syncToggle = function () {
            if (!collapseButton) {
                return;
            }

            var isCollapsed = root.classList.contains('sb-collapsed');
            var label = isCollapsed ? 'Perbesar sidebar' : 'Perkecil sidebar';

            collapseButton.setAttribute('aria-expanded', isCollapsed ? 'false' : 'true');
            collapseButton.setAttribute('aria-label', label);
            collapseButton.setAttribute('title', label);
        };

        var setMenuOpen = function (isOpen) {
            root.classList.toggle('sb-open', isOpen);

            if (menuButton) {
                menuButton.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            }
        };

        if (collapseButton) {
            collapseButton.addEventListener('click', function () {
                if (!isDesktop()) {
                    setMenuOpen(false);
                    return;
                }

                var isCollapsed = root.classList.toggle('sb-collapsed');

                try {
                    window.localStorage.setItem(storageKey, isCollapsed ? '1' : '0');
                } catch (error) {}

                syncToggle();
            });
        }

        if (menuButton) {
            menuButton.addEventListener('click', function () {
                setMenuOpen(!root.classList.contains('sb-open'));
            });
        }

        if (backdrop) {
            backdrop.addEventListener('click', function () {
                setMenuOpen(false);
            });
        }

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                setMenuOpen(false);
            }
        });

        syncToggle();
    })();
</script>