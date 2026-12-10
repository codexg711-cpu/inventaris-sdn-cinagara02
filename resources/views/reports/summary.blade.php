@extends('layouts.dashboard')

@section('title', $reportTitle)

@section('content')
    <div class="report-heading print-heading"><div><span class="eyebrow">RINGKASAN DATA</span><h1>{{ $reportTitle }}</h1><p>SDN Cinagara 02 · {{ $periodLabel }}</p></div><div class="report-heading-meta"><span>{{ number_format($totalUnits) }} unit</span><small>Tanggal cetak {{ now()->format('d/m/Y H:i') }}</small></div></div>
    @include('reports._toolbar', ['reportSlug' => 'summary'])

    @if (! $printMode)
        <section class="management-panel report-filter-panel no-print">
            <form class="user-filters report-summary-filter-grid" method="GET" action="{{ route('reports.summary') }}">
                <select class="role-filter" name="category_id" aria-label="Kategori"><option value="">Semua kategori</option>@foreach ($categories as $category)<option value="{{ $category->id }}" @selected((string) ($filters['category_id'] ?? '') === (string) $category->id)>{{ $category->name }}</option>@endforeach</select>
                <select class="role-filter" name="location_id" aria-label="Lokasi"><option value="">Semua lokasi</option>@foreach ($locations as $location)<option value="{{ $location->id }}" @selected((string) ($filters['location_id'] ?? '') === (string) $location->id)>{{ $location->name }}</option>@endforeach</select>
                <select class="role-filter" name="condition" aria-label="Kondisi"><option value="">Semua kondisi</option>@foreach (['baik' => 'Baik', 'rusak_ringan' => 'Rusak ringan', 'rusak_berat' => 'Rusak berat'] as $key => $label)<option value="{{ $key }}" @selected(($filters['condition'] ?? '') === $key)>{{ $label }}</option>@endforeach</select>
                <select class="role-filter" name="status" aria-label="Status"><option value="">Semua status</option>@foreach (['tersedia' => 'Tersedia', 'dipinjam' => 'Dipinjam', 'pemeliharaan' => 'Pemeliharaan', 'tidak_aktif' => 'Tidak aktif'] as $key => $label)<option value="{{ $key }}" @selected(($filters['status'] ?? '') === $key)>{{ $label }}</option>@endforeach</select>
                <div class="filter-actions"><button class="button button-secondary" type="submit">Terapkan filter</button>@if (count(array_filter($filters, fn ($value) => $value !== null && $value !== '')))<a class="clear-filter-link" href="{{ route('reports.summary') }}">Reset</a>@endif</div>
            </form>
        </section>
    @endif

    <div class="report-total-card"><span>Total unit sesuai filter</span><strong>{{ number_format($totalUnits) }}</strong><small>Satu record pada tabel items dihitung sebagai satu unit.</small></div>
    <div class="report-summary-grid">
        @foreach ([['Kategori', $byCategory], ['Lokasi', $byLocation], ['Kondisi', $byCondition], ['Status', $byStatus]] as [$title, $groups])
            <section class="management-panel summary-panel"><div class="management-panel-heading"><div><h2>Jumlah menurut {{ strtolower($title) }}</h2></div></div><div class="summary-list">
                @forelse ($groups as $group)<div><span>{{ $title === 'Kondisi' ? ['baik' => 'Baik', 'rusak_ringan' => 'Rusak ringan', 'rusak_berat' => 'Rusak berat'][$group->label] : ($title === 'Status' ? ['tersedia' => 'Tersedia', 'dipinjam' => 'Dipinjam', 'pemeliharaan' => 'Pemeliharaan', 'tidak_aktif' => 'Tidak aktif'][$group->label] : $group->label) }}</span><strong>{{ number_format($group->total) }}</strong></div>@empty<div class="summary-empty">Tidak ada unit sesuai filter.</div>@endforelse
            </div></section>
        @endforeach
    </div>
@endsection
