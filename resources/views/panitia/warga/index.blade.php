@extends('panitia.layout')

@section('title', 'Data Warga')

@section('content')
    <div class="pt-page-heading">
        <div><span class="pt-eyebrow">RT {{ $panitia->rt }} / RW {{ $panitia->rw }}</span><h1>Data warga</h1><p>Kelola dan periksa data warga di wilayah tugas Anda.</p></div>
        <a class="pt-button pt-button-primary pt-desktop-add" href="{{ route('panitia.warga.create') }}">+ Tambah warga</a>
    </div>

    <form class="pt-filter" method="get" action="{{ route('panitia.warga.index') }}">
        <label class="pt-search">
            <span class="sr-only">Cari nama atau NIK</span>
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m16 16 4 4"/></svg>
            <input name="q" value="{{ $filters['q'] }}" placeholder="Cari nama atau NIK" autocomplete="off">
        </label>
        <label><span class="sr-only">Status pendataan</span>
            <select name="pendataan">
                <option value="semua" @selected($filters['pendataan'] === 'semua')>Semua pendataan</option>
                <option value="sudah" @selected($filters['pendataan'] === 'sudah')>Sudah didata</option>
                <option value="belum" @selected($filters['pendataan'] === 'belum')>Belum didata</option>
            </select>
        </label>
        <label><span class="sr-only">Status verifikasi</span>
            <select name="verifikasi">
                <option value="semua" @selected($filters['verifikasi'] === 'semua')>Semua verifikasi</option>
                <option value="menunggu_verifikasi" @selected($filters['verifikasi'] === 'menunggu_verifikasi')>Menunggu</option>
                <option value="terverifikasi" @selected($filters['verifikasi'] === 'terverifikasi')>Terverifikasi</option>
                <option value="perlu_diperbaiki" @selected($filters['verifikasi'] === 'perlu_diperbaiki')>Perlu diperbaiki</option>
            </select>
        </label>
        <button class="pt-button pt-button-soft" type="submit">Terapkan</button>
    </form>

    <div class="pt-list-count">{{ $wargas->total() }} warga ditemukan</div>
    <section class="pt-resident-list">
        @forelse ($wargas as $warga)
            <article class="pt-resident-card">
                <div class="pt-resident-top">
                    <span class="pt-avatar">{{ mb_strtoupper(mb_substr($warga->name, 0, 1)) }}</span>
                    <div class="pt-resident-identity"><h2>{{ $warga->name }}</h2><p>NIK {{ $warga->nik }}</p></div>
                    <span @class(['pt-badge', 'pt-badge-complete' => $warga->is_data_complete, 'pt-badge-incomplete' => ! $warga->is_data_complete])>
                        {{ $warga->is_data_complete ? 'Lengkap' : 'Belum lengkap' }}
                    </span>
                </div>
                <div class="pt-resident-meta">
                    <span>{{ $warga->wilayah }}</span>
                    <span>{{ match ($warga->status_verifikasi) {
                        'terverifikasi' => 'Terverifikasi',
                        'perlu_diperbaiki' => 'Perlu diperbaiki',
                        default => 'Menunggu verifikasi',
                    } }}</span>
                </div>
                <a class="pt-card-action" href="{{ route('panitia.warga.show', $warga->id) }}">Lihat detail <span aria-hidden="true">→</span></a>
            </article>
        @empty
            <div class="pt-empty"><strong>Warga tidak ditemukan</strong><span>Coba ubah pencarian atau tambahkan data warga baru.</span><a class="pt-button pt-button-primary" href="{{ route('panitia.warga.create') }}">Tambah warga</a></div>
        @endforelse
    </section>
    <div class="pt-pagination">{{ $wargas->links() }}</div>
    <a class="pt-fab" href="{{ route('panitia.warga.create') }}" aria-label="Tambah warga">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
    </a>
@endsection
