<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use App\Models\Vote;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WargaController extends Controller
{
    /**
     * Pastikan target adalah akun warga (DPT), bukan admin/superadmin.
     * Mencegah IDOR: /admin/kelola-warga/{id} ditebak ke ID milik admin.
     */
    private function ensureWarga(User $user): void
    {
        if ($user->role !== 'warga') {
            abort(404);
        }

        // Lapisan tambahan: akun warga tidak boleh menyentuh endpoint admin,
        // walau lolos middleware (mis. salah konfigurasi route).
        if (Auth::check() && Auth::user()->role === 'warga') {
            abort(403, 'Akun warga tidak diizinkan mengelola data DPT.');
        }
    }

    /**
     * Display a listing of residents (DPT) with filters and search.
     */
    public function index(Request $request): mixed
    {
        $search = trim((string) $request->input('q', $request->input('search', '')));
        $rt = $request->input('rt');
        $rw = $request->input('rw');
        $statusVerifikasi = $request->input('verifikasi');
        $statusVoting = $request->input('voting');
        $perPage = (int) $request->input('per_page', 15);
        if (! in_array($perPage, [10, 15, 25, 50, 100], true)) {
            $perPage = 15;
        }

        $sortBy = (string) $request->input('sort', 'id');
        $sortOrder = strtolower((string) $request->input('order', 'desc')) === 'asc' ? 'asc' : 'desc';

        $allowedSorts = ['id', 'name', 'nik', 'rt', 'verified_at', 'last_active_at'];
        if (! in_array($sortBy, $allowedSorts, true)) {
            $sortBy = 'id';
        }

        // Base query for citizens
        $query = User::query()->where('role', 'warga')->with('vote');

        // Search by name, nik, no_kk, alamat, or email
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%")
                    ->orWhere('no_kk', 'like', "%{$search}%")
                    ->orWhere('alamat', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // Filter RT & RW
        if ($rt !== null && $rt !== '' && $rt !== 'semua') {
            $formattedRt = str_pad($rt, 2, '0', STR_PAD_LEFT);
            $query->where(function ($q) use ($rt, $formattedRt) {
                $q->where('rt', $rt)->orWhere('rt', $formattedRt);
            });
        }

        if ($rw !== null && $rw !== '' && $rw !== 'semua') {
            $formattedRw = str_pad($rw, 2, '0', STR_PAD_LEFT);
            $query->where(function ($q) use ($rw, $formattedRw) {
                $q->where('rw', $rw)->orWhere('rw', $formattedRw);
            });
        }

        // Filter status verifikasi
        if ($statusVerifikasi === 'terverifikasi') {
            $query->whereNotNull('verified_at');
        } elseif ($statusVerifikasi === 'belum') {
            $query->whereNull('verified_at');
        }

        // Filter status voting
        if ($statusVoting === 'sudah') {
            $query->whereHas('vote');
        } elseif ($statusVoting === 'belum') {
            $query->whereDoesntHave('vote');
        }

        // Sorting
        $wargas = $query->orderBy($sortBy, $sortOrder)->paginate($perPage)->withQueryString();

        // Calculate summary cards
        $totalWarga = User::query()->where('role', 'warga')->count();
        $terverifikasiCount = User::query()->where('role', 'warga')->whereNotNull('verified_at')->count();
        $belumVerifikasiCount = $totalWarga - $terverifikasiCount;

        // Voted citizens count
        $sudahMemilihCount = DB::table('votes')
            ->join('users', 'votes.user_id', '=', 'users.id')
            ->where('users.role', 'warga')
            ->count();
        $belumMemilihCount = max(0, $totalWarga - $sudahMemilihCount);
        $partisipasiPersen = $totalWarga > 0 ? round(($sudahMemilihCount / $totalWarga) * 100, 1) : 0;

        // Extract available RT and RW for select options
        $dbRts = User::query()->where('role', 'warga')->whereNotNull('rt')->distinct()->pluck('rt')->toArray();
        $dbRws = User::query()->where('role', 'warga')->whereNotNull('rw')->distinct()->pluck('rw')->toArray();

        // Pad and merge defaults 01-12 for RT, 01-04 for RW
        $defaultRts = array_map(fn ($n) => str_pad((string) $n, 2, '0', STR_PAD_LEFT), range(1, 12));
        $defaultRws = array_map(fn ($n) => str_pad((string) $n, 2, '0', STR_PAD_LEFT), range(1, 4));

        $availableRts = array_values(array_unique(array_merge($defaultRts, $dbRts)));
        sort($availableRts, SORT_NATURAL);

        $availableRws = array_values(array_unique(array_merge($defaultRws, $dbRws)));
        sort($availableRws, SORT_NATURAL);

        return view('admin.kelola_warga', [
            'wargas' => $wargas,
            'filters' => [
                'q' => $search,
                'rt' => $rt,
                'rw' => $rw,
                'verifikasi' => $statusVerifikasi,
                'voting' => $statusVoting,
                'per_page' => $perPage,
                'sort' => $sortBy,
                'order' => $sortOrder,
            ],
            'stats' => [
                'total' => $totalWarga,
                'terverifikasi' => $terverifikasiCount,
                'belum_verifikasi' => $belumVerifikasiCount,
                'sudah_memilih' => $sudahMemilihCount,
                'belum_memilih' => $belumMemilihCount,
                'partisipasi' => $partisipasiPersen,
            ],
            'availableRts' => $availableRts,
            'availableRws' => $availableRws,
        ]);
    }

    /**
     * Store a newly created citizen in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'no_kk' => ['required', 'digits:16', 'unique:users,no_kk'],
            'nik' => ['required', 'digits:16', 'unique:users,nik'],
            'name' => ['required', 'string', 'max:255'],
            'alamat' => ['required', 'string', 'max:500'],
            'rt' => ['required', 'string', 'max:20'],
            'rw' => ['required', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
            'password' => ['nullable', 'string', 'min:6'],
            'verifikasi_langsung' => ['nullable'],
        ], [
            'no_kk.required' => 'Nomor Kartu Keluarga (No. KK) wajib diisi.',
            'no_kk.digits' => 'No. KK harus berjumlah tepat 16 digit angka.',
            'no_kk.unique' => 'Nomor Kartu Keluarga (No. KK) ini sudah terdaftar dalam sistem.',
            'nik.required' => 'Nomor Induk Kependudukan (NIK) wajib diisi.',
            'nik.digits' => 'NIK harus berjumlah tepat 16 digit angka.',
            'nik.unique' => 'NIK ini sudah terdaftar dalam sistem.',
            'name.required' => 'Nama lengkap warga wajib diisi.',
            'alamat.required' => 'Alamat lengkap warga wajib diisi.',
            'rt.required' => 'RT wajib diisi.',
            'rw.required' => 'RW wajib diisi.',
            'email.unique' => 'Email ini sudah terdaftar dalam sistem.',
            'password.min' => 'Password minimal harus 6 karakter.',
        ]);

        $rt = str_pad(trim($validated['rt']), 2, '0', STR_PAD_LEFT);
        $rw = str_pad(trim($validated['rw']), 2, '0', STR_PAD_LEFT);
        $isVerified = ! empty($validated['verifikasi_langsung']);

        $email = ! empty($validated['email'])
            ? strtolower(trim($validated['email']))
            : trim($validated['nik']).'@paritmayor.test';

        $user = User::query()->create([
            'name' => trim($validated['name']),
            'nik' => trim($validated['nik']),
            'no_kk' => trim($validated['no_kk']),
            'email' => $email,
            'password' => Hash::make(! empty($validated['password']) ? $validated['password'] : 'password'),
            'role' => 'warga',
            'rt' => $rt,
            'rw' => $rw,
            'alamat' => trim($validated['alamat']),
            'verified_at' => $isVerified ? now() : null,
        ]);

        ActivityLog::record(
            'tambah_warga',
            'Menambahkan warga baru DPT: '.$user->name.' (NIK '.User::maskNik($user->nik).', KK '.User::maskNoKk($user->no_kk).')',
            $request->ip(),
        );

        return back()->with('success', "Warga {$user->name} berhasil ditambahkan ke Daftar Pemilih Tetap.");
    }

    /**
     * Update the specified citizen in storage.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        $this->ensureWarga($user);

        $validated = $request->validate([
            'no_kk' => ['required', 'digits:16', Rule::unique('users', 'no_kk')->ignore($user->id)],
            'nik' => ['required', 'digits:16', Rule::unique('users', 'nik')->ignore($user->id)],
            'name' => ['required', 'string', 'max:255'],
            'alamat' => ['required', 'string', 'max:500'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'rt' => ['required', 'string', 'max:20'],
            'rw' => ['required', 'string', 'max:20'],
            'status_verifikasi' => ['nullable'],
            'password' => ['nullable', 'string', 'min:6'],
        ], [
            'no_kk.required' => 'Nomor Kartu Keluarga (No. KK) wajib diisi.',
            'no_kk.digits' => 'No. KK harus berjumlah 16 digit angka.',
            'no_kk.unique' => 'Nomor Kartu Keluarga (No. KK) sudah digunakan oleh warga lain.',
            'nik.required' => 'NIK wajib diisi.',
            'nik.digits' => 'NIK harus berjumlah 16 digit angka.',
            'nik.unique' => 'NIK sudah digunakan oleh warga lain.',
            'name.required' => 'Nama lengkap wajib diisi.',
            'alamat.required' => 'Alamat lengkap wajib diisi.',
            'email.unique' => 'Email sudah digunakan oleh warga lain.',
        ]);

        $rt = str_pad(trim($validated['rt']), 2, '0', STR_PAD_LEFT);
        $rw = str_pad(trim($validated['rw']), 2, '0', STR_PAD_LEFT);

        $user->no_kk = trim($validated['no_kk']);
        $user->nik = trim($validated['nik']);
        $user->name = trim($validated['name']);
        $user->alamat = trim($validated['alamat']);
        $user->rt = $rt;
        $user->rw = $rw;

        if (! empty($validated['email'])) {
            $user->email = strtolower(trim($validated['email']));
        }

        if (! empty($validated['status_verifikasi'])) {
            if ($user->verified_at === null) {
                $user->verified_at = now();
            }
        } else {
            $user->verified_at = null;
        }

        if (! empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();

        ActivityLog::record(
            'ubah_warga',
            'Memperbarui data warga DPT: '.$user->name.' (NIK '.User::maskNik($user->nik).', KK '.User::maskNoKk($user->no_kk).')',
            $request->ip(),
        );

        return back()->with('success', "Data warga {$user->name} berhasil diperbarui.");
    }

    /**
     * Toggle the verification status of a citizen.
     */
    public function toggleVerifikasi(Request $request, User $user): mixed
    {
        $this->ensureWarga($user);

        if ($user->verified_at !== null) {
            $user->verified_at = null;
            $actionLabel = 'dibatalkan verifikasinya';
            $isVerified = false;
        } else {
            $user->verified_at = now();
            $actionLabel = 'berhasil diverifikasi';
            $isVerified = true;
        }

        $user->save();

        ActivityLog::record(
            'verifikasi_warga',
            'Status verifikasi warga '.$user->name.' (NIK '.User::maskNik($user->nik).') '.$actionLabel,
            $request->ip(),
        );

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'is_verified' => $isVerified,
                'verified_at' => $user->verified_at?->translatedFormat('d M Y, H:i'),
                'message' => "Warga {$user->name} {$actionLabel}.",
            ]);
        }

        return back()->with('success', "Warga {$user->name} {$actionLabel}.");
    }

    /**
     * Reset a citizen's password to default ('password') or custom value.
     */
    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $this->ensureWarga($user);

        $newPassword = $request->input('new_password', 'password');
        if (empty($newPassword) || strlen($newPassword) < 6) {
            $newPassword = 'password';
        }

        $user->password = Hash::make($newPassword);
        $user->save();

        ActivityLog::record(
            'reset_password_warga',
            'Mereset kata sandi warga '.$user->name.' (NIK '.User::maskNik($user->nik).') ke default',
            $request->ip(),
        );

        return back()->with('success', "Password untuk warga {$user->name} berhasil direset ke: \"{$newPassword}\".");
    }

    /**
     * Delete a citizen from the DPT.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->ensureWarga($user);

        $hasVoted = $user->vote()->exists();
        $force = (bool) $request->input('force', false);

        if ($hasVoted && ! $force) {
            return back()->with('error', "Warga {$user->name} telah memberikan suara pada pemilihan ini. Data tidak dapat dihapus sembarangan untuk melindungi validitas suara. Centang konfirmasi paksa jika memang ada diskualifikasi resmi.");
        }

        $name = $user->name;
        $maskedNik = User::maskNik($user->nik);

        $user->delete();

        ActivityLog::record(
            'hapus_warga',
            "Menghapus data warga DPT: {$name} (NIK {$maskedNik})".($hasVoted ? ' (beserta suara terkait)' : ''),
            $request->ip(),
        );

        return back()->with('success', "Data warga {$name} berhasil dihapus dari sistem.");
    }

    /**
     * Cancel / reset a citizen's vote.
     */
    public function resetVote(Request $request, User $user): RedirectResponse
    {
        $this->ensureWarga($user);

        $deletedCount = Vote::query()->where('user_id', $user->id)->delete();

        if ($deletedCount === 0) {
            return back()->with('error', "Warga {$user->name} belum menyalurkan hak suara.");
        }

        ActivityLog::record(
            'batalkan_voting',
            'Membatalkan hasil voting warga DPT: '.$user->name.' (NIK '.User::maskNik($user->nik).')',
            $request->ip()
        );

        return back()->with('success', "Hasil voting warga {$user->name} berhasil dibatalkan. Hak suara warga telah kembali menjadi 'Belum Memilih'.");
    }

    /**
     * Handle bulk actions (batch verify, batch unverify, batch reset vote, batch delete).
     */
    public function bulkAction(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'in:verifikasi,batal_verifikasi,batal_voting,hapus'],
            'ids' => ['required', 'array'],
            'ids.*' => ['integer', 'exists:users,id'],
        ]);

        $ids = $validated['ids'];
        $action = $validated['action'];

        $wargas = User::query()->where('role', 'warga')->whereIn('id', $ids)->get();
        $count = $wargas->count();

        if ($count === 0) {
            return back()->with('error', 'Tidak ada data warga yang dipilih.');
        }

        if ($action === 'verifikasi') {
            User::query()->where('role', 'warga')->whereIn('id', $ids)->update(['verified_at' => now()]);
            ActivityLog::record('bulk_verifikasi', "Memverifikasi {$count} warga secara massal", $request->ip());

            return back()->with('success', "{$count} data warga berhasil diverifikasi.");
        }

        if ($action === 'batal_verifikasi') {
            User::query()->where('role', 'warga')->whereIn('id', $ids)->update(['verified_at' => null]);
            ActivityLog::record('bulk_batal_verifikasi', "Membatalkan verifikasi {$count} warga secara massal", $request->ip());

            return back()->with('success', "Verifikasi {$count} data warga berhasil dibatalkan.");
        }

        if ($action === 'batal_voting') {
            $resetCount = Vote::query()->whereIn('user_id', $ids)->delete();

            if ($resetCount === 0) {
                return back()->with('error', 'Tidak ada suara terdaftar dari warga yang dipilih.');
            }

            ActivityLog::record('bulk_batal_voting', "Membatalkan hasil voting {$resetCount} warga secara massal", $request->ip());

            return back()->with('success', "Hasil voting dari {$resetCount} warga berhasil dibatalkan.");
        }

        if ($action === 'hapus') {
            // Check voted users
            $votedIds = Vote::query()->whereIn('user_id', $ids)->pluck('user_id')->toArray();
            $safeIds = array_diff($ids, $votedIds);

            if (empty($safeIds)) {
                return back()->with('error', 'Semua warga yang dipilih telah menyalurkan hak suara, tidak dapat dihapus massal.');
            }

            $deletedCount = User::query()->where('role', 'warga')->whereIn('id', $safeIds)->delete();
            $skippedCount = count($votedIds);

            $msg = "{$deletedCount} data warga berhasil dihapus.";
            if ($skippedCount > 0) {
                $msg .= " ({$skippedCount} warga dilewati karena telah memilih).";
            }

            ActivityLog::record('bulk_hapus', "Menghapus {$deletedCount} data warga secara massal", $request->ip());

            return back()->with('success', $msg);
        }

        return back();
    }

    /**
     * Export the filtered resident roll (DPT) to CSV with Excel UTF-8 BOM support.
     */
    public function export(Request $request): StreamedResponse
    {
        $search = trim((string) $request->input('q', ''));
        $rt = $request->input('rt');
        $rw = $request->input('rw');
        $statusVerifikasi = $request->input('verifikasi');
        $statusVoting = $request->input('voting');

        $query = User::query()->where('role', 'warga')->with('vote');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($rt !== null && $rt !== '' && $rt !== 'semua') {
            $formattedRt = str_pad($rt, 2, '0', STR_PAD_LEFT);
            $query->where(function ($q) use ($rt, $formattedRt) {
                $q->where('rt', $rt)->orWhere('rt', $formattedRt);
            });
        }

        if ($rw !== null && $rw !== '' && $rw !== 'semua') {
            $formattedRw = str_pad($rw, 2, '0', STR_PAD_LEFT);
            $query->where(function ($q) use ($rw, $formattedRw) {
                $q->where('rw', $rw)->orWhere('rw', $formattedRw);
            });
        }

        if ($statusVerifikasi === 'terverifikasi') {
            $query->whereNotNull('verified_at');
        } elseif ($statusVerifikasi === 'belum') {
            $query->whereNull('verified_at');
        }

        if ($statusVoting === 'sudah') {
            $query->whereHas('vote');
        } elseif ($statusVoting === 'belum') {
            $query->whereDoesntHave('vote');
        }

        $filename = 'DPT-Kelurahan-Parit-Mayor-'.date('Y-m-d-His').'.csv';

        ActivityLog::record('ekspor_dpt', 'Mengunduh berkas ekspor CSV Daftar Pemilih Tetap (DPT)', $request->ip());

        return response()->streamDownload(function () use ($query) {
            $handle = fopen('php://output', 'w');

            // UTF-8 BOM for Microsoft Excel compatibility
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));

            // CSV Header
            fputcsv($handle, [
                'No',
                'No. KK',
                'NIK',
                'Nama Lengkap',
                'Alamat Lengkap',
                'Email',
                'RT',
                'RW',
                'Status Verifikasi',
                'Waktu Verifikasi',
                'Status Hak Suara',
                'Waktu Memilih',
                'Terakhir Aktif',
            ], ';');

            $number = 1;
            $query->chunk(100, function ($wargas) use ($handle, &$number) {
                foreach ($wargas as $warga) {
                    fputcsv($handle, [
                        $number++,
                        "'".($warga->no_kk ?? '-'),
                        "'".$warga->nik, // apostrophe prevents Excel converting 16 digits to scientific notation
                        $warga->name,
                        $warga->alamat ?? '-',
                        $warga->email,
                        $warga->rt ?? '-',
                        $warga->rw ?? '-',
                        $warga->verified_at ? 'Terverifikasi' : 'Belum Verifikasi',
                        $warga->verified_at ? $warga->verified_at->format('Y-m-d H:i:s') : '-',
                        $warga->vote ? 'Sudah Memilih' : 'Belum Memilih',
                        $warga->vote ? $warga->vote->created_at->format('Y-m-d H:i:s') : '-',
                        $warga->last_active_at ? $warga->last_active_at->format('Y-m-d H:i:s') : '-',
                    ], ';');
                }
            });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
