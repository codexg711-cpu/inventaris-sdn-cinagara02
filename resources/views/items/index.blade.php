@extends('layouts.dashboard')

@section('title', 'Data Inventaris')

@section('content')
    <div class="page-heading user-page-heading">
        <div><span class="eyebrow">DATA MASTER</span><h1>Data Inventaris</h1><p>Daftar unit barang inventaris SDN Cinagara 02.</p></div>
        @if ($role === 'admin')
            <a class="button button-primary add-user-button" href="{{ route('admin.items.create') }}"><span aria-hidden="true">＋</span> Tambah barang</a>
        @endif
    </div>

    @if (session('success'))<div class="management-alert alert-success" role="status">{{ session('success') }}</div>@endif
    @if (session('error'))<div class="management-alert alert-error" role="alert">{{ session('error') }}</div>@endif

    <section class="management-panel">
        <div class="management-panel-heading"><div><h2>Daftar barang</h2><p>{{ number_format($items->total()) }} unit inventaris</p></div></div>

        <form class="user-filters item-filters" method="GET" action="{{ route('items.index') }}">
            <label class="search-box">
                <span class="search-symbol" aria-hidden="true">⌕</span>
                <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Cari kode atau nama barang..." aria-label="Cari kode atau nama barang">
            </label>
            <select class="role-filter" name="category_id" aria-label="Filter kategori">
                <option value="">Semua kategori</option>
                @foreach ($categories as $category)<option value="{{ $category->id }}" @selected((string) ($filters['category_id'] ?? '') === (string) $category->id)>{{ $category->name }}</option>@endforeach
            </select>
            <select class="role-filter" name="location_id" aria-label="Filter lokasi">
                <option value="">Semua lokasi</option>
                @foreach ($locations as $location)<option value="{{ $location->id }}" @selected((string) ($filters['location_id'] ?? '') === (string) $location->id)>{{ $location->name }}</option>@endforeach
            </select>
            <select class="role-filter" name="condition" aria-label="Filter kondisi">
                <option value="">Semua kondisi</option>
                @foreach (['baik' => 'Baik', 'rusak_ringan' => 'Rusak ringan', 'rusak_berat' => 'Rusak berat'] as $value => $label)<option value="{{ $value }}" @selected(($filters['condition'] ?? '') === $value)>{{ $label }}</option>@endforeach
            </select>
            <div class="filter-actions">
                <button class="button button-secondary" type="submit">Terapkan</button>
                @if (count(array_filter($filters, fn ($value) => $value !== null && $value !== '')))
                    <a class="clear-filter-link" href="{{ route('items.index') }}">Reset</a>
                @endif
            </div>
        </form>

        <div class="table-scroll">
            <table class="user-table item-table {{ $role === 'admin' ? '' : 'item-table-readonly' }}">
                <colgroup>
                    <col class="item-column-code"><col class="item-column-name"><col class="item-column-category"><col class="item-column-location"><col class="item-column-condition"><col class="item-column-status"><col class="item-column-year"><col class="item-column-quantity">
                    @if ($role === 'admin')<col class="item-column-actions">@endif
                </colgroup>
                <thead><tr><th scope="col">Kode</th><th scope="col">Nama barang</th><th scope="col">Kategori</th><th scope="col">Lokasi</th><th scope="col">Kondisi</th><th scope="col">Status</th><th scope="col">Tahun</th><th scope="col">Unit sejenis</th>@if ($role === 'admin')<th scope="col" class="actions-heading">Aksi</th>@endif</tr></thead>
                <tbody>
                    @forelse ($items as $item)
                        <tr>
                            <td class="item-code-cell">{{ $item->inventory_code }}</td>
                            <td><a class="item-name-link" href="{{ route('items.show', $item) }}"><strong>{{ $item->name }}</strong></a>@if ($item->brand)<small class="item-brand">{{ $item->brand }}</small>@endif</td>
                            <td>{{ $item->category->name }}</td>
                            <td>{{ $item->location->name }}</td>
                            <td><span class="condition-badge condition-{{ $item->condition }}">{{ ['baik' => 'Baik', 'rusak_ringan' => 'Rusak ringan', 'rusak_berat' => 'Rusak berat'][$item->condition] }}</span></td>
                            <td><span class="status-badge status-{{ $item->status }}">{{ ['tersedia' => 'Tersedia', 'dipinjam' => 'Dipinjam', 'pemeliharaan' => 'Pemeliharaan', 'tidak_aktif' => 'Tidak aktif'][$item->status] }}</span></td>
                            <td class="date-cell">{{ $item->acquisition_date?->format('Y') ?? '—' }}</td>
                            <td><span class="item-count-badge">{{ number_format($item->similar_units_count) }} <small>unit</small></span></td>
                            @if ($role === 'admin')
                                <td class="user-actions"><div class="action-buttons">
                                    <a class="action-link" href="{{ route('items.show', $item) }}">Detail</a>
                                    <a class="action-link" href="{{ route('admin.items.edit', $item) }}">Edit</a>
                                    <form method="POST" action="{{ route('admin.items.destroy', $item) }}" data-confirm-message="Hapus barang {{ $item->inventory_code }} — {{ $item->name }}?" onsubmit="return confirm(this.dataset.confirmMessage);">
                                        @csrf @method('DELETE')
                                        <button class="action-delete" type="submit">Hapus</button>
                                    </form>
                                </div></td>
                            @endif
                        </tr>
                    @empty
                        <tr><td class="empty-users" colspan="{{ $role === 'admin' ? 9 : 8 }}"><span class="empty-icon">⌕</span><strong>Barang tidak ditemukan</strong><span>Coba ubah pencarian atau filter.</span></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($items->hasPages())<div class="user-pagination">{{ $items->links() }}</div>@endif
    </section>
@endsection
