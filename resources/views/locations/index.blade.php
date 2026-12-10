@extends('layouts.dashboard')

@section('title', 'Lokasi Barang')

@section('content')
    <div class="page-heading user-page-heading">
        <div><span class="eyebrow">DATA MASTER</span><h1>Lokasi Barang</h1><p>Kelola dan lihat lokasi penyimpanan barang inventaris.</p></div>
        @if ($role === 'admin')
            <a class="button button-primary add-user-button" href="{{ route('admin.locations.create') }}"><span aria-hidden="true">＋</span> Tambah lokasi</a>
        @endif
    </div>

    @if (session('success'))
        <div class="management-alert alert-success" role="status">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="management-alert alert-error" role="alert">{{ session('error') }}</div>
    @endif

    <section class="management-panel">
        <div class="management-panel-heading">
            <div><h2>Daftar lokasi</h2><p>{{ $locations->total() }} lokasi terdaftar</p></div>
        </div>

        <form class="user-filters location-filters" method="GET" action="{{ route('locations.index') }}">
            <label class="search-box">
                <span class="search-symbol" aria-hidden="true">⌕</span>
                <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Cari nama lokasi..." aria-label="Cari nama lokasi">
            </label>
            <div class="filter-actions">
                <button class="button button-secondary" type="submit">Cari lokasi</button>
                @if (($filters['search'] ?? '') !== '')
                    <a class="clear-filter-link" href="{{ route('locations.index') }}">Hapus pencarian</a>
                @endif
            </div>
        </form>

        <div class="table-scroll">
            <table class="user-table location-table {{ $role === 'admin' ? '' : 'location-table-readonly' }}">
                <colgroup>
                    <col class="column-location-name">
                    <col class="column-location-description">
                    <col class="column-location-count">
                    @if ($role === 'admin')<col class="column-location-actions">@endif
                </colgroup>
                <thead>
                    <tr>
                        <th scope="col">Nama lokasi</th>
                        <th scope="col">Keterangan</th>
                        <th scope="col">Jumlah barang</th>
                        @if ($role === 'admin')<th scope="col" class="actions-heading">Aksi</th>@endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($locations as $location)
                        <tr>
                            <td><div class="location-name-cell"><span class="location-symbol" aria-hidden="true">⌖</span><strong>{{ $location->name }}</strong></div></td>
                            <td class="location-description">
                                @if ($location->description)
                                    <span title="{{ $location->description }}">{{ \Illuminate\Support\Str::limit($location->description, 100) }}</span>
                                @else
                                    <span class="location-description-empty">Belum ada keterangan</span>
                                @endif
                            </td>
                            <td><span class="item-count-badge">{{ number_format($location->items_count) }} <small>barang</small></span></td>
                            @if ($role === 'admin')
                                <td class="user-actions"><div class="action-buttons">
                                    <a class="action-link" href="{{ route('admin.locations.edit', $location) }}">Edit</a>
                                    <form method="POST" action="{{ route('admin.locations.destroy', $location) }}" data-confirm-message="Hapus lokasi {{ $location->name }}?" onsubmit="return confirm(this.dataset.confirmMessage);">
                                        @csrf
                                        @method('DELETE')
                                        <button class="action-delete" type="submit">Hapus</button>
                                    </form>
                                </div></td>
                            @endif
                        </tr>
                    @empty
                        <tr><td class="empty-users" colspan="{{ $role === 'admin' ? 4 : 3 }}"><span class="empty-icon">⌕</span><strong>Lokasi tidak ditemukan</strong><span>Coba ubah kata pencarian.</span></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($locations->hasPages())
            <div class="user-pagination">{{ $locations->links() }}</div>
        @endif
    </section>
@endsection
