@extends('layouts.dashboard')

@section('title', 'Detail Inventaris')

@section('content')
    <div class="page-heading user-page-heading">
        <div><span class="eyebrow">DETAIL UNIT</span><h1>{{ $item->name }}</h1><p>Kode inventaris {{ $item->inventory_code }}</p></div>
        <div class="detail-heading-actions">
            <a class="button button-secondary" href="{{ route('items.index') }}">Kembali ke daftar</a>
            @if ($role === 'admin')<a class="button button-primary" href="{{ route('admin.items.edit', $item) }}">Edit barang</a>@endif
        </div>
    </div>
    @if (session('success'))<div class="management-alert alert-success" role="status">{{ session('success') }}</div>@endif

    <section class="management-panel item-detail-panel">
        <div class="management-panel-heading"><div><h2>Informasi barang</h2><p>Satu record mewakili satu unit berkode unik.</p></div><span class="item-count-badge">{{ number_format($similarUnitsCount) }} <small>unit sejenis</small></span></div>
        <dl class="item-detail-grid">
            <div><dt>Kode inventaris</dt><dd>{{ $item->inventory_code }}</dd></div>
            <div><dt>Nama barang</dt><dd>{{ $item->name }}</dd></div>
            <div><dt>Merek</dt><dd>{{ $item->brand ?: '—' }}</dd></div>
            <div><dt>Kategori</dt><dd>{{ $item->category->name }}</dd></div>
            <div><dt>Lokasi</dt><dd>{{ $item->location->name }}</dd></div>
            <div><dt>Kondisi</dt><dd><span class="condition-badge condition-{{ $item->condition }}">{{ ['baik' => 'Baik', 'rusak_ringan' => 'Rusak ringan', 'rusak_berat' => 'Rusak berat'][$item->condition] }}</span></dd></div>
            <div><dt>Status</dt><dd><span class="status-badge status-{{ $item->status }}">{{ ['tersedia' => 'Tersedia', 'dipinjam' => 'Dipinjam', 'pemeliharaan' => 'Pemeliharaan', 'tidak_aktif' => 'Tidak aktif'][$item->status] }}</span></dd></div>
            <div><dt>Tahun perolehan</dt><dd>{{ $item->acquisition_date?->format('Y') ?? '—' }}</dd></div>
            <div><dt>Harga perolehan</dt><dd>{{ $item->acquisition_price !== null ? 'Rp '.number_format((float) $item->acquisition_price, 2, ',', '.') : '—' }}</dd></div>
            <div class="item-detail-description"><dt>Keterangan tambahan</dt><dd>{{ $item->description ?: 'Belum ada keterangan.' }}</dd></div>
        </dl>
    </section>

    <section class="management-panel item-history-panel">
        <div class="management-panel-heading"><div><h2>Riwayat peminjaman dan pengembalian</h2><p>{{ $item->loanDetails->count() }} transaksi peminjaman tercatat untuk unit ini.</p></div></div>
        <div class="table-scroll">
            <table class="user-table item-history-table">
                <thead><tr><th scope="col">Kode pinjam</th><th scope="col">Peminjam</th><th scope="col">Tanggal pinjam</th><th scope="col">Status</th><th scope="col">Pengembalian</th><th scope="col">Kondisi kembali</th></tr></thead>
                <tbody>
                    @forelse ($item->loanDetails as $detail)
                        <tr>
                            <td>{{ $detail->loan->loan_code }}</td>
                            <td>{{ $detail->loan->borrower->name }}</td>
                            <td class="date-cell">{{ $detail->loan->issued_at?->format('d/m/Y') ?? $detail->loan->requested_at?->format('d/m/Y') ?? '—' }}</td>
                            <td>{{ ['menunggu' => 'Menunggu', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak', 'berjalan' => 'Berjalan', 'selesai' => 'Selesai'][$detail->loan->status] }}</td>
                            <td>{{ $detail->returnDetail?->itemReturn?->return_code ?? 'Belum dikembalikan' }}@if ($detail->returnDetail?->itemReturn)<small class="item-brand">{{ $detail->returnDetail->itemReturn->returned_at?->format('d/m/Y') }}</small>@endif</td>
                            <td>{{ $detail->returnDetail ? ['baik' => 'Baik', 'rusak_ringan' => 'Rusak ringan', 'rusak_berat' => 'Rusak berat'][$detail->returnDetail->condition_at_return] : '—' }}</td>
                        </tr>
                    @empty
                        <tr><td class="empty-users" colspan="6"><strong>Belum ada riwayat transaksi</strong><span>Riwayat akan muncul ketika unit ini dipinjam.</span></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
