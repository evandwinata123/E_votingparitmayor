<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Kandidat;
use App\Models\Setting;
use App\Models\SesiPemilihan;
use App\Models\Vote;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class KandidatController extends Controller
{
    /**
     * Display a listing of candidates with votes count and session details.
     */
    public function index(): mixed
    {
        $kandidats = Kandidat::query()
            ->withCount(['votes' => fn ($q) => $q->sah()])
            ->orderBy('no_urut')
            ->get();

        // Suara sah memakai sumber tunggal (Vote::sah) agar konsisten dengan
        // Beranda & Hasil Voting (perbaikan B1).
        $totalSuara = Vote::query()->sah()->count();
        $totalKandidat = $kandidats->count();

        // Ringkasan status sesi: mengikuti model multi-sesi bila ada sesi,
        // jika tidak fallback ke status global (mode warisan).
        $isMulti = Vote::isMultiSession();
        if ($isMulti) {
            $sesiAktif = SesiPemilihan::query()
                ->where('status', 'dibuka')
                ->orderBy('start_at')
                ->get();
            $aktifCount = $sesiAktif->filter(fn (SesiPemilihan $s): bool => $s->computed_status === 'dibuka')->count();
            $sesiStatus = $aktifCount > 0 ? 'dibuka' : ($sesiAktif->isNotEmpty() ? 'scheduled' : 'selesai');
            $sesiLabel = $aktifCount > 0
                ? $aktifCount.' sesi sedang berlangsung'
                : ($sesiAktif->isNotEmpty() ? 'Menunggu jadwal sesi' : 'Semua sesi telah selesai');
        } else {
            $sesiStatus = Setting::votingStatus();
            $sesiLabel = Setting::votingStatusLabel();
        }

        // Calculate vote percentage for each candidate
        $kandidats->each(function (Kandidat $k) use ($totalSuara) {
            $k->persentase = $totalSuara > 0
                ? round(($k->votes_count / $totalSuara) * 100, 1)
                : 0.0;
        });

        // Determine currently leading candidate
        $leader = $totalSuara > 0 ? $kandidats->sortByDesc('votes_count')->first() : null;

        $nextNoUrut = ($kandidats->max('no_urut') ?? 0) + 1;

        return view('admin.kelola_calon', [
            'kandidats' => $kandidats,
            'stats' => [
                'total_kandidat' => $totalKandidat,
                'total_suara' => $totalSuara,
                'sesi_status' => $sesiStatus,
                'sesi_label' => $sesiLabel,
                'is_multi_session' => $isMulti,
                'leader' => $leader,
                'next_no_urut' => $nextNoUrut,
            ],
        ]);
    }

    /**
     * Store a newly created candidate in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'no_urut' => ['required', 'integer', 'min:1'],
            'nama_ketua' => ['required', 'string', 'max:255'],
            'nama_wakil' => ['required', 'string', 'max:255'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'rt' => ['nullable', 'string', 'max:20'],
            'rw' => ['nullable', 'string', 'max:20'],
            'visi_misi' => ['nullable', 'string'],
            'foto' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ], [
            'no_urut.required' => 'Nomor urut paslon wajib diisi.',
            'no_urut.min' => 'Nomor urut minimal adalah 1.',
            'nama_ketua.required' => 'Nama calon ketua wajib diisi.',
            'nama_wakil.required' => 'Nama calon wakil wajib diisi.',
            'foto.image' => 'Berkas foto harus berupa gambar.',
            'foto.max' => 'Ukuran foto maksimal adalah 2MB.',
        ]);

        $fotoPath = null;
        if ($request->hasFile('foto')) {
            $fotoPath = $request->file('foto')->store('kandidat', 'public');
        }

        $rt = ! empty($validated['rt']) ? str_pad(trim($validated['rt']), 2, '0', STR_PAD_LEFT) : null;
        $rw = ! empty($validated['rw']) ? str_pad(trim($validated['rw']), 2, '0', STR_PAD_LEFT) : null;

        $kandidat = Kandidat::query()->create([
            'no_urut' => (int) $validated['no_urut'],
            'nama_ketua' => trim($validated['nama_ketua']),
            'nama_wakil' => trim($validated['nama_wakil']),
            'alamat' => ! empty($validated['alamat']) ? trim($validated['alamat']) : null,
            'rt' => $rt,
            'rw' => $rw,
            'visi_misi' => ! empty($validated['visi_misi']) ? trim($validated['visi_misi']) : null,
            'foto' => $fotoPath,
        ]);

        ActivityLog::record(
            'tambah_calon',
            "Menambahkan pasangan calon no urut {$kandidat->no_urut}: {$kandidat->nama_ketua} & {$kandidat->nama_wakil}",
            $request->ip(),
        );

        return back()->with('success', "Pasangan calon nomor urut {$kandidat->no_urut} berhasil didaftarkan.");
    }

    /**
     * Update the specified candidate in storage.
     */
    public function update(Request $request, Kandidat $kandidat): RedirectResponse
    {
        $validated = $request->validate([
            'no_urut' => ['required', 'integer', 'min:1'],
            'nama_ketua' => ['required', 'string', 'max:255'],
            'nama_wakil' => ['required', 'string', 'max:255'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'rt' => ['nullable', 'string', 'max:20'],
            'rw' => ['nullable', 'string', 'max:20'],
            'visi_misi' => ['nullable', 'string'],
            'foto' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'hapus_foto' => ['nullable'],
        ], [
            'no_urut.required' => 'Nomor urut paslon wajib diisi.',
            'nama_ketua.required' => 'Nama calon ketua wajib diisi.',
            'nama_wakil.required' => 'Nama calon wakil wajib diisi.',
            'foto.image' => 'Berkas foto harus berupa gambar.',
            'foto.max' => 'Ukuran foto maksimal adalah 2MB.',
        ]);

        // Handle photo removal or update
        if ($request->hasFile('foto')) {
            if ($kandidat->foto && Storage::disk('public')->exists($kandidat->foto)) {
                Storage::disk('public')->delete($kandidat->foto);
            }
            $kandidat->foto = $request->file('foto')->store('kandidat', 'public');
        } elseif (! empty($validated['hapus_foto'])) {
            if ($kandidat->foto && Storage::disk('public')->exists($kandidat->foto)) {
                Storage::disk('public')->delete($kandidat->foto);
            }
            $kandidat->foto = null;
        }

        $rt = ! empty($validated['rt']) ? str_pad(trim($validated['rt']), 2, '0', STR_PAD_LEFT) : null;
        $rw = ! empty($validated['rw']) ? str_pad(trim($validated['rw']), 2, '0', STR_PAD_LEFT) : null;

        $kandidat->no_urut = (int) $validated['no_urut'];
        $kandidat->nama_ketua = trim($validated['nama_ketua']);
        $kandidat->nama_wakil = trim($validated['nama_wakil']);
        $kandidat->alamat = ! empty($validated['alamat']) ? trim($validated['alamat']) : null;
        $kandidat->rt = $rt;
        $kandidat->rw = $rw;
        $kandidat->visi_misi = ! empty($validated['visi_misi']) ? trim($validated['visi_misi']) : null;
        $kandidat->save();

        ActivityLog::record(
            'ubah_calon',
            "Memperbarui data pasangan calon no urut {$kandidat->no_urut}: {$kandidat->nama_ketua} & {$kandidat->nama_wakil}",
            $request->ip(),
        );

        return back()->with('success', "Data pasangan calon nomor urut {$kandidat->no_urut} berhasil diperbarui.");
    }

    /**
     * Remove the specified candidate from storage.
     */
    public function destroy(Request $request, Kandidat $kandidat): RedirectResponse
    {
        $votesCount = $kandidat->votes()->count();
        $force = (bool) $request->input('force', false);

        if ($votesCount > 0 && ! $force) {
            return back()->with('error', "Pasangan calon nomor urut {$kandidat->no_urut} telah memperoleh {$votesCount} suara sah. Data tidak dapat dihapus sembarangan untuk menjaga integritas rekapitulasi. Centang konfirmasi paksa jika ada diskualifikasi resmi.");
        }

        $noUrut = $kandidat->no_urut;
        $label = $kandidat->label;

        // Clean up uploaded photo
        if ($kandidat->foto && Storage::disk('public')->exists($kandidat->foto)) {
            Storage::disk('public')->delete($kandidat->foto);
        }

        $kandidat->delete();

        ActivityLog::record(
            'hapus_calon',
            "Menghapus pasangan calon no urut {$noUrut} ({$label})".($votesCount > 0 ? " beserta {$votesCount} suara terkait" : ''),
            $request->ip(),
        );

        return back()->with('success', "Pasangan calon nomor urut {$noUrut} berhasil dihapus dari sistem.");
    }
}
