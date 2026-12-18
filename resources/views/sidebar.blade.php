<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/**
 * Shared collapsible sidebar for the admin dashboard.
 *
 * @var string|null $role The role whose menu should be rendered.
 */
$sidebarRole = $role ?? Auth::user()?->role ?? 'admin';

if ($sidebarRole !== 'admin') {
    $sidebarRole = 'admin';
}

$sidebarRoleLabel = 'Admin';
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
        ['label' => 'Panitia RT', 'icon' => 'users', 'route' => 'admin.panitia.index', 'path' => 'admin/panitia'],
        ['label' => 'Kelola Calon', 'icon' => 'star', 'route' => 'admin.kelola-calon', 'path' => 'admin/kelola-calon'],
        ['label' => 'Hasil Voting', 'icon' => 'check', 'route' => 'admin.hasil-voting', 'path' => 'admin/hasil-voting'],
        ['label' => 'Profil Saya', 'icon' => 'user', 'route' => 'admin.profile', 'path' => 'admin/profile'],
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
<link rel="stylesheet" href="{{ asset('css/sidebar.css') }}">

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

<aside class="sb-sidebar" id="sb-sidebar">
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