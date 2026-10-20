# Audit Integrasi Multi-Sesi Pemilihan

> Dibuat setelah pemindahan dari model **sesi tunggal** (tabel `settings`)
> ke model **multi-sesi** (tabel `sesi_pemilihan`, kolom `votes.sesi_pemilihan_id`).
> Dokumen ini BUKAN perubahan kode — ini baseline sebelum melakukan integrasi tampilan.

---

## 1. Dua Model yang Berjalan Bersamaan

| Aspek | Model LAMA (single session) | Model BARU (multi-sesi) |
|---|---|---|
| Sumber data | Tabel `settings` (`voting_status`, `voting_start_at`, `voting_end_at`, `voting_target_scope`, dst.) | Tabel `sesi_pemilihan` (`nama`, `rt`, `rw`, `start_at`, `end_at`, `status`, `kandidat_ids`) |
| Relasi suara | `votes` tanpa penanda sesi (`sesi_pemilihan_id` = NULL) | `votes.sesi_pemilihan_id` terisi |
| Cakupan | Satu jadwal global untuk semua warga | Banyak sesi paralel per RT/RW, tiap sesi punya paslon & jadwal sendiri |

Model baru sudah dipakai penuh untuk alur warga (lihat §2). Model lama masih menjadi
fallback bila tidak ada sesi aktif, dan masih dipakai di beberapa halaman admin (§3).

---

## 2. Sudah Terintegrasi Multi-Sesi ✅

| Lokasi | File : Baris | Keterangan |
|---|---|---|
| Dashboard warga | `DashboardController::warga()` — `DashboardController.php:274-340` | `activeSesiForUser()`, filter paslon per sesi & wilayah, simpan `sesi_pemilihan_id` |
| Aksi coblos warga | `DashboardController::coblosWarga()` — `DashboardController.php:574-651` | Cabang multi-sesi aktif; validasi paslon milik sesi; simpan `sesi_pemilihan_id:633` |
| Quick count warga | `DashboardController::hasilData()` — `DashboardController.php:348+` | Hitung suara khusus `sesi_pemilihan_id` sesi aktif |
| Halaman Hasil Voting | `HasilVotingController::compileVotingResults()` — `HasilVotingController.php:139-141, ...-354` | Ada `rekap_sesi` & `breakdown_wilayah`; total suara pakai `whereNotNull('sesi_pemilihan_id')` bila ada sesi (`$hasSesi`) |
| Kelola Pemilihan | `PemilihanController.php:21-230` + `admin/kelola_pemilihan.blade.php` & `admin/partials/sesi_pemilihan.blade.php` | CRUD sesi multi-wilayah lengkap (buka/kunci/perpanjang/selesai) |

---

## 3. Titik yang MASIH memakai Model Lama ⚠️

### 3.1 Beranda Admin & Super Admin — `berandaStats()` (`DashboardController.php:809-948`)
Semua angka bersifat GLOBAL, tidak sadar sesi:
- Status sesi banner: `Setting::votingStatus()` — **baris 903**
- Judul sesi: `Setting::getValue('voting_title', ...)` — **baris 912**
- Total suara masuk: `Vote::query()->count()` (termasuk vote non-sesi) — **baris 812**
- Perolehan per paslon: `Kandidat::withCount('votes')` (global) — **baris 815-827**
- Partisipasi per RT/RW: `leftJoin('votes')` global — **baris 829-844**
- Aktivitas per jam: `Vote::countsPerHourToday($hours)` global — **baris 847**
- Feed suara terbaru: tanpa filter sesi — **baris 853-863**
- Widget "Status Sistem → Sesi Pemilihan": `Setting::votingStatusLabel()` — **baris 942**

### 3.2 Tombol Switch Status di Banner Beranda — `updateSesi()` (`DashboardController.php:782-802`)
- Endpoint `admin.dashboard.sesi` mengubah status GLOBAL: `Setting::setValue('voting_status', ...)` — **baris 788**
- Dipicu dari banner `beranda.blade.php:921-926`.

### 3.3 Kelola Calon — `KandidatController::index()` (`KandidatController.php:18-51`)
- Status sesi: `Setting::votingStatus()` / `votingStatusLabel()` — **baris 45-46**
- Total suara: `Vote::query()->count()` global — **baris 25**

### 3.4 Panel Kontrol Global di Kelola Pemilihan — `PemilihanController.php:238-239, 391-453`
- `updateJadwal()`, `forceAction()`, `extendTime()`, `status()` masih mengelola `settings`.
  Tampak disengaja sebagai panel "kontrol global/fallback" di samping panel multi-sesi,
  tetapi menambah ambiguitas konsep.

---

## 4. Bentrok & Inkonsistensi (perlu diperbaiki)

### 🔴 B1 — Angka Beranda ≠ Hasil Voting ≠ Dashboard Warga (Severity: TINGGI)
Tiga halaman menghitung "total suara" dengan basis berbeda:
- **Beranda**: `Vote::count()` → menghitung SEMUA vote (termasuk non-sesi `sesi_pemilihan_id=NULL`).
- **Hasil Voting**: `$hasSesi ? Vote::whereNotNull('sesi_pemilihan_id')->count() : Vote::count()` → MENGABAIKAN vote non-sesi bila ada sesi.
- **Dashboard Warga**: hanya suara sesi aktif warga tersebut.

Akibat: admin bisa melihat "100 suara" di beranda, "80" di hasil voting, dan angka lain lagi di sisi warga → membingungkan dan berisiko salah rekapitulasi.

### ✅ B2 — Dua Sumber Kebenaran Status Sesi (Severity: TINGGI) — SUDAH DIPERBAIKI
Sebelumnya: Banner beranda (`updateSesi`) menulis status GLOBAL (`settings.voting_status`),
sementara voting kini per-sesi → tombol "Tutup" global menyesatkan (sesi `dibuka` tetap aktif).

**Perbaikan (tampilan banner beranda):**
- Form 3-tombol switch global (`br-sesi-form`) di banner **dihapus**.
- Banner kini menampilkan **ringkasan multi-sesi** + tautan **"Kelola Sesi & Jadwal"** ke
  `admin.kelola-pemilihan` (kontrol status sesi yang benar).
- `berandaStats()` menambah data `sesi_ringkasan` (total/aktif/terjadwal/ditutup/selesai + daftar wilayah aktif).
- Endpoint `admin.dashboard.sesi` & route-nya **dipertahankan** (kompatibilitas test), hanya tak lagi dipicu dari banner.
- Dijaga 3 test baru di `BerandaTest` (ringkasan di JSON, banner multi-sesi, fallback bila belum ada sesi).

### ✅ B3 — Banner Beranda Tidak Informatif untuk Multi-Sesi (Severity: SEDANG) — SUDAH DIPERBAIKI
Banner kini menampilkan badge **Aktif / Terjadwal / Selesai** + daftar wilayah yang sedang
berlangsung, serta mengikuti status "dibuka" bila ada sesi aktif (bukan lagi satu status global).

### ✅ B1 — Angka Beranda ≠ Hasil Voting ≠ Dashboard Warga (Severity: TINGGI) — SUDAH DIPERBAIKI
Sebelumnya: beranda `Vote::count()` (semua), hasil voting `whereNotNull` (ber-sesi) → angka beda.

**Perbaikan (sumber tunggal kebenaran):**
- Model `Vote` mendapat **`scopeSah()`**: jika ada sesi → hanya suara terikat sesi; jika belum ada sesi (mode warisan) → semua suara.
- Diterapkan konsisten di: `berandaStats()` (total, perolehan, partisipasi, feed), `HasilVotingController` (total, perolehan), `KandidatController` (kelola calon), `Vote::countsPerHourToday()` (grafik jam).
- Kini Beranda = Hasil Voting = Kelola Calon menampilkan angka **sama** (diuji test `test_total_suara_is_consistent_and_excludes_non_session_votes`).

### ✅ B4 — Vote Non-Sesi (`sesi_pemilihan_id = NULL`) (Severity: SEDANG) — SUDAH DIPERBAIKI
- **Sumber:** `coblosWarga()` bisa membuat vote tanpa sesi saat warga tak punya sesi aktif padahal sistem multi-sesi.
- **Perbaikan:** guard B4 menolak voting (403 + pesan jelas) bila sistem multi-sesi tapi tidak ada sesi aktif untuk warga — tidak ada lagi vote non-sesi baru. Vote lama non-sesi tetap konsisten diabaikan oleh `Vote::sah()` di semua halaman.
- Diuji: `test_vote_is_rejected_when_multi_session_active_but_no_sesi_for_user` & `test_vote_succeeds_and_is_bound_to_sesi_when_active_sesi_covers_user`.

### ✅ Status Header Hasil Voting — SUDAH DIPERBAIKI
`HasilVotingController::compileVotingResults()` menghasilkan `session.is_multi_session` + `session.sesi_ringkasan` (aktif/terjadwal/selesai); hero header menampilkan **chip ringkasan multi-sesi + tombol "Kelola Sesi"** saat mode multi-sesi, fallback ke status global saat mode warisan. Kelola Calon (`KandidatController`) juga menampilkan label sesi multi-sesi.

---

## 5. Rencana Perbaikan Berbasis Prioritas

**Prioritas 1 — Hilangkan bentrok logika: ✅ SELESAI (B1 + B4)**
1. ~~Satukan basis hitung "suara masuk"~~ ✅ `Vote::sah()` jadi satu-satunya sumber.
2. ~~Putuskan nasib vote non-sesi~~ ✅ Dihentikan di sumbernya (guard B4) + diabaikan konsisten.

**Prioritas 2 — Selaraskan konsep status: ✅ SELESAI (B2, B3, Header Hasil Voting & Kelola Calon)**
3. ~~Banner beranda & header hasil voting jadi ringkasan multi-sesi~~ ✅ Selesai.
4. ~~Kelola Calon: status sesi konsisten~~ ✅ Selesai (`is_multi_session` + label multi-sesi).

**Prioritas 3 — Dokumentasi: — BELUM (satu-satunya yang tersisa)**
5. Beri label jelas pada panel kontrol global di Kelola Pemilihan ("Mode Global / Fallback")
   agar tidak ambigu dengan panel multi-sesi.

---

## 6. Status & Langkah Selanjutnya
- **Selesai:** B1, B2, B3, B4 + status header Hasil Voting & Kelola Calon.
  Seluruh test hijau (**96 test, 498 assertion**) termasuk test baru untuk konsistensi
  angka (B1), guard vote (B4), ringkasan banner beranda & header hasil voting.

---

## 7. Panel Kendali Cepat Sesi (Buka / Tutup Sementara / Tutup + Waktu Realtime)

Fitur tambahan dari permintaan lanjutan: panel admin cepat per sesi di **dua** halaman.

**Backend (`PemilihanController`, `routes/web.php`):**
- Endpoint baru `GET /admin/kelola-pemilihan/sesi-status`
  (`admin.kelola-pemilihan.sesi.statuses`) — payload realtime: id, nama, wilayah,
  status terkini (computed), `start_at_iso`/`end_at_iso`, `seconds_to_start/end`.
- `openSesi` / `lockSesi` / `finishSesi` kini menerima AJAX (`wantsJson|ajax`)
  → kembalikan `{success, id, status, status_label, message}`; request form biasa
  tetap redirect seperti semula (kompatibel ke belakang).

**Beranda (`beranda.blade.php`, `beranda_scripts.blade.php`, `DashboardController`):**
- Key `sesi_kendali` di `berandaStats()` → section **"Panel Kendali Sesi"** (setelah Aksi Cepat).
- Tiap baris sesi: pill status, nama + wilayah, **hitung mundur realtime per detik**
  (scheduled → "Mulai dalam HH:MM:SS"; dibuka → "Sisa HH:MM:SS"), dan tombol
  **▶ Buka**, **⏸ Tutup Sementara**, **🏁 Tutup** yang tampil sesuai status.
- Aksi lewat AJAX (`X-CSRF-TOKEN` + konfirmasi), toast, lalu `pollStats()` agar status
  seluruh halaman tersinkron — tanpa reload.

**Kelola Pemilihan (`sesi_pemilihan.blade.php`):**
- Card **"⚡ Panel Kendali Cepat Sesi"** di atas tabel: grid kartu per sesi dengan
  **jam realtime besar (HH:MM:SS)**, badge status, jadwal mulai–selesai, dan tombol
  yang sama (reuse class `sesi-btn-action` + toast mini `kesiToast`).
- Setelah aksi sukses: pesan via `sessionStorage` lalu reload agar tabel, statistik,
  dan ringkasan halaman sinkron sempurna.

**Test (laran suite → 104 passed, 561 assertions):**
- `test_sesi_statuses_endpoint_returns_realtime_payload` (struktur + tamu ditolak).
- `test_sesi_actions_return_json_for_quick_control_panel` (buka→kunci→selesai + idempoten).
- `test_manage_election_page_shows_quick_control_panel` (panel + `data-kesi-*` + tombol sesuai status).
- `test_stats_endpoint_includes_sesi_kendali_for_quick_panel` (JSON + wadah panel beranda).

