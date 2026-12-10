@extends('layouts.dashboard')

@section('title', 'Ajukan Peminjaman')

@section('content')
    <div class="page-heading user-page-heading"><div><span class="eyebrow">PENGAJUAN BARU</span><h1>Ajukan Peminjaman</h1><p>Pilih satu atau beberapa unit yang tersedia dan lengkapi rencana peminjaman.</p></div><a class="button button-secondary" href="{{ route('loans.index') }}">Riwayat saya</a></div>

    @if ($errors->any())<div class="management-alert alert-error" role="alert"><strong>Periksa kembali pengajuan Anda.</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

    <section class="management-panel loan-available-panel">
        <div class="management-panel-heading"><div><h2>Barang tersedia</h2><p>{{ number_format($items->count()) }} unit sesuai pencarian dan filter saat ini.</p></div></div>
        <form class="user-filters loan-item-filters" method="GET" action="{{ route('loans.create') }}">
            <label class="search-box"><span class="search-symbol" aria-hidden="true">⌕</span><input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Cari kode atau nama barang..." aria-label="Cari barang tersedia"></label>
            <select class="role-filter" name="category_id" aria-label="Filter kategori"><option value="">Semua kategori</option>@foreach ($categories as $category)<option value="{{ $category->id }}" @selected((string) ($filters['category_id'] ?? '') === (string) $category->id)>{{ $category->name }}</option>@endforeach</select>
            <select class="role-filter" name="location_id" aria-label="Filter lokasi"><option value="">Semua lokasi</option>@foreach ($locations as $location)<option value="{{ $location->id }}" @selected((string) ($filters['location_id'] ?? '') === (string) $location->id)>{{ $location->name }}</option>@endforeach</select>
            <div class="filter-actions"><button class="button button-secondary" type="submit">Terapkan</button>@if (count(array_filter($filters, fn ($value) => $value !== null && $value !== '')))<a class="clear-filter-link" href="{{ route('loans.create') }}">Reset</a>@endif</div>
        </form>

        <form method="POST" action="{{ route('loans.store') }}" class="loan-request-form">
            @csrf
            @php($selectedItemIds = is_array(old('item_ids')) ? array_map('strval', old('item_ids')) : [])
            <div class="table-scroll loan-select-table-wrap">
                <table class="user-table loan-select-table">
                    <thead><tr><th scope="col">Pilih</th><th scope="col">Kode barang</th><th scope="col">Nama barang</th><th scope="col">Kategori</th><th scope="col">Lokasi</th><th scope="col">Kondisi</th></tr></thead>
                    <tbody>
                        @forelse ($items as $item)
                            <tr>
                                <td><input class="loan-item-checkbox" type="checkbox" name="item_ids[]" value="{{ $item->id }}" @checked(in_array((string) $item->id, $selectedItemIds, true)) aria-label="Pilih {{ $item->inventory_code }}"></td>
                                <td class="loan-code-cell">{{ $item->inventory_code }}</td><td><strong>{{ $item->name }}</strong>@if ($item->brand)<small class="item-brand">{{ $item->brand }}</small>@endif</td><td>{{ $item->category->name }}</td><td>{{ $item->location->name }}</td>
                                <td><span class="condition-badge condition-{{ $item->condition }}">{{ ['baik' => 'Baik', 'rusak_ringan' => 'Rusak ringan', 'rusak_berat' => 'Rusak berat'][$item->condition] }}</span></td>
                            </tr>
                        @empty
                            <tr><td class="empty-users" colspan="6"><strong>Tidak ada barang tersedia</strong><span>Coba ubah kata pencarian atau filter.</span></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="loan-request-fields">
                <div class="form-field"><label for="planned_loan_date">Tanggal rencana peminjaman <span>*</span></label><input id="planned_loan_date" name="planned_loan_date" type="date" min="{{ now()->toDateString() }}" value="{{ old('planned_loan_date', now()->toDateString()) }}" required></div>
                <div class="form-field"><label for="planned_return_date">Tanggal rencana pengembalian <span>*</span></label><input id="planned_return_date" name="planned_return_date" type="date" min="{{ old('planned_loan_date', now()->toDateString()) }}" value="{{ old('planned_return_date') }}" required></div>
                <div class="form-field loan-purpose-field"><label for="purpose">Tujuan peminjaman <span>*</span></label><textarea id="purpose" name="purpose" rows="4" maxlength="5000" required>{{ old('purpose') }}</textarea></div>
                <div class="loan-submit-row"><p>Barang baru berstatus dipinjam setelah diserahkan oleh Admin.</p><button class="button button-primary" type="submit" @disabled($items->isEmpty())>Kirim pengajuan</button></div>
            </div>
        </form>
    </section>
@endsection
