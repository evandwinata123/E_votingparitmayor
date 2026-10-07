<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function () {
    'use strict';

    /* Data awal + endpoint */
    let STATS = <?php echo json_encode($stats, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    const PALETTES = <?php echo json_encode($palettes, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    const URLS = {
        stats: '<?php echo route('admin.dashboard.stats'); ?>',
        cekNik: '<?php echo route('admin.dashboard.cek-nik'); ?>',
        sesi: '<?php echo route('admin.dashboard.sesi'); ?>'
    };
    const CLOCK_OFFSET = Date.now() - new Date(STATS.server_time).getTime();

    /* Helpers */
    const fmtInt = (value) => Number(value || 0).toLocaleString('id-ID', { maximumFractionDigits: 0 });
    const fmtPct = (value) => Number(value || 0).toLocaleString('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 1 });

    const esc = (value) => String(value === null || value === undefined ? '' : value)
        .replace(/[&<>"']/g, (char) => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        }[char]));

    const relTime = (iso) => {
        if (!iso) { return '-'; }
        const seconds = Math.max(Math.floor((Date.now() - new Date(iso).getTime()) / 1000), 0);
        if (seconds < 60) { return Math.max(seconds, 1) + ' detik lalu'; }
        if (seconds < 3600) { return Math.floor(seconds / 60) + ' menit lalu'; }
        if (seconds < 86400) { return Math.floor(seconds / 3600) + ' jam lalu'; }
        return Math.floor(seconds / 86400) + ' hari lalu';
    };

    const $ = (id) => document.getElementById(id);

    const feedIcons = {
        suara: '<svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4.5 12.5l5 5L19.5 7"/></svg>',
        log: '<svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3.5l7 2.7v5.2c0 4.1-2.8 7.7-7 8.9-4.2-1.2-7-4.8-7-8.9V6.2z"/><path d="M9.3 12l1.9 1.9 3.5-3.7"/></svg>'
    };

    /* Toast */
    let toastTimer = null;

    function showToast(message) {
        const toast = $('br-toast');
        if (!toast) { return; }
        $('br-toast-text').textContent = message;
        toast.classList.add('is-visible');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => toast.classList.remove('is-visible'), 3600);
    }

    /* Profil dropdown */
    const profileBtn = $('br-profile-btn');
    const profileMenu = $('br-profile-menu');

    if (profileBtn && profileMenu) {
        profileBtn.addEventListener('click', (event) => {
            event.stopPropagation();
            const isOpen = profileMenu.hidden;
            profileMenu.hidden = !isOpen;
            profileBtn.setAttribute('aria-expanded', String(isOpen));
        });

        document.addEventListener('click', (event) => {
            if (!profileMenu.hidden && !profileMenu.contains(event.target)) {
                profileMenu.hidden = true;
                profileBtn.setAttribute('aria-expanded', 'false');
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !profileMenu.hidden) {
                profileMenu.hidden = true;
                profileBtn.setAttribute('aria-expanded', 'false');
            }
        });
    }
    /* Countdown sesi */
    function tickCountdown() {
        const target = $('br-countdown');
        if (!target) { return; }

        if (STATS.sesi.status !== 'dibuka') {
            target.textContent = STATS.sesi.status === 'selesai'
                ? 'Pemungutan suara telah selesai'
                : 'Sesi ditutup sementara';
            return;
        }

        const serverNow = Date.now() + CLOCK_OFFSET;
        const remaining = Math.floor((new Date(STATS.sesi.ends_at).getTime() - serverNow) / 1000);

        if (remaining <= 0) {
            target.textContent = 'Batas waktu pemungutan suara telah berakhir';
            return;
        }

        const hours = Math.floor(remaining / 3600);
        const minutes = Math.floor((remaining % 3600) / 60);
        const seconds = remaining % 60;
        target.textContent = 'Tersisa ' + hours + ' jam ' + minutes + ' menit ' + seconds + ' detik lagi';
    }

    /* Waktu relatif (refresh berkala) */
    function refreshRelativeTimes() {
        document.querySelectorAll('time[datetime]').forEach((node) => {
            node.textContent = relTime(node.getAttribute('datetime'));
        });
        document.querySelectorAll('.br-time[data-waktu]').forEach((node) => {
            node.textContent = relTime(node.getAttribute('data-waktu'));
        });
    }

    /* Chart.js */
    let chartSuara = null;
    let chartPartisipasi = null;
    let chartJam = null;

    const partisipasiColor = (pct) => (pct >= 70 ? '#1a5c3a' : (pct >= 50 ? '#c8862d' : '#d64545'));

    function initCharts() {
        if (typeof Chart === 'undefined') {
            document.querySelectorAll('.br-chart-wrap').forEach((wrap) => {
                wrap.innerHTML = '<p class="br-empty">Grafik tidak dapat dimuat. Periksa koneksi internet untuk memuat Chart.js.</p>';
            });
            return;
        }

        Chart.defaults.font.family = '"Segoe UI", system-ui, sans-serif';
        Chart.defaults.font.size = 12;
        Chart.defaults.color = '#667085';

        chartSuara = new Chart($('chart-suara'), {
            type: 'doughnut',
            data: {
                labels: STATS.perolehan.map((item) => 'No. ' + item.no_urut),
                datasets: [{
                    data: STATS.perolehan.map((item) => item.suara),
                    backgroundColor: STATS.perolehan.map((item, index) => PALETTES[index % PALETTES.length]),
                    borderColor: '#ffffff',
                    borderWidth: 3,
                    hoverOffset: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                aspectRatio: 1.7,
                cutout: '64%',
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

        chartPartisipasi = new Chart($('chart-partisipasi'), {
            type: 'bar',
            data: {
                labels: STATS.partisipasi.map((item) => item.wilayah),
                datasets: [{
                    label: 'Partisipasi (%)',
                    data: STATS.partisipasi.map((item) => item.pct),
                    backgroundColor: STATS.partisipasi.map((item) => partisipasiColor(item.pct)),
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
                        grid: { color: '#eef2ef' }
                    },
                    y: { grid: { display: false } }
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: (context) => {
                                const item = STATS.partisipasi[context.dataIndex];
                                return ' ' + fmtPct(item.pct) + '% (' + fmtInt(item.sudah) + '/' + fmtInt(item.dpt) + ' warga)';
                            }
                        }
                    }
                }
            }
        });

        chartJam = new Chart($('chart-jam'), {
            type: 'line',
            data: {
                labels: STATS.per_jam.map((item) => item.jam),
                datasets: [{
                    label: 'Suara per jam',
                    data: STATS.per_jam.map((item) => item.suara),
                    borderColor: '#1a5c3a',
                    backgroundColor: 'rgba(26, 92, 58, 0.12)',
                    fill: true,
                    tension: 0.35,
                    borderWidth: 2.5,
                    pointRadius: 3,
                    pointBackgroundColor: '#1a5c3a'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                aspectRatio: 2.3,
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#eef2ef' } },
                    x: { grid: { display: false } }
                },
                plugins: {
                    legend: { display: false },
                    tooltip: { callbacks: { label: (context) => ' ' + fmtInt(context.parsed.y) + ' suara' } }
                }
            }
        });
    }
    /* ------------------------------------------------------------------ */
    /* Render elemen dari data stats                                       */
    /* ------------------------------------------------------------------ */
    function renderCards(s) {
        $('stat-dpt').innerHTML = fmtInt(s.dpt) + '<small>Warga</small>';
        $('stat-sudah').innerHTML = fmtInt(s.sudah) + '<small id="stat-sudah-pct">(' + fmtPct(s.sudah_pct) + '%)</small>';
        $('stat-belum').innerHTML = fmtInt(s.belum) + '<small id="stat-belum-pct">(' + fmtPct(s.belum_pct) + '%)</small>';
        $('stat-paslon').innerHTML = fmtInt(s.paslon_total) + '<small>Paslon</small>';
        $('bar-sudah').style.width = s.sudah_pct + '%';
        $('bar-belum').style.width = s.belum_pct + '%';
        $('chart-suara-total').textContent = fmtInt(s.sudah);
    }

    function renderBanner(s) {
        const banner = $('br-banner');
        banner.className = 'br-banner is-' + s.sesi.status;
        $('br-banner-status').textContent = 'Sesi Pemilihan ' + s.sesi.label;

        document.querySelectorAll('#br-sesi-form button[name="status"]').forEach((button) => {
            button.classList.toggle('is-active', button.value === s.sesi.status);
        });

        tickCountdown();
    }

    function renderLegend(s) {
        const list = $('perolehan-list');
        if (!s.perolehan.length) {
            list.innerHTML = '<li class="br-empty">Belum ada data paslon.</li>';
            return;
        }

        list.innerHTML = s.perolehan.map((item, index) => (
            '<li data-kandidat="' + item.id + '">'
            + '<span class="br-legend-dot" style="background:' + PALETTES[index % PALETTES.length] + ';"></span>'
            + '<span class="br-legend-name"><strong>No. ' + item.no_urut + ' &mdash; ' + esc(item.ketua) + '</strong>'
            + '<span>' + esc(item.wakil) + '</span></span>'
            + '<span class="br-legend-value"><strong>' + fmtInt(item.suara) + ' suara</strong>'
            + '<span>' + fmtPct(item.pct) + '%</span></span>'
            + '</li>'
        )).join('');
    }

    function renderFeed(s) {
        const list = $('feed-list');
        if (!s.feed.length) {
            list.innerHTML = '<li class="br-empty">Belum ada aktivitas tercatat.</li>';
            return;
        }

        list.innerHTML = s.feed.map((item) => {
            const icon = item.tipe === 'suara' ? feedIcons.suara : feedIcons.log;
            const iconClass = item.tipe === 'suara' ? 'is-suara' : (item.aksi === 'sesi' ? 'is-sesi' : 'is-log');
            const title = item.tipe === 'suara'
                ? 'Suara baru masuk dari <strong>' + esc(item.wilayah) + '</strong>'
                : esc(item.deskripsi);
            const meta = item.tipe === 'suara'
                ? 'Tanpa identitas pemilih &middot; <time datetime="' + esc(item.waktu) + '">' + relTime(item.waktu) + '</time>'
                : esc(item.pelaku) + ' &middot; <time datetime="' + esc(item.waktu) + '">' + relTime(item.waktu) + '</time>';

            return '<li class="br-feed-item" data-waktu="' + esc(item.waktu) + '">'
                + '<span class="br-feed-ico ' + iconClass + '">' + icon + '</span>'
                + '<div class="br-feed-body"><p class="br-feed-title">' + title + '</p>'
                + '<p class="br-feed-meta">' + meta + '</p></div></li>';
        }).join('');
    }

    function renderTable(s) {
        const body = $('tbl-terverifikasi');
        if (!s.terverifikasi.length) {
            body.innerHTML = '<tr><td colspan="5" class="br-empty">Belum ada warga terverifikasi.</td></tr>';
            return;
        }

        body.innerHTML = s.terverifikasi.map((row) => {
            const badgeClass = row.status_voting === 'Sudah' ? 'br-badge--sudah' : 'br-badge--belum';
            return '<tr>'
                + '<td><code class="br-nik">' + esc(row.nik) + '</code></td>'
                + '<td>' + esc(row.nama) + '</td>'
                + '<td>' + esc(row.wilayah) + '</td>'
                + '<td><span class="br-badge ' + badgeClass + '">' + esc(row.status_voting) + '</span></td>'
                + '<td class="br-time" data-waktu="' + esc(row.aktif_pada) + '">' + relTime(row.aktif_pada) + '</td>'
                + '</tr>';
        }).join('');
    }

    function renderSistem(s) {
        $('sistem-list').innerHTML = s.sistem.map((item) => (
            '<li><span class="br-sistem-label">' + esc(item.label) + '</span>'
            + '<span class="br-sistem-value ' + (item.ok ? '' : 'is-bad') + '">' + esc(item.nilai) + '</span></li>'
        )).join('');
    }

    function renderCharts(s) {
        if (!chartSuara) { return; }

        chartSuara.data.labels = s.perolehan.map((item) => 'No. ' + item.no_urut);
        chartSuara.data.datasets[0].data = s.perolehan.map((item) => item.suara);
        chartSuara.data.datasets[0].backgroundColor = s.perolehan.map((item, index) => PALETTES[index % PALETTES.length]);
        chartSuara.update('none');

        chartPartisipasi.data.labels = s.partisipasi.map((item) => item.wilayah);
        chartPartisipasi.data.datasets[0].data = s.partisipasi.map((item) => item.pct);
        chartPartisipasi.data.datasets[0].backgroundColor = s.partisipasi.map((item) => partisipasiColor(item.pct));
        chartPartisipasi.update('none');

        chartJam.data.labels = s.per_jam.map((item) => item.jam);
        chartJam.data.datasets[0].data = s.per_jam.map((item) => item.suara);
        chartJam.update('none');
    }

    function renderAll(s) {
        renderCards(s);
        renderBanner(s);
        renderLegend(s);
        renderFeed(s);
        renderTable(s);
        renderSistem(s);
        renderCharts(s);
    }
    /* Pencarian NIK */
    function showNikPanel(html) {
        $('br-nik-body').innerHTML = html;
        $('br-nik-panel').hidden = false;
        $('br-nik-panel').scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    async function lookupNik(nik) {
        if (!/^\d{16}$/.test(nik)) {
            showNikPanel('<p class="br-nik-error">NIK harus terdiri dari 16 digit angka.</p>');
            return;
        }

        showNikPanel('<p class="br-nik-empty">Memeriksa NIK ' + esc(nik) + '&hellip;</p>');

        try {
            const response = await fetch(URLS.cekNik + '?nik=' + encodeURIComponent(nik), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });

            if (response.status === 404) {
                showNikPanel('<p class="br-nik-error">NIK tidak ditemukan dalam Daftar Pemilih Tetap.</p>');
                return;
            }

            if (!response.ok) {
                showNikPanel('<p class="br-nik-error">Permintaan gagal diproses. Coba lagi.</p>');
                return;
            }

            const data = await response.json();
            const badge = data.status_voting === 'Sudah' ? 'br-badge--sudah' : 'br-badge--belum';

            showNikPanel(
                '<dl class="br-nik-grid">'
                + '<div><dt>NIK</dt><dd><code class="br-nik">' + esc(data.nik) + '</code></dd></div>'
                + '<div><dt>Nama Warga</dt><dd>' + esc(data.nama) + '</dd></div>'
                + '<div><dt>RT/RW</dt><dd>' + esc(data.wilayah) + '</dd></div>'
                + '<div><dt>Status Voting</dt><dd><span class="br-badge ' + badge + '">' + esc(data.status_voting) + '</span></dd></div>'
                + '<div><dt>Terakhir Aktif</dt><dd>' + esc(data.waktu_relatif) + '</dd></div>'
                + '</dl>'
            );
        } catch (error) {
            showNikPanel('<p class="br-nik-error">Tidak dapat terhubung ke server. Coba lagi.</p>');
        }
    }

    const searchForm = $('br-search-form');
    if (searchForm) {
        searchForm.addEventListener('submit', (event) => {
            event.preventDefault();
            lookupNik($('br-search-nik').value.trim());
        });

        $('br-search-nik').addEventListener('input', (event) => {
            event.target.value = event.target.value.replace(/[^0-9]/g, '');
        });
    }

    const cekNikBtn = $('br-action-cek-nik');
    if (cekNikBtn) {
        cekNikBtn.addEventListener('click', () => {
            $('br-nik-panel').hidden = false;
            window.scrollTo({ top: 0, behavior: 'smooth' });
            $('br-search-nik').focus();
        });
    }

    const nikClose = $('br-nik-close');
    if (nikClose) {
        nikClose.addEventListener('click', () => { $('br-nik-panel').hidden = true; });
    }
    /* Ganti status sesi pemilihan (tanpa reload) */
    const sesiForm = $('br-sesi-form');
    if (sesiForm) {
        sesiForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            const submitter = event.submitter;
            if (!submitter || !submitter.value) { return; }

            const formData = new FormData(sesiForm);
            formData.set('status', submitter.value);

            try {
                const response = await fetch(URLS.sesi, {
                    method: 'POST',
                    body: formData,
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });

                if (!response.ok) {
                    showToast('Gagal mengubah status sesi.');
                    return;
                }

                const data = await response.json();
                STATS.sesi.status = data.status;
                STATS.sesi.label = data.label;
                renderBanner(STATS);
                showToast('Status sesi pemilihan diubah menjadi "' + data.label + '".');
                pollStats();
            } catch (error) {
                showToast('Gagal mengubah status sesi. Periksa koneksi.');
            }
        });
    }

    /* Cetak laporan (PDF via dialog cetak) */
    const printBtn = $('br-action-print');
    if (printBtn) {
        printBtn.addEventListener('click', () => window.print());
    }

    /* Export data (CSV yang dapat dibuka di Excel) */
    const exportBtn = $('br-action-export');
    if (exportBtn) {
        exportBtn.addEventListener('click', () => {
            const rows = [['Rekap E-Voting Kelurahan Parit Mayor', STATS.sesi.judul], []];
            rows.push(['Perolehan Suara Paslon']);
            rows.push(['No', 'Ketua', 'Wakil', 'Suara', 'Persentase']);
            STATS.perolehan.forEach((item) => rows.push([item.no_urut, item.ketua, item.wakil, item.suara, fmtPct(item.pct) + '%']));
            rows.push([]);
            rows.push(['Partisipasi per RT/RW']);
            rows.push(['Wilayah', 'DPT', 'Sudah Memilih', 'Persentase']);
            STATS.partisipasi.forEach((item) => rows.push([item.wilayah, item.dpt, item.sudah, fmtPct(item.pct) + '%']));
            rows.push([]);
            rows.push(['Aktivitas Jam Pemilihan']);
            rows.push(['Jam', 'Suara']);
            STATS.per_jam.forEach((item) => rows.push([item.jam, item.suara]));

            const csv = rows
                .map((row) => row.map((cell) => '"' + String(cell === undefined ? '' : cell).replace(/"/g, '""') + '"').join(';'))
                .join('\r\n');
            const blob = new Blob(['\uFEFF' + csv], { type: 'text/csv;charset=utf-8;' });
            const link = document.createElement('a');
            link.href = URL.createObjectURL(blob);
            link.download = 'rekap-e-voting-' + new Date().toISOString().slice(0, 10) + '.csv';
            document.body.appendChild(link);
            link.click();
            link.remove();
            showToast('Data rekap berhasil diunduh (CSV/Excel).');
        });
    }
    /* ------------------------------------------------------------------ */
    /* Polling real-time + inisialisasi                                    */
    /* ------------------------------------------------------------------ */
    async function pollStats() {
        try {
            const response = await fetch(URLS.stats, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                cache: 'no-store'
            });

            if (!response.ok) { return; }

            const data = await response.json();
            const previous = STATS;
            STATS = data;

            if (data.sudah > previous.sudah) {
                const newest = data.suara_terbaru[0];
                showToast('Suara baru masuk dari ' + (newest ? newest.wilayah : 'warga') + '.');
            }

            renderAll(data);
        } catch (error) {
            /* Polling gagal (mis. jaringan) — coba lagi pada siklus berikutnya. */
        }
    }

    initCharts();
    renderAll(STATS);
    refreshRelativeTimes();

    setInterval(pollStats, 10000);
    setInterval(refreshRelativeTimes, 5000);
    setInterval(tickCountdown, 1000);
})();
</script>