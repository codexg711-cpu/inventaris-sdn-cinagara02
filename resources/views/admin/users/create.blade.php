@extends('layouts.dashboard')

@section('title', 'Tambah Pengguna')

@section('content')
    <div class="page-heading user-page-heading">
        <div><span class="eyebrow">PENGELOLAAN AKUN</span><h1>Tambah Pengguna</h1><p>Buat akun baru untuk pengguna aplikasi.</p></div>
        <a class="button button-secondary" href="{{ route('admin.users.index') }}">Kembali ke daftar</a>
    </div>

    <section class="management-panel user-form-panel">
        <div class="management-panel-heading"><div><h2>Informasi akun</h2><p>Isi data pengguna dan tentukan role aksesnya.</p></div></div>
        <form method="POST" action="{{ route('admin.users.store') }}" class="user-form">
            @csrf
            <div class="form-grid">
                <div class="form-field">
                    <label for="name">Nama lengkap <span>*</span></label>
                    <input id="name" name="name" value="{{ old('name') }}" maxlength="255" required autocomplete="name" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                    @error('name')<small class="field-error" id="name-error">{{ $message }}</small>@enderror
                </div>
                <div class="form-field">
                    <label for="email">Email <span>*</span></label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" maxlength="255" required autocomplete="email" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                    @error('email')<small class="field-error" id="email-error">{{ $message }}</small>@enderror
                </div>
                <div class="form-field">
                    <label for="role">Role <span>*</span></label>
                    <select id="role" name="role" required @error('role') aria-invalid="true" aria-describedby="role-error" @enderror>
                        <option value="">Pilih role</option>
                        @foreach ($roles as $value => $label)
                            <option value="{{ $value }}" @selected(old('role') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('role')<small class="field-error" id="role-error">{{ $message }}</small>@enderror
                </div>
                <div class="form-field">
                    <label for="password">Password <span>*</span></label>
                    <input id="password" type="password" name="password" minlength="8" required autocomplete="new-password" aria-describedby="{{ $errors->has('password') ? 'password-error' : 'password-hint' }}" @error('password') aria-invalid="true" @enderror>
                    <small class="field-hint" id="password-hint">Minimal 8 karakter.</small>
                    @error('password')<small class="field-error" id="password-error">{{ $message }}</small>@enderror
                </div>
                <div class="form-field">
                    <label for="password_confirmation">Konfirmasi password <span>*</span></label>
                    <input id="password_confirmation" type="password" name="password_confirmation" minlength="8" required autocomplete="new-password">
                </div>
            </div>
            <div class="user-form-actions"><a class="button button-secondary" href="{{ route('admin.users.index') }}">Batal</a><button class="button button-primary" type="submit">Simpan pengguna</button></div>
        </form>
    </section>
@endsection
