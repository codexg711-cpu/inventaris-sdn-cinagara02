@extends('layouts.dashboard')

@section('title', 'Profil Pengguna')

@section('content')
    <div class="page-heading">
        <div><span class="eyebrow">AKUN SAYA</span><h1>Profil Pengguna</h1><p>Informasi akun yang sedang digunakan.</p></div>
        <span class="role-badge"><span class="status-dot"></span> {{ $roleLabel }}</span>
    </div>

    <section class="management-panel profile-panel">
        <div class="profile-identity">
            <span class="profile-avatar">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
            <div><span class="eyebrow">PENGGUNA AKTIF</span><h2>{{ $user->name }}</h2><p>{{ $roleLabel }}</p></div>
        </div>
        <dl class="profile-details">
            <div><dt>Nama lengkap</dt><dd>{{ $user->name }}</dd></div>
            <div><dt>Alamat email</dt><dd>{{ $user->email }}</dd></div>
            <div><dt>Role akses</dt><dd><span class="role-tag role-{{ $user->role }}">{{ $roleLabel }}</span></dd></div>
        </dl>
        <div class="profile-actions"><a class="button button-secondary" href="{{ route('dashboard') }}">Kembali ke dashboard</a></div>
    </section>
@endsection
