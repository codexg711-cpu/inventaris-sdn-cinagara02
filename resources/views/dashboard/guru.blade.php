@extends('layouts.dashboard')

@section('title', 'Dashboard Guru')

@section('content')
    <div class="page-heading">
        <div><span class="eyebrow">RUANG GURU</span><h1>Dashboard Guru</h1><p>Selamat datang, {{ auth()->user()->name }}. Akses inventaris dan pantau pengajuan Anda.</p></div>
        <span class="role-badge"><span class="status-dot"></span> Guru</span>
    </div>
    <div class="welcome-banner welcome-teacher">
        <div><span class="banner-kicker">PORTAL GURU</span><h2>Kebutuhan sekolah, lebih mudah.</h2><p>Temukan barang inventaris dan kelola pengajuan peminjaman Anda.</p></div>
        <div class="banner-art" aria-hidden="true"><span>⌕</span><i></i><b></b></div>
    </div>
    <div class="section-heading"><div><h2>Layanan untuk Anda</h2><p>Fitur akan tersedia secara bertahap.</p></div></div>
    <div class="module-grid module-grid-four">
        @foreach (['Data inventaris' => 'Jelajahi barang yang tersedia di sekolah.', 'Ajukan peminjaman' => 'Ajukan kebutuhan barang untuk kegiatan.', 'Riwayat peminjaman' => 'Lihat transaksi peminjaman Anda.', 'Status peminjaman' => 'Pantau perkembangan pengajuan Anda.', 'Riwayat pengembalian' => 'Pantau unit barang yang sudah dikembalikan.', 'Laporan' => 'Lihat inventaris dan riwayat transaksi Anda.'] as $title => $description)
            @if ($title === 'Data inventaris')
                <a class="module-card module-card-link" href="{{ route('items.index') }}"><span class="module-icon">{{ mb_substr($title, 0, 1) }}</span><h3>{{ $title }}</h3><p>{{ $description }}</p><span class="module-status">Buka inventaris <span aria-hidden="true">→</span></span></a>
            @elseif ($title === 'Ajukan peminjaman')
                <a class="module-card module-card-link" href="{{ route('loans.create') }}"><span class="module-icon">{{ mb_substr($title, 0, 1) }}</span><h3>{{ $title }}</h3><p>{{ $description }}</p><span class="module-status">Buat pengajuan <span aria-hidden="true">→</span></span></a>
            @elseif (in_array($title, ['Riwayat peminjaman', 'Status peminjaman'], true))
                <a class="module-card module-card-link" href="{{ route('loans.index') }}"><span class="module-icon">{{ mb_substr($title, 0, 1) }}</span><h3>{{ $title }}</h3><p>{{ $description }}</p><span class="module-status">Lihat pengajuan <span aria-hidden="true">→</span></span></a>
            @elseif ($title === 'Riwayat pengembalian')
                <a class="module-card module-card-link" href="{{ route('returns.index') }}"><span class="module-icon">{{ mb_substr($title, 0, 1) }}</span><h3>{{ $title }}</h3><p>{{ $description }}</p><span class="module-status">Lihat pengembalian <span aria-hidden="true">→</span></span></a>
            @elseif ($title === 'Laporan')
                <a class="module-card module-card-link" href="{{ route('reports.index') }}"><span class="module-icon">{{ mb_substr($title, 0, 1) }}</span><h3>{{ $title }}</h3><p>{{ $description }}</p><span class="module-status">Buka laporan <span aria-hidden="true">→</span></span></a>
            @else
                <article class="module-card"><span class="module-icon">{{ mb_substr($title, 0, 1) }}</span><h3>{{ $title }}</h3><p>{{ $description }}</p><span class="module-status">Segera tersedia</span></article>
            @endif
        @endforeach
    </div>
@endsection
