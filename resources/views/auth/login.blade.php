<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f4f7fb">
    <title>Masuk — Inventaris SDN Cinagara 02</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="auth-page">
    <main class="auth-shell">
        <section class="auth-intro" aria-label="Informasi aplikasi">
            <a class="brand-lockup" href="{{ route('login') }}" aria-label="Inventaris SDN Cinagara 02">
                <span class="brand-mark">02</span>
                <span class="brand-name">SDN Cinagara <strong>02</strong></span>
            </a>

            <div class="intro-copy">
                <span class="eyebrow">Sistem informasi sekolah</span>
                <h1>Semua aset sekolah, tercatat dengan baik.</h1>
                <p>Kelola inventaris dan pantau peminjaman barang sekolah melalui satu sistem yang tertata.</p>
            </div>

            <div class="intro-footer">
                <span class="status-dot"></span>
                <span>Portal internal SDN Cinagara 02</span>
            </div>
        </section>

        <section class="login-panel" aria-labelledby="login-title">
            <div class="login-card">
                <div class="mobile-brand brand-lockup">
                    <span class="brand-mark">02</span>
                    <span class="brand-name">SDN Cinagara <strong>02</strong></span>
                </div>

                <div class="login-heading">
                    <span class="eyebrow">Selamat datang</span>
                    <h2 id="login-title">Masuk ke akun Anda</h2>
                    <p>Gunakan email dan kata sandi yang terdaftar.</p>
                </div>

                @if (session('status'))
                    <div class="notice notice-success" role="status">{{ session('status') }}</div>
                @endif

                @if ($errors->has('email') && !old('email'))
                    <div class="notice notice-error" role="alert">{{ $errors->first('email') }}</div>
                @endif

                <form method="POST" action="{{ route('login.store') }}" class="login-form">
                    @csrf

                    <div class="form-field">
                        <label for="email">Alamat email</label>
                        <input
                            id="email"
                            name="email"
                            type="email"
                            value="{{ old('email') }}"
                            autocomplete="username"
                            required
                            autofocus
                            placeholder="nama@sekolah.id"
                            @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                        >
                        @error('email')
                            <span class="field-error" id="email-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-field">
                        <div class="label-row">
                            <label for="password">Kata sandi</label>
                        </div>
                        <input
                            id="password"
                            name="password"
                            type="password"
                            autocomplete="current-password"
                            required
                            placeholder="Masukkan kata sandi"
                            @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                        >
                        @error('password')
                            <span class="field-error" id="password-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <label class="remember-option" for="remember">
                        <input id="remember" name="remember" type="checkbox" value="1">
                        <span>Ingat saya di perangkat ini</span>
                    </label>

                    <button class="button button-primary button-full" type="submit">
                        <span>Masuk</span>
                        <span aria-hidden="true">→</span>
                    </button>
                </form>

                <p class="login-footnote">Akses hanya untuk pengguna yang telah terdaftar oleh administrator.</p>
            </div>
            <footer class="panel-footer">© {{ date('Y') }} SDN Cinagara 02 <span>•</span> Sistem Inventaris</footer>
        </section>
    </main>
</body>
</html>
