@extends('panitia.layout')

@section('title', 'Beranda')

@section('content')
    <section class="pt-welcome">
        <span class="pt-eyebrow">Area tugas Anda</span>
        <h1>Halo, {{ $panitia->name }}</h1>
        <p>RT {{ $panitia->rt }} / RW {{ $panitia->rw }} · Kelurahan {{ $kelurahan }}</p>
    </section>

    <section class="pt-stats" aria-label="Ringkasan pendataan">
        <article class="pt-stat pt-stat-primary"><span>Total warga</span><strong>{{ number_format($stats['total'], 0, ',', '.') }}</strong><small>di wilayah Anda</small></article>
        <article class="pt-stat"><span>Sudah didata</span><strong>{{ number_format($stats['sudah_didata'], 0, ',', '.') }}</strong><small>data wajib lengkap</small></article>
        <article class="pt-stat"><span>Belum didata</span><strong>{{ number_format($stats['belum_didata'], 0, ',', '.') }}</strong><small>perlu dilengkapi</small></article>
        <article class="pt-stat"><span>Terverifikasi</span><strong>{{ number_format($stats['terverifikasi'], 0, ',', '.') }}</strong><small>siap masuk DPT</small></article>
    </section>

    <section class="pt-card pt-progress-card">
        <div class="pt-section-title"><div><span class="pt-eyebrow">Progres wilayah</span><h2>Pendataan warga</h2></div><strong>{{ number_format($stats['progres'], 1, ',', '.') }}%</strong></div>
        <div class="pt-progress"><span style="width: {{ $stats['progres'] }}%"></span></div>
        <p>{{ $stats['sudah_didata'] }} dari {{ $stats['total'] }} warga memiliki NIK, No. KK, nama, dan alamat lengkap.</p>
    </section>

    <div class="pt-section-title pt-activity-heading"><div><span class="pt-eyebrow">Terbaru</span><h2>Aktivitas pendataan</h2></div><a href="{{ route('panitia.warga.index') }}">Lihat warga</a></div>
    @forelse ($activities as $activity)
        <article class="pt-activity">
            <span class="pt-activity-mark" aria-hidden="true"></span>
            <div><strong>{{ $activity->description }}</strong><small>{{ $activity->created_at?->diffForHumans() }}</small></div>
        </article>
    @empty
        <div class="pt-empty"><strong>Belum ada aktivitas</strong><span>Aktivitas pendataan Anda akan muncul di sini.</span></div>
    @endforelse

    <a class="pt-fab" href="{{ route('panitia.warga.create') }}" aria-label="Tambah warga">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
    </a>
@endsection
