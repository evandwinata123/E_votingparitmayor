@extends('panitia.layout')

@section('title', $isEditing ? 'Ubah Data Warga' : 'Tambah Warga')

@section('content')
    <div class="pt-page-heading">
        <div><a class="pt-back" href="{{ $isEditing ? route('panitia.warga.show', $warga->id) : route('panitia.warga.index') }}">← Kembali</a><h1>{{ $isEditing ? 'Ubah data warga' : 'Tambah warga' }}</h1><p>Wilayah diisi otomatis sesuai penugasan Panitia.</p></div>
    </div>
    <div class="pt-area-lock">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 10h14v11H5zM8 10V7a4 4 0 0 1 8 0v3"/></svg>
        <span><strong>RT {{ $panitia->rt }} / RW {{ $panitia->rw }}</strong><small>Kelurahan Parit Mayor · wilayah terkunci</small></span>
    </div>

    <form class="pt-form pt-card" method="post" action="{{ $isEditing ? route('panitia.warga.update', $warga->id) : route('panitia.warga.store') }}">
        @csrf
        @if ($isEditing) @method('PUT') @endif
        <div class="pt-form-section"><h2>Identitas warga</h2><p>NIK, No. KK, nama, dan alamat digunakan untuk menghitung kelengkapan data.</p></div>
        <label>NIK <span>*</span><input name="nik" inputmode="numeric" pattern="[0-9]{16}" maxlength="16" minlength="16" value="{{ old('nik', $warga->nik) }}" required></label>
        <label>Nomor Kartu Keluarga<input name="no_kk" inputmode="numeric" pattern="[0-9]{16}" maxlength="16" minlength="16" value="{{ old('no_kk', $warga->no_kk) }}"></label>
        <label>Nama lengkap <span>*</span><input name="name" value="{{ old('name', $warga->name) }}" autocomplete="name" required></label>
        <div class="pt-form-grid">
            <label>Tempat lahir<input name="tempat_lahir" value="{{ old('tempat_lahir', $warga->tempat_lahir) }}"></label>
            <label>Tanggal lahir<input type="date" name="tanggal_lahir" max="{{ now()->toDateString() }}" value="{{ old('tanggal_lahir', $warga->tanggal_lahir?->format('Y-m-d')) }}"></label>
        </div>
        <label>Jenis kelamin
            <select name="jenis_kelamin">
                <option value="">Pilih jenis kelamin</option>
                <option value="Laki-laki" @selected(old('jenis_kelamin', $warga->jenis_kelamin) === 'Laki-laki')>Laki-laki</option>
                <option value="Perempuan" @selected(old('jenis_kelamin', $warga->jenis_kelamin) === 'Perempuan')>Perempuan</option>
            </select>
        </label>
        <label>Alamat<input name="alamat" value="{{ old('alamat', $warga->alamat) }}" autocomplete="street-address"></label>
        <div class="pt-form-grid">
            <label>Nomor HP<input name="no_hp" inputmode="tel" value="{{ old('no_hp', $warga->no_hp) }}" autocomplete="tel"></label>
            <label>Status warga
                <select name="status_warga" required>
                    <option value="aktif" @selected(old('status_warga', $warga->status_warga ?? 'aktif') === 'aktif')>Aktif</option>
                    <option value="pindah" @selected(old('status_warga', $warga->status_warga) === 'pindah')>Pindah</option>
                    <option value="meninggal" @selected(old('status_warga', $warga->status_warga) === 'meninggal')>Meninggal</option>
                </select>
            </label>
        </div>
        @unless ($isEditing)
            <label>Password awal akun warga <span>*</span><input type="password" name="password" minlength="8" autocomplete="new-password" required><small>Berikan password ini kepada warga agar dapat login menggunakan NIK.</small></label>
            <label>Ulangi password <span>*</span><input type="password" name="password_confirmation" minlength="8" autocomplete="new-password" required></label>
        @endunless
        <p class="pt-form-hint">Status verifikasi tidak diubah saat mengedit data. Perubahan data akan meminta verifikasi ulang.</p>
        <div class="pt-form-actions"><a class="pt-button pt-button-outline" href="{{ $isEditing ? route('panitia.warga.show', $warga->id) : route('panitia.warga.index') }}">Batal</a><button class="pt-button pt-button-primary" type="submit">{{ $isEditing ? 'Simpan perubahan' : 'Simpan warga' }}</button></div>
    </form>
@endsection
