<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Halaman "Lihat Semua Aktivitas" + hapus massal log aktivitas.
 * Dipakai dari card Log Aktivitas di dashboard (admin & superadmin).
 */
class ActivityLogController extends Controller
{
    /**
     * Tampilkan seluruh log aktivitas dengan filter & paginasi.
     */
    public function index(Request $request): mixed
    {
        $query = ActivityLog::query()->with('user:id,name,role');

        $search = trim((string) $request->input('q', ''));
        $action = trim((string) $request->input('aksi', ''));

        if ($action !== '' && $action !== 'semua') {
            $query->where('action', $action);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('description', 'like', "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%"));
            });
        }

        $logs = $query->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();

        $actions = ActivityLog::query()
            ->select('action')
            ->distinct()
            ->orderBy('action')
            ->pluck('action');

        return view('admin.activity_logs', [
            'logs' => $logs,
            'actions' => $actions,
            'filters' => ['q' => $search, 'aksi' => $action],
            'total' => ActivityLog::query()->count(),
        ]);
    }

    /**
     * Hapus SELURUH log aktivitas, lalu catat siapa yang menghapus.
     */
    public function destroyAll(Request $request): RedirectResponse
    {
        $deleted = ActivityLog::query()->count();
        ActivityLog::query()->delete();

        ActivityLog::record(
            'hapus_log_aktivitas',
            'Menghapus seluruh log aktivitas ('.$deleted.' entri).',
            $request->ip(),
        );

        return redirect()
            ->route('admin.activity-logs')
            ->with('success', "Seluruh log aktivitas ({$deleted} entri) berhasil dihapus.");
    }
}
