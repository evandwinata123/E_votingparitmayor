@extends('panitia.layout')

@section('title', 'Detail Warga')

@section('content')
    <div class="pt-page-heading">
        <div><a class="pt-back" href="{{ route('panitia.warga.index') }}">← Data warga</a><h1>Detail warga</h1></div>
        <a class="pt-button pt-button-outline" href="{{ route('panitia.warga.edit', $warga->id) }}">Ubah</a>
    </div>

    <section class="pt-card pt-detail-card">
        <div class="pt-detail-title"><span class="pt-avatar pt-avatar-large">{{ mb_strtoupper(mb_substr($warga->name, 0, 1)) }}</span><div><h2>{{ $warga->name }}</h2><p>{{ $warga->wilayah }} · {{ $warga->kelurahan }}</p></div></div>
        <div class="pt-detail-grid">
            <div><small>NIK</small><strong>{{ $warga->nik }}</strong></div>
            <div><small>No. Kartu Keluarga</small><strong>{{ $warga->no_kk ?: 'Belum diisi' }}</strong></div>
            <div><small>Tempat, tanggal lahir</small><strong>{{ $warga->tempat_lahir ?: '—' }}{{ $warga->tanggal_lahir ? ', '.$warga->tanggal_lahir->format('d/m/Y') : '' }}</strong></div>
            <div><small>Jenis kelamin</small><strong>{{ $warga->jenis_kelamin ?: 'Belum diisi' }}</strong></div>
            <div><small>Alamat</small><strong>{{ $warga->alamat ?: 'Belum diisi' }}</strong></div>
            <div><small>Nomor HP</small><strong>{{ $warga->no_hp ?: 'Belum diisi' }}</strong></div>
            <div><small>Status warga</small><strong>{{ ucfirst($warga->status_warga) }}</strong></div>
            <div><small>Kelengkapan pendataan</small><strong>{{ $warga->is_data_complete ? 'Sudah didata' : 'Belum lengkap' }}</strong></div>
        </div>
    </section>

    <section class="pt-card pt-verify-card">
        <div class="pt-section-title"><div><span class="pt-eyebrow">Pemeriksaan data</span><h2>Status verifikasi</h2></div></div>
        <span @class(['pt-badge', 'pt-badge-complete' => $warga->status_verifikasi === 'terverifikasi', 'pt-badge-incomplete' => $warga->status_verifikasi !== 'terverifikasi'])>
            {{ match ($warga->status_verifikasi) {
                'terverifikasi' => 'Terverifikasi',
                'perlu_diperbaiki' => 'Perlu diperbaiki',
                default => 'Menunggu verifikasi',
            } }}
        </span>
        @if ($warga->catatan_verifikasi)<p class="pt-note"><strong>Catatan:</strong> {{ $warga->catatan_verifikasi }}</p>@endif
        <form class="pt-form pt-verify-form" method="post" action="{{ route('panitia.warga.verify', $warga->id) }}">
            @csrf
            <label>Ubah status
                <select name="status_verifikasi" required>
                    <option value="menunggu_verifikasi">Menunggu verifikasi</option>
                    <option value="terverifikasi">Terverifikasi</option>
                    <option value="perlu_diperbaiki">Perlu diperbaiki</option>
                </select>
            </label>
            <label>Catatan perbaikan<textarea name="catatan_verifikasi" rows="3" maxlength="1000" placeholder="Wajib diisi jika data perlu diperbaiki">{{ old('catatan_verifikasi', $warga->catatan_verifikasi) }}</textarea></label>
            <button class="pt-button pt-button-primary" type="submit">Simpan status</button>
        </form>
    </section>

    <section class="pt-section-title pt-history-title"><div><span class="pt-eyebrow">Audit perubahan</span><h2>Riwayat data warga</h2></div></section>
    @forelse ($history as $item)
        <details class="pt-card pt-history">
            <summary><span><strong>{{ ucfirst($item->action) }}</strong><small>{{ $item->actor?->name ?? 'Akun dihapus' }} · {{ $item->created_at->format('d/m/Y H:i') }}</small></span><span aria-hidden="true">⌄</span></summary>
            @if ($item->note)<p class="pt-note">{{ $item->note }}</p>@endif
            @if ($item->before)<div class="pt-history-data"><strong>Sebelum</strong><pre>{{ json_encode($item->before, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre></div>@endif
            @if ($item->after)<div class="pt-history-data"><strong>Sesudah</strong><pre>{{ json_encode($item->after, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre></div>@endif
        </details>
    @empty
        <div class="pt-empty"><strong>Belum ada riwayat</strong><span>Perubahan data akan tercatat di sini.</span></div>
    @endforelse

    <form class="pt-delete-form" method="post" action="{{ route('panitia.warga.destroy', $warga->id) }}" onsubmit="return confirm('Hapus data warga {{ addslashes($warga->name) }}? Tindakan ini tidak dapat dibatalkan.')">
        @csrf @method('DELETE')
        <button class="pt-button pt-button-danger" type="submit">Hapus data warga</button>
    </form>
@endsection
