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
    ],
    'superadmin' => [
        ['label' => 'Dashboard', 'icon' => 'grid', 'route' => 'superadmin.dashboard', 'path' => 'superadmin/dashboard'],
        ['label' => 'Kelola Admin', 'icon' => 'shield', 'route' => 'superadmin.kelola-admin', 'path' => 'superadmin/kelola-admin'],
        ['label' => 'Kelola Pemilihan', 'icon' => 'clock', 'route' => 'admin.kelola-pemilihan', 'path' => 'admin/kelola-pemilihan'],
        ['label' => 'Hasil Voting', 'icon' => 'check', 'route' => 'admin.hasil-voting', 'path' => 'admin/hasil-voting'],
        ['label' => 'Verifikasi', 'icon' => 'verify', 'route' => 'superadmin.verifikasi', 'path' => 'superadmin/verifikasi'],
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
<style>
    :root {
        --sb-width: 250px;
        --sb-width-collapsed: 74px;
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
        background: #1a5c3a;
        color: #fff;
        font-family: "Segoe UI", system-ui, sans-serif;
        box-shadow: 3px 0 14px rgba(15, 40, 30, 0.16);
        transform: translateX(-100%);
        transition: transform 0.25s cubic-bezier(0.4, 0, 0.2, 1), width 0.25s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .sb-sidebar.sb--superadmin {
        background: #12432b;
    }

    html.sb-open .sb-sidebar {
        transform: translateX(0);
    }

    .sb-brand {
        position: relative;
        display: flex;
        align-items: center;
        gap: 12px;
        height: 72px;
        padding: 0 18px;
        border-bottom: 1px solid rgba(255, 255, 255, 0.12);
        overflow: hidden;
        flex-shrink: 0;
    }

    .sb-logo {
        display: flex;
        flex: 0 0 38px;
        align-items: center;
        justify-content: center;
        width: 38px;
        height: 38px;
        border-radius: 10px;
        background: #c8862d;
        color: #fff;
        font-size: 15px;
        font-weight: 700;
        letter-spacing: 0.5px;
        box-shadow: 0 2px 6px rgba(0,0,0,0.15);
    }

    .sb-brand-text {
        display: flex;
        flex-direction: column;
        min-width: 0;
        line-height: 1.25;
        white-space: nowrap;
    }

    .sb-brand-text strong {
        font-size: 15px;
    }

    .sb-brand-text span {
        font-size: 11.5px;
        color: rgba(255, 255, 255, 0.7);
    }

    /* Tombol Toggle Samping (Hanya Desktop) */
    .sb-toggle {
        position: absolute;
        top: 23px;
        right: -13px;
        z-index: 100;
        display: flex;
        align-items: center;
        justify-content: center;
        width: 26px;
        height: 26px;
        padding: 0;
        border: 1.5px solid #d0d5dd;
        border-radius: 50%;
        background: #ffffff;
        color: #1a5c3a;
        cursor: pointer;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.18);
        transition: background 0.15s ease, transform 0.2s ease, border-color 0.15s ease;
    }

    .sb-toggle:hover {
        background: #f4f7f3;
        border-color: #1a5c3a;
        transform: scale(1.08);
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

    .sb-menu {
        flex: 1;
        padding: 16px 12px;
        overflow-y: auto;
        overflow-x: hidden;
    }

    .sb-section {
        margin: 4px 10px 10px;
        font-size: 10.5px;
        font-weight: 700;
        letter-spacing: 0.14em;
        text-transform: uppercase;
        color: rgba(255, 255, 255, 0.55);
        white-space: nowrap;
    }

    .sb-nav {
        display: flex;
        flex-direction: column;
        gap: 6px;
        margin: 0;
        padding: 0;
        list-style: none;
    }

    .sb-link {
        position: relative;
        display: flex;
        align-items: center;
        gap: 12px;
        height: 42px;
        padding: 0 12px;
        border-left: 3px solid transparent;
        border-radius: 10px;
        color: rgba(255, 255, 255, 0.82);
        font-size: 14px;
        font-weight: 500;
        text-decoration: none;
        white-space: nowrap;
        transition: background 0.15s ease, color 0.15s ease;
    }

    .sb-link:hover {
        background: rgba(255, 255, 255, 0.1);
        color: #fff;
    }

    .sb-link.is-active {
        background: rgba(255, 255, 255, 0.16);
        border-left-color: #c8862d;
        color: #fff;
    }

    .sb-icon {
        display: flex;
        flex: 0 0 20px;
        align-items: center;
        justify-content: center;
    }

    .sb-icon svg {
        width: 20px;
        height: 20px;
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

    .sb-shell {
        min-height: 100vh;
        transition: margin-left 0.25s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .sb-backdrop {
        position: fixed;
        inset: 0;
        z-index: 45;
        background: rgba(15, 32, 24, 0.5);
        opacity: 0;
        visibility: hidden;
        transition: opacity 0.2s ease, visibility 0.2s ease;
    }

    html.sb-open .sb-backdrop {
        opacity: 1;
        visibility: visible;
    }

    /* Tombol Hamburger Untuk HP */
    .sb-hamburger {
        position: fixed;
        top: 14px;
        left: 12px;
        /*
         * Harus di atas topbar halaman (sticky, z-index: 40) dan backdrop (45),
         * tetapi tetap di bawah sidebar (50) agar tidak menimpa logo saat terbuka.
         */
        z-index: 48;
        display: none;
        align-items: center;
        justify-content: center;
        width: 38px;
        height: 38px;
        padding: 0;
        border: 1px solid #d0d5dd;
        border-radius: 10px;
        background: #fff;
        color: #1a5c3a;
        cursor: pointer;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.18);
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

    /* KHUSUS PERANGKAT HP / SELULER (<= 768px) */
    @media (max-width: 768px) {
        .sb-hamburger {
            display: flex;
        }

        /* Sembunyikan tombol toggle bulat panah di HP agar tidak mengganggu */
        .sb-toggle {
            display: none !important;
        }

        /* Saat sidebar terbuka di HP, beri sedikit efek fade out tombol hamburger jika diperlukan */
        html.sb-open .sb-hamburger {
            opacity: 0;
            pointer-events: none;
        }

        .sb-shell header {
            padding-left: 60px;
        }
    }

    /* KHUSUS DESKTOP (>= 769px) */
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
        html.sb-collapsed .sb-label {
            display: none;
        }

        html.sb-collapsed .sb-menu {
            padding: 16px 8px;
        }

        html.sb-collapsed .sb-link {
            justify-content: center;
            padding: 0;
            gap: 0;
        }

        html.sb-collapsed .sb-toggle svg {
            transform: rotate(180deg);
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
        <span class="sb-logo" aria-hidden="true">EV</span>
        <span class="sb-brand-text">
            <strong>E-Voting</strong>
            <span>Kelurahan Parit Mayor</span>
        </span>
    </div>

    <!-- Tombol Side Toggle ditempatkan tepat di tepi sidebar -->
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
                                title="<?php echo $itemLabel; ?>"
                                <?php echo $isActiveItem ? 'aria-current="page"' : ''; ?>
                            >
                                <span class="sb-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><?php echo $sidebarIcons[$sidebarItem['icon']]; ?></svg></span>
                                <span class="sb-label"><?php echo $itemLabel; ?></span>
                            </a>
                        <?php } else { ?>
                            <span class="sb-link is-disabled" title="Halaman belum tersedia" aria-disabled="true">
                                <span class="sb-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><?php echo $sidebarIcons[$sidebarItem['icon']]; ?></svg></span>
                                <span class="sb-label"><?php echo $itemLabel; ?></span>
                            </span>
                        <?php } ?>
                    </li>
                <?php } ?>
            </ul>
        </nav>
    </div>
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