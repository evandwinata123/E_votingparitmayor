<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Kandidat;
use App\Models\Setting;
use App\Models\SesiPemilihan;
use App\Models\User;
use App\Models\Vote;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PemilihanController extends Controller
{
    /**
     * Simpan sesi pemilihan baru (mis. Senin: RT 01 / RW 02).
     */
    public function storeSesi(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'rt' => ['nullable', 'string', 'max:20'],
            'rw' => ['nullable', 'string', 'max:20'],
            'start_at' => ['required', 'date'],
            'end_at' => ['required', 'date', 'after:start_at'],
            'status' => ['required', 'in:scheduled,dibuka,ditutup,selesai'],
            'kandidat_ids' => ['nullable', 'array'],
            'kandidat_ids.*' => ['integer', 'exists:kandidat,id'],
        ], [
            'nama.required' => 'Nama sesi wajib diisi.',
            'start_at.required' => 'Waktu mulai wajib diisi.',
            'end_at.required' => 'Waktu selesai wajib diisi.',
            'end_at.after' => 'Waktu selesai harus setelah waktu mulai.',
        ]);

        $rt = ! empty($validated['rt']) ? str_pad(trim($validated['rt']), 2, '0', STR_PAD_LEFT) : null;
        $rw = ! empty($validated['rw']) ? str_pad(trim($validated['rw']), 2, '0', STR_PAD_LEFT) : null;

        $sesi = SesiPemilihan::create([
            'nama' => $validated['nama'],
            'rt' => $rt,
            'rw' => $rw,
            'start_at' => Carbon::parse($validated['start_at']),
            'end_at' => Carbon::parse($validated['end_at']),
            'status' => $validated['status'],
            'kandidat_ids' => array_map('intval', $validated['kandidat_ids'] ?? []),
        ]);

        ActivityLog::record(
            'buat_sesi',
            "Membuat sesi pemilihan: {$sesi->nama} ({$sesi->wilayah_label}).",
            $request->ip()
        );

        return redirect()
            ->route('admin.kelola-pemilihan')
            ->with('success', "Sesi pemilihan \"{$sesi->nama}\" ({$sesi->wilayah_label}) berhasil dibuat.");
    }

    /**
     * Perbarui sesi pemilihan.
     */
    public function updateSesi(Request $request, SesiPemilihan $sesi): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'rt' => ['nullable', 'string', 'max:20'],
            'rw' => ['nullable', 'string', 'max:20'],
            'start_at' => ['required', 'date'],
            'end_at' => ['required', 'date', 'after:start_at'],
            'status' => ['required', 'in:scheduled,dibuka,ditutup,selesai'],
            'kandidat_ids' => ['nullable', 'array'],
            'kandidat_ids.*' => ['integer', 'exists:kandidat,id'],
        ], [
            'nama.required' => 'Nama sesi wajib diisi.',
            'start_at.required' => 'Waktu mulai wajib diisi.',
            'end_at.required' => 'Waktu selesai wajib diisi.',
            'end_at.after' => 'Waktu selesai harus setelah waktu mulai.',
        ]);

        $rt = ! empty($validated['rt']) ? str_pad(trim($validated['rt']), 2, '0', STR_PAD_LEFT) : null;
        $rw = ! empty($validated['rw']) ? str_pad(trim($validated['rw']), 2, '0', STR_PAD_LEFT) : null;

        $sesi->update([
            'nama' => $validated['nama'],
            'rt' => $rt,
            'rw' => $rw,
            'start_at' => Carbon::parse($validated['start_at']),
            'end_at' => Carbon::parse($validated['end_at']),
            'status' => $validated['status'],
            'kandidat_ids' => array_map('intval', $validated['kandidat_ids'] ?? []),
        ]);

        ActivityLog::record(
            'ubah_sesi',
            "Mengubah sesi pemilihan: {$sesi->nama} ({$sesi->wilayah_label}).",
            $request->ip()
        );

        return redirect()
            ->route('admin.kelola-pemilihan')
            ->with('success', "Sesi pemilihan \"{$sesi->nama}\" berhasil diperbarui.");
    }

    /**
     * Hapus sesi pemilihan beserta suara terkait.
     */
    public function destroySesi(Request $request, SesiPemilihan $sesi): RedirectResponse
    {
        $nama = $sesi->nama;
        $wilayah = $sesi->wilayah_label;

        // Suara pada sesi ini dihapus agar tidak ada vote nyangkut null
        // ketika sesi dihapus (votes memakai nullOnDelete).
        $sesi->votes()->delete();
        $sesi->delete();

        ActivityLog::record(
            'hapus_sesi',
            "Menghapus sesi pemilihan: {$nama} ({$wilayah}).",
            $request->ip()
        );

        return redirect()
            ->route('admin.kelola-pemilihan')
            ->with('success', "Sesi pemilihan \"{$nama}\" berhasil dihapus.");
    }

    /**
     * Selesaikan sesi pemilihan (status => 'selesai').
     *
     * Setelah sesi ditandai selesai, perhitungan pemenang dianggap final dan
     * akan ditampilkan di halaman Hasil (pemenang per RT/RW). Suara yang sudah
     * masuk dipertahankan sebagai hasil resmi.
     */
    public function finishSesi(Request $request, SesiPemilihan $sesi): JsonResponse|RedirectResponse
    {
        if ($sesi->status === 'selesai') {
            $msg = "Sesi \"{$sesi->nama}\" memang sudah berstatus Selesai.";
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => true, 'id' => $sesi->id, 'status' => 'selesai', 'message' => $msg]);
            }

            return redirect()
                ->route('admin.kelola-pemilihan')
                ->with('success', $msg);
        }

        $sesi->update(['status' => 'selesai']);

        ActivityLog::record(
            'selesai_sesi',
            "Menyelesaikan sesi pemilihan: {$sesi->nama} ({$sesi->wilayah_label}). Hasil dihitung final.",
            $request->ip()
        );

        $msg = "Sesi \"{$sesi->nama}\" ditandai Selesai. Pemenang per wilayah kini tampil di halaman Hasil.";
        if ($request->wantsJson() || $request->ajax()) {
            $sesi->refresh();

            return response()->json([
                'success' => true,
                'id' => $sesi->id,
                'status' => $sesi->computed_status,
                'status_label' => SesiPemilihan::STATUSES[$sesi->computed_status] ?? $sesi->computed_status,
                'message' => $msg,
            ]);
        }

        return redirect()
            ->route('admin.kelola-pemilihan')
            ->with('success', $msg);
    }

    /**
     * Buka sesi pemilihan langsung (status => 'dibuka').
     */
    public function openSesi(Request $request, SesiPemilihan $sesi): JsonResponse|RedirectResponse
    {
        $now = now();
        $updates = ['status' => 'dibuka'];

        if ($sesi->start_at->isFuture()) {
            $updates['start_at'] = $now;
        }

        if ($sesi->end_at->isPast()) {
            $updates['end_at'] = $now->copy()->addHours(2);
        }

        $sesi->update($updates);

        ActivityLog::record(
            'buka_sesi',
            "Membuka sesi pemilihan: {$sesi->nama} ({$sesi->wilayah_label}).",
            $request->ip()
        );

        $msg = "Sesi \"{$sesi->nama}\" berhasil dibuka. Warga di {$sesi->wilayah_label} sekarang dapat mencoblos.";
        if ($request->wantsJson() || $request->ajax()) {
            $sesi->refresh();

            return response()->json([
                'success' => true,
                'id' => $sesi->id,
                'status' => $sesi->computed_status,
                'status_label' => SesiPemilihan::STATUSES[$sesi->computed_status] ?? $sesi->computed_status,
                'message' => $msg,
            ]);
        }

        return redirect()
            ->route('admin.kelola-pemilihan')
            ->with('success', $msg);
    }

    /**
     * Kunci / tutup sementara sesi pemilihan (status => 'ditutup').
     */
    public function lockSesi(Request $request, SesiPemilihan $sesi): JsonResponse|RedirectResponse
    {
        $sesi->update(['status' => 'ditutup']);

        ActivityLog::record(
            'kunci_sesi',
            "Mengunci sementara sesi pemilihan: {$sesi->nama} ({$sesi->wilayah_label}).",
            $request->ip()
        );

        $msg = "Sesi \"{$sesi->nama}\" berhasil ditutup sementara.";
        if ($request->wantsJson() || $request->ajax()) {
            $sesi->refresh();

            return response()->json([
                'success' => true,
                'id' => $sesi->id,
                'status' => $sesi->computed_status,
                'status_label' => SesiPemilihan::STATUSES[$sesi->computed_status] ?? $sesi->computed_status,
                'message' => $msg,
            ]);
        }

        return redirect()
            ->route('admin.kelola-pemilihan')
            ->with('success', $msg);
    }

    /**
     * Perpanjang waktu pemungutan suara pada sesi tertentu (+menit).
     */
    public function extendSesi(Request $request, SesiPemilihan $sesi): RedirectResponse
    {
        $validated = $request->validate([
            'minutes' => ['required', 'integer', 'min:1', 'max:1440'],
        ]);

        $minutes = (int) $validated['minutes'];
        $base = $sesi->end_at->isPast() ? now() : $sesi->end_at;
        $newEndAt = $base->copy()->addMinutes($minutes);

        $updates = ['end_at' => $newEndAt];
        if (in_array($sesi->status, ['ditutup', 'selesai'])) {
            $updates['status'] = 'dibuka';
        }

        $sesi->update($updates);

        ActivityLog::record(
            'perpanjang_sesi',
            "Memperpanjang sesi {$sesi->nama} selama {$minutes} menit hingga ".$newEndAt->translatedFormat('d F Y, H:i').' WIB.',
            $request->ip()
        );

        return redirect()
            ->route('admin.kelola-pemilihan')
            ->with('success', "Waktu sesi \"{$sesi->nama}\" diperpanjang {$minutes} menit hingga {$newEndAt->translatedFormat('d F Y, H:i')} WIB.");
    }

    /**
     * Tampilkan halaman utama Kelola Pemilihan & Jadwal Sesi.
     */
    public function index(): mixed
    {
        $statusKey = Setting::votingStatus();
        $statusLabel = Setting::votingStatusLabel();

        $startAtStr = Setting::votingStartAt();
        $endAtStr = Setting::votingEndAt();

        $startAt = Carbon::parse($startAtStr);
        $endAt = Carbon::parse($endAtStr);
        $now = now();

        // Hitung sisa waktu dan status countdown
        $isScheduled = ($statusKey === 'scheduled') || ($statusKey !== 'selesai' && $statusKey !== 'ditutup' && $now->lt($startAt));
        $isActive = ($statusKey === 'dibuka') || ($statusKey !== 'ditutup' && $statusKey !== 'selesai' && $now->gte($startAt) && $now->lte($endAt));
        $isClosed = ($statusKey === 'ditutup' || $statusKey === 'selesai' || $now->gt($endAt));

        // Format untuk form datetime-local (Y-m-d\TH:i)
        $startInput = $startAt->format('Y-m-d\TH:i');
        $endInput = $endAt->format('Y-m-d\TH:i');

        // Data kandidat paslon
        $allKandidats = Kandidat::query()->orderBy('no_urut')->get();
        $selectedKandidatIds = json_decode(Setting::getValue('selected_kandidat_ids', '[]'), true) ?: $allKandidats->pluck('id')->all();

        // Ringkasan DPT & Suara
        $totalDpt = User::query()->where('role', 'warga')->count();
        $totalSuara = Vote::query()->count();
        $turnoutPct = $totalDpt > 0 ? round(($totalSuara / $totalDpt) * 100, 1) : 0.0;

        // Daftar sesi pemilihan (multi-sesi) beserta jumlah suara tiap sesi.
        $sesiList = SesiPemilihan::query()
            ->withCount('votes')
            ->orderBy('start_at')
            ->get();

        return view('admin.kelola_pemilihan', [
            'status' => $statusKey,
            'status_label' => $statusLabel,
            'is_scheduled' => $isScheduled,
            'is_active' => $isActive,
            'is_closed' => $isClosed,
            'title' => Setting::votingTitle(),
            'type' => Setting::votingType(),
            'timezone' => Setting::votingTimezone(),
            'start_at' => $startAt,
            'end_at' => $endAt,
            'start_input' => $startInput,
            'end_input' => $endInput,
            'target_scope' => Setting::getValue('voting_target_scope', 'semua'),
            'target_rt' => Setting::getValue('voting_target_rt', ''),
            'target_rw' => Setting::getValue('voting_target_rw', ''),
            'all_kandidats' => $allKandidats,
            'selected_kandidat_ids' => $selectedKandidatIds,
            'sesi_list' => $sesiList,
            'sesi_statuses' => SesiPemilihan::STATUSES,
            'summary' => [
                'total_dpt' => $totalDpt,
                'total_suara' => $totalSuara,
                'turnout_pct' => $turnoutPct,
            ],
            'recent_logs' => ActivityLog::query()
                ->with('user')
                ->whereIn('action', [
                    'buat_sesi',
                    'ubah_sesi',
                    'hapus_sesi',
                    'buka_sesi',
                    'kunci_sesi',
                    'selesai_sesi',
                    'perpanjang_sesi',
                    'sesi',
                    'jadwal_pemilihan',
                    'force_action',
                    'perpanjang_waktu',
                    'clear_logs',
                ])
                ->orderByDesc('created_at')
                ->limit(15)
                ->get(),
        ]);
    }

    /**
     * Bersihkan riwayat kontrol sesi.
     */
    public function clearLogs(Request $request): RedirectResponse
    {
        $sessionActions = [
            'buat_sesi',
            'ubah_sesi',
            'hapus_sesi',
            'buka_sesi',
            'kunci_sesi',
            'selesai_sesi',
            'perpanjang_sesi',
            'sesi',
            'jadwal_pemilihan',
            'force_action',
            'perpanjang_waktu',
        ];

        ActivityLog::query()->whereIn('action', $sessionActions)->delete();

        ActivityLog::record(
            'clear_logs',
            'Membersihkan seluruh riwayat kontrol sesi pemilihan.',
            $request->ip()
        );

        return redirect()
            ->route('admin.kelola-pemilihan')
            ->with('success', 'Riwayat kontrol sesi berhasil dibersihkan.');
    }

    /**
     * Simpan pengaturan jadwal dan konfigurasi pemilihan.
     */
    public function updateJadwal(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'type' => ['required', 'string', 'in:rt_rw,rt,rw,kelurahan,lpm,custom'],
            'target_scope' => ['nullable', 'string', 'max:50'],
            'target_rt' => ['nullable', 'required_if:target_scope,rt_rw', 'required_if:target_scope,rt', 'required_if:target_scope,custom', 'string', 'max:20'],
            'target_rw' => ['nullable', 'required_if:target_scope,rt_rw', 'required_if:target_scope,rw', 'required_if:target_scope,custom', 'string', 'max:20'],
            'start_at' => ['required', 'date'],
            'end_at' => ['required', 'date', 'after:start_at'],
            'kandidat_ids' => ['nullable', 'array'],
            'kandidat_ids.*' => ['integer', 'exists:kandidat,id'],
        ], [
            'target_rt.required_if' => 'RT wajib diisi untuk wilayah pemilih yang dipilih.',
            'target_rw.required_if' => 'RW wajib diisi untuk wilayah pemilih yang dipilih.',
        ]);

        Setting::setValue('voting_title', $validated['title']);
        Setting::setValue('voting_type', $validated['type']);
        Setting::setValue('voting_target_scope', $validated['target_scope'] ?? 'semua');
        Setting::setValue('voting_target_rt', ! empty($validated['target_rt']) ? str_pad(trim($validated['target_rt']), 2, '0', STR_PAD_LEFT) : '');
        Setting::setValue('voting_target_rw', ! empty($validated['target_rw']) ? str_pad(trim($validated['target_rw']), 2, '0', STR_PAD_LEFT) : '');
        Setting::setValue('voting_start_at', Carbon::parse($validated['start_at'])->format('Y-m-d H:i:s'));
        Setting::setValue('voting_end_at', Carbon::parse($validated['end_at'])->format('Y-m-d H:i:s'));

        if (isset($validated['kandidat_ids'])) {
            Setting::setValue('selected_kandidat_ids', json_encode(array_map('intval', $validated['kandidat_ids'])));
        }

        ActivityLog::record(
            'jadwal_pemilihan',
            'Jadwal dan konfigurasi pemilihan "'.$validated['title'].'" berhasil diperbarui.',
            $request->ip()
        );

        return redirect()->route('admin.kelola-pemilihan')->with('success', 'Konfigurasi jadwal dan pemilihan berhasil disimpan.');
    }

    /**
     * Kontrol Darurat / Force Actions Manual Admin.
     */
    public function forceAction(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'in:buka,kunci,selesaikan,jadwalkan'],
        ]);

        $action = $validated['action'];
        $statusMap = [
            'buka' => ['status' => 'dibuka', 'desc' => 'Voting dibuka secara manual oleh Admin.'],
            'kunci' => ['status' => 'ditutup', 'desc' => 'Voting dihentikan/dikunci darurat oleh Admin.'],
            'selesaikan' => ['status' => 'selesai', 'desc' => 'Voting ditandai selesai secara manual oleh Admin.'],
            'jadwalkan' => ['status' => 'scheduled', 'desc' => 'Status voting dikembalikan ke mode Terjadwal.'],
        ];

        $target = $statusMap[$action];
        Setting::setValue('voting_status', $target['status']);

        // Jika force buka dan start_at masih di masa depan, sesuaikan start_at ke sekarang
        if ($action === 'buka') {
            $startAt = Carbon::parse(Setting::votingStartAt());
            if ($startAt->isFuture()) {
                Setting::setValue('voting_start_at', now()->format('Y-m-d H:i:s'));
            }
        }

        ActivityLog::record('force_action', $target['desc'], $request->ip());

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'status' => $target['status'],
                'label' => Setting::STATUSES[$target['status']] ?? $target['status'],
                'message' => $target['desc'],
            ]);
        }

        return redirect()->route('admin.kelola-pemilihan')->with('success', $target['desc']);
    }

    /**
     * Perpanjang waktu pemungutan suara (+menit).
     */
    public function extendTime(Request $request): JsonResponse|RedirectResponse
    {
        $minutesInput = $request->input('minutes');
        if ($minutesInput === 'custom' || ($request->filled('custom_minutes') && ! is_numeric($minutesInput))) {
            $minutesInput = $request->input('custom_minutes');
        }
        $request->merge(['minutes' => $minutesInput]);

        $validated = $request->validate([
            'minutes' => ['required', 'integer', 'min:1', 'max:1440'],
            'reopen' => ['nullable', 'boolean'],
        ]);

        $minutes = (int) $validated['minutes'];
        $currentEndAt = Carbon::parse(Setting::votingEndAt());
        // Jika end_at sudah lewat di masa lalu, tambahkan dari waktu sekarang
        $baseTime = $currentEndAt->isPast() ? now() : $currentEndAt;
        $newEndAt = $baseTime->copy()->addMinutes($minutes);

        Setting::setValue('voting_end_at', $newEndAt->format('Y-m-d H:i:s'));

        // Jika diminta buka kembali atau status ditutup/selesai, buka kembali voting
        if (! empty($validated['reopen']) || in_array(Setting::votingStatus(), ['ditutup', 'selesai'])) {
            Setting::setValue('voting_status', 'dibuka');
        }

        $desc = 'Waktu voting diperpanjang '.$minutes.' menit hingga '.$newEndAt->translatedFormat('d F Y, H:i').' WIB.';
        ActivityLog::record('perpanjang_waktu', $desc, $request->ip());

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'new_end_at' => $newEndAt->toIso8601String(),
                'new_end_at_formatted' => $newEndAt->translatedFormat('d F Y, H:i').' WIB',
                'message' => $desc,
            ]);
        }

        return redirect()->route('admin.kelola-pemilihan')->with('success', $desc);
    }

    /**
     * Endpoint status real-time untuk countdown timer.
     */
    public function status(): JsonResponse
    {
        $statusKey = Setting::votingStatus();
        $startAt = Carbon::parse(Setting::votingStartAt());
        $endAt = Carbon::parse(Setting::votingEndAt());
        $now = now();

        return response()->json([
            'status' => $statusKey,
            'status_label' => Setting::votingStatusLabel(),
            'start_at_iso' => $startAt->toIso8601String(),
            'end_at_iso' => $endAt->toIso8601String(),
            'server_now_iso' => $now->toIso8601String(),
            'is_before_start' => $now->lt($startAt),
            'is_after_end' => $now->gt($endAt),
            'seconds_to_start' => max(0, $now->diffInSeconds($startAt, false)),
            'seconds_to_end' => max(0, $now->diffInSeconds($endAt, false)),
        ]);
    }

    /**
     * Data realtime daftar sesi pemilihan untuk PANEL KENDALI CEPAT
     * (beranda & kelola pemilihan): status terkini, jadwal, dan detik tersisa.
     */
    public function sesiStatuses(): JsonResponse
    {
        $now = now();

        $daftar = SesiPemilihan::query()
            ->orderBy('start_at')
            ->get()
            ->map(function (SesiPemilihan $s) use ($now): array {
                $status = $s->computed_status;

                return [
                    'id' => $s->id,
                    'nama' => $s->nama,
                    'wilayah_label' => $s->wilayah_label,
                    'status' => $status,
                    'status_label' => SesiPemilihan::STATUSES[$status] ?? $status,
                    'start_at_iso' => $s->start_at?->toIso8601String(),
                    'end_at_iso' => $s->end_at?->toIso8601String(),
                    'seconds_to_start' => $s->start_at ? max(0, (int) $now->diffInSeconds($s->start_at, false)) : 0,
                    'seconds_to_end' => $s->end_at ? max(0, (int) $now->diffInSeconds($s->end_at, false)) : 0,
                ];
            })
            ->values();

        return response()->json([
            'server_now_iso' => $now->toIso8601String(),
            'sesi' => $daftar,
        ]);
    }
}
