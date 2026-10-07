<?php
use Illuminate\Support\Facades\Auth;

$currentUser = Auth::user(); ?>
<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Dashboard Warga - E-Voting Kelurahan</title>
        <style>
            * { box-sizing: border-box; }
            body { margin: 0; font-family: "Segoe UI", system-ui, sans-serif; background: #f4f7f3; color: #1f2933; }
            header { background: #1a5c3a; color: #fff; padding: 18px 28px; display: flex; align-items: center; gap: 14px; }
            header .title { font-size: 17px; font-weight: 700; }
            header .badge { background: #2f7d4d; color: #fff; font-size: 12px; padding: 3px 10px; border-radius: 999px; }
            header .user { margin-left: auto; font-size: 14px; }
            header form { margin: 0; }
            header button { background: transparent; border: 1px solid #ffffff88; color: #fff; padding: 6px 14px; border-radius: 8px; cursor: pointer; font-size: 13px; }
            main { max-width: 960px; margin: 40px auto; }
            h1 { font-size: 24px; margin: 0 0 6px 0; }
            p.lead { color: #667085; margin: 0 0 28px 0; }
            .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 18px; }
            .card { background: #fff; border: 1px solid #d0d5dd; border-radius: 12px; padding: 22px; }
            .card h2 { margin: 0 0 8px 0; font-size: 16px; }
            .card p { margin: 0; color: #667085; font-size: 13.5px; line-height: 1.5; }
        </style>
    </head>
    <body>
        <header>
            <span class="title">E-Voting Kelurahan</span>
            <span class="badge">Warga</span>
            <span class="user"><?php echo htmlspecialchars((string) $currentUser?->name); ?></span>
            <form method="post" action="<?php echo url('/logout'); ?>">
                <?php echo csrf_field(); ?>
                <button type="submit">Logout</button>
            </form>
        </header>
        <main>
            <h1>Dashboard Warga</h1>
            <p class="lead">Kantor Kelurahan Parit Mayor</p>
            <div class="grid">
                <div class="card"><h2>Voting</h2><p>Kast vote untuk calon kelurahan.</p></div>
                <div class="card"><h2>Bukti Voting</h2><p>View bukti atau resit voting Anda.</p></div>
            </div>
        </main>
    </body>
</html>
