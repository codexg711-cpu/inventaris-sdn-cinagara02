@extends('layouts.dashboard')

@section('title', $reportTitle)

@section('content')
    <div class="report-heading print-heading"><div><span class="eyebrow">LAPORAN TRANSAKSI</span><h1>{{ $reportTitle }}</h1><p>SDN Cinagara 02 · {{ $periodLabel }}</p></div><div class="report-heading-meta"><span>{{ number_format($unitCount) }} unit · {{ number_format($transactionCount) }} transaksi</span><small>Tanggal cetak {{ now()->format('d/m/Y H:i') }}</small></div></div>
    @include('reports._toolbar', ['reportSlug' => 'loans'])

    @if (! $printMode)
        <section class="management-panel report-filter-panel no-print">
            <form class="user-filters report-loan-filter-grid" method="GET" action="{{ route('reports.loans') }}">
                <label class="search-box"><span class="search-symbol" aria-hidden="true">⌕</span><input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Cari kode peminjaman atau nama peminjam..." aria-label="Cari peminjaman"></label>
                <select class="role-filter" name="status" aria-label="Status peminjaman"><option value="">Semua status</option>@foreach (['menunggu' => 'Menunggu', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak', 'berjalan' => 'Berjalan', 'selesai' => 'Selesai'] as $key => $label)<option value="{{ $key }}" @selected(($filters['status'] ?? '') === $key)>{{ $label }}</option>@endforeach</select>
                <select class="role-filter" name="date_basis" aria-label="Tanggal acuan"><option value="requested_at" @selected(($filters['date_basis'] ?? 'requested_at') === 'requested_at')>Tanggal pengajuan</option><option value="planned_loan_date" @selected(($filters['date_basis'] ?? '') === 'planned_loan_date')>Rencana peminjaman</option><option value="issued_at" @selected(($filters['date_basis'] ?? '') === 'issued_at')>Penyerahan aktual</option></select>
                <label class="report-date-filter"><span>Dari</span><input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}"></label>
                <label class="report-date-filter"><span>Sampai</span><input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}"></label>
                <div class="filter-actions"><button class="button button-secondary" type="submit">Terapkan filter</button>@if (count(array_filter($filters, fn ($value) => $value !== null && $value !== '')))<a class="clear-filter-link" href="{{ route('reports.loans') }}">Reset</a>@endif</div>
            </form>
        </section>
    @endif

    <section class="management-panel report-table-panel">
        <div class="management-panel-heading"><div><h2>Rincian unit pinjaman</h2><p>Satu baris per unit; jumlah transaksi dihitung dari kode pinjaman unik.</p></div></div>
        <div class="table-scroll"><table class="user-table report-loan-table">
            <thead><tr><th>Kode peminjaman</th><th>Peminjam</th><th>Tanggal pengajuan</th><th>Rencana pinjam</th><th>Rencana kembali</th><th>Penyerahan</th><th>Tujuan</th><th>Kode barang</th><th>Nama barang</th><th>Status</th></tr></thead>
            <tbody>
                @forelse ($rows as $detail)
                    @php($loan = $detail->loan)
                    <tr><td class="report-code">{{ $loan->loan_code }}</td><td>{{ $loan->borrower->name }}</td><td class="date-cell">{{ $loan->requested_at?->format('d/m/Y H:i') ?? '—' }}</td><td class="date-cell">{{ $loan->planned_loan_date?->format('d/m/Y') ?? '—' }}</td><td class="date-cell">{{ $loan->planned_return_date?->format('d/m/Y') ?? '—' }}</td><td class="date-cell">{{ $loan->issued_at?->format('d/m/Y H:i') ?? '—' }}</td><td class="report-purpose">{{ $loan->purpose ?: '—' }}</td><td class="report-code">{{ $detail->item->inventory_code }}</td><td>{{ $detail->item->name }}</td><td><span class="loan-status-badge loan-status-{{ $loan->status }}">{{ ['menunggu' => 'Menunggu', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak', 'berjalan' => 'Berjalan', 'selesai' => 'Selesai'][$loan->status] }}</span></td></tr>
                @empty
                    <tr><td class="empty-users" colspan="10"><strong>Data peminjaman tidak ditemukan</strong><span>Ubah pencarian atau filter untuk melihat data lain.</span></td></tr>
                @endforelse
            </tbody>
        </table></div>
        @if (! $printMode && $rows->hasPages())<div class="user-pagination">{{ $rows->links() }}</div>@endif
    </section>
@endsection
