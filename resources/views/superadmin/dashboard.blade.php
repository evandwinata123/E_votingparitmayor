<?php ?>
<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Beranda Super Admin - E-Voting Kelurahan</title>
        <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
        <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
        <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}">
        <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
        <link rel="stylesheet" href="{{ asset('css/admin-dashboard.css') }}?v={{ filemtime(public_path('css/admin-dashboard.css')) }}">
        <style>
            /* Pengaman tombol card Log Aktivitas (anti-cache / anti-jebol layout) */
            .br-card-head--log { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
            .br-card-head--log > h2 { margin: 0; flex: 1 1 auto; }
            .br-card-actions { display: inline-flex; align-items: center; gap: 8px; flex-shrink: 0; }
            .br-card-actions .br-live { margin-left: 0; }
            a.br-btn-card, button.br-btn-card { display: inline-flex; align-items: center; gap: 6px; padding: 6px 13px; border-radius: 999px; border: 1px solid #e2ebe5; background: #fff; color: #146c3a; font-size: 11.5px; font-weight: 800; font-family: inherit; text-decoration: none; white-space: nowrap; cursor: pointer; }
            a.br-btn-card svg, button.br-btn-card svg { width: 13px !important; height: 13px !important; max-width: 13px; max-height: 13px; flex-shrink: 0; }
            a.br-btn-card--danger, button.br-btn-card--danger { color: #b42318; border-color: #fecdca; }
            .br-card-actions form { margin: 0; padding: 0; display: inline-flex; border: 0; background: transparent; }
        </style>
        <style>
            * { box-sizing: border-box; }
            body { margin: 0; font-family: "Segoe UI", system-ui, sans-serif; background: #f4f7f3; color: #1f2933; }
            .sb-shell { display: flex; flex-direction: column; min-height: 100vh; }
        </style>
    </head>
    <body>
        <?php echo view('sidebar', ['role' => 'superadmin'])->render(); ?>
        <div class="sb-shell">
            <?php echo view('beranda', ['role' => 'superadmin', 'stats' => $stats])->render(); ?>
        </div>
    </body>
</html>
