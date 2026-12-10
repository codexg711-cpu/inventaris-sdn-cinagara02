@extends('layouts.dashboard')

@section('title', 'Manajemen Pengembalian')

@section('content')
    <div class="page-heading user-page-heading">
        <div><span class="eyebrow">TRANSAKSI</span><h1>{{ $role === 'guru' ? 'Status Pengembalian' : ($role === 'kepsek' ? 'Monitoring Pengembalian' : 'Manajemen Pengembalian') }}</h1><p>{{ $role === 'admin' ? 'Proses unit yang kembali dan tinjau riwayat penerimaan.' : 'Pantau status unit dan riwayat pengembalian barang.' }}</p></div>
    </div>

    @if (session('success'))<div class="management-alert alert-success" role="status">{{ session('success') }}</div>@endif
    @if (session('error'))<div class="management-alert alert-error" role="alert">{{ session('error') }}</div>@endif

    <section class="management-panel return-loans-panel">
        <div class="management-panel-heading"><div><h2>{{ $role === 'admin' ? 'Peminjaman yang masih berjalan' : 'Status unit dalam peminjaman' }}</h2><p>{{ number_format($loans->total()) }} transaksi</p></div></div>
        <form class="user-filters return-filters" method="GET" action="{{ route('returns.index') }}">
            <label class="search-box"><span class="search-symbol" aria-hidden="true">⌕</span><input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Cari kode peminjaman atau nama peminjam..." aria-label="Cari peminjaman atau pengembalian"></label>
            <div class="filter-actions"><button class="button button-secondary" type="submit">Cari</button>@if (($filters['search'] ?? '') !== '')<a class="clear-filter-link" href="{{ route('returns.index') }}">Reset</a>@endif</div>
        </form>
        <div class="table-scroll">
            <table class="user-table return-loan-table">
                <thead><tr><th scope="col">Kode peminjaman</th>@if ($role !== 'guru')<th scope="col">Peminjam</th>@endif<th scope="col">Rencana kembali</th><th scope="col">Unit kembali</th><th scope="col">Status</th><th scope="col" class="actions-heading">Aksi</th></tr></thead>
                <tbody>
                    @forelse ($loans as $loan)
                        <tr>
                            <td class="loan-code-cell">{{ $loan->loan_code }}</td>
                            @if ($role !== 'guru')<td>{{ $loan->borrower->name }}</td>@endif
                            <td class="date-cell">{{ $loan->planned_return_date?->format('d/m/Y') ?? '—' }}</td>
                            <td><span class="item-count-badge">{{ number_format($loan->returned_details_count) }} / {{ number_format($loan->details_count) }} <small>unit</small></span></td>
                            <td><span class="loan-status-badge loan-status-{{ $loan->status }}">{{ ['menunggu' => 'Menunggu', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak', 'berjalan' => 'Berjalan', 'selesai' => 'Selesai'][$loan->status] }}</span></td>
                            <td class="user-actions">
                                @if ($role === 'admin' && $loan->status === 'berjalan')<a class="action-link" href="{{ route('admin.returns.create', $loan) }}">Catat kembali</a>@else<a class="action-link" href="{{ route('loans.show', $loan) }}">Detail pinjaman</a>@endif
                            </td>
                        </tr>
                        <tr class="return-loan-units-row"><td colspan="{{ $role === 'guru' ? 5 : 6 }}"><div class="return-unit-status-list">
                            @foreach ($loan->details as $detail)
                                <div class="return-unit-status"><span><strong>{{ $detail->item->inventory_code }}</strong> · {{ $detail->item->name }}</span>@if ($detail->returnDetail)<a href="{{ route('returns.show', $detail->returnDetail->itemReturn) }}">Dikembalikan {{ $detail->returnDetail->itemReturn->returned_at?->format('d/m/Y H:i') }}</a>@else<span class="unit-not-returned">Belum dikembalikan</span>@endif</div>
                            @endforeach
                        </div></td></tr>
                    @empty
                        <tr><td class="empty-users" colspan="{{ $role === 'guru' ? 5 : 6 }}"><strong>Tidak ada transaksi peminjaman</strong><span>Transaksi yang sesuai pencarian akan tampil di sini.</span></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($loans->hasPages())<div class="user-pagination">{{ $loans->links() }}</div>@endif
    </section>

    <section class="management-panel return-history-panel">
        <div class="management-panel-heading"><div><h2>Riwayat transaksi pengembalian</h2><p>{{ number_format($returns->total()) }} transaksi pengembalian</p></div></div>
        <div class="table-scroll">
            <table class="user-table return-history-table">
                <thead><tr><th scope="col">Kode pengembalian</th><th scope="col">Kode peminjaman</th>@if ($role !== 'guru')<th scope="col">Peminjam</th>@endif<th scope="col">Diterima oleh</th><th scope="col">Waktu kembali</th><th scope="col">Jumlah unit</th><th scope="col" class="actions-heading">Aksi</th></tr></thead>
                <tbody>
                    @forelse ($returns as $record)
                        <tr><td class="loan-code-cell">{{ $record->return_code }}</td><td>{{ $record->loan->loan_code }}</td>@if ($role !== 'guru')<td>{{ $record->loan->borrower->name }}</td>@endif<td>{{ $record->receiver->name }}</td><td class="date-cell">{{ $record->returned_at?->format('d/m/Y H:i') }}</td><td><span class="item-count-badge">{{ number_format($record->details_count) }} <small>unit</small></span></td><td class="user-actions"><a class="action-link" href="{{ route('returns.show', $record) }}">Detail</a></td></tr>
                    @empty
                        <tr><td class="empty-users" colspan="{{ $role === 'guru' ? 6 : 7 }}"><strong>Belum ada riwayat pengembalian</strong><span>Transaksi pengembalian akan muncul di sini.</span></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($returns->hasPages())<div class="user-pagination">{{ $returns->links() }}</div>@endif
    </section>
@endsection
