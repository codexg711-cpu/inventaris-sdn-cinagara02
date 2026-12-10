@extends('layouts.dashboard')

@section('title', 'Dashboard Kepala Sekolah')

@section('content')
    <div class="page-heading">
        <div><span class="eyebrow">PANEL PEMANTAUAN</span><h1>Dashboard Kepala Sekolah</h1><p>Selamat datang, {{ auth()->user()->name }}. Pantau kondisi inventaris dan aktivitas sekolah.</p></div>
        <span class="role-badge"><span class="status-dot"></span> Kepala Sekolah</span>
    </div>
    <div class="welcome-banner welcome-principal">
        <div><span class="banner-kicker">RINGKASAN SEKOLAH</span><h2>Pantauan inventaris terpusat.</h2><p>Akses ringkasan aset serta monitoring peminjaman dan pengembalian.</p></div>
        <div class="banner-art" aria-hidden="true"><span>◫</span><i></i><b></b></div>
    </div>
    <div class="section-heading"><div><h2>Pemantauan</h2><p>Fitur akan tersedia secara bertahap.</p></div></div>
    <div class="module-grid module-grid-four">
        @foreach (['Data inventaris' => 'Lihat data aset sekolah.', 'Monitoring peminjaman' => 'Pantau transaksi peminjaman barang.', 'Monitoring pengembalian' => 'Pantau transaksi pengembalian barang.', 'Laporan' => 'Tinjau ringkasan inventaris sekolah.'] as $title => $description)
            @if ($title === 'Data inventaris')
                <a class="module-card module-card-link" href="{{ route('items.index') }}"><span class="module-icon">{{ mb_substr($title, 0, 1) }}</span><h3>{{ $title }}</h3><p>{{ $description }}</p><span class="module-status">Buka inventaris <span aria-hidden="true">→</span></span></a>
            @elseif ($title === 'Monitoring peminjaman')
                <a class="module-card module-card-link" href="{{ route('loans.index') }}"><span class="module-icon">{{ mb_substr($title, 0, 1) }}</span><h3>{{ $title }}</h3><p>{{ $description }}</p><span class="module-status">Buka monitoring <span aria-hidden="true">→</span></span></a>
            @elseif ($title === 'Monitoring pengembalian')
                <a class="module-card module-card-link" href="{{ route('returns.index') }}"><span class="module-icon">{{ mb_substr($title, 0, 1) }}</span><h3>{{ $title }}</h3><p>{{ $description }}</p><span class="module-status">Buka monitoring <span aria-hidden="true">→</span></span></a>
            @elseif ($title === 'Laporan')
                <a class="module-card module-card-link" href="{{ route('reports.index') }}"><span class="module-icon">{{ mb_substr($title, 0, 1) }}</span><h3>{{ $title }}</h3><p>{{ $description }}</p><span class="module-status">Buka laporan <span aria-hidden="true">→</span></span></a>
            @else
                <article class="module-card"><span class="module-icon">{{ mb_substr($title, 0, 1) }}</span><h3>{{ $title }}</h3><p>{{ $description }}</p><span class="module-status">Segera tersedia</span></article>
            @endif
        @endforeach
    </div>
@endsection
