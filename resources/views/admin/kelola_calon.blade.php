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
$roleLabel   = 'Admin';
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
    <link rel="stylesheet" href="{{ asset('css/kelola_pemilihan.css') }}">
    <link rel="stylesheet" href="{{ asset('css/kelola_calon.css') }}">
</head>
<body>
    <?php echo view('sidebar', ['role' => 'admin'])->render(); ?>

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
                <a href="<?php echo route('admin.dashboard'); ?>">Beranda</a>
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