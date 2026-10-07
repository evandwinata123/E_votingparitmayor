<?php ?>
<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Beranda Super Admin - E-Voting Kelurahan</title>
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
