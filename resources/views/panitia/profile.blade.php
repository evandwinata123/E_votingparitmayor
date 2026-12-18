@extends('panitia.layout')

@section('title', 'Profil Panitia')

@section('content')
    <div class="pt-page-heading"><div><span class="pt-eyebrow">Akun dan penugasan</span><h1>Profil saya</h1></div></div>
    <section class="pt-card pt-profile-card">
        <div class="pt-detail-title">
            @if ($user->foto_url)
                <img class="pt-avatar pt-profile-avatar" src="{{ $user->foto_url }}" alt="Foto {{ $user->name }}">
            @else
                <span class="pt-avatar pt-profile-avatar">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
            @endif
            <div><h2>{{ $user->name }}</h2><p>{{ $user->email }}</p></div>
        </div>
        <div class="pt-assignment"><strong>RT {{ $user->rt }} / RW {{ $user->rw }}</strong><span>Kelurahan Parit Mayor</span></div>
    </section>

    <form class="pt-form pt-card" method="post" action="{{ route('panitia.profile.update') }}" enctype="multipart/form-data">
        @csrf @method('PUT')
        <div class="pt-form-section"><h2>Informasi profil</h2></div>
        <label>Nama lengkap<input name="name" value="{{ old('name', $user->name) }}" required></label>
        <label>Email<input type="email" name="email" value="{{ old('email', $user->email) }}" autocomplete="email" required></label>
        <label>Nomor HP<input name="no_hp" inputmode="tel" value="{{ old('no_hp', $user->no_hp) }}"></label>
        <label>Foto profil<input type="file" name="foto" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"><small>JPG, PNG, atau WebP, maksimal 2 MB.</small></label>
        <button class="pt-button pt-button-primary" type="submit">Simpan profil</button>
    </form>

    @if ($user->foto)
        <form class="pt-delete-form" method="post" action="{{ route('panitia.profile.foto.destroy') }}" onsubmit="return confirm('Hapus foto profil?')">
            @csrf @method('DELETE')<button class="pt-button pt-button-outline" type="submit">Hapus foto profil</button>
        </form>
    @endif

    <form class="pt-form pt-card" method="post" action="{{ route('panitia.profile.password') }}">
        @csrf @method('PUT')
        <div class="pt-form-section"><h2>Ganti password</h2></div>
        <label>Password saat ini<input type="password" name="current_password" autocomplete="current-password" required></label>
        <label>Password baru<input type="password" name="password" minlength="8" autocomplete="new-password" required></label>
        <label>Konfirmasi password baru<input type="password" name="password_confirmation" minlength="8" autocomplete="new-password" required></label>
        <button class="pt-button pt-button-primary" type="submit">Perbarui password</button>
    </form>

    <form class="pt-logout" method="post" action="{{ route('logout') }}">
        @csrf<button class="pt-button pt-button-danger" type="submit">Keluar dari akun</button>
    </form>
@endsection
