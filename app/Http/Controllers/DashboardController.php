<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Kandidat;
use App\Models\Setting;
use App\Models\User;
use App\Models\Vote;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * Display the super admin dashboard.
     */
    public function superAdmin(): mixed
    {
        return view('superadmin.dashboard', ['stats' => $this->berandaStats()]);
    }

    /**
     * Display the admin dashboard.
     */
    public function admin(): mixed
    {
        return view('admin.dashboard', ['stats' => $this->berandaStats()]);
    }

    /**
     * Display the warga (resident) dashboard.
     */
    public function warga(): mixed
    {
        return view('warga.dashboard');
    }

    /**
     * Return the beranda aggregates as JSON for the real-time poller.
     */
    public function stats(): JsonResponse
    {
        return response()->json($this->berandaStats());
    }

    /**
     * Look up a resident by NIK for the top bar / quick action checker.
     */
    public function cekNik(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nik' => ['required', 'digits:16'],
        ]);

        $warga = User::query()
            ->where('role', 'warga')
            ->where('nik', $validated['nik'])
            ->first();

        if (! $warga) {
            return response()->json([
                'message' => 'NIK tidak ditemukan dalam Daftar Pemilih Tetap.',
            ], 404);
        }

        $sudahMemilih = Vote::query()->where('user_id', $warga->id)->exists();

        return response()->json([
            'nik' => User::maskNik($warga->nik),
            'nama' => $warga->name,
            'wilayah' => $warga->wilayah,
            'status_voting' => $sudahMemilih ? 'Sudah' : 'Belum',
            'terakhir_aktif' => $warga->last_active_at ?? $warga->verified_at,
            'waktu_relatif' => $this->relativeTime($warga->last_active_at ?? $warga->verified_at),
        ]);
    }

    /**
     * Switch the voting session status (dibuka / ditutup / selesai).
     */
    public function updateSesi(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:dibuka,ditutup,selesai'],
        ]);

        Setting::setValue('voting_status', $validated['status']);

        $label = Setting::STATUSES[$validated['status']];

        ActivityLog::record(
            'sesi',
            'Sesi pemilihan diubah menjadi "'.$label.'"',
            $request->ip(),
        );

        return response()->json([
            'status' => $validated['status'],
            'label' => $label,
        ]);
    }

    /**
     * Build every aggregate the beranda needs (cards, charts, feeds, table).
     *
     * @return array<string, mixed>
     */
    private function berandaStats(): array
    {
        $dpt = User::query()->where('role', 'warga')->count();
        $sudah = Vote::query()->count();
        $belum = max($dpt - $sudah, 0);

        $perolehan = Kandidat::query()
            ->withCount('votes')
            ->orderBy('no_urut')
            ->get()
            ->map(fn (Kandidat $kandidat): array => [
                'id' => $kandidat->id,
                'no_urut' => $kandidat->no_urut,
                'ketua' => $kandidat->nama_ketua,
                'wakil' => $kandidat->nama_wakil,
                'suara' => (int) $kandidat->votes_count,
                'pct' => $sudah > 0 ? round($kandidat->votes_count / $sudah * 100, 1) : 0.0,
            ])
            ->values();

        $partisipasi = User::query()
            ->where('role', 'warga')
            ->leftJoin('votes', 'votes.user_id', '=', 'users.id')
            ->selectRaw('users.rt as rt, users.rw as rw, count(*) as dpt, count(votes.id) as sudah')
            ->groupBy('users.rt', 'users.rw')
            ->orderByRaw('users.rt IS NULL')
            ->orderBy('users.rw')
            ->orderBy('users.rt')
            ->get()
            ->map(fn ($row): array => [
                'wilayah' => ($row->rt && $row->rw) ? 'RT '.$row->rt.'/RW '.$row->rw : 'Belum ditentukan',
                'dpt' => (int) $row->dpt,
                'sudah' => (int) $row->sudah,
                'pct' => $row->dpt > 0 ? round($row->sudah / $row->dpt * 100, 1) : 0.0,
            ])
            ->values();

        $hours = range(7, 19);
        $countsPerHour = Vote::countsPerHourToday($hours);
        $perJam = collect($hours)->map(fn (int $hour): array => [
            'jam' => str_pad((string) $hour, 2, '0', STR_PAD_LEFT).':00',
            'suara' => $countsPerHour[$hour],
        ])->values();

        $suaraTerbaru = Vote::query()
            ->with('user:id,rt,rw')
            ->orderByDesc('created_at')
            ->limit(6)
            ->get()
            ->map(fn (Vote $vote): array => [
                'wilayah' => $vote->user ? $vote->user->wilayah : 'Wilayah tidak diketahui',
                'waktu' => $vote->created_at?->toIso8601String(),
                'waktu_relatif' => $this->relativeTime($vote->created_at),
            ])
            ->values();

        $logAktivitas = ActivityLog::query()
            ->with('user:id,name,role')
            ->orderByDesc('created_at')
            ->limit(8)
            ->get()
            ->map(fn (ActivityLog $log): array => [
                'aksi' => $log->action,
                'deskripsi' => $log->description,
                'pelaku' => $log->user?->name ?? 'Sistem',
                'waktu' => $log->created_at?->toIso8601String(),
                'waktu_relatif' => $this->relativeTime($log->created_at),
            ])
            ->values();

        $feed = collect()
            ->merge($suaraTerbaru->map(fn (array $item): array => $item + ['tipe' => 'suara']))
            ->merge($logAktivitas->map(fn (array $item): array => $item + ['tipe' => 'log']))
            ->sortByDesc('waktu')
            ->values()
            ->take(10);

        $terverifikasi = User::query()
            ->where('role', 'warga')
            ->whereNotNull('verified_at')
            ->withExists('vote')
            ->orderByDesc('verified_at')
            ->limit(8)
            ->get(['id', 'name', 'nik', 'rt', 'rw', 'verified_at', 'last_active_at'])
            ->map(fn (User $warga): array => [
                'nik' => User::maskNik($warga->nik),
                'nama' => $warga->name,
                'wilayah' => $warga->wilayah,
                'status_voting' => $warga->vote_exists ? 'Sudah' : 'Belum',
                'aktif_pada' => ($warga->last_active_at ?? $warga->verified_at)?->toIso8601String(),
                'waktu_aktif' => $this->relativeTime($warga->last_active_at ?? $warga->verified_at),
            ])
            ->values();

        $sesiStatus = Setting::votingStatus();
        $endTime = Setting::getValue('voting_end_time', '16:00');
        $now = now();
        [$endHour, $endMinute] = array_map('intval', explode(':', $endTime));

        return [
            'sesi' => [
                'status' => $sesiStatus,
                'label' => Setting::STATUSES[$sesiStatus],
                'judul' => Setting::getValue('voting_title', 'Pemilihan Kepala Kelurahan Parit Mayor'),
                'end_time' => $endTime,
                'ends_at' => $now->copy()->setTime($endHour, $endMinute)->toIso8601String(),
            ],
            'dpt' => $dpt,
            'sudah' => $sudah,
            'belum' => $belum,
            'sudah_pct' => $dpt > 0 ? round($sudah / $dpt * 100, 1) : 0.0,
            'belum_pct' => $dpt > 0 ? round($belum / $dpt * 100, 1) : 0.0,
            'paslon_total' => $perolehan->count(),
            'perolehan' => $perolehan,
            'partisipasi' => $partisipasi,
            'per_jam' => $perJam,
            'suara_terbaru' => $suaraTerbaru,
            'feed' => $feed,
            'terverifikasi' => $terverifikasi,
            'sistem' => [
                [
                    'label' => 'Status Enkripsi',
                    'nilai' => config('app.key') ? 'Aktif (AES-256)' : 'Nonaktif',
                    'ok' => (bool) config('app.key'),
                ],
                ['label' => 'Status Server', 'nilai' => 'Normal', 'ok' => true],
                [
                    'label' => 'Koneksi Database',
                    'nilai' => $this->databaseIsConnected() ? 'Terhubung' : 'Terputus',
                    'ok' => $this->databaseIsConnected(),
                ],
                [
                    'label' => 'Sesi Pemilihan',
                    'nilai' => Setting::votingStatusLabel(),
                    'ok' => $sesiStatus === 'dibuka',
                ],
            ],
            'server_time' => $now->toIso8601String(),
        ];
    }

    /**
     * Check the database connectivity for the system status widget.
     */
    private function databaseIsConnected(): bool
    {
        try {
            DB::connection()->getPdo();

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Format a timestamp as an Indonesian relative time, e.g. "10 detik lalu".
     */
    private function relativeTime(?\DateTimeInterface $time): string
    {
        if ($time === null) {
            return '-';
        }

        $seconds = max(now()->getTimestamp() - $time->getTimestamp(), 0);

        return match (true) {
            $seconds < 60 => max($seconds, 1).' detik lalu',
            $seconds < 3600 => intdiv($seconds, 60).' menit lalu',
            $seconds < 86400 => intdiv($seconds, 3600).' jam lalu',
            default => intdiv($seconds, 86400).' hari lalu',
        };
    }
}
