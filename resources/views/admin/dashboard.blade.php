<?php
/**
 * Beranda Admin - E-Voting Kelurahan
 *
 * @var array<string, mixed> $stats
 */
?>
<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Beranda Admin - E-Voting Kelurahan</title>
        <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
        <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
        <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}">
        <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
        <link rel="stylesheet" href="{{ asset('css/admin-dashboard.css') }}">
        <style>
            * { box-sizing: border-box; }
            body { margin: 0; font-family: "Segoe UI", system-ui, sans-serif; background: #f4f7f3; color: #1f2933; }
            .sb-shell { display: flex; flex-direction: column; min-height: 100vh; }
        </style>
    </head>
    <body>
        @include('sidebar', ['role' => 'admin'])
        <div class="sb-shell">
            @include('beranda', ['role' => 'admin', 'stats' => $stats])
        </div>
    </body>
</html>
