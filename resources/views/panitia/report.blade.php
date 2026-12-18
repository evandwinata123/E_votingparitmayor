@extends('panitia.layout')

@section('title', 'Laporan')

@section('content')
    <div class="pt-page-heading"><div><span class="pt-eyebrow">Kelurahan {{ $kelurahan }} · RT {{ $panitia->rt }}/RW {{ $panitia->rw }}</span><h1>Laporan pendataan</h1><p>Rekap hanya mencakup wilayah penugasan Anda.</p></div></div>
    <section class="pt-stats pt-report-stats">
        <article class="pt-stat pt-stat-primary"><span>Total warga</span><strong>{{ number_format($report['total'], 0, ',', '.') }}</strong></article>
        <article class="pt-stat"><span>Sudah didata</span><strong>{{ number_format($report['sudah_didata'], 0, ',', '.') }}</strong></article>
        <article class="pt-stat"><span>Belum didata</span><strong>{{ number_format($report['belum_didata'], 0, ',', '.') }}</strong></article>
        <article class="pt-stat"><span>Data belum lengkap</span><strong>{{ number_format($report['data_belum_lengkap'], 0, ',', '.') }}</strong></article>
    </section>

    <section class="pt-card pt-progress-card">
        <div class="pt-section-title"><div><span class="pt-eyebrow">Progres pendataan</span><h2>{{ number_format($report['progres'], 1, ',', '.') }}%</h2></div></div>
        <div class="pt-progress"><span style="width: {{ $report['progres'] }}%"></span></div>
        <p>Sudah didata berarti NIK, No. KK, nama, dan alamat telah diisi.</p>
    </section>

    <section class="pt-card pt-report-verification">
        <div class="pt-section-title"><div><span class="pt-eyebrow">Pemeriksaan data</span><h2>Status verifikasi</h2></div></div>
        <div class="pt-report-line"><span>Menunggu verifikasi</span><strong>{{ $report['verifikasi']['menunggu_verifikasi'] }}</strong></div>
        <div class="pt-report-line"><span>Terverifikasi</span><strong>{{ $report['verifikasi']['terverifikasi'] }}</strong></div>
        <div class="pt-report-line"><span>Perlu diperbaiki</span><strong>{{ $report['verifikasi']['perlu_diperbaiki'] }}</strong></div>
    </section>
    <a class="pt-button pt-button-primary pt-export" href="{{ route('panitia.report.export') }}">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v12m0 0 4-4m-4 4-4-4M5 17v4h14v-4"/></svg>
        Unduh laporan CSV untuk Excel
    </a>
@endsection
