<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Kandidat;
use App\Models\Setting;
use App\Models\User;
use App\Models\Vote;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PemilihanController extends Controller
{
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
            'summary' => [
                'total_dpt' => $totalDpt,
                'total_suara' => $totalSuara,
                'turnout_pct' => $turnoutPct,
            ],
            'recent_logs' => ActivityLog::query()
                ->whereIn('action', ['sesi', 'jadwal_pemilihan', 'force_action', 'perpanjang_waktu'])
                ->orderByDesc('created_at')
                ->limit(6)
                ->get(),
        ]);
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
            'target_rt' => ['nullable', 'string', 'max:20'],
            'target_rw' => ['nullable', 'string', 'max:20'],
            'start_at' => ['required', 'date'],
            'end_at' => ['required', 'date', 'after:start_at'],
            'kandidat_ids' => ['nullable', 'array'],
            'kandidat_ids.*' => ['integer', 'exists:kandidat,id'],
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
}
