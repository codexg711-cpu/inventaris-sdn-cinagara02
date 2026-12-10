@extends('layouts.dashboard')

@section('title', 'Detail Pengembalian')

@section('content')
    <div class="page-heading user-page-heading"><div><span class="eyebrow">DETAIL PENGEMBALIAN</span><h1>{{ $itemReturn->return_code }}</h1><p>Transaksi peminjaman {{ $itemReturn->loan->loan_code }} · {{ $itemReturn->loan->borrower->name }}</p></div><a class="button button-secondary" href="{{ route('returns.index') }}">Kembali ke daftar</a></div>
    <section class="management-panel return-detail-panel">
        <div class="management-panel-heading"><div><h2>Informasi transaksi</h2><p>Pengembalian diterima dan dicatat oleh Admin.</p></div></div>
        <dl class="return-detail-grid">
            <div><dt>Waktu pengembalian</dt><dd>{{ $itemReturn->returned_at?->format('d/m/Y H:i') }}</dd></div>
            <div><dt>Diterima oleh</dt><dd>{{ $itemReturn->receiver->name }}</dd></div>
            <div><dt>Status peminjaman</dt><dd><span class="loan-status-badge loan-status-{{ $itemReturn->loan->status }}">{{ ['menunggu' => 'Menunggu', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak', 'berjalan' => 'Berjalan', 'selesai' => 'Selesai'][$itemReturn->loan->status] }}</span></dd></div>
            <div class="return-detail-note"><dt>Catatan transaksi</dt><dd>{{ $itemReturn->notes ?: 'Tidak ada catatan.' }}</dd></div>
        </dl>
    </section>
    <section class="management-panel return-detail-items-panel">
        <div class="management-panel-heading"><div><h2>Unit pada transaksi ini</h2><p>{{ number_format($itemReturn->details->count()) }} unit diterima</p></div></div>
        <div class="table-scroll"><table class="user-table return-detail-items-table">
            <thead><tr><th scope="col">Kode inventaris</th><th scope="col">Nama barang</th><th scope="col">Kategori</th><th scope="col">Lokasi</th><th scope="col">Kondisi diterima</th><th scope="col">Status barang</th><th scope="col">Catatan unit</th></tr></thead>
            <tbody>
                @foreach ($itemReturn->details as $detail)
                    <tr><td class="loan-code-cell">{{ $detail->loanDetail->item->inventory_code }}</td><td>{{ $detail->loanDetail->item->name }}</td><td>{{ $detail->loanDetail->item->category->name }}</td><td>{{ $detail->loanDetail->item->location->name }}</td><td><span class="condition-badge condition-{{ $detail->condition_at_return }}">{{ ['baik' => 'Baik', 'rusak_ringan' => 'Rusak ringan', 'rusak_berat' => 'Rusak berat'][$detail->condition_at_return] }}</span></td><td><span class="status-badge status-{{ $detail->loanDetail->item->status }}">{{ ['tersedia' => 'Tersedia', 'dipinjam' => 'Dipinjam', 'pemeliharaan' => 'Pemeliharaan', 'tidak_aktif' => 'Tidak aktif'][$detail->loanDetail->item->status] }}</span></td><td>{{ $detail->notes ?: '—' }}</td></tr>
                @endforeach
            </tbody>
        </table></div>
    </section>
@endsection
