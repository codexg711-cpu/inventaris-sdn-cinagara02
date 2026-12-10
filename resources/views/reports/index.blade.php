@extends('layouts.dashboard')

@section('title', 'Manajemen Laporan')

@section('content')
    <div class="page-heading"><div><span class="eyebrow">PUSAT INFORMASI</span><h1>Manajemen Laporan</h1><p>{{ $role === 'guru' ? 'Lihat inventaris dan riwayat transaksi yang berkaitan dengan akun Anda.' : 'Pilih laporan inventaris dan transaksi yang ingin ditinjau.' }}</p></div><span class="role-badge"><span class="status-dot"></span>{{ $roleLabel }}</span></div>
    <div class="report-card-grid">
        @foreach ($reports as $report)
            <a class="report-card" href="{{ route('reports.'.$report['key']) }}">
                <span class="report-card-icon" aria-hidden="true">{{ mb_substr($report['title'], 0, 1) }}</span>
                <h2>{{ $report['title'] }}</h2>
                <p>{{ $report['description'] }}</p>
                <span class="report-card-action">Buka laporan <span aria-hidden="true">→</span></span>
            </a>
        @endforeach
    </div>
@endsection
