<?php
/**
 * Skrip interaktif beranda Admin / Super Admin.
 *
 * @var array<string, mixed>  $stats    Agregat awal dari DashboardController::berandaStats()
 * @var array<int, string>    $palettes Warna grafik perolehan suara
 * @var array<string, string> $icons    Markup SVG untuk feed ('suara', 'log')
 */
$jsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function () {
    'use strict';

    /* ================================================================ */
    /* Konfigurasi & state                                               */
    /* ================================================================ */
    let stats = <?= json_encode($stats, $jsonFlags) ?>;
    const PALETTES = <?= json_encode($palettes, $jsonFlags) ?>;
    const ICONS = <?= json_encode($icons, $jsonFlags) ?>;
    const URLS = {
        stats: '<?= route('admin.dashboard.stats') ?>',
        cekNik: '<?= route('admin.dashboard.cek-nik') ?>',
        sesi: '<?= route('admin.dashboard.sesi') ?>'
    };
    // Token CSRF & dasbor URL aksi per-sesi (buka/kunci/perpanjang/selesai).
    const CSRF_TOKEN = '<?= csrf_token() ?>';
    const SESI_URL_BASE = '<?= route('admin.kelola-pemilihan') ?>';
    const SESI_ACT_URLS = {
        open:   (id) => '<?= str_replace('{sesi}', '__ID__', route('admin.kelola-pemilihan.sesi.open', ['sesi' => '__ID__'])) ?>'.replace('__ID__', id),
        lock:   (id) => '<?= str_replace('{sesi}', '__ID__', route('admin.kelola-pemilihan.sesi.lock', ['sesi' => '__ID__'])) ?>'.replace('__ID__', id),
        finish: (id) => '<?= str_replace('{sesi}', '__ID__', route('admin.kelola-pemilihan.sesi.finish', ['sesi' => '__ID__'])) ?>'.replace('__ID__', id)
    };
    const SESI_LABELS = { scheduled: 'Terjadwal', dibuka: 'Dibuka', ditutup: 'Ditutup Sementara', selesai: 'Selesai' };
    const SESI_CONFIRM = {
        open:   (n) => `Buka sesi "${n}" sekarang? Warga tercakup dapat langsung mencoblos.`,
        lock:   (n) => `Tutup sementara sesi "${n}"? Warga tidak dapat mencoblos sampai dibuka lagi.`,
        finish: (n) => `Tutup (selesaikan) sesi "${n}"? Hasil suara di sesi ini akan dihitung FINAL.`
    };

    const POLL_INTERVAL = 10000;   // ambil data terbaru
    const TIME_INTERVAL = 5000;    // segarkan "x menit lalu"
    const TOAST_DURATION = 3600;

    // Selisih jam server dan browser, agar hitung mundur akurat.
    const clockOffset = Date.now() - new Date(stats.server_time).getTime();

    const COLORS = {
        green: '#1f9d55',
        yellow: '#f5c518',
        red: '#d64545',
        grid: '#eef3ef'
    };

    const JSON_HEADERS = { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' };

    /* ================================================================ */
    /* Helper                                                            */
    /* ================================================================ */
    const byId = (id) => document.getElementById(id);

    // Semua penulisan DOM lewat helper ini: aman jika elemen tidak ada
    // (misalnya setelah Chart.js gagal dimuat dan area grafik diganti pesan).
    const setText = (id, text) => { const el = byId(id); if (el) { el.textContent = text; } };
    const setHtml = (id, html) => { const el = byId(id); if (el) { el.innerHTML = html; } };
    const setWidth = (id, pct) => { const el = byId(id); if (el) { el.style.width = pct + '%'; } };

    const fmtInt = (value) => Number(value || 0).toLocaleString('id-ID', { maximumFractionDigits: 0 });
    const fmtPct = (value) => Number(value || 0).toLocaleString('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 1 });
    const pad2 = (value) => String(value).padStart(2, '0');

    const ESCAPE_MAP = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' };
    const esc = (value) => String(value === null || value === undefined ? '' : value)
        .replace(/[&<>"']/g, (char) => ESCAPE_MAP[char]);

    function relTime(iso) {
        if (!iso) { return '-'; }
        const seconds = Math.max(Math.floor((Date.now() - new Date(iso).getTime()) / 1000), 0);
        if (seconds < 60) { return Math.max(seconds, 1) + ' detik lalu'; }
        if (seconds < 3600) { return Math.floor(seconds / 60) + ' menit lalu'; }
        if (seconds < 86400) { return Math.floor(seconds / 3600) + ' jam lalu'; }
        return Math.floor(seconds / 86400) + ' hari lalu';
    }

    const votingBadgeClass = (status) => (status === 'Sudah' ? 'br-badge--sudah' : 'br-badge--belum');

    /* ================================================================ */
    /* Toast                                                             */
    /* ================================================================ */
    let toastTimer = null;

    function showToast(message) {
        const toast = byId('br-toast');
        if (!toast) { return; }
        setText('br-toast-text', message);
        toast.classList.add('is-visible');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => toast.classList.remove('is-visible'), TOAST_DURATION);
    }

    /* ================================================================ */
    /* Menu profil                                                       */
    /* ================================================================ */
    function initProfileMenu() {
        const button = byId('br-profile-btn');
        const menu = byId('br-profile-menu');
        if (!button || !menu) { return; }

        const setOpen = (open) => {
            menu.hidden = !open;
            button.setAttribute('aria-expanded', String(open));
        };

        button.addEventListener('click', (event) => {
            event.stopPropagation();
            setOpen(menu.hidden);
        });

        document.addEventListener('click', (event) => {
            if (!menu.hidden && !menu.contains(event.target)) { setOpen(false); }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !menu.hidden) { setOpen(false); }
        });
    }

    /* ================================================================ */
    /* Hitung mundur & waktu relatif                                     */
    /* ================================================================ */
    const SESI_MESSAGES = {
        selesai: 'Pemungutan suara telah selesai',
        ditutup: 'Sesi ditutup sementara',
        scheduled: 'Sesi belum dimulai'
    };

    function tickCountdown() {
        const sesi = stats.sesi;

        if (sesi.status !== 'dibuka') {
            if (sesi.status === 'scheduled' && sesi.ends_at) {
                const serverNow = Date.now() + clockOffset;
                const remaining = Math.floor((new Date(sesi.ends_at).getTime() - serverNow) / 1000);
                if (remaining > 0) {
                    const hours = Math.floor(remaining / 3600);
                    const minutes = Math.floor((remaining % 3600) / 60);
                    const seconds = remaining % 60;
                    setText('br-countdown', 'Dimulai dalam ' + hours + ' jam ' + pad2(minutes) + ' menit ' + pad2(seconds) + ' detik');
                    return;
                }
            }
            setText('br-countdown', SESI_MESSAGES[sesi.status] || 'Sesi tidak aktif');
            return;
        }

        const serverNow = Date.now() + clockOffset;
        const remaining = Math.floor((new Date(sesi.ends_at).getTime() - serverNow) / 1000);

        if (remaining <= 0) {
            setText('br-countdown', 'Batas waktu pemungutan suara telah berakhir');
            return;
        }

        const hours = Math.floor(remaining / 3600);
        const minutes = Math.floor((remaining % 3600) / 60);
        const seconds = remaining % 60;
        setText('br-countdown', 'Tersisa ' + hours + ' jam ' + pad2(minutes) + ' menit ' + pad2(seconds) + ' detik lagi');
    }

    function refreshRelativeTimes() {
        document.querySelectorAll('time[datetime]').forEach((node) => {
            node.textContent = relTime(node.getAttribute('datetime'));
        });
        document.querySelectorAll('.br-time[data-waktu]').forEach((node) => {
            node.textContent = relTime(node.getAttribute('data-waktu'));
        });
    }

    /* ================================================================ */
    /* Grafik (Chart.js)                                                 */
    /* ================================================================ */
    const charts = { suara: null, partisipasi: null, jam: null };

    const partisipasiColor = (pct) => (pct >= 70 ? COLORS.green : (pct >= 50 ? COLORS.yellow : COLORS.red));
    const paletteAt = (index) => PALETTES[index % PALETTES.length];

    function initCharts() {
        if (typeof Chart === 'undefined') {
            document.querySelectorAll('.br-chart-wrap').forEach((wrap) => {
                wrap.innerHTML = '<p class="br-empty">Grafik tidak dapat dimuat. Periksa koneksi internet untuk memuat Chart.js.</p>';
            });
            return;
        }

        Chart.defaults.font.family = '"Segoe UI", system-ui, sans-serif';
        Chart.defaults.font.size = 12;
        Chart.defaults.color = '#62726a';

        charts.suara = new Chart(byId('chart-suara'), {
            type: 'doughnut',
            data: {
                labels: stats.perolehan.map((item) => 'No. ' + item.no_urut),
                datasets: [{
                    data: stats.perolehan.map((item) => item.suara),
                    backgroundColor: stats.perolehan.map((item, index) => paletteAt(index)),
                    borderColor: '#ffffff',
                    borderWidth: 3,
                    hoverOffset: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: false,
                cutout: '66%',
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: (context) => {
                                const total = context.dataset.data.reduce((sum, value) => sum + value, 0);
                                const share = total > 0 ? (context.parsed / total * 100) : 0;
                                return ' ' + context.label + ': ' + fmtInt(context.parsed) + ' suara (' + fmtPct(share) + '%)';
                            }
                        }
                    }
                }
            }
        });

        charts.partisipasi = new Chart(byId('chart-partisipasi'), {
            type: 'bar',
            data: {
                labels: stats.partisipasi.map((item) => item.wilayah),
                datasets: [{
                    label: 'Partisipasi (%)',
                    data: stats.partisipasi.map((item) => item.pct),
                    backgroundColor: stats.partisipasi.map((item) => partisipasiColor(item.pct)),
                    borderRadius: 6,
                    barPercentage: 0.72
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                animation: false,
                scales: {
                    x: {
                        beginAtZero: true,
                        max: 100,
                        ticks: { callback: (value) => value + '%', stepSize: 20 },
                        grid: { color: COLORS.grid }
                    },
                    y: { grid: { display: false } }
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: (context) => {
                                const item = stats.partisipasi[context.dataIndex];
                                return ' ' + fmtPct(item.pct) + '% (' + fmtInt(item.sudah) + '/' + fmtInt(item.dpt) + ' warga)';
                            }
                        }
                    }
                }
            }
        });

        charts.jam = new Chart(byId('chart-jam'), {
            type: 'line',
            data: {
                labels: stats.per_jam.map((item) => item.jam),
                datasets: [{
                    label: 'Suara per jam',
                    data: stats.per_jam.map((item) => item.suara),
                    borderColor: COLORS.green,
                    backgroundColor: 'rgba(245, 197, 24, 0.18)',
                    fill: true,
                    tension: 0.35,
                    borderWidth: 2.5,
                    pointRadius: 3,
                    pointBackgroundColor: COLORS.green
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: false,
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: COLORS.grid } },
                    x: { grid: { display: false } }
                },
                plugins: {
                    legend: { display: false },
                    tooltip: { callbacks: { label: (context) => ' ' + fmtInt(context.parsed.y) + ' suara' } }
                }
            }
        });
    }

    function renderCharts(s) {
        if (!charts.suara) { return; }

        charts.suara.data.labels = s.perolehan.map((item) => 'No. ' + item.no_urut);
        charts.suara.data.datasets[0].data = s.perolehan.map((item) => item.suara);
        charts.suara.data.datasets[0].backgroundColor = s.perolehan.map((item, index) => paletteAt(index));
        charts.suara.update('none');

        charts.partisipasi.data.labels = s.partisipasi.map((item) => item.wilayah);
        charts.partisipasi.data.datasets[0].data = s.partisipasi.map((item) => item.pct);
        charts.partisipasi.data.datasets[0].backgroundColor = s.partisipasi.map((item) => partisipasiColor(item.pct));
        charts.partisipasi.update('none');

        charts.jam.data.labels = s.per_jam.map((item) => item.jam);
        charts.jam.data.datasets[0].data = s.per_jam.map((item) => item.suara);
        charts.jam.update('none');
    }

    /* ================================================================ */
    /* Render elemen dari data stats                                     */
    /* ================================================================ */
    function renderCards(s) {
        setHtml('stat-dpt', fmtInt(s.dpt) + '<small>Warga</small>');
        setHtml('stat-sudah', fmtInt(s.sudah) + '<small id="stat-sudah-pct">(' + fmtPct(s.sudah_pct) + '%)</small>');
        setHtml('stat-belum', fmtInt(s.belum) + '<small id="stat-belum-pct">(' + fmtPct(s.belum_pct) + '%)</small>');
        setHtml('stat-paslon', fmtInt(s.paslon_total) + '<small>Paslon</small>');
        setWidth('bar-sudah', s.sudah_pct);
        setWidth('bar-belum', s.belum_pct);
        setText('chart-suara-total', fmtInt(s.sudah));
    }

    function renderBanner(s) {
        const banner = byId('br-banner');
        const ringkasan = s.sesi_ringkasan || null;
        const adaSesi = ringkasan && (ringkasan.total || 0) > 0;
        const adaAktif = ringkasan && (ringkasan.aktif || 0) > 0;

        // Class banner: bila ada sesi aktif (multi-sesi) → tampil "dibuka".
        const bannerClass = adaAktif ? 'is-dibuka' : ('is-' + s.sesi.status);
        if (banner) { banner.className = 'br-banner ' + bannerClass; }

        // Perbarui angka badge ringkasan bila elemennya ada.
        if (ringkasan) {
            setText('br-sesi-aktif', String(ringkasan.aktif || 0));
            setText('br-sesi-terjadwal', String(ringkasan.terjadwal || 0));
            setText('br-sesi-selesai', String(ringkasan.selesai || 0));
        }

        // Judul banner menyesuaikan bila multi-sesi aktif.
        if (adaSesi) {
            const aktifList = ringkasan.sesi_aktif || [];
            const judul = aktifList.length > 0
                ? aktifList.length + ' sesi sedang berlangsung'
                : 'Multi-Sesi Pemilihan per Wilayah (RT/RW)';
            const titleEl = document.querySelector('.br-banner-title');
            if (titleEl) { titleEl.textContent = judul; }

            const noteEl = byId('br-sesi-aktif-note');
            if (noteEl) {
                if (aktifList.length > 0) {
                    noteEl.textContent = 'Berlangsung: ' + aktifList.map((x) => x.wilayah).join(', ');
                    noteEl.style.display = '';
                } else {
                    noteEl.style.display = 'none';
                }
            }
        }

        tickCountdown();
    }

    function renderLegend(s) {
        if (!s.perolehan.length) {
            setHtml('perolehan-list', '<li class="br-empty">Belum ada data paslon.</li>');
            return;
        }

        setHtml('perolehan-list', s.perolehan.map((item, index) => (
            '<li data-kandidat="' + esc(item.id) + '">'
            + '<span class="br-legend-dot" style="background:' + paletteAt(index) + ';"></span>'
            + '<span class="br-legend-name"><strong>No. ' + esc(item.no_urut) + ' &mdash; ' + esc(item.ketua) + '</strong>'
            + '<span>' + esc(item.wakil) + '</span></span>'
            + '<span class="br-legend-value"><strong>' + fmtInt(item.suara) + ' suara</strong>'
            + '<span>' + fmtPct(item.pct) + '%</span></span>'
            + '</li>'
        )).join(''));
    }

    function renderFeed(s) {
        if (!s.feed.length) {
            setHtml('feed-list', '<li class="br-empty">Belum ada aktivitas tercatat.</li>');
            return;
        }

        setHtml('feed-list', s.feed.map((item) => {
            const isSuara = item.tipe === 'suara';
            const iconClass = isSuara ? 'is-suara' : (item.aksi === 'sesi' ? 'is-sesi' : 'is-log');
            const title = isSuara
                ? 'Suara baru masuk dari <strong>' + esc(item.wilayah) + '</strong>'
                : esc(item.deskripsi);
            const actor = isSuara ? 'Tanpa identitas pemilih' : esc(item.pelaku);

            return '<li class="br-feed-item" data-waktu="' + esc(item.waktu) + '">'
                + '<span class="br-feed-ico ' + iconClass + '">' + (isSuara ? ICONS.suara : ICONS.log) + '</span>'
                + '<div class="br-feed-body"><p class="br-feed-title">' + title + '</p>'
                + '<p class="br-feed-meta">' + actor + ' &middot; <time datetime="' + esc(item.waktu) + '">' + relTime(item.waktu) + '</time></p></div>'
                + '</li>';
        }).join(''));
    }

    function renderTable(s) {
        if (!s.terverifikasi.length) {
            setHtml('tbl-terverifikasi', '<tr><td colspan="5" class="br-empty">Belum ada warga terverifikasi.</td></tr>');
            return;
        }

        setHtml('tbl-terverifikasi', s.terverifikasi.map((row) => (
            '<tr>'
            + '<td><code class="br-nik">' + esc(row.nik) + '</code></td>'
            + '<td>' + esc(row.nama) + '</td>'
            + '<td>' + esc(row.wilayah) + '</td>'
            + '<td><span class="br-badge ' + votingBadgeClass(row.status_voting) + '">' + esc(row.status_voting) + '</span></td>'
            + '<td class="br-time" data-waktu="' + esc(row.aktif_pada) + '">' + relTime(row.aktif_pada) + '</td>'
            + '</tr>'
        )).join(''));
    }

    function renderSistem(s) {
        setHtml('sistem-list', s.sistem.map((item) => (
            '<li><span class="br-sistem-label">' + esc(item.label) + '</span>'
            + '<span class="br-sistem-value ' + (item.ok ? '' : 'is-bad') + '">' + esc(item.nilai) + '</span></li>'
        )).join(''));
    }

    function renderPeakHint(s) {
        const peak = s.per_jam.reduce((best, item) => (!best || item.suara > best.suara ? item : best), null);
        setText('jam-hint', peak && peak.suara > 0 ? 'Puncak aktivitas ' + peak.jam : 'Belum ada suara masuk');
    }

    function renderSesiKendali(s) {
        const wrap = byId('br-quick-sesi');
        if (!wrap) { return; }
        const daftar = s.sesi_kendali || [];

        if (!daftar.length) {
            wrap.innerHTML = '<div class="br-kendali-empty">Belum ada sesi pemilihan. '
                + '<a href="' + SESI_URL_BASE + '">Buat jadwal sesi</a> terlebih dahulu.</div>';
            return;
        }

        wrap.innerHTML = daftar.map((row) => {
            const status = row.status || 'scheduled';
            let acts = '';
            if (status !== 'dibuka' && status !== 'selesai') {
                acts += '<button type="button" class="br-sesi-btn br-sesi-btn--open" data-sesi-act="open" data-sesi-id="' + row.id + '" data-sesi-nama="' + esc(row.nama) + '">▶ Buka</button>';
            }
            if (status === 'dibuka') {
                acts += '<button type="button" class="br-sesi-btn br-sesi-btn--lock" data-sesi-act="lock" data-sesi-id="' + row.id + '" data-sesi-nama="' + esc(row.nama) + '">⏸ Tutup Sementara</button>';
            }
            if (status !== 'selesai') {
                acts += '<button type="button" class="br-sesi-btn br-sesi-btn--finish" data-sesi-act="finish" data-sesi-id="' + row.id + '" data-sesi-nama="' + esc(row.nama) + '">🏁 Tutup</button>';
            }
            if (status === 'selesai') {
                acts = '<span style="font-size:12.5px;color:var(--br-muted);">Sesi sudah selesai — hasil final di Halaman Hasil.</span>';
            }

            const timerLabel = status === 'scheduled' ? 'Mulai dalam' : (status === 'dibuka' ? 'Sisa waktu' : 'Status');

            const voterStats = (row.dpt_count !== undefined && row.dpt_count > 0)
                ? '<div class="br-sesi-votes-badge" title="Partisipasi warga tercakup pada sesi ini">🗳️ <strong>' + fmtInt(row.suara_count) + '</strong>/' + fmtInt(row.dpt_count) + ' pemilih (' + fmtPct(row.turnout_pct) + '%)</div>'
                : (row.suara_count !== undefined ? '<div class="br-sesi-votes-badge">🗳️ <strong>' + fmtInt(row.suara_count) + '</strong> suara</div>' : '');

            return '<div class="br-sesi-item is-' + status + '" data-sesi-row="' + row.id + '">'
                + '<div class="br-sesi-item-main">'
                + '<strong>' + esc(row.nama) + '</strong>'
                + '<span>📍 ' + esc(row.wilayah) + '</span>'
                + '</div>'
                + voterStats
                + '<span class="br-sesi-pill ' + status + '">' + esc(SESI_LABELS[status] || status) + '</span>'
                + '<div class="br-sesi-timer" data-sesi-timer data-start="' + esc(row.start_at_iso || '') + '" data-end="' + esc(row.end_at_iso || '') + '" data-status="' + status + '">'
                + '<span data-timer-value>--:--</span><small>' + timerLabel + '</small>'
                + '</div>'
                + '<div class="br-sesi-acts">' + acts + '</div>'
                + '</div>';
        }).join('');

        tickSesiTimers();
    }

    // Hitung mundur realtime untuk tiap baris sesi di panel kendali.
    function tickSesiTimers() {
        const serverNow = Date.now() + clockOffset;
        document.querySelectorAll('[data-sesi-timer]').forEach((node) => {
            const status = node.getAttribute('data-status');
            const value = node.querySelector('[data-timer-value]');
            if (!value) { return; }

            if (status === 'selesai') { value.textContent = 'Selesai'; return; }
            if (status === 'ditutup') { value.textContent = 'Ditutup'; return; }

            const targetIso = status === 'scheduled' ? node.getAttribute('data-start') : node.getAttribute('data-end');
            const remain = Math.floor((new Date(targetIso).getTime() - serverNow) / 1000);

            if (!targetIso || remain <= 0) {
                value.textContent = status === 'scheduled' ? 'Mulai' : 'Habis';
                return;
            }
            const h = Math.floor(remain / 3600), m = Math.floor((remain % 3600) / 60), sec = remain % 60;
            value.textContent = pad2(h) + ':' + pad2(m) + ':' + pad2(sec);
        });
    }

    // Aksi cepat per sesi via AJAX (tanpa reload).
    async function kirimSesiAct(act, id, nama) {
        const fn = SESI_ACT_URLS[act];
        if (!fn) { return; }
        if (SESI_CONFIRM[act] && !window.confirm(SESI_CONFIRM[act](nama))) { return; }

        const btns = document.querySelectorAll('[data-sesi-act][data-sesi-id="' + id + '"]');
        btns.forEach((b) => { b.disabled = true; });

        try {
            const resp = await fetch(fn(id), {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': CSRF_TOKEN
                }
            });
            const data = await resp.json().catch(() => ({}));

            if (!resp.ok || data.success === false) {
                showToast(data.message || 'Gagal memperbarui sesi.');
                return;
            }
            showToast(data.message || 'Status sesi diperbarui.');
            await pollStats(); // segarkan angka & panel agar status tersinkron
        } catch (e) {
            showToast('Gagal menghubungi server. Periksa koneksi.');
        } finally {
            btns.forEach((b) => { b.disabled = false; });
        }
    }

    function initSesiKendali() {
        const wrap = byId('br-quick-sesi');
        if (!wrap) { return; }
        wrap.addEventListener('click', (event) => {
            const btn = event.target.closest('[data-sesi-act]');
            if (!btn) { return; }
            kirimSesiAct(btn.getAttribute('data-sesi-act'), btn.getAttribute('data-sesi-id'), btn.getAttribute('data-sesi-nama') || '');
        });
    }

    function renderAll(s) {
        renderCards(s);
        renderBanner(s);
        renderSesiKendali(s);
        renderLegend(s);
        renderFeed(s);
        renderTable(s);
        renderSistem(s);
        renderPeakHint(s);
        renderCharts(s);
    }

    /* ================================================================ */
    /* Cek NIK                                                           */
    /* ================================================================ */
    function showNikPanel(html) {
        const panel = byId('br-nik-panel');
        setHtml('br-nik-body', html);
        if (!panel) { return; }
        panel.hidden = false;
        panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    const nikMessage = (cssClass, text) => '<p class="' + cssClass + '">' + text + '</p>';

    async function lookupNik(nik) {
        if (!/^\d{16}$/.test(nik)) {
            showNikPanel(nikMessage('br-nik-error', 'NIK harus terdiri dari 16 digit angka.'));
            return;
        }

        showNikPanel(nikMessage('br-nik-empty', 'Memeriksa NIK ' + esc(nik) + '&hellip;'));

        try {
            const response = await fetch(URLS.cekNik + '?nik=' + encodeURIComponent(nik), { headers: JSON_HEADERS });

            if (response.status === 404) {
                showNikPanel(nikMessage('br-nik-error', 'NIK tidak ditemukan dalam Daftar Pemilih Tetap.'));
                return;
            }

            if (!response.ok) {
                showNikPanel(nikMessage('br-nik-error', 'Permintaan gagal diproses. Coba lagi.'));
                return;
            }

            const data = await response.json();

            showNikPanel(
                '<dl class="br-nik-grid">'
                + '<div><dt>NIK</dt><dd><code class="br-nik">' + esc(data.nik) + '</code></dd></div>'
                + '<div><dt>Nama Warga</dt><dd>' + esc(data.nama) + '</dd></div>'
                + '<div><dt>RT/RW</dt><dd>' + esc(data.wilayah) + '</dd></div>'
                + '<div><dt>Status Voting</dt><dd><span class="br-badge ' + votingBadgeClass(data.status_voting) + '">' + esc(data.status_voting) + '</span></dd></div>'
                + '<div><dt>Terakhir Aktif</dt><dd>' + esc(data.waktu_relatif) + '</dd></div>'
                + '</dl>'
            );
        } catch (error) {
            showNikPanel(nikMessage('br-nik-error', 'Tidak dapat terhubung ke server. Coba lagi.'));
        }
    }

    function initNikSearch() {
        const form = byId('br-search-form');
        const input = byId('br-search-nik');

        if (form && input) {
            form.addEventListener('submit', (event) => {
                event.preventDefault();
                lookupNik(input.value.trim());
            });

            // Hanya angka yang boleh diketik.
            input.addEventListener('input', () => {
                input.value = input.value.replace(/\D/g, '');
            });
        }

        const openButton = byId('br-action-cek-nik');
        if (openButton && input) {
            openButton.addEventListener('click', () => {
                window.scrollTo({ top: 0, behavior: 'smooth' });
                input.focus();
            });
        }

        const closeButton = byId('br-nik-close');
        if (closeButton) {
            closeButton.addEventListener('click', () => { byId('br-nik-panel').hidden = true; });
        }
    }

    /* ================================================================ */
    /* Status sesi kini dikelola per-wilayah di halaman Kelola Pemilihan */
    /* ================================================================ */
    // Kontrol status (buka/kunci/perpanjang/selesai) tidak lagi ada di banner
    // beranda agar tidak membingungkan: banner hanya menampilkan RINGKASAN
    // multi-sesi (Aktif/Terjadwal/Selesai) + tautan ke halaman kelola sesi.
    // Endpoint admin.dashboard.sesi tetap tersedia untuk kompatibilitas, tetapi
    // tidak dipicu lagi dari beranda.
    function initSesiSwitch() {
        // No-op: tidak ada form switch di banner beranda lagi.
        return;
    }

    /* ================================================================ */
    /* Cetak & export                                                    */
    /* ================================================================ */
    // Sel yang diawali = + - @ bisa dianggap rumus oleh Excel: beri awalan '.
    const csvCell = (value) => {
        let text = String(value === null || value === undefined ? '' : value);
        if (/^[=+\-@]/.test(text)) { text = "'" + text; }
        return '"' + text.replace(/"/g, '""') + '"';
    };

    function buildCsv() {
        const rows = [['Rekap E-Voting Kelurahan Parit Mayor', stats.sesi.judul], []];

        rows.push(['Perolehan Suara Paslon']);
        rows.push(['No', 'Ketua', 'Wakil', 'Suara', 'Persentase']);
        stats.perolehan.forEach((item) => rows.push([item.no_urut, item.ketua, item.wakil, item.suara, fmtPct(item.pct) + '%']));

        rows.push([], ['Partisipasi per RT/RW']);
        rows.push(['Wilayah', 'DPT', 'Sudah Memilih', 'Persentase']);
        stats.partisipasi.forEach((item) => rows.push([item.wilayah, item.dpt, item.sudah, fmtPct(item.pct) + '%']));

        rows.push([], ['Aktivitas Jam Pemilihan']);
        rows.push(['Jam', 'Suara']);
        stats.per_jam.forEach((item) => rows.push([item.jam, item.suara]));

        // Pemisah ';' agar terbaca benar di Excel berlokal Indonesia.
        return rows.map((row) => row.map(csvCell).join(';')).join('\r\n');
    }

    function downloadCsv() {
        const blob = new Blob(['﻿' + buildCsv()], { type: 'text/csv;charset=utf-8;' });
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = 'rekap-e-voting-' + new Date().toISOString().slice(0, 10) + '.csv';
        document.body.appendChild(link);
        link.click();
        link.remove();
        URL.revokeObjectURL(link.href);
        showToast('Data rekap berhasil diunduh (CSV/Excel).');
    }

    function initReportActions() {
        const printButton = byId('br-action-print');
        if (printButton) { printButton.addEventListener('click', () => window.print()); }

        const exportButton = byId('br-action-export');
        if (exportButton) { exportButton.addEventListener('click', downloadCsv); }
    }

    /* ================================================================ */
    /* Polling real-time                                                 */
    /* ================================================================ */
    let polling = false;

    async function pollStats() {
        if (polling || document.hidden) { return; }
        polling = true;

        try {
            const response = await fetch(URLS.stats, { headers: JSON_HEADERS, cache: 'no-store' });
            if (!response.ok) { return; }

            const data = await response.json();
            const previous = stats;
            stats = data;

            if (data.sudah > previous.sudah) {
                const newest = (data.suara_terbaru || [])[0];
                showToast('Suara baru masuk dari ' + (newest ? newest.wilayah : 'warga') + '.');
            }

            renderAll(data);
        } catch (error) {
            /* Gagal sesaat (mis. jaringan): coba lagi pada siklus berikutnya. */
        } finally {
            polling = false;
        }
    }

    /* ================================================================ */
    /* Inisialisasi                                                      */
    /* ================================================================ */
    initProfileMenu();
    initNikSearch();
    initSesiSwitch();
    initSesiKendali();
    initReportActions();
    initCharts();

    renderAll(stats);
    refreshRelativeTimes();

    setInterval(pollStats, POLL_INTERVAL);
    setInterval(refreshRelativeTimes, TIME_INTERVAL);
    setInterval(tickCountdown, 1000);
    setInterval(tickSesiTimers, 1000);

    // Segarkan segera saat tab kembali aktif.
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) { pollStats(); }
    });
})();
</script>