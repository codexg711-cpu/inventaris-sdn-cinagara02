@extends('layouts.dashboard')

@section('title', 'Kategori Barang')

@section('content')
    <div class="page-heading user-page-heading">
        <div><span class="eyebrow">DATA MASTER</span><h1>Kategori Barang</h1><p>Kelompokkan inventaris sekolah agar data lebih mudah ditata.</p></div>
        @if ($role === 'admin')
            <div class="category-heading-actions">
                <a class="button button-secondary" href="{{ route('admin.categories.import.template') }}">Unduh template Excel</a>
                <a class="button button-secondary" href="#import-kategori">Import Excel</a>
                <a class="button button-primary add-user-button" href="{{ route('admin.categories.create') }}"><span aria-hidden="true">＋</span> Tambah kategori</a>
            </div>
        @endif
    </div>

    @if (session('success'))
        <div class="management-alert alert-success" role="status">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="management-alert alert-error" role="alert">{{ session('error') }}</div>
    @endif

    @if ($role === 'admin')
        <section class="management-panel category-import-panel" id="import-kategori" aria-labelledby="import-kategori-heading">
            <div class="management-panel-heading"><div><h2 id="import-kategori-heading">Import kategori dari Excel</h2><p>Gunakan kolom nama_kategori dan deskripsi. Maksimal 500 baris, file sampai 5 MB.</p></div></div>
            <form class="category-import-form" method="POST" action="{{ route('admin.categories.import.preview') }}" enctype="multipart/form-data">
                @csrf
                <label class="category-file-field" for="category-import-file">Pilih file Excel (.xlsx, .xls, .csv)</label>
                <input id="category-import-file" name="file" type="file" accept=".xlsx,.xls,.csv" required aria-describedby="category-file-help">
                <small id="category-file-help" class="field-hint">Pastikan baris pertama berisi header sesuai template.</small>
                @error('file')<small class="field-error">{{ $message }}</small>@enderror
                <button class="button button-primary" type="submit">Pratinjau data</button>
            </form>
        </section>
    @endif

    <section class="management-panel">
        <div class="management-panel-heading">
            <div><h2>Daftar kategori</h2><p>{{ $categories->total() }} kategori terdaftar</p></div>
        </div>

        <form class="user-filters category-filters" method="GET" action="{{ route('categories.index') }}">
            <label class="search-box">
                <span class="search-symbol" aria-hidden="true">⌕</span>
                <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Cari nama kategori..." aria-label="Cari nama kategori">
            </label>
            <div class="filter-actions">
                <button class="button button-secondary" type="submit">Cari kategori</button>
                @if (($filters['search'] ?? '') !== '')
                    <a class="clear-filter-link" href="{{ route('categories.index') }}">Hapus pencarian</a>
                @endif
            </div>
        </form>

        <div class="table-scroll">
            <table class="user-table category-table {{ $role === 'admin' ? '' : 'category-table-readonly' }}">
                <colgroup>
                    <col class="column-category-name">
                    <col class="column-category-description">
                    <col class="column-item-count">
                    @if ($role === 'admin')<col class="column-category-actions">@endif
                </colgroup>
                <thead>
                    <tr>
                        <th scope="col">Nama kategori</th>
                        <th scope="col">Deskripsi</th>
                        <th scope="col">Jumlah barang</th>
                        @if ($role === 'admin')<th scope="col" class="actions-heading">Aksi</th>@endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($categories as $category)
                        <tr>
                            <td><div class="category-name-cell"><span class="category-symbol" aria-hidden="true">▦</span><strong>{{ $category->name }}</strong></div></td>
                            <td class="category-description">
                                @if ($category->description)
                                    <span title="{{ $category->description }}">{{ \Illuminate\Support\Str::limit($category->description, 100) }}</span>
                                @else
                                    <span class="category-description-empty">Belum ada deskripsi</span>
                                @endif
                            </td>
                            <td><span class="item-count-badge">{{ number_format($category->items_count) }} <small>barang</small></span></td>
                            @if ($role === 'admin')
                                <td class="user-actions"><div class="action-buttons">
                                    <a class="action-link" href="{{ route('admin.categories.edit', $category) }}">Edit</a>
                                    <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" data-confirm-message="Hapus kategori {{ $category->name }}?" onsubmit="return confirm(this.dataset.confirmMessage);">
                                        @csrf
                                        @method('DELETE')
                                        <button class="action-delete" type="submit">Hapus</button>
                                    </form>
                                </div></td>
                            @endif
                        </tr>
                    @empty
                        <tr><td class="empty-users" colspan="{{ $role === 'admin' ? 4 : 3 }}"><span class="empty-icon">⌕</span><strong>Kategori tidak ditemukan</strong><span>Coba ubah kata pencarian.</span></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($categories->hasPages())
            <div class="user-pagination">{{ $categories->links() }}</div>
        @endif
    </section>
@endsection
