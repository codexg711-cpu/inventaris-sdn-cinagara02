@extends('layouts.dashboard')

@section('title', 'Edit Pengguna')

@section('content')
    <div class="page-heading user-page-heading">
        <div><span class="eyebrow">PENGELOLAAN AKUN</span><h1>Edit Pengguna</h1><p>Perbarui informasi akun {{ $user->name }}.</p></div>
        <a class="button button-secondary" href="{{ route('admin.users.index') }}">Kembali ke daftar</a>
    </div>

    <section class="management-panel user-form-panel">
        <div class="management-panel-heading"><div><h2>Informasi akun</h2><p>Kosongkan bagian password jika tidak ingin mengubahnya.</p></div><span class="role-tag role-{{ $user->role }}">{{ $roles[$user->role] ?? $user->role }}</span></div>
        <form method="POST" action="{{ route('admin.users.update', $user) }}" class="user-form">
            @csrf
            @method('PUT')
            <div class="form-grid">
                <div class="form-field">
                    <label for="name">Nama lengkap <span>*</span></label>
                    <input id="name" name="name" value="{{ old('name', $user->name) }}" maxlength="255" required autocomplete="name" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                    @error('name')<small class="field-error" id="name-error">{{ $message }}</small>@enderror
                </div>
                <div class="form-field">
                    <label for="email">Email <span>*</span></label>
                    <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" maxlength="255" required autocomplete="email" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                    @error('email')<small class="field-error" id="email-error">{{ $message }}</small>@enderror
                </div>
                <div class="form-field">
                    <label for="password">Password baru</label>
                    <input id="password" type="password" name="password" minlength="8" autocomplete="new-password" aria-describedby="{{ $errors->has('password') ? 'password-error' : 'password-hint' }}" @error('password') aria-invalid="true" @enderror>
                    <small class="field-hint" id="password-hint">Biarkan kosong untuk mempertahankan password saat ini.</small>
                    @error('password')<small class="field-error" id="password-error">{{ $message }}</small>@enderror
                </div>
                <div class="form-field">
                    <label for="password_confirmation">Konfirmasi password baru</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" minlength="8" autocomplete="new-password">
                </div>
            </div>
            <div class="user-form-actions"><a class="button button-secondary" href="{{ route('admin.users.index') }}">Batal</a><button class="button button-primary" type="submit">Simpan perubahan</button></div>
        </form>
    </section>
@endsection
