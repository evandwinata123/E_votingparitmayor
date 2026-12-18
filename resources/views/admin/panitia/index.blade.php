<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kelola Panitia RT - E-Voting Parit Mayor</title>
    <link rel="stylesheet" href="{{ asset('css/panitia.css') }}">
</head>
<body class="pt-app">
@include('sidebar', ['role' => 'admin'])
<div class="sb-shell">
<main class="pt-admin-wrap pt-admin-sidebar-content">
    <a class="pt-back" href="{{ route('admin.dashboard') }}">← Dashboard Admin</a>
    <div class="pt-page-heading"><div><span class="pt-eyebrow">Admin Kelurahan</span><h1>Kelola akun Panitia RT</h1><p>Buat akun, lalu tetapkan wilayah tugas RT dan RW.</p></div></div>
    @if (session('success'))<div class="pt-alert pt-alert-success" role="status">{{ session('success') }}</div>@endif
    @if ($errors->any())<div class="pt-alert pt-alert-error" role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

    <form class="pt-form pt-card pt-admin-form" method="post" action="{{ route('admin.panitia.store') }}">
        @csrf
        <div class="pt-form-section"><h2>Tambah Panitia</h2><p>Panitia hanya dapat mengelola warga pada RT dan RW yang ditetapkan.</p></div>
        <label>Nama lengkap<input name="name" value="{{ old('name') }}" required></label>
        <label>NIK Panitia<input name="nik" inputmode="numeric" pattern="[0-9]{16}" minlength="16" maxlength="16" value="{{ old('nik') }}" required></label>
        <label>Email login<input type="email" name="email" value="{{ old('email') }}" autocomplete="email" required></label>
        <div class="pt-form-grid">
            <label>Nomor RT<input name="rt" inputmode="numeric" pattern="[0-9]{1,3}" value="{{ old('rt') }}" placeholder="001" required></label>
            <label>Nomor RW<input name="rw" inputmode="numeric" pattern="[0-9]{1,3}" value="{{ old('rw') }}" placeholder="001" required></label>
        </div>
        <p class="pt-form-hint">Penugasan untuk Kelurahan {{ $kelurahan }}. Setelah dibuat, Panitia login menggunakan email dan password.</p>
        <label>Password awal<input type="password" name="password" minlength="8" autocomplete="new-password" required></label>
        <label>Ulangi password<input type="password" name="password_confirmation" minlength="8" autocomplete="new-password" required></label>
        <button class="pt-button pt-button-primary" type="submit">Buat akun Panitia</button>
    </form>

    <div class="pt-section-title pt-admin-list-title"><div><span class="pt-eyebrow">Akun aktif</span><h2>Daftar Panitia</h2></div><strong>{{ $panitias->total() }}</strong></div>
    @forelse ($panitias as $panitia)
        <article class="pt-card pt-admin-panitia">
            <div><strong>{{ $panitia->name }}</strong><span>{{ $panitia->email }}</span></div>
            <span class="pt-area-chip">RT {{ $panitia->rt }} / RW {{ $panitia->rw }}</span>
        </article>
    @empty
        <div class="pt-empty"><strong>Belum ada akun Panitia</strong><span>Buat akun Panitia untuk mulai membagikan wilayah kerja.</span></div>
    @endforelse
    <div class="pt-pagination">{{ $panitias->links() }}</div>
</main>
</div>
</body>
</html>
