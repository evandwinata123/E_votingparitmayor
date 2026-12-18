<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    /**
     * Tampilkan halaman profil admin yang sedang login.
     */
    public function show(Request $request): mixed
    {
        $user = $request->user();

        if ($user->role === 'panitia') {
            return view('panitia.profile', ['user' => $user]);
        }

        return view('admin.profile', ['user' => $user]);
    }

    /**
     * Perbarui nama, email, no HP, dan foto profil.
     */
    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'no_hp' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s()]*$/'],
            'foto' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah dipakai akun lain.',
            'no_hp.regex' => 'Nomor HP hanya boleh berisi angka, spasi, dan + - ( ).',
            'foto.image' => 'Berkas foto harus berupa gambar.',
            'foto.mimes' => 'Foto harus berformat JPG, PNG, atau WebP.',
            'foto.max' => 'Ukuran foto maksimal adalah 2MB.',
        ]);

        $user->name = trim($validated['name']);
        $user->email = strtolower(trim($validated['email']));
        $user->no_hp = ! empty($validated['no_hp']) ? trim($validated['no_hp']) : null;

        if ($request->hasFile('foto')) {
            if (! empty($user->foto) && Storage::disk('public')->exists($user->foto)) {
                Storage::disk('public')->delete($user->foto);
            }
            $user->foto = $request->file('foto')->store('profil', 'public');
        }

        $user->save();

        ActivityLog::record('ubah_profil', "Memperbarui profil akun: {$user->name} ({$user->role}).", $request->ip());

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    /**
     * Hapus foto profil (kembali ke avatar inisial).
     */
    public function destroyFoto(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! empty($user->foto) && Storage::disk('public')->exists($user->foto)) {
            Storage::disk('public')->delete($user->foto);
        }
        $user->foto = null;
        $user->save();

        ActivityLog::record('hapus_foto_profil', "Menghapus foto profil akun: {$user->name} ({$user->role}).", $request->ip());

        return back()->with('success', 'Foto profil berhasil dihapus.');
    }

    /**
     * Ganti password akun yang sedang login.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.required' => 'Password lama wajib diisi.',
            'current_password.current_password' => 'Password lama tidak sesuai.',
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak sama.',
        ]);

        $user->password = Hash::make($validated['password']);
        $user->save();

        ActivityLog::record('ganti_password', "Mengganti password akun: {$user->name} ({$user->role}).", $request->ip());

        return back()->with('success', 'Password berhasil diganti. Gunakan password baru saat login berikutnya.');
    }
}
