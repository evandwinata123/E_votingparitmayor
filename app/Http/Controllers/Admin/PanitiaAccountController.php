<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePanitiaAccountRequest;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;

class PanitiaAccountController extends Controller
{
    private const KELURAHAN = 'Parit Mayor';

    public function index(): mixed
    {
        return view('admin.panitia.index', [
            'panitias' => User::query()
                ->where('role', 'panitia')
                ->orderBy('rt')
                ->orderBy('rw')
                ->orderBy('name')
                ->paginate(15),
            'kelurahan' => self::KELURAHAN,
        ]);
    }

    public function store(StorePanitiaAccountRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $rt = str_pad($validated['rt'], 3, '0', STR_PAD_LEFT);
        $rw = str_pad($validated['rw'], 3, '0', STR_PAD_LEFT);

        $panitia = User::query()->create([
            'name' => trim($validated['name']),
            'nik' => $validated['nik'],
            'email' => Str::lower(trim($validated['email'])),
            'password' => $validated['password'],
            'role' => 'panitia',
            'rt' => $rt,
            'rw' => $rw,
            'kelurahan' => self::KELURAHAN,
        ]);

        ActivityLog::record(
            'tambah_panitia',
            "Admin menambahkan akun Panitia RT {$rt}/RW {$rw}: {$panitia->name}.",
            $request->ip(),
        );

        return redirect()
            ->route('admin.panitia.index')
            ->with('success', "Akun Panitia {$panitia->name} berhasil dibuat untuk RT {$rt} / RW {$rw}.");
    }
}
