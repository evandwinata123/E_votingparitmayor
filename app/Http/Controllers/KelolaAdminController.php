<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

/** Kelola akun Admin oleh Super Admin (lihat, tambah, ubah, hapus, reset password). */
class KelolaAdminController extends Controller
{
    private function ensureAdmin(User $user, ?User $actor = null): void
    {
        if ($actor && $actor->id === $user->id) {
            abort(403, 'Gunakan menu Profil Saya untuk akun sendiri.');
        }
        if ($user->role !== 'admin') {
            abort(404);
        }
    }

    public function index(Request $request): mixed
    {
        $search = trim((string) $request->input('q', ''));
        $query = User::query()->where('role', 'admin');
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('no_hp', 'like', "%{$search}%");
            });
        }
        return view('superadmin.kelola_admin', [
            'admins' => $query->orderBy('name')->paginate(15)->withQueryString(),
            'filters' => ['q' => $search],
            'stats' => ['total_admin' => User::query()->where('role', 'admin')->count()],
        ]);
    }

    public function create(): mixed
    {
        return view('superadmin.tambah_admin');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nik' => ['required', 'digits:16', 'unique:users,nik'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'no_hp' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s()]*$/'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);
        $admin = User::query()->create([
            'name' => trim($validated['name']),
            'nik' => trim($validated['nik']),
            'email' => strtolower(trim($validated['email'])),
            'no_hp' => ! empty($validated['no_hp']) ? trim($validated['no_hp']) : null,
            'password' => Hash::make($validated['password']),
            'role' => 'admin',
            'verified_at' => now(),
        ]);
        ActivityLog::record('tambah_admin', 'Menambahkan akun admin: '.$admin->name, $request->ip());
        return redirect()->route('superadmin.kelola-admin')->with('success', "Akun admin {$admin->name} berhasil dibuat.");
    }

    public function edit(Request $request, User $admin): mixed
    {
        $this->ensureAdmin($admin, $request->user());
        return view('superadmin.edit_admin', ['admin' => $admin]);
    }

    public function update(Request $request, User $admin): RedirectResponse
    {
        $this->ensureAdmin($admin, $request->user());
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nik' => ['required', 'digits:16', Rule::unique('users', 'nik')->ignore($admin->id)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($admin->id)],
            'no_hp' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s()]*$/'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);
        $admin->name = trim($validated['name']);
        $admin->nik = trim($validated['nik']);
        $admin->email = strtolower(trim($validated['email']));
        $admin->no_hp = ! empty($validated['no_hp']) ? trim($validated['no_hp']) : null;
        if (! empty($validated['password'])) {
            $admin->password = Hash::make($validated['password']);
        }
        $admin->save();
        ActivityLog::record('ubah_admin', 'Memperbarui akun admin: '.$admin->name, $request->ip());
        return redirect()->route('superadmin.kelola-admin')->with('success', "Akun admin {$admin->name} berhasil diperbarui.");
    }

    public function destroy(Request $request, User $admin): RedirectResponse
    {
        $this->ensureAdmin($admin, $request->user());
        $name = $admin->name;
        $admin->delete();
        ActivityLog::record('hapus_admin', "Menghapus akun admin: {$name}", $request->ip());
        return redirect()->route('superadmin.kelola-admin')->with('success', "Akun admin {$name} berhasil dihapus.");
    }

    public function resetPassword(Request $request, User $admin): RedirectResponse
    {
        $this->ensureAdmin($admin, $request->user());
        $admin->password = Hash::make('password');
        $admin->save();
        ActivityLog::record('reset_password_admin', 'Mereset kata sandi admin '.$admin->name, $request->ip());
        return back()->with('success', "Password {$admin->name} direset ke default. Minta ia menggantinya via Profil Saya.");
    }
}
