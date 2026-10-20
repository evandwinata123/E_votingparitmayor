<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\ActivityLog;
use App\Models\Kandidat;
use App\Models\Setting;
use App\Models\SesiPemilihan;
use App\Models\User;
use App\Models\Vote;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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
     * Cari sesi pemilihan yang sedang aktif untuk seorang warga (berdasar
     * RT/RW-nya dan waktu sekarang). Dipakai untuk mode multi-sesi.
     *
     * Sesi dianggap aktif jika statusnya 'dibuka', now() berada di antara
     * start_at dan end_at, dan RT/RW sesi cocok dengan RT/RW warga
     * (RT/RW sesi yang kosong berarti berlaku untuk semua).
     */
    public static function activeSesiForUser(User $user, ?string $at = null): ?SesiPemilihan
    {
        $now = $at ? Carbon::parse($at) : now();

        // KUNCI KERAS: hanya sesi berstatus 'dibuka' (oleh admin) yang dianggap
        // aktif. Sesi 'scheduled' yang waktunya sudah tiba TIDAK otomatis aktif
        // sebelum admin menekan Buka — warga tidak dapat mencoblos.
        // Sesi 'ditutup'/'selesai' juga tidak aktif walau waktunya masih berjalan.
        return SesiPemilihan::query()
            ->where('status', 'dibuka')
            ->where('start_at', '<=', $now)
            ->where('end_at', '>=', $now)
            ->orderBy('start_at')
            ->get()
            ->first(fn (SesiPemilihan $sesi): bool => $sesi->coversUser($user));
    }

    /**
     * Cari sesi pemilihan yang akan datang (terjadwal) untuk warga ini.
     */
    public static function upcomingSesiForUser(User $user, ?string $at = null): ?SesiPemilihan
    {
        $now = $at ? Carbon::parse($at) : now();

        return SesiPemilihan::query()
            ->where('start_at', '>', $now)
            ->whereNotIn('status', ['selesai', 'ditutup'])
            ->orderBy('start_at')
            ->get()
            ->first(fn (SesiPemilihan $sesi): bool => $sesi->coversUser($user));
    }

    /**
     * Hitung pemenang untuk setiap sesi pemilihan yang SUDAH SELESAI,
     * dikelompokkan per wilayah RT/RW.
     *
     * Hanya sesi berstatus 'selesai' yang ditampilkan. Suara dihitung dari
     * tabel votes yang terhubung ke sesi (kolom sesi_pemilihan_id). Jika
     * terjadi seri (dua paslon suara tertinggi sama), ditandai 'imbang'.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function pemenangPerRt(): array
    {
        $sesiSelesai = SesiPemilihan::query()
            ->where('status', 'selesai')
            ->orderByRaw('rw IS NULL, rw ASC')
            ->orderByRaw('rt IS NULL, rt ASC')
            ->get();

        if ($sesiSelesai->isEmpty()) {
            return [];
        }

        // Ambil seluruh paslon sekali query, petakan berdasarkan id.
        $kandidatLookup = Kandidat::query()->get()->keyBy('id');

        $hasil = [];
        foreach ($sesiSelesai as $sesi) {
            // Suara per kandidat khusus pada sesi ini.
            $perKandidat = Vote::query()
                ->where('sesi_pemilihan_id', $sesi->id)
                ->selectRaw('kandidat_id, count(*) as total')
                ->groupBy('kandidat_id')
                ->get()
                ->keyBy('kandidat_id');

            $totalSuara = (int) $perKandidat->sum('total');

            $winnerId = null;
            $winnerVotes = 0;
            $isTie = false;
            foreach ($perKandidat as $kandidatId => $row) {
                $votes = (int) $row->total;
                if ($votes > $winnerVotes) {
                    $winnerVotes = $votes;
                    $winnerId = (int) $kandidatId;
                    $isTie = false;
                } elseif ($votes > 0 && $votes === $winnerVotes) {
                    $isTie = true;
                }
            }

            $winner = $winnerId !== null ? $kandidatLookup->get($winnerId) : null;

            $hasil[] = [
                'sesi_id' => $sesi->id,
                'sesi_nama' => $sesi->nama,
                'wilayah_label' => $sesi->wilayah_label,
                'rt' => $sesi->rt,
                'rw' => $sesi->rw,
                'total_suara' => $totalSuara,
                'pemenang_id' => $isTie ? null : $winnerId,
                'pemenang_no_urut' => $winner?->no_urut,
                'pemenang_nama' => $winner ? ($winner->nama_ketua.' & '.$winner->nama_wakil) : null,
                'pemenang_foto' => $winner?->foto_url,
                'pemenang_suara' => $isTie ? 0 : $winnerVotes,
                'imbang' => $isTie,
            ];
        }

        return $hasil;
    }

    /**
     * Display the warga (resident) dashboard.
     */
    public function warga(): mixed
    {
        $user = Auth::user();
        if ($user) {
            $user->load('vote.kandidat');
        }

        // Multi-sesi: cari sesi aktif untuk warga ini (berdasar RT/RW & waktu).
        // Jika ada, tampilan & hak pilih mengikuti sesi tsb; jika tidak, jatuh
        // ke logika setelan global lama (backward compatible).
        $activeSesi = ($user && $user->role === 'warga') ? self::activeSesiForUser($user) : null;

        $selectedKandidatIds = json_decode(Setting::getValue('selected_kandidat_ids', '[]'), true);
        $targetScope = Setting::getValue('voting_target_scope', 'semua');
        $votingType = Setting::getValue('voting_type', 'rt_rw');
        $targetRt = Setting::getValue('voting_target_rt', '');
        $targetRw = Setting::getValue('voting_target_rw', '');

        $kandidatQuery = Kandidat::query()
            ->withCount('votes')
            ->orderBy('no_urut');

        $isMulti = Vote::isMultiSession();
        $upcomingSesi = ($user && $user->role === 'warga' && ! $activeSesi) ? self::upcomingSesiForUser($user) : null;
        $allUserSesi = ($user && $user->role === 'warga')
            ? SesiPemilihan::query()->get()->first(fn (SesiPemilihan $s): bool => $s->coversUser($user))
            : null;
        $hasSesi = ($activeSesi !== null) || ($upcomingSesi !== null) || ($allUserSesi !== null);

        $isOutOfScope = false;
        if (! $isMulti) {
            // Mode warisan (single-session): hanya di luar cakupan jika pemilihan dibuka dan wilayah warga tidak sesuai target
            if (Setting::votingStatus() === 'dibuka' && ! self::isUserEligibleToVote($user)) {
                $isOutOfScope = true;
            }
        }

        $isEligible = ! $isOutOfScope;
        $targetScopeLabel = $activeSesi
            ? $activeSesi->wilayah_label
            : ($upcomingSesi
                ? $upcomingSesi->wilayah_label
                : ($allUserSesi
                    ? $allUserSesi->wilayah_label
                    : ($isOutOfScope ? self::getTargetScopeLabel() : 'Wilayah Anda')));

        if ($activeSesi) {
            // Batasi paslon sesuai sesi aktif (kolom kandidat_ids).
            // Nilai kosong berarti seluruh paslon tersedia untuk sesi ini.
            $sesiKandidatIds = array_filter(array_map('intval', $activeSesi->kandidat_ids ?? []));
            if (! empty($sesiKandidatIds)) {
                $kandidatQuery->whereIn('id', $sesiKandidatIds);
            } elseif (! empty($selectedKandidatIds) && is_array($selectedKandidatIds)) {
                $kandidatQuery->whereIn('id', array_map('intval', $selectedKandidatIds));
            }

            // Pilihan eksplisit admin (kandidat_ids) selalu ditampilkan; filter wilayah
            // di bawah tidak boleh menghapus paslon yang sudah ditentukan admin.
            $explicitKandidatIds = ! empty($sesiKandidatIds)
                ? $sesiKandidatIds
                : (array_map('intval', $selectedKandidatIds ?? []));

            // Saring kandidat agar hanya kandidat yang sesuai dengan wilayah warga yang tampil (kecuali kelurahan-wide).
            // Sesi level RW (RT sesi kosong, RW terisi): tampilkan SEMUA calon
            // ber-RW sama, abaikan RT. Sesi level RT tetap kunci per RT.
            if (! $activeSesi->isKelurahanWide()) {
                $normalize = static fn (?string $v): string => ($v === null || trim((string) $v) === '') ? '' : (ltrim(trim((string) $v), '0') === '' ? '0' : ltrim(trim((string) $v), '0'));
                $userRw = $normalize($user?->rw ?? $activeSesi->rw);
                $userRt = $normalize($user?->rt ?? $activeSesi->rt);
                $isRwLevelSesi = trim((string) $activeSesi->rt) === '' && trim((string) $activeSesi->rw) !== '';

                $this->applyKandidatWilayahFilter($kandidatQuery, $isRwLevelSesi ? '' : $userRt, $userRw, $explicitKandidatIds);
            }
        } elseif ($isMulti) {
            // Mode multi-sesi aktif tetapi warga belum memiliki sesi aktif saat ini.
            if ($upcomingSesi) {
                // Warga memiliki sesi terjadwal: tampilkan paslon untuk sesi terjadwal tsb.
                $sesiKandidatIds = array_filter(array_map('intval', $upcomingSesi->kandidat_ids ?? []));
                if (! empty($sesiKandidatIds)) {
                    $kandidatQuery->whereIn('id', $sesiKandidatIds);
                }

                if (! $upcomingSesi->isKelurahanWide()) {
                    $normalize = static fn (?string $v): string => ($v === null || trim((string) $v) === '') ? '' : (ltrim(trim((string) $v), '0') === '' ? '0' : ltrim(trim((string) $v), '0'));
                    $userRw = $normalize($user?->rw ?? $upcomingSesi->rw);
                    $userRt = $normalize($user?->rt ?? $upcomingSesi->rt);

                    $isUpcomingRwLevel = trim((string) $upcomingSesi->rt) === '' && trim((string) $upcomingSesi->rw) !== '';
                    $this->applyKandidatWilayahFilter($kandidatQuery, $isUpcomingRwLevel ? '' : $userRt, $userRw, $sesiKandidatIds);
                }
            } else {
                // Warga tidak memiliki sesi aktif maupun terjadwal untuk wilayahnya.
                // Jangan tampilkan paslon dari wilayah lain agar warga tidak bingung.
                $kandidatQuery->whereRaw('0 = 1');
            }
        } else {
            if (! empty($selectedKandidatIds) && is_array($selectedKandidatIds)) {
                $kandidatQuery->whereIn('id', array_map('intval', $selectedKandidatIds));
            }

            // Wilayah pemilih (mode warisan tanpa multi-sesi):
            if ($user && $user->role === 'warga') {
                $isKelurahanWide = ($targetScope === 'semua' || $targetScope === 'kelurahan' || empty($targetScope));

                if (! $isKelurahanWide) {
                    if (! $isEligible) {
                        $kandidatQuery->whereRaw('0 = 1');
                    } else {
                        $normalize = static fn (?string $v): string => ($v === null || trim((string) $v) === '') ? '' : (ltrim(trim((string) $v), '0') === '' ? '0' : ltrim(trim((string) $v), '0'));
                        $userRt = $normalize($user->rt);
                        $userRw = $normalize($user->rw);

                        $legacyExplicitIds = ! empty($selectedKandidatIds) && is_array($selectedKandidatIds)
                            ? array_map('intval', $selectedKandidatIds)
                            : [];

                        // Filter kandidat berdasar RW jika wilayah pemilihan mencakup RW.
                        // Pilihan eksplisit (selected_kandidat_ids) selalu dipertahankan.
                        if ($targetScope === 'rw' || str_starts_with($targetScope, 'rw_') || $targetScope === 'rt_rw' || $targetScope === 'custom' || $votingType === 'rw' || $votingType === 'rt_rw') {
                            $rwToMatch = $userRw !== '' ? $userRw : $normalize($targetRw);
                            if (str_starts_with($targetScope, 'rw_')) {
                                $rwToMatch = $normalize(substr($targetScope, 3));
                            }
                            if ($rwToMatch !== '') {
                                $this->applyKandidatWilayahFilter($kandidatQuery, '', $rwToMatch, $legacyExplicitIds);
                            }
                        }

                        // Filter kandidat berdasar RT jika wilayah pemilihan mencakup RT.
                        // Pilihan eksplisit (selected_kandidat_ids) selalu dipertahankan.
                        if ($targetScope === 'rt' || $targetScope === 'rt_rw' || $targetScope === 'custom' || $votingType === 'rt' || $votingType === 'rt_rw') {
                            $rtToMatch = $userRt !== '' ? $userRt : $normalize($targetRt);
                            if ($rtToMatch !== '') {
                                $this->applyKandidatWilayahFilter($kandidatQuery, $rtToMatch, '', $legacyExplicitIds);
                            }
                        }
                    }
                }
            }
        }

        $kandidat = $kandidatQuery->get();

        // Dalam mode sesi: suara & status pilih mengikuti sesi aktif.
        $dptCount = User::query()->where('role', 'warga')->count();
        $voteCount = Vote::query()->count();
        $sesiVoteCount = $activeSesi
            ? Vote::query()->where('sesi_pemilihan_id', $activeSesi->id)->count()
            : $voteCount;

        $perolehan = $kandidat->map(function (Kandidat $k) use ($activeSesi, $sesiVoteCount): array {
            $suara = $activeSesi
                ? (int) Vote::query()->where('sesi_pemilihan_id', $activeSesi->id)->where('kandidat_id', $k->id)->count()
                : (int) $k->votes_count;

            return [
                'id' => $k->id,
                'no_urut' => $k->no_urut,
                'ketua' => $k->nama_ketua,
                'wakil' => $k->nama_wakil,
                'visi_misi' => $k->visi_misi,
                'foto_url' => $k->foto_url,
                'suara' => $suara,
                'pct' => $sesiVoteCount > 0 ? round($suara / $sesiVoteCount * 100, 1) : 0.0,
            ];
        });

        // Suara warga pada sesi aktif (untuk menandai pilihan di kartu paslon).
        $sesiUserVote = $activeSesi && $user
            ? $user->votes()->where('sesi_pemilihan_id', $activeSesi->id)->with('kandidat')->first()
            : null;
        $sesiHasVoted = $activeSesi && $user
            ? $user->hasVotedInSession($activeSesi->id)
            : ($user?->hasVoted() ?? false);

        $now = now();
        if ($isMulti) {
            if ($activeSesi) {
                $sesiStatus = 'dibuka';
                $sesiLabel = 'Sedang Berlangsung (Sesi '.$activeSesi->wilayah_label.')';
                $sesiJudul = $activeSesi->nama;
                $endTime = $activeSesi->end_at?->timezone('Asia/Jakarta')->format('H:i') ?? '16:00';
                $sesiEndsAt = $activeSesi->end_at?->toIso8601String();
            } elseif ($upcomingSesi) {
                $sesiStatus = 'scheduled';
                $sesiLabel = 'Terjadwal (Sesi '.$upcomingSesi->wilayah_label.')';
                $sesiJudul = 'Jadwal Pemilihan: '.$upcomingSesi->nama;
                $endTime = $upcomingSesi->start_at?->timezone('Asia/Jakarta')->format('H:i') ?? '08:00';
                $sesiEndsAt = $upcomingSesi->start_at?->toIso8601String();
            } else {
                $sesiStatus = 'ditutup';
                $sesiLabel = 'Belum Ada Jadwal Sesi';
                $sesiJudul = 'Jadwal Pemilihan Belum Tersedia';
                $endTime = '-';
                $sesiEndsAt = null;
            }
        } else {
            $sesiStatus = Setting::votingStatus();
            $endTime = Setting::getValue('voting_end_time', '16:00');
            [$endHour, $endMinute] = array_map('intval', explode(':', $endTime));
            $sesiEndsAt = $now->copy()->setTime($endHour, $endMinute)->toIso8601String();
            $sesiLabel = Setting::STATUSES[$sesiStatus] ?? 'Ditutup';
            $sesiJudul = Setting::votingTitle();
            if ($sesiStatus === 'ditutup' && ! $hasSesi) {
                $sesiLabel = 'Belum Ada Jadwal Sesi';
                $sesiJudul = 'Jadwal Pemilihan Belum Tersedia';
            }
        }

        $sesi = [
            'status' => $sesiStatus,
            'label' => $sesiLabel,
            'judul' => $sesiJudul,
            'end_time' => $endTime,
            'ends_at' => $sesiEndsAt,
        ];

        return view('warga.dashboard', [
            'user' => $user,
            'vote' => $sesiUserVote ?? $user?->vote,
            'has_voted' => $sesiHasVoted,
            'is_eligible' => $isEligible,
            'is_out_of_scope' => $isOutOfScope,
            'has_sesi' => $hasSesi,
            'target_scope_label' => $targetScopeLabel,
            'upcoming_sesi' => $upcomingSesi,
            'kandidat' => $kandidat,
            'perolehan' => $perolehan,
            'sesi' => $sesi,
            'sesi_dibuka' => $activeSesi !== null,
            'active_sesi' => $activeSesi,
            'dpt_count' => $dptCount,
            'vote_count' => $sesiVoteCount,
            'server_time' => $now->toIso8601String(),
            'per_rt' => self::perRtBreakdown($activeSesi),
            'pemenang_per_rt' => self::pemenangPerRt(),
        ]);
    }

    /**
     * Terapkan filter wilayah RT/RW pada kueri kandidat, tapi jangan buang
     * paslon yang secara eksplisit dipilih admin untuk sesi (kandidat_ids).
     *
     * Filter asli (rw/rt NULL atau sama dengan RT/RW pemilih) tetap berlaku
     * untuk paslon tanpa batasan wilayah, namun paslon yang tercantum dalam
     * $explicitKandidatIds selalu dipertahankan agar pilihan admin tidak
     * ditimpa oleh filter wilayah.
     */
    private function applyKandidatWilayahFilter(
        \Illuminate\Database\Eloquent\Builder $query,
        string $userRt,
        string $userRw,
        array $explicitKandidatIds = []
    ): void {
        $normalize = static fn (?string $v): string => ($v === null || trim((string) $v) === '')
            ? '' : (ltrim(trim((string) $v), '0') === '' ? '0' : ltrim(trim((string) $v), '0'));

        $rtPadded = str_pad($userRt, 2, '0', STR_PAD_LEFT);
        $rwPadded = str_pad($userRw, 2, '0', STR_PAD_LEFT);
        $hasExplicit = ! empty($explicitKandidatIds);

        if ($userRw !== '') {
            $query->where(function ($q) use ($userRw, $rwPadded, $hasExplicit, $explicitKandidatIds) {
                $q->whereNull('rw')
                    ->orWhere('rw', '=', '')
                    ->orWhere('rw', '=', $userRw)
                    ->orWhere('rw', '=', $rwPadded);
                if ($hasExplicit) {
                    $q->orWhereIn('id', $explicitKandidatIds);
                }
            });
        }

        if ($userRt !== '') {
            $query->where(function ($q) use ($userRt, $rtPadded, $hasExplicit, $explicitKandidatIds) {
                $q->whereNull('rt')
                    ->orWhere('rt', '=', '')
                    ->orWhere('rt', '=', $userRt)
                    ->orWhere('rt', '=', $rtPadded);
                if ($hasExplicit) {
                    $q->orWhereIn('id', $explicitKandidatIds);
                }
            });
        }
    }

    /**
     * Endpoint JSON untuk real-time quick count halaman warga (tab Hasil).
     *
     * Mengembalikan ringkasan total DPT & suara masuk, perolehan per paslon,
     * serta rekapitulasi suara per RT/RW (suara masuk & DPT tiap wilayah).
     */
    public function hasilData(): JsonResponse
    {
        $user = Auth::user();
        $activeSesi = ($user && $user->role === 'warga') ? self::activeSesiForUser($user) : null;

        // Total DPT (jumlah seluruh warga terverifikasi sebagai pemilih).
        $totalDpt = User::query()->where('role', 'warga')->count();

        // Suara masuk: bila ada sesi aktif, hitung khusus sesi tsb; jika tidak, seluruh suara.
        $totalSuara = $activeSesi
            ? Vote::query()->where('sesi_pemilihan_id', $activeSesi->id)->count()
            : Vote::query()->count();

        $turnout = $totalDpt > 0 ? round(($totalSuara / $totalDpt) * 100, 1) : 0.0;

        // Perolehan per paslon.
        $kandidatQuery = Kandidat::query()->orderBy('no_urut');
        if ($activeSesi) {
            $sesiKandidatIds = array_filter(array_map('intval', $activeSesi->kandidat_ids ?? []));
            if (! empty($sesiKandidatIds)) {
                $kandidatQuery->whereIn('id', $sesiKandidatIds);
            }
        }
        $kandidat = $kandidatQuery->get();

        $perolehan = $kandidat->map(function (Kandidat $k) use ($activeSesi, $totalSuara): array {
            $suara = $activeSesi
                ? (int) Vote::query()->where('sesi_pemilihan_id', $activeSesi->id)->where('kandidat_id', $k->id)->count()
                : (int) $k->votes()->count();

            return [
                'id' => $k->id,
                'no_urut' => $k->no_urut,
                'ketua' => $k->nama_ketua,
                'wakil' => $k->nama_wakil,
                'suara' => $suara,
                'pct' => $totalSuara > 0 ? round($suara / $totalSuara * 100, 1) : 0.0,
            ];
        })->values()->all();

        return response()->json([
            'server_time' => now()->toIso8601String(),
            'sesi' => [
                'status' => $activeSesi ? $activeSesi->status : Setting::votingStatus(),
                'judul' => $activeSesi ? $activeSesi->nama : Setting::votingTitle(),
                'wilayah_label' => $activeSesi ? $activeSesi->wilayah_label : null,
            ],
            'summary' => [
                'total_dpt' => $totalDpt,
                'total_suara_masuk' => $totalSuara,
                'total_belum_memilih' => max($totalDpt - $totalSuara, 0),
                'turnout_percentage' => $turnout,
            ],
            'perolehan' => $perolehan,
            'per_rt' => self::perRtBreakdown($activeSesi),
        ]);
    }

    /**
     * Rekapitulasi suara & DPT per RT/RW (real-time quick count warga).
     *
     * Mengelompokkan warga per wilayah dan menghitung berapa yang sudah memilih
     * (dibatasi ke sesi aktif bila ada) sehingga warga melihat progres tiap RT/RW.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function perRtBreakdown(?SesiPemilihan $activeSesi): array
    {
        // DPT per wilayah (seluruh warga).
        $wilayahUsers = User::query()
            ->where('role', 'warga')
            ->selectRaw('rt, rw, count(*) as total_dpt')
            ->groupBy('rw', 'rt')
            ->orderByRaw('rw IS NULL, rw ASC')
            ->orderByRaw('rt IS NULL, rt ASC')
            ->get();

        // Suara masuk per wilayah (batasi ke sesi bila ada).
        $voteQuery = DB::table('votes')
            ->join('users', 'votes.user_id', '=', 'users.id')
            ->where('users.role', 'warga')
            ->selectRaw('users.rw, users.rt, count(*) as total_suara')
            ->groupBy('users.rw', 'users.rt');

        if ($activeSesi) {
            $voteQuery->where('votes.sesi_pemilihan_id', $activeSesi->id);
        }

        $voteMap = [];
        foreach ($voteQuery->get() as $v) {
            $key = ($v->rw ?? '-').'|'.($v->rt ?? '-');
            $voteMap[$key] = (int) $v->total_suara;
        }

        $breakdown = [];
        foreach ($wilayahUsers as $w) {
            $rwPadded = $w->rw ? str_pad((string) $w->rw, 2, '0', STR_PAD_LEFT) : '00';
            $rtPadded = $w->rt ? str_pad((string) $w->rt, 2, '0', STR_PAD_LEFT) : '00';
            $key = ($w->rw ?? '-').'|'.($w->rt ?? '-');

            $dpt = (int) $w->total_dpt;
            $suara = $voteMap[$key] ?? 0;
            $turnout = $dpt > 0 ? round(($suara / $dpt) * 100, 1) : 0.0;

            $breakdown[] = [
                'rw' => $rwPadded,
                'rt' => $rtPadded,
                'wilayah_label' => ($w->rt && $w->rw) ? 'RT '.$rtPadded.' / RW '.$rwPadded : 'Wilayah Belum Ditentukan',
                'dpt' => $dpt,
                'suara_masuk' => $suara,
                'belum_memilih' => max($dpt - $suara, 0),
                'turnout_percentage' => $turnout,
            ];
        }

        return $breakdown;
    }

    /**
     * Check if a resident user is eligible to vote based on election coverage scope.
     */
    public static function isUserEligibleToVote(?User $user): bool
    {
        if (! $user || $user->role !== 'warga' || ! $user->isVerified()) {
            return false;
        }

        $targetScope = Setting::getValue('voting_target_scope', 'semua');
        if ($targetScope === 'semua' || $targetScope === 'kelurahan' || empty($targetScope)) {
            return true;
        }

        $normalize = static fn (?string $v): string => ($v === null || trim((string) $v) === '') ? '' : (ltrim(trim((string) $v), '0') === '' ? '0' : ltrim(trim((string) $v), '0'));

        $userRt = $normalize($user->rt);
        $userRw = $normalize($user->rw);

        // Jika cakupan pemilihan adalah RT tertentu saja
        if ($targetScope === 'rt') {
            $targetRt = $normalize(Setting::getValue('voting_target_rt', ''));
            return $targetRt !== '' && $userRt === $targetRt;
        }

        // Jika cakupan pemilihan adalah RW tertentu saja (rw atau rw_XX)
        if ($targetScope === 'rw' || str_starts_with($targetScope, 'rw_')) {
            $targetRw = str_starts_with($targetScope, 'rw_')
                ? $normalize(substr($targetScope, 3))
                : $normalize(Setting::getValue('voting_target_rw', ''));
            return $targetRw !== '' && $userRw === $targetRw;
        }

        // Jika cakupan pemilihan adalah RT dan RW tertentu
        if ($targetScope === 'rt_rw' || $targetScope === 'custom') {
            $targetRt = $normalize(Setting::getValue('voting_target_rt', ''));
            $targetRw = $normalize(Setting::getValue('voting_target_rw', ''));

            if ($targetRt !== '' && $userRt !== $targetRt) {
                return false;
            }
            if ($targetRw !== '' && $userRw !== $targetRw) {
                return false;
            }

            return true;
        }

        return true;
    }

    /**
     * Get a human readable label for the voting target scope.
     */
    public static function getTargetScopeLabel(): string
    {
        $targetScope = Setting::getValue('voting_target_scope', 'semua');
        if ($targetScope === 'semua' || $targetScope === 'kelurahan' || empty($targetScope)) {
            return 'Seluruh Kelurahan Parit Mayor';
        }
        if ($targetScope === 'rt') {
            $targetRt = Setting::getValue('voting_target_rt', '');
            return $targetRt !== '' ? 'Khusus RT '.$targetRt : 'Khusus RT Tertentu';
        }
        if ($targetScope === 'rw' || str_starts_with($targetScope, 'rw_')) {
            $rwNum = str_starts_with($targetScope, 'rw_') ? substr($targetScope, 3) : Setting::getValue('voting_target_rw', '');
            return $rwNum !== '' ? 'Khusus RW '.$rwNum : 'Khusus RW Tertentu';
        }
        if ($targetScope === 'rt_rw' || $targetScope === 'custom') {
            $targetRt = Setting::getValue('voting_target_rt', '');
            $targetRw = Setting::getValue('voting_target_rw', '');
            $parts = [];
            if ($targetRt !== '') {
                $parts[] = 'RT '.$targetRt;
            }
            if ($targetRw !== '') {
                $parts[] = 'RW '.$targetRw;
            }

            return ! empty($parts) ? implode(' / ', $parts) : 'Wilayah Khusus (RT/RW)';
        }

        return 'Wilayah Khusus';
    }

    /**
     * Process voting action from Warga.
     */
    public function coblosWarga(Request $request): JsonResponse|RedirectResponse
    {
        $user = Auth::user();

        if (! $user) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Anda harus login terlebih dahulu.'], 401);
            }

            return redirect()->route('login');
        }

        if (! $user->isVerified()) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Akun Anda belum diverifikasi dalam DPT oleh Panitia.'], 403);
            }

            return redirect()->back()->with('error', 'Akun Anda belum diverifikasi dalam DPT.');
        }

        // Mode multi-sesi: jika ada sesi aktif untuk warga ini, validasi & simpan
        // suara mengikuti sesi tersebut. Jika tidak, gunakan logika global lama.
        $activeSesi = self::activeSesiForUser($user);

        // B4: bila sistem sudah multi-sesi (ada jadwal sesi) tetapi warga ini
        // tidak punya sesi aktif, JANGAN buat suara non-sesi (sesi_pemilihan_id
        // NULL) yang tidak akan terhitung di rekapitulasi. Tolak dengan pesan
        // jelas agar tidak ada selisih angka antar halaman.
        if ($activeSesi === null && Vote::isMultiSession()) {
            $upcoming = self::upcomingSesiForUser($user);
            $msg = $upcoming
                ? 'Belum ada sesi pemilihan yang aktif untuk wilayah Anda. Sesi '.$upcoming->wilayah_label.' dijadwalkan mulai '.$upcoming->start_at->translatedFormat('d M Y, H:i').' WIB.'
                : 'Belum ada sesi pemilihan yang aktif untuk wilayah Anda saat ini. Silakan tunggu panitia membuka sesi.';

            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 403);
            }

            return redirect()->back()->with('error', $msg);
        }

        if ($activeSesi) {
            $activeSesi->refresh();
            $nowVote = now();
            $sesiMasihBuka = $activeSesi->status === 'dibuka' && $activeSesi->start_at !== null;
            if ($sesiMasihBuka) {
                $sesiMasihBuka = $nowVote->greaterThanOrEqualTo($activeSesi->start_at) && $nowVote->lessThanOrEqualTo($activeSesi->end_at);
            }
            if (! $sesiMasihBuka) {
                $msg = 'Sesi pemilihan sudah ditutup/dihentikan oleh panitia. Suara tidak dapat disimpan.';
                if ($request->wantsJson()) {
                    return response()->json(['success' => false, 'message' => $msg], 403);
                }

                return redirect()->back()->with('error', $msg);
            }
            // Pastikan paslon yang dipilih memang bagian dari sesi ini.
            $sesiKandidatIds = array_filter(array_map('intval', $activeSesi->kandidat_ids ?? []));

            if ($user->hasVotedInSession($activeSesi->id)) {
                $msg = 'Anda sudah memberikan suara pada sesi ini.';
                if ($request->wantsJson()) {
                    return response()->json(['success' => false, 'message' => $msg], 400);
                }

                return redirect()->back()->with('error', $msg);
            }

            $validated = $request->validate([
                'kandidat_id' => ['required', 'exists:kandidat,id'],
            ]);

            if (! empty($sesiKandidatIds) && ! in_array((int) $validated['kandidat_id'], $sesiKandidatIds, true)) {
                $msg = 'Pasangan calon tidak terdaftar pada sesi pemilihan ini.';
                if ($request->wantsJson()) {
                    return response()->json(['success' => false, 'message' => $msg], 422);
                }

                return redirect()->back()->with('error', $msg);
            }

            $targetKandidat = Kandidat::find($validated['kandidat_id']);
            // Validasi wilayah calon sesuai cakupan sesi:
            // Sesi kelurahan-wide: bebas memilih calon dari mana saja.
            // Sesi level RW (RT sesi kosong): RW calon harus sama, RT diabaikan.
            // Sesi level RT: RT dan RW calon harus sama dengan pemilih.
            if ($targetKandidat && ! $activeSesi->isKelurahanWide()) {
                $candRw = ltrim((string) $targetKandidat->rw, '0');
                $userRw = ltrim((string) $user->rw, '0');
                $candRt = ltrim((string) $targetKandidat->rt, '0');
                $userRt = ltrim((string) $user->rt, '0');
                $isRwLevelVote = trim((string) $activeSesi->rt) === '' && trim((string) $activeSesi->rw) !== '';

                if (! empty($candRw) && ! empty($userRw) && $candRw !== $userRw) {
                    $msg = "Pasangan calon ini berasal dari wilayah lain ({$targetKandidat->wilayah}) dan tidak dapat dipilih oleh pemilih dari {$user->wilayah}.";
                    if ($request->wantsJson()) {
                        return response()->json(['success' => false, 'message' => $msg], 403);
                    }

                    return redirect()->back()->with('error', $msg);
                }

                if (! $isRwLevelVote && ! empty($candRt) && ! empty($userRt) && $candRt !== $userRt) {
                    $msg = "Pasangan calon ini berasal dari RT yang berbeda ({$targetKandidat->wilayah}) dan tidak dapat dipilih oleh pemilih dari {$user->wilayah}.";
                    if ($request->wantsJson()) {
                        return response()->json(['success' => false, 'message' => $msg], 403);
                    }

                    return redirect()->back()->with('error', $msg);
                }
            }

            $vote = Vote::create([
                'user_id' => $user->id,
                'kandidat_id' => $validated['kandidat_id'],
                'sesi_pemilihan_id' => $activeSesi->id,
                'ip_address' => $request->ip(),
            ]);

            ActivityLog::record(
                'voting',
                "Warga {$user->name} (NIK: {$user->nik}) memberikan suara pada sesi {$activeSesi->nama}.",
                $request->ip()
            );

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Suara Anda berhasil disimpan pada sesi '.$activeSesi->wilayah_label.'!',
                ]);
            }

            return redirect()->back()->with('success', 'Suara Anda berhasil disimpan pada sesi '.$activeSesi->wilayah_label.'!');
        }

        if (Setting::votingStatus() !== 'dibuka') {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Sesi voting sedang tidak dibuka.'], 400);
            }

            return redirect()->back()->with('error', 'Sesi voting sedang tidak dibuka.');
        }

        if (! self::isUserEligibleToVote($user)) {
            $targetLabel = self::getTargetScopeLabel();
            $msg = "Alamat Anda ({$user->wilayah}) berada di luar wilayah cakupan pemilih untuk pemilihan ini ({$targetLabel}).";

            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 403);
            }

            return redirect()->back()->with('error', $msg);
        }

        if ($user->hasVoted()) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Anda sudah menggunakan hak suara Anda.'], 400);
            }

            return redirect()->back()->with('error', 'Anda sudah menggunakan hak suara Anda.');
        }

        $validated = $request->validate([
            'kandidat_id' => ['required', 'exists:kandidat,id'],
        ]);

        $targetKandidat = Kandidat::find($validated['kandidat_id']);
        if ($targetKandidat) {
            $targetScope = Setting::getValue('voting_target_scope', 'semua');
            $isKelurahanWide = ($targetScope === 'semua' || $targetScope === 'kelurahan' || empty($targetScope));

            // Batasan wilayah (RT/RW) hanya berlaku untuk pemilihan berskope khusus (RT/RW tertentu).
            // Untuk "Seluruh Kelurahan", semua paslon terpilih boleh dicoblos pemilih dari RT/RW mana pun.
            if (! $isKelurahanWide) {
                $candRw = ltrim((string) $targetKandidat->rw, '0');
                $userRw = ltrim((string) $user->rw, '0');
                $candRt = ltrim((string) $targetKandidat->rt, '0');
                $userRt = ltrim((string) $user->rt, '0');

                if (! empty($candRw) && ! empty($userRw) && $candRw !== $userRw) {
                    $err = "Pasangan calon ini berasal dari wilayah lain ({$targetKandidat->wilayah}) dan tidak dapat dipilih oleh pemilih dari {$user->wilayah}.";
                    if ($request->wantsJson()) {
                        return response()->json(['success' => false, 'message' => $err], 403);
                    }

                    return redirect()->back()->with('error', $err);
                }

                if (! empty($candRt) && ! empty($userRt) && $candRt !== $userRt) {
                    $err = "Pasangan calon ini berasal dari RT yang berbeda ({$targetKandidat->wilayah}) dan tidak dapat dipilih oleh pemilih dari {$user->wilayah}.";
                    if ($request->wantsJson()) {
                        return response()->json(['success' => false, 'message' => $err], 403);
                    }

                    return redirect()->back()->with('error', $err);
                }
            }
        }

        Vote::create([
            'user_id' => $user->id,
            'kandidat_id' => $validated['kandidat_id'],
            'ip_address' => $request->ip(),
        ]);

        ActivityLog::record(
            'voting',
            "Warga {$user->name} (NIK: {$user->nik}) telah memberikan suara.",
            $request->ip()
        );

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Suara Anda berhasil disimpan! Terima kasih telah berpartisipasi.',
            ]);
        }

        return redirect()->back()->with('success', 'Suara Anda berhasil disimpan! Terima kasih telah menggunakan hak suara.');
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
            'status' => ['required', 'in:scheduled,dibuka,ditutup,selesai'],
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
        // Suara sah memakai sumber tunggal (Vote::sah) agar konsisten dengan
        // halaman Hasil Voting & Kelola Calon (perbaikan B1).
        $sudah = Vote::query()->sah()->count();
        $belum = max($dpt - $sudah, 0);

        $perolehan = Kandidat::query()
            ->withCount(['votes' => fn ($q) => $q->sah()])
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
            ->leftJoin('votes', function ($join): void {
                $join->on('votes.user_id', '=', 'users.id');
                // Samakan dasar perhitungan dengan Vote::sah (suara terikat sesi).
                if (Vote::isMultiSession()) {
                    $join->whereNotNull('votes.sesi_pemilihan_id');
                }
            })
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
            ->sah()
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

        // Ringkasan multi-sesi: beri admin gambaran status tiap wilayah tanpa
        // lagi bergantung pada satu status global (model lama).
        $sesiSemua = SesiPemilihan::query()
            ->orderBy('start_at')
            ->get();

        $sesiRingkasan = [
            'total' => $sesiSemua->count(),
            'aktif' => $sesiSemua->filter(fn (SesiPemilihan $s): bool => $s->computed_status === 'dibuka')->count(),
            'terjadwal' => $sesiSemua->filter(fn (SesiPemilihan $s): bool => $s->computed_status === 'scheduled')->count(),
            'ditutup' => $sesiSemua->filter(fn (SesiPemilihan $s): bool => $s->status === 'ditutup')->count(),
            'selesai' => $sesiSemua->filter(fn (SesiPemilihan $s): bool => $s->computed_status === 'selesai')->count(),
            'sesi_aktif' => $sesiSemua
                ->filter(fn (SesiPemilihan $s): bool => $s->computed_status === 'dibuka')
                ->map(fn (SesiPemilihan $s): array => [
                    'nama' => $s->nama,
                    'wilayah' => $s->wilayah_label,
                ])
                ->values()
                ->all(),
        ];

        $sesiStatus = Setting::votingStatus();
        $sesiLabel = Setting::STATUSES[$sesiStatus] ?? 'Ditutup';
        $sesiJudul = Setting::getValue('voting_title', 'Pemilihan Kepala Kelurahan Parit Mayor');
        $endTime = Setting::getValue('voting_end_time', '16:00');
        $now = now();
        [$endHour, $endMinute] = array_map('intval', explode(':', $endTime));
        $endsAt = $now->copy()->setTime($endHour, $endMinute)->toIso8601String();

        if ($sesiSemua->isNotEmpty()) {
            if ($sesiRingkasan['aktif'] > 0) {
                $sesiAktifFirst = $sesiSemua->filter(fn (SesiPemilihan $s): bool => $s->computed_status === 'dibuka')
                    ->sortBy('end_at')
                    ->first();
                $sesiStatus = 'dibuka';
                $sesiLabel = 'Dibuka';
                $sesiJudul = $sesiRingkasan['aktif'] === 1
                    ? $sesiAktifFirst->nama.' ('.$sesiAktifFirst->wilayah_label.')'
                    : $sesiRingkasan['aktif'].' Sesi Pemilihan Berlangsung';
                $endTime = $sesiAktifFirst?->end_at?->timezone('Asia/Jakarta')->format('H:i') ?? '16:00';
                $endsAt = $sesiAktifFirst?->end_at?->toIso8601String();
            } elseif ($sesiRingkasan['terjadwal'] > 0) {
                $sesiNext = $sesiSemua->filter(fn (SesiPemilihan $s): bool => $s->computed_status === 'scheduled')
                    ->sortBy('start_at')
                    ->first();
                $sesiStatus = 'scheduled';
                $sesiLabel = 'Terjadwal';
                $sesiJudul = 'Sesi Terjadwal: '.$sesiNext->nama.' ('.$sesiNext->wilayah_label.')';
                $endTime = $sesiNext?->start_at?->timezone('Asia/Jakarta')->format('H:i') ?? '08:00';
                $endsAt = $sesiNext?->start_at?->toIso8601String();
            } elseif ($sesiRingkasan['selesai'] === $sesiRingkasan['total']) {
                $sesiStatus = 'selesai';
                $sesiLabel = 'Selesai';
                $sesiJudul = 'Semua Sesi Pemilihan Selesai';
                $endTime = '-';
                $endsAt = null;
            } else {
                $sesiStatus = 'ditutup';
                $sesiLabel = 'Ditutup Sementara';
                $sesiJudul = 'Sesi Pemilihan Ditutup Sementara';
                $endTime = '-';
                $endsAt = null;
            }
        }

        $wargaUsers = User::query()->where('role', 'warga')->get(['id', 'rt', 'rw']);
        $sesiKendali = $sesiSemua->map(function (SesiPemilihan $s) use ($wargaUsers): array {
            $suaraCount = $s->votes()->sah()->count();
            $dptCount = $wargaUsers->filter(fn (User $u) => $s->coversUser($u))->count();
            $turnoutPct = $dptCount > 0 ? round(($suaraCount / $dptCount) * 100, 1) : 0.0;

            return [
                'id' => $s->id,
                'nama' => $s->nama,
                'wilayah' => $s->wilayah_label,
                'status' => $s->computed_status,
                'suara_count' => $suaraCount,
                'dpt_count' => $dptCount,
                'turnout_pct' => $turnoutPct,
                'start_at_iso' => $s->start_at?->toIso8601String(),
                'end_at_iso' => $s->end_at?->toIso8601String(),
            ];
        })->values()->all();

        return [
            'sesi' => [
                'status' => $sesiStatus,
                'label' => $sesiLabel,
                'judul' => $sesiJudul,
                'end_time' => $endTime,
                'ends_at' => $endsAt,
            ],
            'sesi_ringkasan' => $sesiRingkasan,
            'sesi_kendali' => $sesiKendali,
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
                    'nilai' => $sesiSemua->isNotEmpty()
                        ? ($sesiRingkasan['aktif'] > 0
                            ? $sesiRingkasan['aktif'].' Sesi Aktif'
                            : ($sesiRingkasan['terjadwal'] > 0
                                ? $sesiRingkasan['terjadwal'].' Terjadwal'
                                : ($sesiRingkasan['selesai'] === $sesiRingkasan['total'] ? 'Selesai' : 'Ditutup')))
                        : Setting::votingStatusLabel(),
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
