<?php
/**
 * Partial: Daftar & Manajemen Sesi Pemilihan Multi-Wilayah (RT/RW / Kelurahan).
 * Disertakan dari halaman admin.kelola_pemilihan.
 * Simpan sebagai: resources/views/admin/partials/sesi_pemilihan.blade.php
 *
 * @var \Illuminate\Support\Collection $sesi_list
 * @var array<string, string> $sesi_statuses
 * @var \Illuminate\Database\Eloquent\Collection $all_kandidats
 */
$escSesi = fn ($v) => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');

// ---------- Ikon SVG (gaya Lucide) ----------
$sxIcons = [
    'building' => '<rect width="16" height="20" x="4" y="2" rx="2"/><path d="M9 22v-4h6v4M8 6h.01M12 6h.01M16 6h.01M8 10h.01M12 10h.01M16 10h.01M8 14h.01M12 14h.01M16 14h.01"/>',
    'home'     => '<path d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/>',
    'users'    => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
    'globe'    => '<circle cx="12" cy="12" r="10"/><path d="M2 12h20"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>',
    'target'   => '<circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="6"/><circle cx="12" cy="12" r="2"/>',
    'bulb'     => '<path d="M15 14c.2-1 .7-1.7 1.5-2.5 1-.9 1.5-2.2 1.5-3.5A6 6 0 0 0 6 8c0 1 .2 2.2 1.5 3.5.7.7 1.3 1.5 1.5 2.5"/><path d="M9 18h6M10 22h4"/>',
    'calendar' => '<rect width="18" height="18" x="3" y="4" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
    'clock'    => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
    'check'    => '<circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/>',
    'pause'    => '<rect x="6" y="4" width="4" height="16"/><rect x="14" y="4" width="4" height="16"/>',
    'play'     => '<polygon points="6 3 20 12 6 21 6 3"/>',
    'flag'     => '<path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"/><line x1="4" x2="4" y1="22" y2="15"/>',
    'timer'    => '<path d="M10 2h4M12 14l3-3"/><circle cx="12" cy="14" r="8"/>',
    'pencil'   => '<path d="M17 3a2.85 2.85 0 0 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/>',
    'trash'    => '<path d="M3 6h18M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M10 11v6M14 11v6"/>',
    'pin'      => '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>',
    'plus'     => '<path d="M12 5v14M5 12h14"/>',
    'search'   => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/>',
];
$ic = fn (string $n, string $c = '') => '<svg class="i ' . $c . '" viewBox="0 0 24 24" aria-hidden="true">' . ($sxIcons[$n] ?? '') . '</svg>';

// ---------- Urutkan: berlangsung -> terjadwal -> ditutup sementara -> selesai ----------
$statusOrder = ['dibuka' => 0, 'scheduled' => 1, 'ditutup' => 2, 'selesai' => 3];
$sesiSorted = $sesi_list
    ->sortBy(fn ($s) => [$statusOrder[$s->computed_status] ?? 9, $s->start_at?->timestamp ?? 0])
    ->values();

$counts = [
    'all'       => $sesiSorted->count(),
    'dibuka'    => $sesiSorted->filter(fn ($s) => $s->computed_status === 'dibuka')->count(),
    'scheduled' => $sesiSorted->filter(fn ($s) => $s->computed_status === 'scheduled')->count(),
    'ditutup'   => $sesiSorted->filter(fn ($s) => $s->computed_status === 'ditutup')->count(),
    'selesai'   => $sesiSorted->filter(fn ($s) => $s->computed_status === 'selesai')->count(),
];

$statusMeta = [
    'dibuka'    => ['label' => 'Sedang berlangsung', 'cls' => 'live'],
    'scheduled' => ['label' => 'Terjadwal',          'cls' => 'scheduled'],
    'ditutup'   => ['label' => 'Ditutup sementara',  'cls' => 'paused'],
    'selesai'   => ['label' => 'Selesai (final)',    'cls' => 'done'],
];

$pad2 = fn ($v) => str_pad((string) $v, 2, '0', STR_PAD_LEFT);

$wilayahOf = function ($s) use ($pad2) {
    $rt = !empty($s->rt) ? $pad2($s->rt) : null;
    $rw = !empty($s->rw) ? $pad2($s->rw) : null;
    if ($rt && $rw) return ['building', "RT {$rt} / RW {$rw}", 'rt_rw'];
    if ($rt)        return ['home', "Khusus RT {$rt}", 'rt'];
    if ($rw)        return ['users', "Khusus RW {$rw} (semua RT)", 'rw'];
    return ['globe', 'Seluruh kelurahan', 'kelurahan'];
};

$durasiOf = function ($s) {
    if (!$s->start_at || !$s->end_at) return '-';
    $total = $s->start_at->diffInMinutes($s->end_at);
    $h = intdiv($total, 60);
    $m = $total % 60;
    $parts = [];
    if ($h > 0) $parts[] = "{$h} jam";
    if ($m > 0 || $h === 0) $parts[] = "{$m} menit";
    return implode(' ', $parts);
};

$rentangOf = function ($s) {
    if (!$s->start_at || !$s->end_at) return '-';
    if ($s->start_at->isSameDay($s->end_at)) {
        return $s->start_at->translatedFormat('d M Y') . ', ' . $s->start_at->format('H:i') . ' – ' . $s->end_at->format('H:i') . ' WIB';
    }
    return $s->start_at->translatedFormat('d M, H:i') . ' → ' . $s->end_at->translatedFormat('d M Y, H:i') . ' WIB';
};
?>

<div id="sesi-management-root">

    <!-- ================= JUDUL HALAMAN ================= -->
    <div class="sx-page-head">
        <div>
            <h1 class="sx-page-title">Jadwal Sesi Pemilihan per Wilayah</h1>
            <p class="sx-page-sub">
                Atur kapan tiap wilayah (RT / RW) bisa mencoblos. Total Sesi Wilayah: <strong><?php echo $counts['all']; ?> sesi</strong> terdaftar.
            </p>
        </div>
        <button type="button" class="btn btn-green" onclick="openTambahSesiModal()">
            <?php echo $ic('plus'); ?> Buat Jadwal Sesi
        </button>
    </div>

    <!-- Panduan singkat (dilipat agar tidak memenuhi layar) -->
    <details class="sx-guide">
        <summary><?php echo $ic('bulb'); ?> Bagaimana jadwal sesi bekerja?</summary>
        <ul>
            <li>Sesi dibuka otomatis saat jam mulai tiba dan ditutup otomatis saat jam selesai berakhir.</li>
            <li>Warga hanya melihat calon dan hanya bisa mencoblos ketika sesi wilayahnya <strong>sedang berlangsung</strong>. Calon dari wilayah lain disembunyikan.</li>
            <li>Masih ada antrean pemilih? Pilih <strong>Tambah waktu</strong> sebelum jam selesai habis.</li>
            <li>Klik <strong>Selesaikan</strong> setelah semua warga memilih agar hasil suara menjadi final dan pemenang tampil di halaman Hasil Voting.</li>
        </ul>
    </details>

    <?php if ($sesiSorted->isEmpty()) : ?>

        <!-- ================= KONDISI KOSONG ================= -->
        <div class="sx-empty">
            <div class="sx-empty-icon"><?php echo $ic('calendar', 'i-xl'); ?></div>
            <h2>Belum ada sesi pemilihan</h2>
            <p>Buat sesi pertama untuk menentukan wilayah, jam pemungutan suara, dan pasangan calon yang bisa dipilih warga.</p>
            <button type="button" class="btn btn-green" onclick="openTambahSesiModal()">Buat sesi pertama</button>
        </div>

    <?php else : ?>

        <!-- ================= FILTER STATUS + PENCARIAN ================= -->
        <div class="sx-toolbar">
            <div class="sx-tabs" role="group" aria-label="Saring sesi berdasarkan status">
                <button type="button" class="sx-tab" data-filter="all" aria-pressed="true">Semua <span class="sx-tab-count"><?php echo $counts['all']; ?></span></button>
                <button type="button" class="sx-tab" data-filter="dibuka" aria-pressed="false">
                    <?php if ($counts['dibuka'] > 0) : ?><span class="sx-pulse-dot"></span><?php endif; ?>Berlangsung <span class="sx-tab-count"><?php echo $counts['dibuka']; ?></span>
                </button>
                <button type="button" class="sx-tab" data-filter="scheduled" aria-pressed="false">Terjadwal <span class="sx-tab-count"><?php echo $counts['scheduled']; ?></span></button>
                <button type="button" class="sx-tab" data-filter="ditutup" aria-pressed="false">Ditutup sementara <span class="sx-tab-count"><?php echo $counts['ditutup']; ?></span></button>
                <button type="button" class="sx-tab" data-filter="selesai" aria-pressed="false">Selesai <span class="sx-tab-count"><?php echo $counts['selesai']; ?></span></button>
            </div>
            <div class="sx-search">
                <?php echo $ic('search'); ?>
                <input type="search" id="sx-search" class="input" placeholder="Cari nama sesi atau wilayah" aria-label="Cari sesi">
            </div>
        </div>

        <!-- ================= DAFTAR SESI ================= -->
        <div class="sx-grid panel-kendali-cepat" id="kesi-grid">
            <?php foreach ($sesiSorted as $sesi) : ?>
                <?php
                    $cStatus = $sesi->computed_status;
                    $meta = $statusMeta[$cStatus] ?? ['label' => ucfirst((string) $sesi->status), 'cls' => 'paused'];
                    [$wIcon, $wText, $scopeType] = $wilayahOf($sesi);

                    $kandidatIds = $sesi->kandidat_ids ?? [];
                    $totalPaslon = empty($kandidatIds) ? $all_kandidats->count() : count($kandidatIds);

                    $clockLabel = match ($cStatus) {
                        'scheduled' => 'Mulai dalam',
                        'dibuka'    => 'Sisa waktu',
                        'selesai'   => 'Pemungutan suara',
                        default     => 'Status',
                    };

                    $editPayload = [
                        'id'           => $sesi->id,
                        'nama'         => $sesi->nama,
                        'scope_type'   => $scopeType,
                        'rt'           => $sesi->rt ?? '',
                        'rw'           => $sesi->rw ?? '',
                        'start_at'     => $sesi->start_at?->format('Y-m-d\TH:i'),
                        'end_at'       => $sesi->end_at?->format('Y-m-d\TH:i'),
                        'status'       => $sesi->status,
                        'kandidat_ids' => $sesi->kandidat_ids ?? [],
                        'update_url'   => route('admin.kelola-pemilihan.sesi.update', $sesi->id),
                    ];
                ?>
                <article class="sx-card is-<?php echo $meta['cls']; ?>"
                         data-kesi-card="<?php echo $sesi->id; ?>"
                         data-status="<?php echo $escSesi($cStatus); ?>"
                         data-search="<?php echo $escSesi(mb_strtolower($sesi->nama . ' ' . $wText)); ?>">

                    <header class="sx-card-head">
                        <div class="sx-card-title">
                            <h3><?php echo $escSesi($sesi->nama); ?></h3>
                            <span class="sx-wilayah"><?php echo $ic($wIcon); ?> <?php echo $escSesi($wText); ?></span>
                        </div>
                        <span class="sx-badge sx-badge-<?php echo $meta['cls']; ?>" data-kesi-pill>
                            <?php if ($cStatus === 'dibuka') : ?><span class="sx-pulse-dot"></span><?php endif; ?>
                            <?php echo $escSesi($meta['label']); ?>
                        </span>
                    </header>

                    <!-- Waktu pemilihan realtime -->
                    <div class="sx-clock"
                         data-kesi-clock
                         data-start="<?php echo $escSesi($sesi->start_at?->toIso8601String()); ?>"
                         data-end="<?php echo $escSesi($sesi->end_at?->toIso8601String()); ?>"
                         data-status="<?php echo $escSesi($cStatus); ?>">
                        <span class="sx-clock-label" data-kesi-clock-label><?php echo $clockLabel; ?></span>
                        <span class="sx-clock-value" data-kesi-clock-value>--:--:--</span>
                        <?php if ($cStatus === 'dibuka') : ?>
                            <div class="sx-progress" aria-hidden="true"><span data-kesi-progress></span></div>
                        <?php endif; ?>
                        <span class="sx-clock-range"><?php echo $ic('clock'); ?> <?php echo $escSesi($rentangOf($sesi)); ?></span>
                    </div>

                    <dl class="sx-meta">
                        <div>
                            <dt>Suara masuk</dt>
                            <dd><?php echo number_format((int) ($sesi->votes_count ?? 0), 0, ',', '.'); ?></dd>
                        </div>
                        <div>
                            <dt>Pasangan calon</dt>
                            <dd title="<?php echo empty($kandidatIds) ? 'Semua paslon sesuai wilayah dapat dicoblos' : count($kandidatIds) . ' paslon dipilih'; ?>"><?php echo $totalPaslon; ?></dd>
                        </div>
                        <div>
                            <dt>Durasi</dt>
                            <dd class="sx-meta-text"><?php echo $escSesi($durasiOf($sesi)); ?></dd>
                        </div>
                    </dl>

                    <!-- Aksi utama -->
                    <div class="sx-primary">
                        <?php if ($cStatus === 'selesai') : ?>
                            <span class="sx-done-note"><?php echo $ic('check'); ?> Selesai — hasil sudah final</span>
                        <?php else : ?>
                            <?php if ($cStatus === 'dibuka') : ?>
                                <button type="button" class="sx-btn sx-btn-lock" data-kesi-act="lock" data-kesi-id="<?php echo $sesi->id; ?>" data-kesi-nama="<?php echo $escSesi($sesi->nama); ?>"><?php echo $ic('pause'); ?> Tutup sementara</button>
                            <?php else : ?>
                                <button type="button" class="sx-btn sx-btn-open" data-kesi-act="open" data-kesi-id="<?php echo $sesi->id; ?>" data-kesi-nama="<?php echo $escSesi($sesi->nama); ?>"><?php echo $ic('play'); ?> Buka sekarang</button>
                            <?php endif; ?>
                            <button type="button" class="sx-btn sx-btn-finish" data-kesi-act="finish" data-kesi-id="<?php echo $sesi->id; ?>" data-kesi-nama="<?php echo $escSesi($sesi->nama); ?>"><?php echo $ic('flag'); ?> Selesaikan</button>
                        <?php endif; ?>
                    </div>

                    <!-- Aksi lainnya -->
                    <footer class="sx-card-foot">
                        <div class="sx-foot-left">
                            <?php if ($cStatus !== 'selesai') : ?>
                                <button type="button" class="sx-btn sx-btn-quiet"
                                        data-sx-extend
                                        data-id="<?php echo $sesi->id; ?>"
                                        data-nama="<?php echo $escSesi($sesi->nama); ?>"
                                        data-end="<?php echo $escSesi($sesi->end_at?->translatedFormat('H:i')); ?>"
                                        data-url="<?php echo $escSesi(url('/admin/kelola-pemilihan/sesi/' . $sesi->id . '/perpanjang')); ?>"
                                        title="Tambah waktu jika masih ada antrean pemilih"><?php echo $ic('timer'); ?> Tambah waktu</button>
                            <?php endif; ?>
                            <button type="button" class="sx-btn sx-btn-quiet"
                                    data-sx-edit
                                    data-sesi="<?php echo $escSesi(json_encode($editPayload, JSON_UNESCAPED_UNICODE)); ?>"
                                    title="Ubah rincian sesi"><?php echo $ic('pencil'); ?> Edit</button>
                        </div>
                        <form method="post"
                              action="<?php echo route('admin.kelola-pemilihan.sesi.destroy', $sesi->id); ?>"
                              data-confirm="Sesi &quot;<?php echo $escSesi($sesi->nama); ?>&quot; beserta seluruh data suara di dalamnya akan dihapus permanen dan tidak bisa dikembalikan."
                              data-confirm-title="Hapus sesi ini?"
                              data-confirm-ok="Hapus permanen"
                              data-confirm-tone="danger">
                            <?php echo csrf_field(); ?>
                            <?php echo method_field('DELETE'); ?>
                            <button type="submit" class="sx-btn sx-btn-danger" title="Hapus sesi"><?php echo $ic('trash'); ?> Hapus</button>
                        </form>
                    </footer>
                </article>
            <?php endforeach; ?>
        </div>

        <div class="sx-empty sx-empty-small" id="sx-no-result" hidden>
            <h2>Tidak ada sesi yang cocok</h2>
            <p>Ubah kata kunci pencarian atau pilih status "Semua".</p>
        </div>

    <?php endif; ?>
</div>

<!-- ================= MODAL KONFIRMASI (dipakai semua aksi penting) ================= -->
<div class="modal-backdrop" id="modal-confirm">
    <div class="modal modal-sm" role="alertdialog" aria-modal="true" aria-labelledby="confirm-title" aria-describedby="confirm-message">
        <div class="modal-head">
            <h3 id="confirm-title">Konfirmasi</h3>
        </div>
        <div class="modal-body">
            <p id="confirm-message" class="confirm-message"></p>
        </div>
        <div class="modal-foot">
            <button type="button" class="btn btn-ghost" id="confirm-cancel">Batal</button>
            <button type="button" class="btn btn-green" id="confirm-ok">Lanjutkan</button>
        </div>
    </div>
</div>

<!-- ================= MODAL TAMBAH SESI BARU ================= -->
<div class="modal-backdrop" id="modal-tambah-sesi">
    <div class="modal modal-lg" role="dialog" aria-modal="true" aria-labelledby="modal-tambah-sesi-title">
        <div class="modal-head">
            <h3 id="modal-tambah-sesi-title">Buat sesi pemilihan baru</h3>
            <button type="button" class="modal-close" onclick="closeTambahSesiModal()" aria-label="Tutup">&times;</button>
        </div>
        <form method="post" action="<?php echo route('admin.kelola-pemilihan.sesi.store'); ?>" id="form-tambah-sesi">
            <?php echo csrf_field(); ?>
            <div class="modal-body">

                <p class="form-section">Siapa yang memilih?</p>
                <div class="sesi-scope-tiles">
                    <label class="sesi-scope-tile">
                        <input type="radio" name="scope_selector" value="rt_rw" checked onchange="handleScopeChange('tambah', this.value)">
                        <div class="tile-content"><span class="tile-icon"><?php echo $ic('target', 'i-lg'); ?></span><strong>RT &amp; RW tertentu</strong><small>Hanya warga RT dan RW yang cocok</small></div>
                    </label>
                    <label class="sesi-scope-tile">
                        <input type="radio" name="scope_selector" value="rt" onchange="handleScopeChange('tambah', this.value)">
                        <div class="tile-content"><span class="tile-icon"><?php echo $ic('home', 'i-lg'); ?></span><strong>Khusus RT</strong><small>Semua warga di RT tersebut</small></div>
                    </label>
                    <label class="sesi-scope-tile">
                        <input type="radio" name="scope_selector" value="rw" onchange="handleScopeChange('tambah', this.value)">
                        <div class="tile-content"><span class="tile-icon"><?php echo $ic('users', 'i-lg'); ?></span><strong>Khusus RW</strong><small>Semua RT dalam RW tersebut</small></div>
                    </label>
                    <label class="sesi-scope-tile">
                        <input type="radio" name="scope_selector" value="kelurahan" onchange="handleScopeChange('tambah', this.value)">
                        <div class="tile-content"><span class="tile-icon"><?php echo $ic('globe', 'i-lg'); ?></span><strong>Pemilihan Kelurahan</strong><small>Seluruh warga kelurahan bisa memilih</small></div>
                    </label>
                </div>

                <div class="row-2" id="tambah-row-rtrw" style="margin-top:14px;">
                    <div class="field" id="tambah-field-rt">
                        <label class="label" for="tambah_sesi_rt">Nomor RT <span class="req">*</span></label>
                        <input type="text" id="tambah_sesi_rt" name="rt" class="input" placeholder="Contoh: 01" maxlength="10" required oninput="autoSuggestNama('tambah')">
                    </div>
                    <div class="field" id="tambah-field-rw">
                        <label class="label" for="tambah_sesi_rw">Nomor RW <span class="req">*</span></label>
                        <input type="text" id="tambah_sesi_rw" name="rw" class="input" placeholder="Contoh: 02" maxlength="10" required oninput="autoSuggestNama('tambah')">
                    </div>
                </div>

                <div class="field">
                    <div class="label-row">
                        <label class="label" for="tambah_sesi_nama">Nama sesi <span class="req">*</span></label>
                        <button type="button" class="btn-text-link" onclick="autoSuggestNama('tambah', true)">Isi nama otomatis</button>
                    </div>
                    <input type="text" id="tambah_sesi_nama" name="nama" class="input" placeholder="Contoh: Pemilihan Ketua RT 01 / RW 02" required oninput="this.dataset.auto='0'">
                    <span class="hint">Nama ini tampil di kartu pemilihan warga dan berita acara.</span>
                </div>

                <p class="form-section">Kapan pemungutan suara?</p>
                <div class="row-2">
                    <div class="field">
                        <label class="label" for="tambah_sesi_start">Waktu mulai <span class="req">*</span></label>
                        <input type="datetime-local" id="tambah_sesi_start" name="start_at" class="input" required onchange="calcDuration('tambah')">
                    </div>
                    <div class="field">
                        <label class="label" for="tambah_sesi_end">Waktu selesai <span class="req">*</span></label>
                        <input type="datetime-local" id="tambah_sesi_end" name="end_at" class="input" required onchange="calcDuration('tambah')">
                    </div>
                </div>
                <div id="tambah-durasi-info" class="sesi-durasi-banner" hidden>
                    <?php echo $ic('clock'); ?> Durasi pemilihan: <strong id="tambah-durasi-text">-</strong>
                </div>

                <div class="field">
                    <label class="label" for="tambah_sesi_status">Status awal</label>
                    <select id="tambah_sesi_status" name="status" class="input">
                        <?php foreach ($sesi_statuses as $val => $lbl) : ?>
                            <option value="<?php echo $escSesi($val); ?>" <?php echo $val === 'scheduled' ? 'selected' : ''; ?>><?php echo $escSesi($lbl); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <span class="hint">Pilih <strong>Terjadwal</strong> agar voting dibuka otomatis saat jam mulai tiba.</span>
                </div>

                <p class="form-section">Siapa yang bisa dipilih?</p>
                <div class="label-row">
                    <span class="hint" style="margin:0;"><span id="tambah-kand-count">0 dipilih</span> &middot; kosongkan semua untuk memakai seluruh calon sesuai wilayah</span>
                    <span class="label-actions">
                        <button type="button" class="btn-text-link" onclick="toggleAllKandidat('tambah', true)">Pilih semua</button>
                        <button type="button" class="btn-text-link" onclick="toggleAllKandidat('tambah', false)">Kosongkan</button>
                    </span>
                </div>

                <?php if ($all_kandidats->isEmpty()) : ?>
                    <div class="empty">Belum ada pasangan calon. <a href="<?php echo route('admin.kelola-calon'); ?>" target="_blank">Tambah calon terlebih dahulu</a>.</div>
                <?php else : ?>
                    <div class="kandidat-list" id="tambah-kandidat-container">
                        <?php foreach ($all_kandidats as $k) : ?>
                            <label class="kandidat" for="tambah-k-<?php echo $k->id; ?>" data-cand-rt="<?php echo $escSesi(ltrim((string) $k->rt, '0')); ?>" data-cand-rw="<?php echo $escSesi(ltrim((string) $k->rw, '0')); ?>">
                                <div class="kandidat-info">
                                    <div class="kandidat-foto">
                                        <?php if (!empty($k->foto_url)) : ?>
                                            <img src="<?php echo $escSesi($k->foto_url); ?>" alt="Foto paslon <?php echo $escSesi($k->no_urut); ?>" loading="lazy" onerror="this.remove()">
                                        <?php endif; ?>
                                        <?php echo $ic('user', 'i-lg'); ?>
                                        <span class="kandidat-no"><?php echo $pad2($k->no_urut); ?></span>
                                    </div>
                                    <div>
                                        <strong><?php echo $escSesi($k->nama_ketua); ?> &amp; <?php echo $escSesi($k->nama_wakil); ?></strong>
                                        <span class="sub"><?php echo $ic('pin'); ?> <?php echo $escSesi($k->wilayah); ?></span>
                                    </div>
                                </div>
                                <input type="checkbox" class="check tambah-k-check" id="tambah-k-<?php echo $k->id; ?>" name="kandidat_ids[]" value="<?php echo $k->id; ?>">
                            </label>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            <div class="modal-foot">
                <button type="button" class="btn btn-ghost" onclick="closeTambahSesiModal()">Batal</button>
                <button type="submit" class="btn btn-green">Simpan sesi</button>
            </div>
        </form>
    </div>
</div>

<!-- ================= MODAL EDIT SESI ================= -->
<div class="modal-backdrop" id="modal-edit-sesi">
    <div class="modal modal-lg" role="dialog" aria-modal="true" aria-labelledby="modal-edit-sesi-title">
        <div class="modal-head">
            <h3 id="modal-edit-sesi-title">Edit sesi pemilihan</h3>
            <button type="button" class="modal-close" onclick="closeEditSesiModal()" aria-label="Tutup">&times;</button>
        </div>
        <form method="post" id="form-edit-sesi" action="">
            <?php echo csrf_field(); ?>
            <?php echo method_field('PUT'); ?>
            <div class="modal-body">

                <p class="form-section">Siapa yang memilih?</p>
                <div class="sesi-scope-tiles">
                    <label class="sesi-scope-tile">
                        <input type="radio" name="edit_scope_selector" value="rt_rw" onchange="handleScopeChange('edit', this.value)">
                        <div class="tile-content"><span class="tile-icon"><?php echo $ic('target', 'i-lg'); ?></span><strong>RT &amp; RW tertentu</strong><small>Hanya warga RT dan RW yang cocok</small></div>
                    </label>
                    <label class="sesi-scope-tile">
                        <input type="radio" name="edit_scope_selector" value="rt" onchange="handleScopeChange('edit', this.value)">
                        <div class="tile-content"><span class="tile-icon"><?php echo $ic('home', 'i-lg'); ?></span><strong>Khusus RT</strong><small>Semua warga di RT tersebut</small></div>
                    </label>
                    <label class="sesi-scope-tile">
                        <input type="radio" name="edit_scope_selector" value="rw" onchange="handleScopeChange('edit', this.value)">
                        <div class="tile-content"><span class="tile-icon"><?php echo $ic('users', 'i-lg'); ?></span><strong>Khusus RW</strong><small>Semua RT dalam RW tersebut</small></div>
                    </label>
                    <label class="sesi-scope-tile">
                        <input type="radio" name="edit_scope_selector" value="kelurahan" onchange="handleScopeChange('edit', this.value)">
                        <div class="tile-content"><span class="tile-icon"><?php echo $ic('globe', 'i-lg'); ?></span><strong>Pemilihan Kelurahan</strong><small>Seluruh warga kelurahan bisa memilih</small></div>
                    </label>
                </div>

                <div class="row-2" id="edit-row-rtrw" style="margin-top:14px;">
                    <div class="field" id="edit-field-rt">
                        <label class="label" for="edit_sesi_rt">Nomor RT <span class="req">*</span></label>
                        <input type="text" id="edit_sesi_rt" name="rt" class="input" placeholder="Contoh: 01" maxlength="10">
                    </div>
                    <div class="field" id="edit-field-rw">
                        <label class="label" for="edit_sesi_rw">Nomor RW <span class="req">*</span></label>
                        <input type="text" id="edit_sesi_rw" name="rw" class="input" placeholder="Contoh: 02" maxlength="10">
                    </div>
                </div>

                <div class="field">
                    <label class="label" for="edit_sesi_nama">Nama sesi <span class="req">*</span></label>
                    <input type="text" id="edit_sesi_nama" name="nama" class="input" required oninput="this.dataset.auto='0'">
                </div>

                <p class="form-section">Kapan pemungutan suara?</p>
                <div class="row-2">
                    <div class="field">
                        <label class="label" for="edit_sesi_start">Waktu mulai <span class="req">*</span></label>
                        <input type="datetime-local" id="edit_sesi_start" name="start_at" class="input" required onchange="calcDuration('edit')">
                    </div>
                    <div class="field">
                        <label class="label" for="edit_sesi_end">Waktu selesai <span class="req">*</span></label>
                        <input type="datetime-local" id="edit_sesi_end" name="end_at" class="input" required onchange="calcDuration('edit')">
                    </div>
                </div>
                <div id="edit-durasi-info" class="sesi-durasi-banner" hidden>
                    <?php echo $ic('clock'); ?> Durasi pemilihan: <strong id="edit-durasi-text">-</strong>
                </div>

                <div class="field">
                    <label class="label" for="edit_sesi_status">Status sesi</label>
                    <select id="edit_sesi_status" name="status" class="input">
                        <?php foreach ($sesi_statuses as $val => $lbl) : ?>
                            <option value="<?php echo $escSesi($val); ?>"><?php echo $escSesi($lbl); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <p class="form-section">Siapa yang bisa dipilih?</p>
                <div class="label-row">
                    <span class="hint" style="margin:0;"><span id="edit-kand-count">0 dipilih</span> &middot; kosongkan semua untuk memakai seluruh calon sesuai wilayah</span>
                    <span class="label-actions">
                        <button type="button" class="btn-text-link" onclick="toggleAllKandidat('edit', true)">Pilih semua</button>
                        <button type="button" class="btn-text-link" onclick="toggleAllKandidat('edit', false)">Kosongkan</button>
                    </span>
                </div>

                <?php if (!$all_kandidats->isEmpty()) : ?>
                    <div class="kandidat-list" id="edit-kandidat-container">
                        <?php foreach ($all_kandidats as $k) : ?>
                            <label class="kandidat" for="edit-k-<?php echo $k->id; ?>">
                                <div class="kandidat-info">
                                    <div class="kandidat-foto">
                                        <?php if (!empty($k->foto_url)) : ?>
                                            <img src="<?php echo $escSesi($k->foto_url); ?>" alt="Foto paslon <?php echo $escSesi($k->no_urut); ?>" loading="lazy" onerror="this.remove()">
                                        <?php endif; ?>
                                        <?php echo $ic('user', 'i-lg'); ?>
                                        <span class="kandidat-no"><?php echo $pad2($k->no_urut); ?></span>
                                    </div>
                                    <div>
                                        <strong><?php echo $escSesi($k->nama_ketua); ?> &amp; <?php echo $escSesi($k->nama_wakil); ?></strong>
                                        <span class="sub"><?php echo $ic('pin'); ?> <?php echo $escSesi($k->wilayah); ?></span>
                                    </div>
                                </div>
                                <input type="checkbox" class="check edit-k-check" id="edit-k-<?php echo $k->id; ?>" name="kandidat_ids[]" value="<?php echo $k->id; ?>">
                            </label>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            <div class="modal-foot">
                <button type="button" class="btn btn-ghost" onclick="closeEditSesiModal()">Batal</button>
                <button type="submit" class="btn btn-green">Simpan perubahan</button>
            </div>
        </form>
    </div>
</div>

<!-- ================= MODAL TAMBAH WAKTU ================= -->
<div class="modal-backdrop" id="modal-extend-sesi">
    <div class="modal modal-sm" role="dialog" aria-modal="true" aria-labelledby="modal-extend-sesi-title">
        <div class="modal-head">
            <h3 id="modal-extend-sesi-title">Tambah waktu sesi</h3>
            <button type="button" class="modal-close" onclick="closeExtendSesiModal()" aria-label="Tutup">&times;</button>
        </div>
        <form method="post" id="form-extend-sesi" action="">
            <?php echo csrf_field(); ?>
            <div class="modal-body">
                <p id="extend-sesi-desc" class="confirm-message" style="margin-top:0;">Tambah waktu untuk sesi ini.</p>
                <p class="hint" style="margin:0 0 14px;">Jam selesai akan digeser sesuai pilihan di bawah. Jika sesi sedang ditutup sementara, bilik suara dibuka kembali.</p>

                <div class="choices">
                    <label class="choice"><input type="radio" class="check" name="minutes" value="15"> + 15 menit</label>
                    <label class="choice"><input type="radio" class="check" name="minutes" value="30" checked> + 30 menit</label>
                    <label class="choice"><input type="radio" class="check" name="minutes" value="60"> + 1 jam</label>
                    <label class="choice"><input type="radio" class="check" name="minutes" value="120"> + 2 jam</label>
                    <label class="choice" style="grid-column:span 2;"><input type="radio" class="check" name="minutes" value="custom"> Atur sendiri (menit)</label>
                </div>

                <div class="field" id="sesi-custom-minutes-wrap" style="margin:14px 0 0;" hidden>
                    <label class="label" for="sesi_custom_minutes">Jumlah menit tambahan</label>
                    <input type="number" id="sesi_custom_minutes" name="custom_minutes" class="input" min="1" max="1440" placeholder="Contoh: 45">
                    <span class="hint">Isi 1 sampai 1440 menit (maksimal 24 jam).</span>
                </div>
            </div>
            <div class="modal-foot">
                <button type="button" class="btn btn-ghost" onclick="closeExtendSesiModal()">Batal</button>
                <button type="submit" class="btn btn-green">Tambah waktu</button>
            </div>
        </form>
    </div>
</div>

<style>
/* ================= Halaman & judul ================= */
.sx-page-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; flex-wrap: wrap; margin-bottom: 14px; }
.sx-page-title { margin: 0; font-size: 26px; font-weight: 800; letter-spacing: -.01em; line-height: 1.2; color: var(--green-dark); }
.sx-page-sub { margin: 6px 0 0; color: var(--muted); max-width: 62ch; }

.sx-guide { margin-bottom: 20px; border: 1px solid var(--yellow-line); border-left: 4px solid var(--yellow); background: var(--yellow-soft); border-radius: 12px; padding: 0 16px; color: #5c4a10; }
.sx-guide summary { display: flex; align-items: center; gap: 8px; cursor: pointer; padding: 12px 0; font-weight: 700; font-size: 13.5px; color: #6b4f00; }
.sx-guide summary svg { color: var(--yellow-dark); }
.sx-guide ul { margin: 0; padding: 0 0 14px 20px; line-height: 1.7; font-size: 13px; }

/* ================= Filter & pencarian ================= */
.sx-toolbar { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin-bottom: 16px; }
.sx-tabs { display: flex; flex-wrap: wrap; gap: 6px; }
.sx-tab {
    display: inline-flex; align-items: center; gap: 7px;
    padding: 7px 13px; border: 1px solid var(--border); border-radius: 999px;
    background: #fff; color: #344054; font: inherit; font-size: 13px; font-weight: 600; cursor: pointer;
}
.sx-tab:hover { background: var(--bg); }
.sx-tab[aria-pressed="true"] { background: var(--green-dark); border-color: var(--green-dark); color: #fff; }
.sx-tab-count { min-width: 20px; padding: 0 6px; border-radius: 999px; background: rgba(11,61,32,.08); font-size: 11.5px; text-align: center; }
.sx-tab[aria-pressed="true"] .sx-tab-count { background: var(--yellow); color: #2d2200; }
.sx-search { position: relative; width: 100%; max-width: 280px; }
.sx-search svg { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: var(--muted); pointer-events: none; }
.sx-search .input { padding-left: 36px; }

/* ================= Kartu sesi ================= */
.sx-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(330px, 1fr)); gap: 16px; align-items: start; }
.sx-card {
    --st: #98a2b3; --st-soft: #f2f4f7;
    position: relative; display: flex; flex-direction: column; gap: 14px;
    padding: 18px 18px 14px; background: #fff;
    border: 1px solid var(--border); border-radius: 14px; overflow: hidden;
    box-shadow: 0 1px 3px rgba(11,61,32,.05);
}
.sx-card::before { content: ""; position: absolute; inset: 0 0 auto 0; height: 4px; background: var(--st); }
.sx-card.is-live      { --st: #15803d; --st-soft: #ecf7f0; border-color: #b7e0c4; box-shadow: 0 8px 24px rgba(21,128,61,.14); }
.sx-card.is-scheduled { --st: #eab308; --st-soft: #fef9e1; }
.sx-card.is-paused    { --st: #c2610c; --st-soft: #fff4e8; }
.sx-card.is-done      { --st: #98a2b3; --st-soft: #f2f4f7; }
.sx-card.is-done .sx-card-title h3 { color: #475467; }

.sx-card-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 10px; padding-top: 4px; }
.sx-card-title { min-width: 0; display: flex; flex-direction: column; gap: 5px; }
.sx-card-title h3 { margin: 0; font-size: 16px; line-height: 1.3; font-weight: 700; }
.sx-wilayah { display: inline-flex; align-items: center; gap: 6px; font-size: 12.5px; font-weight: 600; color: var(--green); }

.sx-badge { display: inline-flex; align-items: center; gap: 6px; flex: none; padding: 4px 10px; border-radius: 999px; font-size: 11.5px; font-weight: 700; white-space: nowrap; }
.sx-badge-live      { background: #ecf7f0; color: #14532d; border: 1px solid #b7e0c4; }
.sx-badge-scheduled { background: #fef9e1; color: #7a5b00; border: 1px solid #f3e3a0; }
.sx-badge-paused    { background: #fff4e8; color: #9a4a08; border: 1px solid #fcd9b0; }
.sx-badge-done      { background: #f2f4f7; color: #475467; border: 1px solid #eaecf0; }
.sx-pulse-dot { width: 8px; height: 8px; border-radius: 50%; background: #16a34a; animation: sx-pulse 1.6s infinite; flex: none; }
@keyframes sx-pulse { 0% { box-shadow: 0 0 0 0 rgba(22,163,74,.55); } 70% { box-shadow: 0 0 0 7px rgba(22,163,74,0); } 100% { box-shadow: 0 0 0 0 rgba(22,163,74,0); } }

/* Jam hitung mundur */
.sx-clock { display: flex; flex-direction: column; gap: 3px; padding: 12px 14px; border-radius: 12px; background: var(--st-soft); }
.sx-clock-label { font-size: 12px; font-weight: 600; color: var(--muted); }
.sx-clock-value { font-size: 24px; font-weight: 800; line-height: 1.15; font-variant-numeric: tabular-nums; letter-spacing: .02em; color: #344054; }
.sx-card.is-live .sx-clock-value { font-size: 32px; color: #14532d; }
.sx-clock-range { display: inline-flex; align-items: center; gap: 6px; margin-top: 2px; font-size: 12.5px; color: #475467; }
.sx-progress { height: 6px; margin: 6px 0 4px; border-radius: 999px; background: rgba(21,128,61,.15); overflow: hidden; }
.sx-progress span { display: block; height: 100%; width: 0; border-radius: inherit; background: linear-gradient(90deg, #15803d, #eab308); transition: width 1s linear; }

/* Ringkasan angka */
.sx-meta { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; margin: 0; }
.sx-meta > div { padding: 0 0 0 12px; border-left: 2px solid var(--yellow-line); }
.sx-meta dt { font-size: 11.5px; color: var(--muted); font-weight: 600; }
.sx-meta dd { margin: 2px 0 0; font-size: 18px; font-weight: 800; color: var(--green-dark); font-variant-numeric: tabular-nums; }
.sx-meta dd.sx-meta-text { font-size: 13.5px; font-weight: 700; padding-top: 3px; }

/* Tombol */
.sx-btn {
    display: inline-flex; align-items: center; justify-content: center; gap: 6px;
    padding: 9px 12px; border: 1px solid transparent; border-radius: 9px;
    font: inherit; font-size: 13px; font-weight: 700; cursor: pointer; background: #fff; white-space: nowrap;
    transition: background .15s, color .15s;
}
.sx-btn:disabled { opacity: .55; cursor: progress; }
.sx-primary { display: flex; gap: 8px; }
.sx-primary .sx-btn { flex: 1 1 0; }
.sx-btn-open   { background: var(--green); color: #fff; }
.sx-btn-open:hover:not(:disabled) { background: var(--green-dark); }
.sx-btn-lock   { background: #fff4e8; color: #9a4a08; border-color: #fcd9b0; }
.sx-btn-lock:hover:not(:disabled) { background: #c2610c; color: #fff; }
.sx-btn-finish { background: var(--yellow-soft); color: #5c4600; border-color: var(--yellow-line); }
.sx-btn-finish:hover:not(:disabled) { background: var(--yellow); color: #2d2200; border-color: var(--yellow); }
.sx-btn-quiet  { padding: 6px 9px; font-size: 12.5px; color: #475467; }
.sx-btn-quiet:hover { background: var(--green-soft); color: var(--green-dark); }
.sx-btn-danger { padding: 6px 9px; font-size: 12.5px; color: #d92d20; }
.sx-btn-danger:hover { background: #fef3f2; }
.sx-done-note { display: flex; align-items: center; justify-content: center; gap: 6px; flex: 1; padding: 9px 12px; border-radius: 9px; background: #f2f4f7; color: #475467; font-size: 13px; font-weight: 700; text-align: center; }

.sx-card-foot { display: flex; align-items: center; justify-content: space-between; gap: 6px; padding-top: 10px; border-top: 1px solid var(--border); }
.sx-card-foot form { margin: 0; }
.sx-foot-left { display: flex; gap: 2px; flex-wrap: wrap; }

/* ================= Kondisi kosong ================= */
.sx-empty { padding: 48px 20px; text-align: center; background: #fff; border: 1px dashed #c2cfc5; border-radius: 14px; }
.sx-empty-small { padding: 28px 20px; margin-top: 4px; }
.sx-empty-icon { width: 64px; height: 64px; margin: 0 auto 12px; display: grid; place-items: center; border-radius: 50%; background: var(--yellow-soft); color: var(--yellow-dark); border: 1px solid var(--yellow-line); }
.sx-empty h2 { margin: 0 0 6px; font-size: 17px; color: var(--green-dark); }
.sx-empty p { margin: 0 auto 16px; max-width: 420px; color: var(--muted); }
.sx-empty-small p { margin-bottom: 0; }

/* ================= Modal & formulir ================= */
.modal.modal-lg { max-width: 640px; }
.modal.modal-sm { max-width: 440px; }
.confirm-message { margin: 0; font-size: 14px; line-height: 1.6; color: #344054; }
.form-section { margin: 22px 0 10px; font-size: 14px; font-weight: 700; color: var(--green-dark); padding-left: 10px; border-left: 3px solid var(--yellow); }
.modal-body > .form-section:first-child { margin-top: 0; }
.label-row { display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; margin-bottom: 8px; }
.label-row .label { margin-bottom: 0; }
.label-actions { display: flex; gap: 14px; }

.sesi-scope-tiles { display: grid; grid-template-columns: repeat(auto-fit, minmax(135px, 1fr)); gap: 10px; }
.sesi-scope-tile { position: relative; display: flex; padding: 11px 12px; border: 2px solid var(--border); border-radius: 10px; background: #fff; cursor: pointer; transition: border-color .15s, background .15s; }
.sesi-scope-tile input[type="radio"] { position: absolute; top: 10px; right: 10px; accent-color: var(--green); }
.sesi-scope-tile:has(input:checked) { border-color: var(--green); background: var(--green-soft); }
.sesi-scope-tile .tile-icon { display: block; margin-bottom: 6px; color: var(--green); }
.sesi-scope-tile strong { display: block; font-size: 13px; }
.sesi-scope-tile small { display: block; margin-top: 2px; font-size: 11.5px; color: var(--muted); }

.btn-text-link { padding: 0; border: 0; background: none; color: var(--green); font: inherit; font-size: 12.5px; font-weight: 700; cursor: pointer; }
.btn-text-link:hover { text-decoration: underline; }

.sesi-durasi-banner { display: flex; align-items: center; gap: 8px; margin: -4px 0 16px; padding: 8px 12px; border-radius: 8px; border: 1px solid #b7e0c4; background: var(--green-soft); color: #14532d; font-size: 12.5px; }
.sesi-durasi-banner.is-error { background: var(--danger-soft); border-color: #fecdca; color: #b42318; }

/* Tombol konfirmasi berbahaya / peringatan */
#confirm-ok.is-danger { background: var(--danger); }
#confirm-ok.is-danger:hover { background: #b42318; }
#confirm-ok.is-warn { background: #c2610c; }
#confirm-ok.is-warn:hover { background: #9a4a08; }

/* Toast */
#kesi-toast { position: fixed; right: 22px; bottom: 22px; z-index: 999; display: flex; align-items: center; gap: 9px; max-width: calc(100vw - 44px); padding: 12px 18px; border-radius: 10px; background: var(--green-dark); color: #fff; border-left: 4px solid var(--yellow); font-weight: 600; font-size: 13.5px; box-shadow: 0 8px 24px rgba(0,0,0,.22); opacity: 0; transform: translateY(24px); transition: .25s; pointer-events: none; }
#kesi-toast.is-error { background: var(--danger); border-left-color: #fff; }
#kesi-toast.is-show { opacity: 1; transform: none; }

@media (max-width: 480px) {
    .sx-grid { grid-template-columns: 1fr; }
    .sx-page-title { font-size: 22px; }
    .sx-search { max-width: none; }
}
</style>

<script>
(() => {
    const $ = (id) => document.getElementById(id);
    const pad2 = (n) => String(n).padStart(2, '0');
    const toLocalInput = (d) => new Date(d.getTime() - d.getTimezoneOffset() * 60000).toISOString().slice(0, 16);

    /* ---------------- Dialog konfirmasi ---------------- */
    const confirmEl = $('modal-confirm');
    let confirmResolve = null;

    function askConfirm({ title = 'Konfirmasi', message = '', ok = 'Lanjutkan', tone = 'default' } = {}) {
        return new Promise((resolve) => {
            confirmResolve = resolve;
            $('confirm-title').textContent = title;
            $('confirm-message').textContent = message;
            const okBtn = $('confirm-ok');
            okBtn.textContent = ok;
            okBtn.classList.toggle('is-danger', tone === 'danger');
            okBtn.classList.toggle('is-warn', tone === 'warn');
            confirmEl.classList.add('is-open');
            okBtn.focus();
        });
    }
    function closeConfirm(result) {
        confirmEl.classList.remove('is-open');
        if (confirmResolve) { confirmResolve(result); confirmResolve = null; }
    }
    $('confirm-ok').addEventListener('click', () => closeConfirm(true));
    $('confirm-cancel').addEventListener('click', () => closeConfirm(false));
    confirmEl.addEventListener('click', (e) => { if (e.target === confirmEl) closeConfirm(false); });

    // Semua <form data-confirm> memakai dialog ini (menggantikan confirm() bawaan browser).
    document.addEventListener('submit', async (e) => {
        const form = e.target;
        if (!(form instanceof HTMLFormElement) || !form.dataset.confirm || form.dataset.confirmed === '1') return;
        e.preventDefault();
        const ok = await askConfirm({
            title: form.dataset.confirmTitle || 'Konfirmasi',
            message: form.dataset.confirm,
            ok: form.dataset.confirmOk || 'Lanjutkan',
            tone: form.dataset.confirmTone || 'default'
        });
        if (ok) { form.dataset.confirmed = '1'; HTMLFormElement.prototype.submit.call(form); }
    });

    /* ---------------- Buka / tutup modal ---------------- */
    const openModal = (id) => $(id).classList.add('is-open');
    const closeModal = (id) => $(id).classList.remove('is-open');

    window.openTambahSesiModal = () => {
        const now = new Date();
        now.setMinutes(0, 0, 0);
        if (!$('tambah_sesi_start').value) $('tambah_sesi_start').value = toLocalInput(now);
        if (!$('tambah_sesi_end').value) $('tambah_sesi_end').value = toLocalInput(new Date(now.getTime() + 7 * 3600000));
        handleScopeChange('tambah', document.querySelector('input[name="scope_selector"]:checked')?.value || 'rt_rw');
        calcDuration('tambah');
        updateKandCount('tambah');
        openModal('modal-tambah-sesi');
    };
    window.closeTambahSesiModal = () => closeModal('modal-tambah-sesi');

    window.openEditSesiModal = (data) => {
        const form = $('form-edit-sesi');
        form.action = data.update_url;
        $('edit_sesi_nama').value = data.nama;
        $('edit_sesi_nama').dataset.auto = '0';
        $('edit_sesi_rt').value = data.rt;
        $('edit_sesi_rw').value = data.rw;
        $('edit_sesi_start').value = data.start_at;
        $('edit_sesi_end').value = data.end_at;
        $('edit_sesi_status').value = data.status;

        const radio = form.querySelector(`input[name="edit_scope_selector"][value="${data.scope_type}"]`);
        if (radio) { radio.checked = true; handleScopeChange('edit', data.scope_type, true); }

        const ids = (data.kandidat_ids || []).map(Number);
        document.querySelectorAll('.edit-k-check').forEach((chk) => { chk.checked = ids.includes(Number(chk.value)); });

        calcDuration('edit');
        updateKandCount('edit');
        openModal('modal-edit-sesi');
    };
    window.closeEditSesiModal = () => closeModal('modal-edit-sesi');

    window.openExtendSesiModal = (url, nama, currentEnd) => {
        $('form-extend-sesi').action = url;
        $('extend-sesi-desc').textContent = `Tambah waktu untuk "${nama}". Jam selesai saat ini: ${currentEnd} WIB.`;
        const def = document.querySelector('#modal-extend-sesi input[name="minutes"][value="30"]');
        if (def) { def.checked = true; def.dispatchEvent(new Event('change')); }
        openModal('modal-extend-sesi');
    };
    window.closeExtendSesiModal = () => closeModal('modal-extend-sesi');

    ['modal-tambah-sesi', 'modal-edit-sesi', 'modal-extend-sesi'].forEach((id) => {
        const el = $(id);
        el.addEventListener('click', (e) => { if (e.target === el) closeModal(id); });
    });
    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape') return;
        if (confirmEl.classList.contains('is-open')) { closeConfirm(false); return; }
        ['modal-tambah-sesi', 'modal-edit-sesi', 'modal-extend-sesi'].forEach(closeModal);
    });

    // Tombol Edit & Tambah waktu pada kartu (data lewat atribut, bukan inline JS).
    document.addEventListener('click', (e) => {
        const editBtn = e.target.closest('[data-sx-edit]');
        if (editBtn) {
            try { window.openEditSesiModal(JSON.parse(editBtn.dataset.sesi)); } catch (err) { window.kesiToast('Data sesi tidak dapat dibaca.', true); }
            return;
        }
        const extBtn = e.target.closest('[data-sx-extend]');
        if (extBtn) window.openExtendSesiModal(extBtn.dataset.url, extBtn.dataset.nama, extBtn.dataset.end);
    });

    /* ---------------- Wilayah, nama otomatis, durasi, calon ---------------- */
    window.handleScopeChange = (prefix, val, keepValues = false) => {
        const row = $(`${prefix}-row-rtrw`);
        const fieldRt = $(`${prefix}-field-rt`), fieldRw = $(`${prefix}-field-rw`);
        const inRt = $(`${prefix}_sesi_rt`), inRw = $(`${prefix}_sesi_rw`);

        const needRt = val === 'rt' || val === 'rt_rw';
        const needRw = val === 'rw' || val === 'rt_rw';

        row.hidden = val === 'kelurahan';
        fieldRt.hidden = !needRt;
        fieldRw.hidden = !needRw;
        inRt.required = needRt;
        inRw.required = needRw;

        // Kosongkan kolom yang tidak dipakai agar tidak ikut tersimpan sebagai batas wilayah.
        if (!keepValues) {
            if (!needRt) inRt.value = '';
            if (!needRw) inRw.value = '';
        }
        autoSuggestNama(prefix);
    };

    window.autoSuggestNama = (prefix, force = false) => {
        const inputNama = $(`${prefix}_sesi_nama`);
        // Hanya timpa jika kosong, diminta paksa, atau isinya masih hasil saran otomatis.
        if (!force && inputNama.value.trim() !== '' && inputNama.dataset.auto !== '1') return;

        const sel = document.querySelector(`input[name="${prefix === 'tambah' ? 'scope_selector' : 'edit_scope_selector'}"]:checked`);
        const scope = sel ? sel.value : 'rt_rw';
        const rt = $(`${prefix}_sesi_rt`).value.trim();
        const rw = $(`${prefix}_sesi_rw`).value.trim();

        let nama;
        if (scope === 'kelurahan') nama = 'Pemilihan Tingkat Kelurahan Parit Mayor';
        else if (scope === 'rt') nama = rt ? `Pemilihan Ketua RT ${rt.padStart(2, '0')}` : 'Pemilihan Ketua RT';
        else if (scope === 'rw') nama = rw ? `Pemilihan Ketua RW ${rw.padStart(2, '0')}` : 'Pemilihan Ketua RW';
        else if (rt && rw) nama = `Pemilihan Ketua RT ${rt.padStart(2, '0')} / RW ${rw.padStart(2, '0')}`;
        else if (rt) nama = `Pemilihan Ketua RT ${rt.padStart(2, '0')}`;
        else nama = 'Pemilihan Ketua RT / RW';

        inputNama.value = nama;
        inputNama.dataset.auto = '1';
    };

    window.calcDuration = (prefix) => {
        const startEl = $(`${prefix}_sesi_start`), endEl = $(`${prefix}_sesi_end`);
        const info = $(`${prefix}-durasi-info`), text = $(`${prefix}-durasi-text`);
        if (!startEl.value || !endEl.value) { info.hidden = true; endEl.setCustomValidity(''); return; }

        const diff = new Date(endEl.value).getTime() - new Date(startEl.value).getTime();
        info.hidden = false;

        if (diff <= 0) {
            info.classList.add('is-error');
            text.textContent = 'Waktu selesai harus setelah waktu mulai.';
            endEl.setCustomValidity('Waktu selesai harus setelah waktu mulai.');
            return;
        }
        endEl.setCustomValidity('');
        info.classList.remove('is-error');

        const h = Math.floor(diff / 3600000), m = Math.floor((diff % 3600000) / 60000);
        const parts = [];
        if (h > 0) parts.push(`${h} jam`);
        if (m > 0 || h === 0) parts.push(`${m} menit`);
        text.textContent = parts.join(' ');
    };

    function updateKandCount(prefix) {
        const n = document.querySelectorAll(`.${prefix}-k-check:checked`).length;
        const el = $(`${prefix}-kand-count`);
        if (el) el.textContent = `${n} dipilih`;
    }
    window.toggleAllKandidat = (prefix, checked) => {
        document.querySelectorAll(`.${prefix}-k-check`).forEach((chk) => { chk.checked = checked; });
        updateKandCount(prefix);
    };
    document.addEventListener('change', (e) => {
        const t = e.target;
        if (t.classList?.contains('tambah-k-check')) updateKandCount('tambah');
        if (t.classList?.contains('edit-k-check')) updateKandCount('edit');
    });

    // Opsi "atur sendiri" pada modal tambah waktu.
    const extModal = $('modal-extend-sesi');
    const customWrap = $('sesi-custom-minutes-wrap');
    const customInput = $('sesi_custom_minutes');
    extModal.querySelectorAll('input[name="minutes"]').forEach((radio) => {
        radio.addEventListener('change', () => {
            const sel = extModal.querySelector('input[name="minutes"]:checked');
            const isCustom = sel && sel.value === 'custom';
            customWrap.hidden = !isCustom;
            customInput.required = isCustom;
            if (isCustom) customInput.focus();
        });
    });

    /* ---------------- Filter status & pencarian ---------------- */
    const cards = Array.from(document.querySelectorAll('[data-kesi-card]'));
    let curFilter = 'all', query = '';
    function applyFilter() {
        let shown = 0;
        cards.forEach((c) => {
            const okStatus = curFilter === 'all' || c.dataset.status === curFilter;
            const okQuery = !query || (c.dataset.search || '').includes(query);
            c.hidden = !(okStatus && okQuery);
            if (!c.hidden) shown++;
        });
        const none = $('sx-no-result');
        if (none) none.hidden = shown > 0;
    }
    document.querySelectorAll('.sx-tab').forEach((tab) => {
        tab.addEventListener('click', () => {
            curFilter = tab.dataset.filter;
            document.querySelectorAll('.sx-tab').forEach((t) => t.setAttribute('aria-pressed', t === tab ? 'true' : 'false'));
            applyFilter();
        });
    });
    const searchEl = $('sx-search');
    if (searchEl) searchEl.addEventListener('input', () => { query = searchEl.value.trim().toLowerCase(); applyFilter(); });

    /* ---------------- Toast ---------------- */
    const TOAST_ICON_OK = '<svg class="i" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>';
    const TOAST_ICON_ERR = '<svg class="i" viewBox="0 0 24 24"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4M12 17h.01"/></svg>';
    let toastTimer = null;
    window.kesiToast = (msg, isError = false) => {
        let el = $('kesi-toast');
        if (!el) { el = document.createElement('div'); el.id = 'kesi-toast'; el.setAttribute('role', 'status'); document.body.appendChild(el); }
        el.classList.toggle('is-error', !!isError);
        el.innerHTML = isError ? TOAST_ICON_ERR : TOAST_ICON_OK;
        const span = document.createElement('span');
        span.textContent = msg;
        el.appendChild(span);
        requestAnimationFrame(() => el.classList.add('is-show'));
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => el.classList.remove('is-show'), 4000);
    };

    /* ---------------- Jam hitung mundur realtime ---------------- */
    function autoRefresh(node, status) {
        const id = node.closest('[data-kesi-card]')?.dataset.kesiCard;
        if (!id) return;
        const key = `kesi_auto_${id}_${status}`;
        try { if (sessionStorage.getItem(key)) return; sessionStorage.setItem(key, '1'); } catch (e) { return; }
        setTimeout(() => window.location.reload(), 2500);   // sinkronkan status dari server (satu kali saja)
    }

    function tickKesiClocks() {
        const now = Date.now();
        document.querySelectorAll('[data-kesi-clock]').forEach((node) => {
            const status = node.getAttribute('data-status');
            const value = node.querySelector('[data-kesi-clock-value]');
            if (!value) return;

            if (status === 'selesai') { value.textContent = 'Selesai'; return; }
            if (status === 'ditutup') { value.textContent = 'Ditutup sementara'; return; }

            const start = new Date(node.getAttribute('data-start')).getTime();
            const end = new Date(node.getAttribute('data-end')).getTime();
            const target = status === 'scheduled' ? start : end;
            if (!target) { value.textContent = '—'; return; }

            const remain = Math.floor((target - now) / 1000);
            if (remain <= 0) {
                value.textContent = status === 'scheduled' ? 'Segera dimulai' : 'Waktu habis';
                autoRefresh(node, status);
                return;
            }

            const d = Math.floor(remain / 86400), h = Math.floor((remain % 86400) / 3600), m = Math.floor((remain % 3600) / 60), s = remain % 60;
            value.textContent = (d > 0 ? `${d} hari ` : '') + `${pad2(h)}:${pad2(m)}:${pad2(s)}`;

            const bar = node.querySelector('[data-kesi-progress]');
            if (bar && end > start) {
                bar.style.width = Math.min(100, Math.max(0, ((now - start) / (end - start)) * 100)) + '%';
            }
        });
    }
    tickKesiClocks();
    setInterval(tickKesiClocks, 1000);

    /* ---------------- Aksi cepat (buka / tutup sementara / selesaikan) ---------------- */
    const CSRF = '<?= csrf_token() ?>';
    const ACT_URLS = {
        open:   (id) => '<?= route('admin.kelola-pemilihan.sesi.open', ['sesi' => '__ID__']) ?>'.replace('__ID__', id),
        lock:   (id) => '<?= route('admin.kelola-pemilihan.sesi.lock', ['sesi' => '__ID__']) ?>'.replace('__ID__', id),
        finish: (id) => '<?= route('admin.kelola-pemilihan.sesi.finish', ['sesi' => '__ID__']) ?>'.replace('__ID__', id)
    };
    const ACT_TEXT = {
        open:   { title: 'Buka pemungutan suara?', ok: 'Buka sesi', tone: 'default',
                  msg: (n) => `Sesi "${n}" akan dibuka sekarang. Warga yang tercakup bisa langsung mencoblos.` },
        lock:   { title: 'Tutup sementara?', ok: 'Tutup sementara', tone: 'warn',
                  msg: (n) => `Warga tidak bisa mencoblos di sesi "${n}" sampai Anda membukanya lagi.` },
        finish: { title: 'Selesaikan sesi?', ok: 'Selesaikan', tone: 'danger',
                  msg: (n) => `Hasil suara sesi "${n}" dinyatakan final dan pemenang tampil di halaman Hasil Voting. Pastikan semua warga sudah selesai memilih.` }
    };

    async function kirimAksi(act, id, nama) {
        const urlFn = ACT_URLS[act], txt = ACT_TEXT[act];
        if (!urlFn) return;
        const ok = await askConfirm({ title: txt.title, message: txt.msg(nama), ok: txt.ok, tone: txt.tone });
        if (!ok) return;

        const btns = document.querySelectorAll(`[data-kesi-act][data-kesi-id="${id}"]`);
        btns.forEach((b) => { b.disabled = true; });

        try {
            const resp = await fetch(urlFn(id), {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': CSRF }
            });
            const data = await resp.json().catch(() => ({}));

            if (!resp.ok || data.success === false) {
                btns.forEach((b) => { b.disabled = false; });
                window.kesiToast(data.message || 'Gagal memperbarui sesi.', true);
                return;
            }
            try { sessionStorage.setItem('kesi_flash', data.message || 'Status sesi diperbarui.'); } catch (e) {}
            window.location.reload();
        } catch (e) {
            btns.forEach((b) => { b.disabled = false; });
            window.kesiToast('Tidak dapat menghubungi server. Periksa koneksi internet.', true);
        }
    }

    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-kesi-act]');
        if (!btn) return;
        kirimAksi(btn.dataset.kesiAct, btn.dataset.kesiId, btn.dataset.kesiNama || '');
    });

    try {
        const flash = sessionStorage.getItem('kesi_flash');
        if (flash) { sessionStorage.removeItem('kesi_flash'); window.kesiToast(flash); }
    } catch (e) {}
})();
</script>