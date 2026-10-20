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
$roleLabel   = $currentRole === 'superadmin' ? 'Super Admin' : 'Admin';
$userName    = (string) ($currentUser?->name ?? '');

$esc = fn ($v) => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
$fmt = fn ($v) => number_format((float) ($v ?? 0), 0, ',', '.');
$pct = fn ($v) => number_format((float) ($v ?? 0), 1, ',', '.');
$bar = fn ($v) => round(max(0, min(100, (float) ($v ?? 0))), 1);
$noUrut = fn ($v) => str_pad((string) $v, 2, '0', STR_PAD_LEFT);

$leader   = $stats['leader'] ?? null;
$sesi     = $stats['sesi_label'] ?? '-';
$nextNo   = (int) ($stats['next_no_urut'] ?? 1);

// Data tiap calon disiapkan sekali, dipakai oleh tampilan kartu & tabel
$items = $kandidats->map(fn ($k) => [
    'model'   => $k,
    'leader'  => $leader && $leader->id === $k->id,
    'payload' => $esc(json_encode([
        'no_urut'     => $k->no_urut,
        'nama_ketua'  => $k->nama_ketua,
        'nama_wakil'  => $k->nama_wakil,
        'alamat'      => $k->alamat,
        'rt'          => $k->rt,
        'rw'          => $k->rw,
        'wilayah'     => $k->wilayah,
        'visi_misi'   => $k->visi_misi,
        'foto_url'    => $k->foto_url,
        'votes_count' => (int) $k->votes_count,
        'persentase'  => (float) $k->persentase,
        'update_url'  => route('admin.kelola-calon.update', $k),
        'delete_url'  => route('admin.kelola-calon.destroy', $k),
    ])),
]);

// Ikon SVG yang dipakai berulang
$ico = [
    'star'   => '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>',
    'plus'   => '<line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>',
    'x'      => '<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>',
    'ok'     => '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>',
    'alert'  => '<circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>',
    'eye'    => '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>',
    'edit'   => '<path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>',
    'trash'  => '<polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>',
    'box'    => '<polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>',
    'clock'  => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
    'trophy' => '<path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M4 22h16"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/>',
    'user'   => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
    'upload' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>',
    'pin'    => '<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>',
];
$svg = fn ($name) => '<svg class="i" viewBox="0 0 24 24" aria-hidden="true">' . $ico[$name] . '</svg>';

// Tombol aksi per calon (kartu & tabel)
$actions = function (string $payload, bool $withLabel) use ($svg) {
    foreach ([['detail', 'eye', 'Detail', ''], ['edit', 'edit', 'Edit', ''], ['delete', 'trash', 'Hapus', 'is-danger']] as [$act, $icon, $label, $tone]) {
        echo '<button type="button" class="btn btn-outline btn-sm ' . $tone . '" data-act="' . $act . '" data-kandidat="' . $payload . '" title="' . $label . '" aria-label="' . $label . '">'
            . $svg($icon) . ($withLabel ? $label : '') . '</button>';
    }
};

// Isian form tambah/ubah calon (satu sumber untuk dua modal)
$kandidatFields = function (string $p, bool $isAdd) use ($svg, $nextNo) {
    $req = '<span class="req">*</span>';
    ?>
    <div class="field">
        <label class="label" for="<?php echo $p; ?>-no-urut">Nomor urut <?php echo $req; ?></label>
        <input type="number" id="<?php echo $p; ?>-no-urut" name="no_urut" class="input" min="1" required <?php echo $isAdd ? 'value="' . $nextNo . '"' : ''; ?>>
        <?php if ($isAdd) : ?><span class="hint">Urutan nomor pada surat suara elektronik.</span><?php endif; ?>
    </div>
    <div class="field">
        <label class="label" for="<?php echo $p; ?>-nama-ketua">Nama calon ketua <?php echo $req; ?></label>
        <input type="text" id="<?php echo $p; ?>-nama-ketua" name="nama_ketua" class="input" required <?php echo $isAdd ? 'placeholder="cth: Ahmad Fauzi, S.Kom"' : ''; ?>>
    </div>
    <div class="field">
        <label class="label" for="<?php echo $p; ?>-nama-wakil">Nama calon wakil <?php echo $req; ?></label>
        <input type="text" id="<?php echo $p; ?>-nama-wakil" name="nama_wakil" class="input" required <?php echo $isAdd ? 'placeholder="cth: Siti Rahmawati, S.E"' : ''; ?>>
    </div>
    <div class="field">
        <label class="label" for="<?php echo $p; ?>-alamat">Alamat</label>
        <input type="text" id="<?php echo $p; ?>-alamat" name="alamat" class="input" placeholder="cth: Jl. Parit Mayor No. 12">
    </div>
    <div class="row-2 field">
        <div>
            <label class="label" for="<?php echo $p; ?>-rt">RT</label>
            <input type="text" id="<?php echo $p; ?>-rt" name="rt" class="input" placeholder="cth: 01">
        </div>
        <div>
            <label class="label" for="<?php echo $p; ?>-rw">RW</label>
            <input type="text" id="<?php echo $p; ?>-rw" name="rw" class="input" placeholder="cth: 03">
        </div>
    </div>
    <div class="field">
        <span class="label"><?php echo $isAdd ? 'Foto resmi pasangan calon' : 'Ganti foto resmi'; ?></span>
        <?php if (! $isAdd) : ?>
            <div class="current-photo" id="edit-current-photo-box" hidden>
                <img id="edit-current-photo" src="" alt="Foto saat ini">
                <div>
                    <strong>Foto saat ini terpasang</strong>
                    <label class="check-line is-danger"><input type="checkbox" name="hapus_foto" value="1"> Hapus foto saat ini</label>
                </div>
            </div>
        <?php endif; ?>
        <label class="upload" for="<?php echo $p; ?>-foto">
            <?php echo $svg('upload'); ?>
            <span class="upload-text" id="<?php echo $p; ?>-foto-text" data-default="<?php echo $isAdd ? 'Klik untuk memilih foto paslon' : 'Klik untuk memilih foto pengganti'; ?>">
                <?php echo $isAdd ? 'Klik untuk memilih foto paslon' : 'Klik untuk memilih foto pengganti'; ?>
            </span>
            <span class="hint">JPG, PNG, atau WEBP, maksimal 2 MB</span>
            <input type="file" id="<?php echo $p; ?>-foto" name="foto" accept="image/jpeg,image/png,image/webp" data-upload="<?php echo $p; ?>-foto-text">
        </label>
    </div>
    <div class="field">
        <label class="label" for="<?php echo $p; ?>-visi-misi">Visi &amp; misi</label>
        <textarea id="<?php echo $p; ?>-visi-misi" name="visi_misi" class="input" rows="5"
                  <?php echo $isAdd ? 'placeholder="Tuliskan visi, misi, dan program kerja unggulan..."' : ''; ?>></textarea>
    </div>
    <?php
};
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kelola Pasangan Calon - E-Voting Kelurahan Parit Mayor</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <style>
        :root {
            --green: #1a5c3a; --green-dark: #11422a; --green-soft: #eaf4ed;
            --yellow: #f5b82e; --yellow-dark: #d99a12; --yellow-soft: #fff8e1;
            --bg: #f6f8f4; --card: #fff; --border: #e3e9e4;
            --text: #17251d; --muted: #667085;
            --danger: #d92d20; --danger-soft: #fef3f2;
            --success: #027a48; --success-soft: #ecfdf3;
            --radius: 14px;
        }
        * { box-sizing: border-box; }
        body { margin: 0; font: 14px/1.5 "Segoe UI", system-ui, -apple-system, Roboto, sans-serif; background: var(--bg); color: var(--text); -webkit-font-smoothing: antialiased; }
        body.modal-open { overflow: hidden; }
        :focus-visible { outline: 3px solid var(--yellow); outline-offset: 2px; }
        [hidden] { display: none !important; }
        svg.i { width: 16px; height: 16px; flex: none; stroke: currentColor; fill: none; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }

        /* Layout */
        .sb-shell { display: flex; flex-direction: column; min-height: 100vh; }
        .topbar { position: sticky; top: 0; z-index: 40; display: flex; align-items: center; gap: 16px; padding: 12px 28px; background: #fff; border-bottom: 3px solid var(--yellow); }
        .brand { display: flex; align-items: center; gap: 10px; }
        .logo { width: 38px; height: 38px; display: grid; place-items: center; border-radius: 10px; background: var(--green); color: var(--yellow); font-weight: 800; }
        .brand strong { display: block; line-height: 1.2; }
        .brand small { color: var(--muted); font-size: 11.5px; }
        .topbar-right { margin-left: auto; display: flex; align-items: center; gap: 10px; }
        .pill { display: inline-flex; align-items: center; gap: 7px; padding: 5px 12px; border-radius: 999px; background: var(--green-soft); border: 1px solid #cfe3d5; color: var(--green); font-size: 12px; font-weight: 600; }
        .dot { width: 7px; height: 7px; border-radius: 50%; background: #16a34a; }
        .profile { position: relative; }
        .profile-btn { display: flex; align-items: center; gap: 10px; padding: 4px 12px 4px 4px; border: 1px solid var(--border); border-radius: 999px; background: #fff; cursor: pointer; font: inherit; text-align: left; }
        .avatar { width: 32px; height: 32px; display: grid; place-items: center; border-radius: 50%; background: var(--yellow); color: #3b2a00; font-size: 12.5px; font-weight: 700; }
        .profile-btn strong { display: block; max-width: 140px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: 13px; line-height: 1.2; }
        .profile-btn small { color: var(--muted); font-size: 11px; }
        .profile-menu { position: absolute; right: 0; top: calc(100% + 8px); width: 220px; padding: 8px; background: #fff; border: 1px solid var(--border); border-radius: 12px; box-shadow: 0 12px 30px rgba(15,40,30,.16); z-index: 60; }
        .profile-menu p { margin: 0 0 6px; padding: 6px 10px 10px; border-bottom: 1px solid var(--border); font-size: 12px; color: var(--muted); }
        .profile-menu p strong { display: block; color: var(--text); font-size: 13.5px; }
        .logout { display: flex; align-items: center; gap: 8px; width: 100%; padding: 8px 10px; border: 0; border-radius: 8px; background: none; color: var(--danger); font: inherit; font-weight: 600; cursor: pointer; }
        .logout:hover { background: var(--danger-soft); }

        .main { width: 100%; max-width: 1440px; margin: 0 auto; padding: 22px 28px 48px; }
        .breadcrumb { display: flex; align-items: center; gap: 8px; margin-bottom: 10px; font-size: 12.5px; color: var(--muted); }
        .breadcrumb a { color: inherit; text-decoration: none; }
        .breadcrumb a:hover { color: var(--green); }
        .breadcrumb strong { color: var(--green); }
        .page-head { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 16px; margin-bottom: 20px; }
        .page-head h1 { margin: 0; font-size: 24px; letter-spacing: -.01em; }
        .page-head p { margin: 4px 0 0; color: var(--muted); max-width: 640px; }
        .head-actions { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
        .switch { display: inline-flex; padding: 3px; border: 1px solid var(--border); border-radius: 9px; background: #eef2ef; }
        .switch button { display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border: 0; border-radius: 7px; background: none; color: #475467; font: inherit; font-size: 12.5px; font-weight: 600; cursor: pointer; }
        .switch button.is-active { background: #fff; color: var(--green); box-shadow: 0 1px 4px rgba(0,0,0,.08); }

        /* Buttons */
        .btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; padding: 9px 16px; border: 1px solid transparent; border-radius: 10px; font: inherit; font-weight: 600; line-height: 1.25; cursor: pointer; text-decoration: none; transition: background .15s; }
        .btn-green { background: var(--green); color: #fff; }
        .btn-green:hover { background: var(--green-dark); }
        .btn-yellow { background: var(--yellow); color: #3b2a00; }
        .btn-yellow:hover { background: var(--yellow-dark); }
        .btn-outline { background: #fff; color: #344054; border-color: #d0d5dd; }
        .btn-outline:hover { background: var(--yellow-soft); border-color: var(--yellow); }
        .btn-outline.is-danger { color: var(--danger); border-color: #fecdca; }
        .btn-outline.is-danger:hover { background: var(--danger-soft); }
        .btn-danger { background: var(--danger); color: #fff; }
        .btn-danger:hover { background: #b42318; }
        .btn-sm { padding: 6px 12px; font-size: 12.5px; border-radius: 8px; }

        /* Alerts */
        .alert { display: flex; gap: 12px; align-items: flex-start; padding: 12px 16px; margin-bottom: 16px; border-radius: 10px; }
        .alert svg { margin-top: 2px; }
        .alert ul { margin: 4px 0 0; padding-left: 18px; }
        .alert-success { background: var(--success-soft); border: 1px solid #a6f4c5; color: var(--success); }
        .alert-error { background: var(--danger-soft); border: 1px solid #fecdca; color: #b42318; }

        /* Cards & stats */
        .card { background: var(--card); border: 1px solid var(--border); border-radius: var(--radius); }
        .stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 24px; }
        .stat { padding: 18px 20px; border-top: 4px solid var(--tone, var(--green)); }
        .stat-head { display: flex; align-items: center; justify-content: space-between; color: var(--muted); font-weight: 600; font-size: 13px; }
        .stat-ico { width: 36px; height: 36px; display: grid; place-items: center; border-radius: 10px; background: var(--tone-soft, var(--green-soft)); color: var(--tone, var(--green)); }
        .stat-ico svg { width: 18px; height: 18px; }
        .stat-val { margin: 8px 0 2px; font-size: 26px; font-weight: 800; line-height: 1.15; }
        .stat-val small { font-size: 13px; font-weight: 600; color: var(--muted); }
        .stat-sub { color: var(--muted); font-size: 12px; }
        .tone-green { --tone: var(--green); --tone-soft: var(--green-soft); }
        .tone-ok { --tone: #12b76a; --tone-soft: var(--success-soft); }
        .tone-yellow { --tone: var(--yellow-dark); --tone-soft: var(--yellow-soft); }
        .tone-dark { --tone: #344054; --tone-soft: #f2f4f7; }

        /* Kartu calon */
        .cards { display: grid; grid-template-columns: repeat(auto-fill, minmax(340px, 1fr)); gap: 22px; margin-bottom: 30px; }
        .paslon { display: flex; flex-direction: column; overflow: hidden; background: #fff; border: 1px solid var(--border); border-radius: 16px; transition: box-shadow .2s, border-color .2s; }
        .paslon:hover { box-shadow: 0 10px 24px rgba(15,40,30,.1); border-color: #c4d4c8; }
        .paslon.is-leader { border-color: var(--yellow); box-shadow: 0 4px 14px rgba(245,184,46,.25); }
        .paslon-top { display: flex; align-items: center; justify-content: space-between; padding: 12px 18px; background: var(--green-soft); border-bottom: 1px solid var(--border); }
        .no-badge { display: inline-flex; align-items: center; padding: 5px 14px; border-radius: 999px; background: var(--green); color: #fff; font-size: 14px; font-weight: 800; }
        .is-leader .no-badge { background: var(--yellow); color: #3b2a00; }
        .leader-tag { display: inline-flex; align-items: center; gap: 5px; padding: 3px 10px; border-radius: 999px; background: var(--yellow-soft); border: 1px solid #fde7a4; color: #7a4f00; font-size: 11.5px; font-weight: 700; }
        .leader-tag svg { width: 13px; height: 13px; }
        .photo { height: 210px; background: #eef2ef; }
        .photo img { width: 100%; height: 100%; object-fit: cover; object-position: center 20%; display: block; }
        .photo-empty { height: 100%; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 6px; background: linear-gradient(135deg, #e6eee8, #d6e4d9); color: #4b6353; font-weight: 600; font-size: 13px; }
        .photo-empty svg { width: 48px; height: 48px; opacity: .7; stroke-width: 1.5; }
        .paslon-body { display: flex; flex-direction: column; flex: 1; padding: 18px 20px; }
        .role { display: block; color: var(--muted); font-size: 12px; font-weight: 600; }
        .person-name { display: block; margin-bottom: 8px; font-size: 15.5px; font-weight: 700; line-height: 1.3; }
        .addr { display: flex; align-items: flex-start; gap: 6px; padding-top: 8px; margin-bottom: 14px; border-top: 1px dashed var(--border); color: var(--muted); font-size: 12px; }
        .addr svg { width: 14px; height: 14px; margin-top: 2px; }
        .visi { max-height: 96px; overflow: hidden; padding: 10px 14px; margin-bottom: 16px; border: 1px solid #edf2ed; border-left: 3px solid var(--yellow); border-radius: 8px; background: #fbfdfb; color: #344054; font-size: 12.5px; }
        .visi b { display: block; margin-bottom: 2px; color: var(--green); font-size: 12px; }
        .tally { margin-top: auto; padding-top: 14px; border-top: 1px solid #eef2ef; }
        .tally-row { display: flex; align-items: center; justify-content: space-between; margin-bottom: 6px; font-size: 12.5px; }
        .tally-row strong { font-size: 15px; }
        .tally-row em { font-style: normal; font-weight: 700; color: var(--green); }
        .meter { height: 6px; border-radius: 999px; background: #eef2ef; overflow: hidden; }
        .meter span { display: block; height: 100%; border-radius: inherit; background: var(--green); }
        .is-leader .meter span { background: var(--yellow); }
        .paslon-actions { display: flex; gap: 8px; padding: 12px 18px; background: #fafcfa; border-top: 1px solid var(--border); }
        .paslon-actions .btn { flex: 1; }

        .empty { grid-column: 1 / -1; padding: 48px 20px; text-align: center; color: var(--muted); }
        .empty-ico { width: 60px; height: 60px; display: grid; place-items: center; margin: 0 auto 14px; border-radius: 50%; background: var(--yellow-soft); color: var(--yellow-dark); }
        .empty-ico svg { width: 30px; height: 30px; }
        .empty h3 { margin: 0 0 6px; color: var(--text); font-size: 17px; }
        .empty p { margin: 0 0 16px; }

        /* Tabel */
        .table-card { overflow: hidden; margin-bottom: 24px; }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; text-align: left; }
        th { padding: 12px 16px; background: var(--green-soft); color: var(--green); font-size: 12px; font-weight: 700; white-space: nowrap; border-bottom: 2px solid var(--yellow); }
        td { padding: 14px 16px; border-bottom: 1px solid #f0f3f1; vertical-align: middle; }
        tbody tr:hover { background: #fffdf5; }
        .col-center { text-align: center; }
        .no-chip { display: inline-block; padding: 3px 10px; border-radius: 999px; background: var(--yellow-soft); border: 1px solid #fde7a4; color: #6b4a00; font-weight: 800; }
        .thumb { width: 52px; height: 52px; display: grid; place-items: center; border: 1px solid var(--border); border-radius: 10px; background: #eef2ef; object-fit: cover; color: var(--green); font-size: 13px; font-weight: 800; }
        .muted { color: var(--muted); font-size: 12.5px; }
        .row-actions { display: inline-flex; gap: 6px; }

        /* Modal (bisa di-scroll) */
        .modal-backdrop { position: fixed; inset: 0; z-index: 100; display: none; align-items: center; justify-content: center; padding: 16px; background: rgba(15,32,24,.6); backdrop-filter: blur(2px); overflow-y: auto; }
        .modal-backdrop.is-open { display: flex; }
        .modal { width: 100%; max-width: 560px; max-height: calc(100vh - 32px); max-height: calc(100dvh - 32px); display: flex; flex-direction: column; background: #fff; border-radius: 16px; border-top: 5px solid var(--yellow); box-shadow: 0 20px 40px rgba(0,0,0,.25); overflow: hidden; margin: auto; }
        .modal.is-wide { max-width: 620px; }
        .modal > form { display: flex; flex-direction: column; flex: 1 1 auto; min-height: 0; overflow: hidden; margin: 0; }
        .modal-head, .modal-foot { display: flex; align-items: center; flex: none; padding: 16px 24px; }
        .modal-head { justify-content: space-between; border-bottom: 1px solid var(--border); }
        .modal-head h3 { margin: 0; font-size: 17px; }
        .modal-close { display: grid; padding: 4px; border: 0; border-radius: 6px; background: none; color: var(--muted); cursor: pointer; }
        .modal-close:hover { background: var(--yellow-soft); }
        .modal-body { flex: 1 1 auto; min-height: 0; max-height: calc(100vh - 150px); max-height: calc(100dvh - 150px); padding: 20px 24px; overflow-y: auto; overscroll-behavior: contain; -webkit-overflow-scrolling: touch; }
        .modal-body::-webkit-scrollbar { width: 6px; }
        .modal-body::-webkit-scrollbar-track { background: #f1f5f2; border-radius: 8px; }
        .modal-body::-webkit-scrollbar-thumb { background: #c2cfc5; border-radius: 8px; }
        .modal-body::-webkit-scrollbar-thumb:hover { background: #8b9d90; }
        .modal-foot { justify-content: flex-end; gap: 10px; background: #fafcfa; border-top: 1px solid var(--border); }

        .field { margin-bottom: 16px; }
        .label { display: block; margin-bottom: 6px; font-size: 12.5px; font-weight: 600; color: #344054; }
        .req { color: var(--danger); }
        .input { width: 100%; padding: 9px 12px; border: 1px solid #d0d5dd; border-radius: 8px; background: #fff; color: var(--text); font: inherit; }
        textarea.input { min-height: 110px; resize: vertical; line-height: 1.5; }
        .input:focus { outline: none; border-color: var(--green); box-shadow: 0 0 0 3px rgba(245,184,46,.35); }
        .hint { display: block; margin-top: 4px; color: var(--muted); font-size: 11.5px; }
        .row-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        .upload { position: relative; display: flex; flex-direction: column; align-items: center; gap: 2px; padding: 18px; border: 2px dashed #d0d5dd; border-radius: 10px; background: #fbfdfb; text-align: center; color: var(--green); cursor: pointer; }
        .upload:hover, .upload:focus-within { border-color: var(--green); background: var(--yellow-soft); }
        .upload svg { width: 28px; height: 28px; margin-bottom: 4px; }
        .upload input { position: absolute; inset: 0; width: 100%; height: 100%; opacity: 0; cursor: pointer; }
        .upload-text { color: #344054; font-weight: 600; word-break: break-all; }
        .current-photo { display: flex; align-items: center; gap: 12px; padding: 8px 12px; margin-bottom: 10px; border: 1px solid var(--border); border-radius: 8px; background: #fbfdfb; }
        .current-photo img { width: 44px; height: 44px; border-radius: 6px; object-fit: cover; }
        .current-photo strong { display: block; font-size: 12px; }
        .check-line { display: flex; align-items: center; gap: 8px; cursor: pointer; font-size: 12px; }
        .check-line.is-danger { color: var(--danger); }
        .check-line input { accent-color: var(--danger); }

        .detail-hero { display: flex; gap: 18px; margin-bottom: 20px; padding-bottom: 18px; border-bottom: 1px solid var(--border); }
        .detail-photo { width: 140px; height: 170px; flex: none; border: 1px solid var(--border); border-radius: 12px; object-fit: cover; background: #eef2ef; }
        .detail-photo-empty { display: grid; place-items: center; color: #4b6353; font-weight: 700; }
        .detail-info { display: flex; flex-direction: column; justify-content: center; gap: 8px; }
        .detail-info h4 { margin: 0; font-size: 17px; }
        .detail-box { padding: 14px; border: 1px solid #edf2ed; border-radius: 10px; background: #fbfdfb; font-size: 13px; line-height: 1.6; white-space: pre-line; }
        .detail-votes { margin-top: 18px; padding: 14px; border: 1px solid var(--border); border-radius: 10px; background: var(--yellow-soft); }
        .detail-votes > div { display: flex; justify-content: space-between; margin-bottom: 6px; }
        .notice { padding: 12px 14px; margin-bottom: 14px; border: 1px solid #fecdca; border-radius: 8px; background: var(--danger-soft); color: #b42318; font-size: 12.5px; }
        .notice p { margin: 4px 0 8px; }

        /* Cetak */
        .print-head { display: none; }
        @media print {
            body { background: #fff !important; color: #000 !important; font-size: 11pt; }
            .sb-sidebar, .sb-hamburger, .sb-backdrop, .topbar, .breadcrumb, .head-actions, .paslon-actions, .modal-backdrop, .stats, .table-card { display: none !important; }
            .sb-shell { margin: 0 !important; }
            .main { padding: 0 !important; max-width: none !important; }
            #view-cards { display: grid !important; grid-template-columns: repeat(2, 1fr) !important; gap: 16px !important; }
            .paslon { break-inside: avoid; border: 1px solid #333 !important; box-shadow: none !important; }
            .photo { height: 160px; }
            .print-head { display: block !important; margin-bottom: 22px; padding-bottom: 12px; text-align: center; border-bottom: 3px double #000; }
            .print-head h2, .print-head h3, .print-head p { margin: 2px 0; }
        }
        @media (max-width: 1024px) { .stats { grid-template-columns: repeat(2, 1fr); } .cards { grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); } }
        @media (max-width: 768px) {
            .topbar { padding: 12px 16px; } .main { padding: 18px 14px 36px; }
            .stats, .cards { grid-template-columns: 1fr; } .pill, .profile-btn .meta { display: none; }
            .head-actions { width: 100%; } .head-actions .btn { flex: 1; }
            .detail-hero { flex-direction: column; align-items: center; text-align: center; }
            .detail-photo { width: 100%; max-width: 200px; height: 220px; }
            .modal-head, .modal-foot, .modal-body { padding-left: 18px; padding-right: 18px; }
        }
        @media (prefers-reduced-motion: reduce) { * { transition: none !important; } }
    </style>
</head>
<body>
    <?php echo view('sidebar', ['role' => $currentRole])->render(); ?>

    <div class="sb-shell">
        <header class="topbar">
            <div class="brand">
                <span class="logo" aria-hidden="true">EV</span>
                <span><strong>Kelola Pasangan Calon</strong><small>E-Voting Kelurahan Parit Mayor</small></span>
            </div>
            <div class="topbar-right">
                <span class="pill" title="Sesi pemilihan saat ini"><span class="dot" aria-hidden="true"></span>Sesi: <?php echo $esc($sesi); ?></span>
                <div class="profile">
                    <button type="button" class="profile-btn" id="profile-btn" aria-expanded="false" aria-controls="profile-menu">
                        <span class="avatar" aria-hidden="true"><?php echo $esc(mb_strtoupper(mb_substr($userName, 0, 2))); ?></span>
                        <span class="meta"><strong><?php echo $esc($userName); ?></strong><small><?php echo $esc($roleLabel); ?></small></span>
                    </button>
                    <div class="profile-menu" id="profile-menu" hidden>
                        <p><strong><?php echo $esc($userName); ?></strong><?php echo $esc($roleLabel); ?> &middot; Kelurahan Parit Mayor</p>
                        <form method="post" action="<?php echo url('/logout'); ?>">
                            <?php echo csrf_field(); ?>
                            <button type="submit" class="logout">
                                <svg class="i" viewBox="0 0 24 24"><path d="M9 5H6a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h3"/><path d="M15 16l4-4-4-4"/><path d="M19 12H9"/></svg>
                                Keluar
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <main class="main">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <a href="<?php echo route($currentRole === 'superadmin' ? 'superadmin.dashboard' : 'admin.dashboard'); ?>">Beranda</a>
                <span>/</span>
                <strong>Kelola Calon</strong>
            </nav>

            <div class="page-head">
                <div>
                    <h1>Manajemen Pasangan Calon</h1>
                    <p>Kelola data calon ketua dan wakil, nomor urut, foto resmi, serta visi &amp; misi.</p>
                </div>
                <div class="head-actions">
                    <div class="switch" role="group" aria-label="Mode tampilan">
                        <button type="button" class="is-active" data-view="cards">
                            <svg class="i" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>Kartu
                        </button>
                        <button type="button" data-view="table">
                            <svg class="i" viewBox="0 0 24 24"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>Tabel
                        </button>
                    </div>
                    <button type="button" class="btn btn-outline" data-print title="Cetak profil paslon atau simpan sebagai PDF">
                        <svg class="i" viewBox="0 0 24 24"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                        Cetak profil
                    </button>
                    <button type="button" class="btn btn-yellow" data-modal-open="modal-tambah"><?php echo $svg('plus'); ?> Tambah paslon</button>
                </div>
            </div>

            <div class="print-head">
                <h2>PEMERINTAH KOTA PONTIANAK</h2>
                <h3>KECAMATAN PONTIANAK TIMUR &mdash; KELURAHAN PARIT MAYOR</h3>
                <p>Jl. Parit Mayor No. 01, Pontianak Timur, Kota Pontianak, Kalimantan Barat</p>
                <h3 style="margin-top:14px;text-decoration:underline;">PROFIL PASANGAN CALON PEMILIHAN ELEKTRONIK</h3>
            </div>

            <?php if (session('success')) : ?>
                <div class="alert alert-success" role="status"><?php echo $svg('ok'); ?><span><?php echo $esc(session('success')); ?></span></div>
            <?php endif; ?>
            <?php if (session('error')) : ?>
                <div class="alert alert-error" role="alert"><?php echo $svg('alert'); ?><span><?php echo $esc(session('error')); ?></span></div>
            <?php endif; ?>
            <?php if (isset($errors) && $errors->any()) : ?>
                <div class="alert alert-error" role="alert">
                    <?php echo $svg('alert'); ?>
                    <div>
                        <strong>Periksa kembali isian Anda:</strong>
                        <ul><?php foreach ($errors->all() as $err) : ?><li><?php echo $esc($err); ?></li><?php endforeach; ?></ul>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Ringkasan -->
            <section class="stats" aria-label="Ringkasan calon">
                <div class="card stat tone-green">
                    <div class="stat-head">Total pasangan calon <span class="stat-ico"><?php echo $svg('star'); ?></span></div>
                    <div class="stat-val"><?php echo $fmt($stats['total_kandidat'] ?? 0); ?></div>
                    <div class="stat-sub">Paslon resmi berkompetisi</div>
                </div>
                <div class="card stat tone-dark">
                    <div class="stat-head">Total suara masuk <span class="stat-ico"><?php echo $svg('box'); ?></span></div>
                    <div class="stat-val"><?php echo $fmt($stats['total_suara'] ?? 0); ?></div>
                    <div class="stat-sub">Suara sah dari seluruh pemilih</div>
                </div>
                <div class="card stat tone-yellow">
                    <div class="stat-head">Status sesi <span class="stat-ico"><?php echo $svg('clock'); ?></span></div>
                    <div class="stat-val" style="font-size:21px;"><?php echo $esc($sesi); ?></div>
                    <div class="stat-sub">Status pemungutan suara</div>
                </div>
                <div class="card stat tone-ok">
                    <div class="stat-head">Perolehan tertinggi <span class="stat-ico"><?php echo $svg('trophy'); ?></span></div>
                    <div class="stat-val" style="font-size:21px;">
                        <?php if ($leader) : ?>
                            No. <?php echo $esc($leader->no_urut); ?> <small>(<?php echo $fmt($leader->votes_count); ?> suara)</small>
                        <?php else : ?>-<?php endif; ?>
                    </div>
                    <div class="stat-sub"><?php echo $leader ? $esc(mb_strimwidth($leader->nama_ketua, 0, 28, '...')) : 'Belum ada suara masuk'; ?></div>
                </div>
            </section>

            <!-- Tampilan kartu -->
            <div id="view-cards" class="cards">
                <?php if ($items->isEmpty()) : ?>
                    <div class="card empty">
                        <div class="empty-ico"><?php echo $svg('star'); ?></div>
                        <h3>Belum ada pasangan calon</h3>
                        <p>Daftarkan pasangan calon pertama untuk memulai pemilihan.</p>
                        <button type="button" class="btn btn-green btn-sm" data-modal-open="modal-tambah">Tambah paslon pertama</button>
                    </div>
                <?php endif; ?>

                <?php foreach ($items as $it) : $k = $it['model']; ?>
                    <article class="paslon<?php echo $it['leader'] ? ' is-leader' : ''; ?>">
                        <div class="paslon-top">
                            <span class="no-badge">No. urut <?php echo $noUrut($k->no_urut); ?></span>
                            <?php if ($it['leader']) : ?>
                                <span class="leader-tag" title="Suara terbanyak sementara"><?php echo $svg('star'); ?>Unggul sementara</span>
                            <?php endif; ?>
                        </div>
                        <div class="photo">
                            <?php if ($k->foto_url) : ?>
                                <img src="<?php echo $esc($k->foto_url); ?>" alt="Foto paslon nomor <?php echo $esc($k->no_urut); ?>" loading="lazy">
                            <?php else : ?>
                                <div class="photo-empty"><?php echo $svg('user'); ?><span>Foto paslon No. <?php echo $esc($k->no_urut); ?></span></div>
                            <?php endif; ?>
                        </div>
                        <div class="paslon-body">
                            <span class="role">Calon ketua</span>
                            <span class="person-name"><?php echo $esc($k->nama_ketua); ?></span>
                            <span class="role">Calon wakil</span>
                            <span class="person-name" style="margin-bottom:0;"><?php echo $esc($k->nama_wakil); ?></span>
                            <div class="addr" style="margin-top:8px;"><?php echo $svg('pin'); ?><span><?php echo $esc($k->alamat ?: '-'); ?> (<?php echo $esc($k->wilayah); ?>)</span></div>

                            <div class="visi">
                                <b>Visi &amp; misi</b>
                                <?php echo $esc($k->visi_misi ?: 'Visi dan misi belum diisi oleh panitia.'); ?>
                            </div>

                            <div class="tally">
                                <div class="tally-row">
                                    <span>Perolehan suara</span>
                                    <span><strong><?php echo $fmt($k->votes_count); ?></strong> suara <em>(<?php echo $pct($k->persentase); ?>%)</em></span>
                                </div>
                                <div class="meter"><span style="width:<?php echo $bar($k->persentase); ?>%"></span></div>
                            </div>
                        </div>
                        <div class="paslon-actions"><?php $actions($it['payload'], true); ?></div>
                    </article>
                <?php endforeach; ?>
            </div>

            <!-- Tampilan tabel -->
            <div id="view-table" class="card table-card" hidden>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th class="col-center" style="width:80px;">No. urut</th>
                                <th style="width:80px;">Foto</th>
                                <th>Pasangan calon</th>
                                <th>Visi &amp; misi</th>
                                <th style="width:150px;">Perolehan suara</th>
                                <th class="col-center" style="width:150px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($items->isEmpty()) : ?>
                                <tr><td colspan="6" class="col-center muted" style="padding:30px;">Belum ada data calon terdaftar.</td></tr>
                            <?php endif; ?>
                            <?php foreach ($items as $it) : $k = $it['model']; ?>
                                <tr>
                                    <td class="col-center"><span class="no-chip"><?php echo $esc($k->no_urut); ?></span></td>
                                    <td>
                                        <?php if ($k->foto_url) : ?>
                                            <img src="<?php echo $esc($k->foto_url); ?>" alt="Foto paslon <?php echo $esc($k->no_urut); ?>" class="thumb" loading="lazy">
                                        <?php else : ?>
                                            <div class="thumb">No.<?php echo $esc($k->no_urut); ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <strong><?php echo $esc($k->nama_ketua); ?></strong>
                                        <div class="muted">Wakil: <?php echo $esc($k->nama_wakil); ?></div>
                                        <div class="muted"><?php echo $esc($k->alamat ?: '-'); ?> (<?php echo $esc($k->wilayah); ?>)</div>
                                    </td>
                                    <td class="muted" style="max-width:320px;"><?php echo $esc(mb_strimwidth($k->visi_misi ?: '-', 0, 100, '...')); ?></td>
                                    <td>
                                        <strong><?php echo $fmt($k->votes_count); ?></strong>
                                        <span class="muted" style="color:var(--green);font-weight:600;">(<?php echo $pct($k->persentase); ?>%)</span>
                                    </td>
                                    <td class="col-center"><div class="row-actions"><?php $actions($it['payload'], false); ?></div></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <!-- Modal: tambah paslon -->
    <div class="modal-backdrop" id="modal-tambah">
        <div class="modal" role="dialog" aria-modal="true" aria-labelledby="modal-tambah-title">
            <div class="modal-head">
                <h3 id="modal-tambah-title">Tambah pasangan calon</h3>
                <button type="button" class="modal-close" data-modal-close aria-label="Tutup"><?php echo $svg('x'); ?></button>
            </div>
            <form method="post" action="<?php echo route('admin.kelola-calon.store'); ?>" enctype="multipart/form-data">
                <?php echo csrf_field(); ?>
                <div class="modal-body"><?php $kandidatFields('add', true); ?></div>
                <div class="modal-foot">
                    <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                    <button type="submit" class="btn btn-green">Simpan paslon</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: ubah paslon -->
    <div class="modal-backdrop" id="modal-edit">
        <div class="modal" role="dialog" aria-modal="true" aria-labelledby="modal-edit-title">
            <div class="modal-head">
                <h3 id="modal-edit-title">Ubah data pasangan calon</h3>
                <button type="button" class="modal-close" data-modal-close aria-label="Tutup"><?php echo $svg('x'); ?></button>
            </div>
            <form id="form-edit" method="post" action="" enctype="multipart/form-data">
                <?php echo csrf_field(); ?>
                <?php echo method_field('PUT'); ?>
                <div class="modal-body"><?php $kandidatFields('edit', false); ?></div>
                <div class="modal-foot">
                    <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                    <button type="submit" class="btn btn-green">Simpan perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: detail paslon -->
    <div class="modal-backdrop" id="modal-detail">
        <div class="modal is-wide" role="dialog" aria-modal="true" aria-labelledby="modal-detail-title">
            <div class="modal-head">
                <h3 id="modal-detail-title">Profil pasangan calon</h3>
                <button type="button" class="modal-close" data-modal-close aria-label="Tutup"><?php echo $svg('x'); ?></button>
            </div>
            <div class="modal-body">
                <div class="detail-hero">
                    <img id="detail-photo" src="" alt="Foto paslon" class="detail-photo" hidden>
                    <div id="detail-photo-empty" class="detail-photo detail-photo-empty" hidden></div>
                    <div class="detail-info">
                        <span id="detail-no" class="no-badge" style="align-self:flex-start;"></span>
                        <div><span class="role">Calon ketua</span><h4 id="detail-ketua"></h4></div>
                        <div><span class="role">Calon wakil</span><h4 id="detail-wakil"></h4></div>
                        <div class="muted" id="detail-alamat"></div>
                    </div>
                </div>
                <h5 style="margin:0 0 8px;">Visi &amp; misi</h5>
                <div class="detail-box" id="detail-visi"></div>
                <div class="detail-votes">
                    <div><strong>Perolehan suara</strong><strong id="detail-votes" style="color:var(--green);"></strong></div>
                    <div class="meter" style="height:8px;"><span id="detail-fill" style="width:0%"></span></div>
                </div>
            </div>
            <div class="modal-foot"><button type="button" class="btn btn-outline" data-modal-close>Tutup</button></div>
        </div>
    </div>

    <!-- Modal: hapus paslon -->
    <div class="modal-backdrop" id="modal-delete">
        <div class="modal" role="dialog" aria-modal="true" aria-labelledby="modal-delete-title">
            <div class="modal-head">
                <h3 id="modal-delete-title" style="color:var(--danger);">Hapus pasangan calon</h3>
                <button type="button" class="modal-close" data-modal-close aria-label="Tutup"><?php echo $svg('x'); ?></button>
            </div>
            <form id="form-delete" method="post" action="">
                <?php echo csrf_field(); ?>
                <?php echo method_field('DELETE'); ?>
                <div class="modal-body">
                    <p style="margin-top:0;">Hapus pasangan calon nomor <strong id="delete-no"></strong>: <strong id="delete-names"></strong>?</p>
                    <div class="notice" id="delete-votes-warning" hidden>
                        <strong>Paslon ini sudah memperoleh <span id="delete-votes">0</span> suara.</strong>
                        <p>Menghapusnya akan membatalkan suara terkait.</p>
                        <label class="check-line is-danger"><input type="checkbox" name="force" value="1" id="delete-force"> <b>Saya paham risikonya dan tetap ingin menghapus</b></label>
                    </div>
                    <p class="muted" style="margin:0;">Data dan foto dihapus permanen, dan tindakan ini dicatat di Log Aktivitas.</p>
                </div>
                <div class="modal-foot">
                    <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                    <button type="submit" class="btn btn-danger">Hapus permanen</button>
                </div>
            </form>
        </div>
    </div>

    <script>
    (() => {
        'use strict';
        const $ = (id) => document.getElementById(id);
        const MAX_PHOTO = 2 * 1024 * 1024;

        /* Modal: body halaman dikunci saat modal terbuka, isi modal yang di-scroll */
        const openModal = (id) => { $(id)?.classList.add('is-open'); document.body.classList.add('modal-open'); };
        const closeModals = () => {
            document.querySelectorAll('.modal-backdrop.is-open').forEach((m) => m.classList.remove('is-open'));
            document.body.classList.remove('modal-open');
        };
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeModals(); });

        /* Menu profil */
        const pBtn = $('profile-btn'), pMenu = $('profile-menu');
        const setMenu = (open) => { pMenu.hidden = !open; pBtn.setAttribute('aria-expanded', String(open)); };
        pBtn.addEventListener('click', (e) => { e.stopPropagation(); setMenu(pMenu.hidden); });
        document.addEventListener('click', (e) => { if (!pMenu.hidden && !pMenu.contains(e.target)) setMenu(false); });

        /* Pindah tampilan kartu / tabel */
        const setView = (mode) => {
            const isTable = mode === 'table';
            $('view-cards').hidden = isTable;
            $('view-table').hidden = !isTable;
            document.querySelectorAll('[data-view]').forEach((b) => b.classList.toggle('is-active', b.dataset.view === mode));
        };

        /* Pratinjau nama berkas + cek ukuran */
        document.addEventListener('change', (e) => {
            const input = e.target.closest('input[data-upload]');
            if (!input) return;
            const label = $(input.dataset.upload);
            const file = input.files[0];
            if (file && file.size > MAX_PHOTO) {
                alert('Ukuran foto maksimal 2 MB. Pilih foto lain.');
                input.value = '';
            }
            label.textContent = input.files[0] ? 'Dipilih: ' + input.files[0].name : label.dataset.default;
        });

        const fill = (id, v) => { $(id).value = v ?? ''; };

        const openEdit = (d) => {
            $('form-edit').action = d.update_url;
            fill('edit-no-urut', d.no_urut); fill('edit-nama-ketua', d.nama_ketua); fill('edit-nama-wakil', d.nama_wakil);
            fill('edit-alamat', d.alamat); fill('edit-rt', d.rt); fill('edit-rw', d.rw); fill('edit-visi-misi', d.visi_misi);
            fill('edit-foto', '');
            const t = $('edit-foto-text'); t.textContent = t.dataset.default;
            $('edit-current-photo-box').hidden = !d.foto_url;
            if (d.foto_url) $('edit-current-photo').src = d.foto_url;
            $('form-edit').querySelector('[name="hapus_foto"]').checked = false;
            openModal('modal-edit');
        };

        const openDetail = (d) => {
            $('detail-no').textContent = 'No. urut ' + String(d.no_urut).padStart(2, '0');
            $('detail-ketua').textContent = d.nama_ketua;
            $('detail-wakil').textContent = d.nama_wakil;
            $('detail-alamat').textContent = (d.alamat || '-') + ' (' + (d.wilayah || '-') + ')';
            $('detail-visi').textContent = d.visi_misi || 'Visi dan misi belum diisi.';
            $('detail-photo').hidden = !d.foto_url;
            $('detail-photo-empty').hidden = !!d.foto_url;
            if (d.foto_url) $('detail-photo').src = d.foto_url; else $('detail-photo-empty').textContent = 'No. ' + d.no_urut;
            $('detail-votes').textContent = d.votes_count + ' suara (' + d.persentase + '%)';
            $('detail-fill').style.width = Math.max(0, Math.min(100, d.persentase)) + '%';
            openModal('modal-detail');
        };

        const openDelete = (d) => {
            $('form-delete').action = d.delete_url;
            $('delete-no').textContent = d.no_urut;
            $('delete-names').textContent = d.nama_ketua + ' & ' + d.nama_wakil;
            $('delete-votes').textContent = d.votes_count;
            $('delete-votes-warning').hidden = !(d.votes_count > 0);
            $('delete-force').checked = false;
            openModal('modal-delete');
        };
        const handlers = { edit: openEdit, detail: openDetail, delete: openDelete };

        /* Satu listener untuk semua tombol */
        document.addEventListener('click', (e) => {
            if (e.target.classList.contains('modal-backdrop') || e.target.closest('[data-modal-close]')) return closeModals();
            const opener = e.target.closest('[data-modal-open]');
            if (opener) return openModal(opener.dataset.modalOpen);
            const view = e.target.closest('[data-view]');
            if (view) return setView(view.dataset.view);
            if (e.target.closest('[data-print]')) return window.print();
            const btn = e.target.closest('[data-act]');
            if (btn) handlers[btn.dataset.act]?.(JSON.parse(btn.dataset.kandidat));
        });
    })();
    </script>
</body>
</html>