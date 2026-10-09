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
                maintainAspectRatio: true,
                aspectRatio: 1.7,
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
                maintainAspectRatio: true,
                aspectRatio: 1.05,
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
                maintainAspectRatio: true,
                aspectRatio: 2.3,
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
        if (banner) { banner.className = 'br-banner is-' + s.sesi.status; }
        setText('br-banner-status', 'Sesi Pemilihan ' + s.sesi.label);

        document.querySelectorAll('#br-sesi-form button[name="status"]').forEach((button) => {
            button.classList.toggle('is-active', button.value === s.sesi.status);
        });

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

    function renderAll(s) {
        renderCards(s);
        renderBanner(s);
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
    /* Ganti status sesi (tanpa reload)                                  */
    /* ================================================================ */
    const SESI_CONFIRM = {
        ditutup: 'Tutup sementara pemungutan suara? Warga tidak akan bisa mencoblos sampai dibuka kembali.',
        selesai: 'Tandai pemilihan SELESAI? Warga tidak akan bisa mencoblos lagi.'
    };

    function initSesiSwitch() {
        const form = byId('br-sesi-form');
        if (!form) { return; }

        form.addEventListener('submit', async (event) => {
            event.preventDefault();

            const submitter = event.submitter;
            const status = submitter ? submitter.value : '';
            if (!status || status === stats.sesi.status) { return; }
            if (SESI_CONFIRM[status] && !window.confirm(SESI_CONFIRM[status])) { return; }

            const buttons = form.querySelectorAll('button');
            buttons.forEach((button) => { button.disabled = true; });

            try {
                const formData = new FormData(form);
                formData.set('status', status);

                const response = await fetch(URLS.sesi, { method: 'POST', body: formData, headers: JSON_HEADERS });

                if (!response.ok) {
                    showToast('Gagal mengubah status sesi.');
                    return;
                }

                const data = await response.json();
                stats.sesi.status = data.status;
                stats.sesi.label = data.label;
                renderBanner(stats);
                showToast('Status sesi pemilihan diubah menjadi "' + data.label + '".');
                pollStats();
            } catch (error) {
                showToast('Gagal mengubah status sesi. Periksa koneksi.');
            } finally {
                buttons.forEach((button) => { button.disabled = false; });
            }
        });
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
    initReportActions();
    initCharts();

    renderAll(stats);
    refreshRelativeTimes();

    setInterval(pollStats, POLL_INTERVAL);
    setInterval(refreshRelativeTimes, TIME_INTERVAL);
    setInterval(tickCountdown, 1000);

    // Segarkan segera saat tab kembali aktif.
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) { pollStats(); }
    });
})();
</script>