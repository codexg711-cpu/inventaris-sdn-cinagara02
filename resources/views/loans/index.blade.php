@extends('layouts.dashboard')

@section('title', 'Peminjaman Barang')

@section('content')
    <div class="page-heading user-page-heading">
        <div><span class="eyebrow">TRANSAKSI</span><h1>{{ $role === 'guru' ? 'Riwayat Peminjaman' : ($role === 'kepsek' ? 'Monitoring Peminjaman' : 'Pengajuan Peminjaman') }}</h1><p>{{ $role === 'guru' ? 'Pantau status dan riwayat pengajuan Anda.' : 'Pantau seluruh transaksi peminjaman barang.' }}</p></div>
        @if ($role === 'guru')<a class="button button-primary add-user-button" href="{{ route('loans.create') }}">＋ Ajukan peminjaman</a>@endif
    </div>

    @if (session('success'))<div class="management-alert alert-success" role="status">{{ session('success') }}</div>@endif
    @if (session('error'))<div class="management-alert alert-error" role="alert">{{ session('error') }}</div>@endif

    <section class="management-panel">
        <div class="management-panel-heading"><div><h2>Daftar transaksi</h2><p>{{ number_format($loans->total()) }} transaksi ditemukan</p></div></div>
        <form class="user-filters loan-filters" method="GET" action="{{ route('loans.index') }}">
            <label class="search-box"><span class="search-symbol" aria-hidden="true">⌕</span><input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Cari kode transaksi{{ $role === 'guru' ? '' : ' atau peminjam' }}..." aria-label="Cari transaksi"></label>
            <select class="role-filter" name="status" aria-label="Filter status">
                <option value="">Semua status</option>
                @foreach (['menunggu' => 'Menunggu', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak', 'berjalan' => 'Berjalan', 'selesai' => 'Selesai'] as $value => $label)<option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>@endforeach
            </select>
            <div class="filter-actions"><button class="button button-secondary" type="submit">Terapkan</button>@if (($filters['search'] ?? '') !== '' || ($filters['status'] ?? '') !== '')<a class="clear-filter-link" href="{{ route('loans.index') }}">Reset</a>@endif</div>
        </form>

        <div class="table-scroll">
            <table class="user-table loan-table {{ $role === 'guru' ? 'loan-table-teacher' : '' }}">
                <thead><tr><th scope="col">Kode transaksi</th>@if ($role !== 'guru')<th scope="col">Peminjam</th>@endif<th scope="col">Tanggal pengajuan</th><th scope="col">Rencana pinjam</th><th scope="col">Rencana kembali</th><th scope="col">Jumlah unit</th><th scope="col">Status</th><th scope="col" class="actions-heading">Aksi</th></tr></thead>
                <tbody>
                    @forelse ($loans as $loan)
                        <tr>
                            <td class="loan-code-cell">{{ $loan->loan_code }}</td>
                            @if ($role !== 'guru')<td>{{ $loan->borrower->name }}</td>@endif
                            <td class="date-cell">{{ $loan->requested_at?->format('d/m/Y H:i') }}</td>
                            <td class="date-cell">{{ $loan->planned_loan_date?->format('d/m/Y') ?? '—' }}</td>
                            <td class="date-cell">{{ $loan->planned_return_date?->format('d/m/Y') ?? '—' }}</td>
                            <td><span class="item-count-badge">{{ number_format($loan->details_count) }} <small>unit</small></span></td>
                            <td><span class="loan-status-badge loan-status-{{ $loan->status }}">{{ ['menunggu' => 'Menunggu', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak', 'berjalan' => 'Berjalan', 'selesai' => 'Selesai'][$loan->status] }}</span></td>
                            <td class="user-actions"><a class="action-link" href="{{ route('loans.show', $loan) }}">Detail</a></td>
                        </tr>
                    @empty
                        <tr><td class="empty-users" colspan="{{ $role === 'guru' ? 7 : 8 }}"><strong>Belum ada transaksi peminjaman</strong><span>Transaksi akan tampil setelah pengajuan dibuat.</span></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($loans->hasPages())<div class="user-pagination">{{ $loans->links() }}</div>@endif
    </section>
@endsection
