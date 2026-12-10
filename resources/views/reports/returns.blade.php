@extends('layouts.dashboard')

@section('title', $reportTitle)

@section('content')
    <div class="report-heading print-heading"><div><span class="eyebrow">LAPORAN TRANSAKSI</span><h1>{{ $reportTitle }}</h1><p>SDN Cinagara 02 · {{ $periodLabel }}</p></div><div class="report-heading-meta"><span>{{ number_format($unitCount) }} unit · {{ number_format($transactionCount) }} transaksi</span><small>Tanggal cetak {{ now()->format('d/m/Y H:i') }}</small></div></div>
    @include('reports._toolbar', ['reportSlug' => 'returns'])

    @if (! $printMode)
        <section class="management-panel report-filter-panel no-print">
            <form class="user-filters report-return-filter-grid" method="GET" action="{{ route('reports.returns') }}">
                <label class="search-box"><span class="search-symbol" aria-hidden="true">⌕</span><input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Cari kode pengembalian, peminjaman, atau peminjam..." aria-label="Cari pengembalian"></label>
                <select class="role-filter" name="condition" aria-label="Kondisi saat kembali"><option value="">Semua kondisi</option>@foreach (['baik' => 'Baik', 'rusak_ringan' => 'Rusak ringan', 'rusak_berat' => 'Rusak berat'] as $key => $label)<option value="{{ $key }}" @selected(($filters['condition'] ?? '') === $key)>{{ $label }}</option>@endforeach</select>
                <label class="report-date-filter"><span>Dikembalikan dari</span><input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}"></label>
                <label class="report-date-filter"><span>Sampai</span><input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}"></label>
                <div class="filter-actions"><button class="button button-secondary" type="submit">Terapkan filter</button>@if (count(array_filter($filters, fn ($value) => $value !== null && $value !== '')))<a class="clear-filter-link" href="{{ route('reports.returns') }}">Reset</a>@endif</div>
            </form>
        </section>
    @endif

    <section class="management-panel report-table-panel">
        <div class="management-panel-heading"><div><h2>Rincian unit yang dikembalikan</h2><p>Satu baris per detail pengembalian, termasuk batch bertahap.</p></div></div>
        <div class="table-scroll"><table class="user-table report-return-table">
            <thead><tr><th>Kode pengembalian</th><th>Kode peminjaman</th><th>Peminjam</th><th>Petugas penerima</th><th>Waktu kembali</th><th>Kode inventaris</th><th>Nama barang</th><th>Kondisi kembali</th><th>Catatan</th></tr></thead>
            <tbody>
                @forelse ($rows as $detail)
                    @php($record = $detail->itemReturn)
                    <tr><td class="report-code">{{ $record->return_code }}</td><td class="report-code">{{ $record->loan->loan_code }}</td><td>{{ $record->loan->borrower->name }}</td><td>{{ $record->receiver->name }}</td><td class="date-cell">{{ $record->returned_at?->format('d/m/Y H:i') ?? '—' }}</td><td class="report-code">{{ $detail->loanDetail->item->inventory_code }}</td><td>{{ $detail->loanDetail->item->name }}</td><td><span class="condition-badge condition-{{ $detail->condition_at_return }}">{{ ['baik' => 'Baik', 'rusak_ringan' => 'Rusak ringan', 'rusak_berat' => 'Rusak berat'][$detail->condition_at_return] }}</span></td><td class="report-purpose">{{ $detail->notes ?: $record->notes ?: '—' }}</td></tr>
                @empty
                    <tr><td class="empty-users" colspan="9"><strong>Data pengembalian tidak ditemukan</strong><span>Ubah pencarian atau filter untuk melihat data lain.</span></td></tr>
                @endforelse
            </tbody>
        </table></div>
        @if (! $printMode && $rows->hasPages())<div class="user-pagination">{{ $rows->links() }}</div>@endif
    </section>
@endsection
