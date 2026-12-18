<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePanitiaWargaRequest;
use App\Http\Requests\UpdatePanitiaWargaRequest;
use App\Http\Requests\VerifyPanitiaWargaRequest;
use App\Models\ActivityLog;
use App\Models\User;
use App\Models\WargaDataHistory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PanitiaController extends Controller
{
    private const KELURAHAN = 'Parit Mayor';

    /**
     * Show the panitia dashboard and RT/RW-scoped progress.
     */
    public function dashboard(Request $request): mixed
    {
        $panitia = $request->user();
        $warga = User::query()->forAssignedArea($panitia);
        $total = (clone $warga)->count();
        $sudahDidata = (clone $warga)->registrationComplete()->count();

        return view('panitia.dashboard', [
            'panitia' => $panitia,
            'kelurahan' => self::KELURAHAN,
            'stats' => [
                'total' => $total,
                'sudah_didata' => $sudahDidata,
                'belum_didata' => $total - $sudahDidata,
                'terverifikasi' => (clone $warga)->where('status_verifikasi', User::VERIFICATION_VERIFIED)->count(),
                'progres' => $total > 0 ? round(($sudahDidata / $total) * 100, 1) : 0,
            ],
            'activities' => ActivityLog::query()
                ->where('user_id', $panitia->id)
                ->latest('id')
                ->limit(8)
                ->get(),
        ]);
    }

    /**
     * List residents in the panitia's assigned RT and RW.
     */
    public function index(Request $request): mixed
    {
        $panitia = $request->user();
        $search = trim((string) $request->query('q', ''));
        $dataStatus = (string) $request->query('pendataan', 'semua');
        $verificationStatus = (string) $request->query('verifikasi', 'semua');

        if (! in_array($dataStatus, ['semua', 'sudah', 'belum'], true)) {
            $dataStatus = 'semua';
        }

        if (! in_array($verificationStatus, [
            'semua',
            User::VERIFICATION_PENDING,
            User::VERIFICATION_VERIFIED,
            User::VERIFICATION_NEEDS_REVISION,
        ], true)) {
            $verificationStatus = 'semua';
        }

        $query = User::query()->forAssignedArea($panitia);

        if ($search !== '') {
            $query->where(function (Builder $searchQuery) use ($search): void {
                $searchQuery
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%");
            });
        }

        if ($dataStatus === 'sudah') {
            $query->registrationComplete();
        } elseif ($dataStatus === 'belum') {
            $query->registrationIncomplete();
        }

        if ($verificationStatus !== 'semua') {
            $query->where('status_verifikasi', $verificationStatus);
        }

        return view('panitia.warga.index', [
            'wargas' => $query->orderBy('name')->orderBy('id')->paginate(10)->withQueryString(),
            'filters' => [
                'q' => $search,
                'pendataan' => $dataStatus,
                'verifikasi' => $verificationStatus,
            ],
            'panitia' => $panitia,
        ]);
    }

    /**
     * Show the new resident form.
     */
    public function create(Request $request): mixed
    {
        return view('panitia.warga.form', [
            'warga' => new User,
            'panitia' => $request->user(),
            'isEditing' => false,
        ]);
    }

    /**
     * Add a resident using the panitia's assigned area, never request input.
     */
    public function store(StorePanitiaWargaRequest $request): RedirectResponse
    {
        $panitia = $request->user();
        $validated = $request->validated();
        $rt = self::normalizedAreaCode($panitia->rt);
        $rw = self::normalizedAreaCode($panitia->rw);

        $warga = User::query()->create([
            ...collect($validated)->except('password')->all(),
            'email' => $validated['nik'].'@warga.paritmayor.test',
            'password' => $validated['password'],
            'role' => 'warga',
            'rt' => $rt,
            'rw' => $rw,
            'kelurahan' => self::KELURAHAN,
            'status_verifikasi' => User::VERIFICATION_PENDING,
            'verified_at' => null,
        ]);

        $this->recordHistory($warga, $panitia, 'dibuat', null, $this->snapshot($warga));
        ActivityLog::record(
            'tambah_warga_panitia',
            "Panitia menambahkan warga {$warga->name} (NIK ".User::maskNik($warga->nik).') di RT '.$rt.'/RW '.$rw.'.',
            $request->ip(),
        );

        return redirect()
            ->route('panitia.warga.show', $warga->id)
            ->with('success', "Data warga {$warga->name} berhasil ditambahkan.");
    }

    /**
     * Show one resident and their scoped change history.
     */
    public function show(Request $request, int $warga): mixed
    {
        $resident = $this->findAssignedWarga($request, $warga);

        return view('panitia.warga.show', [
            'warga' => $resident,
            'panitia' => $request->user(),
            'history' => WargaDataHistory::query()
                ->where('warga_id', $resident->id)
                ->with('actor:id,name')
                ->latest('id')
                ->get(),
        ]);
    }

    /**
     * Show the edit form for a resident in the assigned area.
     */
    public function edit(Request $request, int $warga): mixed
    {
        return view('panitia.warga.form', [
            'warga' => $this->findAssignedWarga($request, $warga),
            'panitia' => $request->user(),
            'isEditing' => true,
        ]);
    }

    /**
     * Update a resident without accepting RT, RW, kelurahan, or role from input.
     */
    public function update(UpdatePanitiaWargaRequest $request, int $warga): RedirectResponse
    {
        $panitia = $request->user();
        $resident = $this->findAssignedWarga($request, $warga);
        $before = $this->snapshot($resident);
        $resident->fill($request->validated());
        $resident->rt = self::normalizedAreaCode($panitia->rt);
        $resident->rw = self::normalizedAreaCode($panitia->rw);
        $resident->kelurahan = self::KELURAHAN;

        if ($resident->isDirty(['nik', 'no_kk', 'name', 'tempat_lahir', 'tanggal_lahir', 'jenis_kelamin', 'alamat', 'no_hp', 'status_warga'])) {
            $resident->status_verifikasi = User::VERIFICATION_PENDING;
            $resident->catatan_verifikasi = null;
            $resident->verified_at = null;
        }

        $resident->save();
        $after = $this->snapshot($resident);

        $this->recordHistory($resident, $panitia, 'diperbarui', $before, $after);
        ActivityLog::record(
            'ubah_warga_panitia',
            'Panitia memperbarui data warga '.$resident->name.' (NIK '.User::maskNik($resident->nik).').',
            $request->ip(),
        );

        return redirect()
            ->route('panitia.warga.show', $resident->id)
            ->with('success', "Data warga {$resident->name} berhasil diperbarui.");
    }

    /**
     * Verify or request corrections for a resident in the assigned area.
     */
    public function verify(VerifyPanitiaWargaRequest $request, int $warga): RedirectResponse
    {
        $panitia = $request->user();
        $resident = $this->findAssignedWarga($request, $warga);
        $before = $this->snapshot($resident);
        $validated = $request->validated();

        $resident->status_verifikasi = $validated['status_verifikasi'];
        $resident->catatan_verifikasi = trim((string) ($validated['catatan_verifikasi'] ?? '')) ?: null;
        $resident->verified_at = $resident->status_verifikasi === User::VERIFICATION_VERIFIED ? now() : null;
        $resident->save();

        $this->recordHistory(
            $resident,
            $panitia,
            'verifikasi',
            $before,
            $this->snapshot($resident),
            $resident->catatan_verifikasi,
        );
        ActivityLog::record(
            'verifikasi_warga_panitia',
            'Panitia mengubah status verifikasi warga '.$resident->name.' menjadi '.$resident->status_verifikasi.'.',
            $request->ip(),
        );

        return redirect()
            ->route('panitia.warga.show', $resident->id)
            ->with('success', 'Status verifikasi berhasil diperbarui.');
    }

    /**
     * Delete a resident only when they have not cast a vote.
     */
    public function destroy(Request $request, int $warga): RedirectResponse
    {
        $panitia = $request->user();
        $resident = $this->findAssignedWarga($request, $warga);

        if ($resident->votes()->exists()) {
            return back()->with('error', 'Data warga yang sudah memilih tidak dapat dihapus.');
        }

        $snapshot = $this->snapshot($resident);
        $this->recordHistory($resident, $panitia, 'dihapus', $snapshot, null);
        $name = $resident->name;
        $maskedNik = User::maskNik($resident->nik);
        $resident->delete();

        ActivityLog::record(
            'hapus_warga_panitia',
            "Panitia menghapus data warga {$name} (NIK {$maskedNik}).",
            $request->ip(),
        );

        return redirect()
            ->route('panitia.warga.index')
            ->with('success', "Data warga {$name} berhasil dihapus.");
    }

    /**
     * Display scoped monitoring totals and verification status counts.
     */
    public function report(Request $request): mixed
    {
        return view('panitia.report', [
            'panitia' => $request->user(),
            'report' => $this->reportData($request->user()),
            'kelurahan' => self::KELURAHAN,
        ]);
    }

    /**
     * Download a CSV report containing only residents in the assigned area.
     */
    public function export(Request $request): StreamedResponse
    {
        $panitia = $request->user();
        $report = $this->reportData($panitia);

        return response()->streamDownload(function () use ($panitia, $report): void {
            $output = fopen('php://output', 'w');
            if ($output === false) {
                throw new \RuntimeException('Tidak dapat membuka aliran ekspor laporan.');
            }

            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['Laporan Pendataan Warga - Kelurahan '.self::KELURAHAN], ',', '"', '\\');
            fputcsv($output, ['RT', $panitia->rt, 'RW', $panitia->rw], ',', '"', '\\');
            fputcsv($output, ['Total warga', $report['total']], ',', '"', '\\');
            fputcsv($output, ['Sudah didata', $report['sudah_didata']], ',', '"', '\\');
            fputcsv($output, ['Belum didata', $report['belum_didata']], ',', '"', '\\');
            fputcsv($output, ['Data belum lengkap', $report['data_belum_lengkap']], ',', '"', '\\');
            fputcsv($output, ['Progres (%)', $report['progres']], ',', '"', '\\');
            fputcsv($output, [], ',', '"', '\\');
            fputcsv($output, [
                'NIK',
                'No. KK',
                'Nama',
                'Tempat Lahir',
                'Tanggal Lahir',
                'Jenis Kelamin',
                'Alamat',
                'No. HP',
                'RT',
                'RW',
                'Kelurahan',
                'Status Warga',
                'Status Verifikasi',
                'Catatan Verifikasi',
            ], ',', '"', '\\');

            foreach (User::query()->forAssignedArea($panitia)->orderBy('id')->lazyById(500) as $warga) {
                fputcsv($output, array_map(self::safeCsvValue(...), [
                    $warga->nik,
                    $warga->no_kk,
                    $warga->name,
                    $warga->tempat_lahir,
                    $warga->tanggal_lahir?->format('Y-m-d'),
                    $warga->jenis_kelamin,
                    $warga->alamat,
                    $warga->no_hp,
                    $warga->rt,
                    $warga->rw,
                    $warga->kelurahan,
                    $warga->status_warga,
                    $warga->status_verifikasi,
                    $warga->catatan_verifikasi,
                ]), ',', '"', '\\');
            }

            fclose($output);
        }, 'laporan-pendataan-rt-'.$panitia->rt.'-rw-'.$panitia->rw.'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Resolve a warga only through the authenticated panitia's assigned area.
     */
    private function findAssignedWarga(Request $request, int $id): User
    {
        return User::query()
            ->forAssignedArea($request->user())
            ->findOrFail($id);
    }

    /**
     * Return report totals for one assigned area.
     *
     * @return array{total:int, sudah_didata:int, belum_didata:int, data_belum_lengkap:int, progres:float, verifikasi:array<string, int>}
     */
    private function reportData(User $panitia): array
    {
        $warga = User::query()->forAssignedArea($panitia);
        $total = (clone $warga)->count();
        $complete = (clone $warga)->registrationComplete()->count();
        $verificationCounts = (clone $warga)
            ->selectRaw('status_verifikasi, COUNT(*) as aggregate')
            ->groupBy('status_verifikasi')
            ->pluck('aggregate', 'status_verifikasi')
            ->map(static fn ($count): int => (int) $count)
            ->all();

        return [
            'total' => $total,
            'sudah_didata' => $complete,
            'belum_didata' => $total - $complete,
            'data_belum_lengkap' => $total - $complete,
            'progres' => $total > 0 ? round(($complete / $total) * 100, 1) : 0,
            'verifikasi' => [
                User::VERIFICATION_PENDING => $verificationCounts[User::VERIFICATION_PENDING] ?? 0,
                User::VERIFICATION_VERIFIED => $verificationCounts[User::VERIFICATION_VERIFIED] ?? 0,
                User::VERIFICATION_NEEDS_REVISION => $verificationCounts[User::VERIFICATION_NEEDS_REVISION] ?? 0,
            ],
        ];
    }

    /**
     * Capture resident fields that are part of the change history.
     *
     * @return array<string, mixed>
     */
    private function snapshot(User $warga): array
    {
        return $warga->only([
            'nik',
            'no_kk',
            'name',
            'tempat_lahir',
            'tanggal_lahir',
            'jenis_kelamin',
            'alamat',
            'no_hp',
            'rt',
            'rw',
            'kelurahan',
            'status_warga',
            'status_verifikasi',
            'catatan_verifikasi',
        ]);
    }

    /**
     * Save an immutable audit record for a warga data change.
     *
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    private function recordHistory(
        User $warga,
        User $actor,
        string $action,
        ?array $before,
        ?array $after,
        ?string $note = null,
    ): void {
        WargaDataHistory::query()->create([
            'warga_id' => $warga->id,
            'actor_id' => $actor->id,
            'warga_name' => $warga->name,
            'warga_nik' => $warga->nik,
            'action' => $action,
            'before' => $before,
            'after' => $after,
            'note' => $note,
        ]);
    }

    /**
     * Normalize area assignments to the three-digit RT/RW convention.
     */
    private static function normalizedAreaCode(string $value): string
    {
        return str_pad(trim($value), 3, '0', STR_PAD_LEFT);
    }

    /**
     * Prefix spreadsheet formula-like values so CSV data is not evaluated as formulas.
     */
    private static function safeCsvValue(mixed $value): string
    {
        $value = (string) ($value ?? '');

        return preg_match('/^[\s]*[=+\-@]/u', $value) === 1 ? "'".$value : $value;
    }
}
