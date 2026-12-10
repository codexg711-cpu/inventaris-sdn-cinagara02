@extends('layouts.dashboard')

@section('title', $reportTitle)

@section('content')
    <div class="report-heading print-heading"><div><span class="eyebrow">LAPORAN INVENTARIS</span><h1>{{ $reportTitle }}</h1><p>SDN Cinagara 02 · {{ $periodLabel }}</p></div><div class="report-heading-meta"><span>{{ number_format($rows instanceof \Illuminate\Pagination\LengthAwarePaginator ? $rows->total() : $rows->count()) }} unit</span><small>Tanggal cetak {{ now()->format('d/m/Y H:i') }}</small></div></div>
    @include('reports._toolbar', ['reportSlug' => 'inventory'])

    @if (! $printMode)
        <section class="management-panel report-filter-panel no-print">
            <form class="user-filters report-filter-grid" method="GET" action="{{ route('reports.inventory') }}">
                <label class="search-box"><span class="search-symbol" aria-hidden="true">⌕</span><input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Cari kode atau nama barang..." aria-label="Cari inventaris"></label>
                <select class="role-filter" name="category_id" aria-label="Kategori"><option value="">Semua kategori</option>@foreach ($categories as $category)<option value="{{ $category->id }}" @selected((string) ($filters['category_id'] ?? '') === (string) $category->id)>{{ $category->name }}</option>@endforeach</select>
                <select class="role-filter" name="location_id" aria-label="Lokasi"><option value="">Semua lokasi</option>@foreach ($locations as $location)<option value="{{ $location->id }}" @selected((string) ($filters['location_id'] ?? '') === (string) $location->id)>{{ $location->name }}</option>@endforeach</select>
                <select class="role-filter" name="condition" aria-label="Kondisi"><option value="">Semua kondisi</option>@foreach (['baik' => 'Baik', 'rusak_ringan' => 'Rusak ringan', 'rusak_berat' => 'Rusak berat'] as $key => $label)<option value="{{ $key }}" @selected(($filters['condition'] ?? '') === $key)>{{ $label }}</option>@endforeach</select>
                <select class="role-filter" name="status" aria-label="Status"><option value="">Semua status</option>@foreach (['tersedia' => 'Tersedia', 'dipinjam' => 'Dipinjam', 'pemeliharaan' => 'Pemeliharaan', 'tidak_aktif' => 'Tidak aktif'] as $key => $label)<option value="{{ $key }}" @selected(($filters['status'] ?? '') === $key)>{{ $label }}</option>@endforeach</select>
                <label class="report-date-filter"><span>Diperoleh dari</span><input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}"></label>
                <label class="report-date-filter"><span>Sampai</span><input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}"></label>
                <div class="filter-actions"><button class="button button-secondary" type="submit">Terapkan filter</button>@if (count(array_filter($filters, fn ($value) => $value !== null && $value !== '')))<a class="clear-filter-link" href="{{ route('reports.inventory') }}">Reset</a>@endif</div>
            </form>
        </section>
    @endif

    <section class="management-panel report-table-panel">
        <div class="management-panel-heading"><div><h2>Daftar unit barang</h2><p>Satu baris mewakili satu record barang.</p></div></div>
        <div class="table-scroll"><table class="user-table report-inventory-table">
            <thead><tr><th>Kode inventaris</th><th>Nama barang</th><th>Kategori</th><th>Lokasi</th><th>Merek</th><th>Perolehan</th><th>Kondisi</th><th>Status</th></tr></thead>
            <tbody>
                @forelse ($rows as $item)
                    <tr><td class="report-code">{{ $item->inventory_code }}</td><td>{{ $item->name }}</td><td>{{ $item->category->name }}</td><td>{{ $item->location->name }}</td><td>{{ $item->brand ?: '—' }}</td><td class="date-cell">{{ $item->acquisition_date?->format('d/m/Y') ?? '—' }}</td><td><span class="condition-badge condition-{{ $item->condition }}">{{ ['baik' => 'Baik', 'rusak_ringan' => 'Rusak ringan', 'rusak_berat' => 'Rusak berat'][$item->condition] }}</span></td><td><span class="status-badge status-{{ $item->status }}">{{ ['tersedia' => 'Tersedia', 'dipinjam' => 'Dipinjam', 'pemeliharaan' => 'Pemeliharaan', 'tidak_aktif' => 'Tidak aktif'][$item->status] }}</span></td></tr>
                @empty
                    <tr><td class="empty-users" colspan="8"><strong>Data inventaris tidak ditemukan</strong><span>Ubah pencarian atau filter untuk melihat data lain.</span></td></tr>
                @endforelse
            </tbody>
        </table></div>
        @if (! $printMode && $rows->hasPages())<div class="user-pagination">{{ $rows->links() }}</div>@endif
    </section>
@endsection
