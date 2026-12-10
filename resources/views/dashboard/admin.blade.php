@extends('layouts.dashboard')

@section('title', 'Dashboard Admin')

@section('content')
    <div class="page-heading">
        <div><span class="eyebrow">RINGKASAN</span><h1>Dashboard Admin</h1><p>Selamat datang, {{ auth()->user()->name }}. Kelola data inventaris sekolah dari sini.</p></div>
        <span class="role-badge"><span class="status-dot"></span> Administrator</span>
    </div>
    <div class="welcome-banner welcome-admin">
        <div><span class="banner-kicker">PANEL ADMINISTRATOR</span><h2>Selamat bekerja.</h2><p>Kelola data utama dan pantau aktivitas inventaris SDN Cinagara 02.</p></div>
        <div class="banner-art" aria-hidden="true"><span>▤</span><i></i><b></b></div>
    </div>
    <div class="section-heading"><div><h2>Menu pengelolaan</h2><p>Fitur akan tersedia secara bertahap.</p></div></div>
    <div class="module-grid">
        @foreach (['Data pengguna' => 'Kelola akun dan hak akses pengguna.', 'Kategori barang' => 'Atur kelompok barang inventaris.', 'Lokasi barang' => 'Kelola lokasi penyimpanan barang.', 'Inventaris' => 'Lihat dan kelola aset sekolah.', 'Peminjaman' => 'Tinjau pengajuan peminjaman.', 'Pengembalian' => 'Catat barang yang dikembalikan.', 'Laporan' => 'Pantau ringkasan data inventaris.'] as $title => $description)
            @if ($title === 'Data pengguna')
                <a class="module-card module-card-link" href="{{ route('admin.users.index') }}"><span class="module-icon">{{ mb_substr($title, 0, 1) }}</span><h3>{{ $title }}</h3><p>{{ $description }}</p><span class="module-status">Buka pengelolaan <span aria-hidden="true">→</span></span></a>
            @elseif ($title === 'Kategori barang')
                <a class="module-card module-card-link" href="{{ route('categories.index') }}"><span class="module-icon">{{ mb_substr($title, 0, 1) }}</span><h3>{{ $title }}</h3><p>{{ $description }}</p><span class="module-status">Buka kategori <span aria-hidden="true">→</span></span></a>
            @elseif ($title === 'Lokasi barang')
                <a class="module-card module-card-link" href="{{ route('locations.index') }}"><span class="module-icon">{{ mb_substr($title, 0, 1) }}</span><h3>{{ $title }}</h3><p>{{ $description }}</p><span class="module-status">Buka lokasi <span aria-hidden="true">→</span></span></a>
            @elseif ($title === 'Inventaris')
                <a class="module-card module-card-link" href="{{ route('items.index') }}"><span class="module-icon">{{ mb_substr($title, 0, 1) }}</span><h3>{{ $title }}</h3><p>{{ $description }}</p><span class="module-status">Buka inventaris <span aria-hidden="true">→</span></span></a>
            @elseif ($title === 'Peminjaman')
                <a class="module-card module-card-link" href="{{ route('loans.index') }}"><span class="module-icon">{{ mb_substr($title, 0, 1) }}</span><h3>{{ $title }}</h3><p>{{ $description }}</p><span class="module-status">Buka transaksi <span aria-hidden="true">→</span></span></a>
            @elseif ($title === 'Pengembalian')
                <a class="module-card module-card-link" href="{{ route('returns.index') }}"><span class="module-icon">{{ mb_substr($title, 0, 1) }}</span><h3>{{ $title }}</h3><p>{{ $description }}</p><span class="module-status">Buka pengembalian <span aria-hidden="true">→</span></span></a>
            @elseif ($title === 'Laporan')
                <a class="module-card module-card-link" href="{{ route('reports.index') }}"><span class="module-icon">{{ mb_substr($title, 0, 1) }}</span><h3>{{ $title }}</h3><p>{{ $description }}</p><span class="module-status">Buka laporan <span aria-hidden="true">→</span></span></a>
            @else
                <article class="module-card"><span class="module-icon">{{ mb_substr($title, 0, 1) }}</span><h3>{{ $title }}</h3><p>{{ $description }}</p><span class="module-status">Segera tersedia</span></article>
            @endif
        @endforeach
    </div>
@endsection
