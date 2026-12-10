@extends('layouts.dashboard')

@section('title', 'Detail Peminjaman')

@section('content')
    <div class="page-heading user-page-heading">
        <div><span class="eyebrow">DETAIL TRANSAKSI</span><h1>{{ $loan->loan_code }}</h1><p>Pengajuan oleh {{ $loan->borrower->name }} pada {{ $loan->requested_at?->format('d/m/Y H:i') }}.</p></div>
        <div class="detail-heading-actions"><span class="loan-status-badge loan-status-{{ $loan->status }}">{{ ['menunggu' => 'Menunggu', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak', 'berjalan' => 'Berjalan', 'selesai' => 'Selesai'][$loan->status] }}</span><a class="button button-secondary" href="{{ route('loans.index') }}">Kembali ke daftar</a></div>
    </div>

    @if (session('success'))<div class="management-alert alert-success" role="status">{{ session('success') }}</div>@endif
    @if ($errors->any())<div class="management-alert alert-error" role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

    <section class="management-panel loan-detail-panel">
        <div class="management-panel-heading"><div><h2>Informasi pengajuan</h2><p>Detail rencana dan keputusan transaksi.</p></div></div>
        <dl class="loan-detail-grid">
            <div><dt>Peminjam</dt><dd>{{ $loan->borrower->name }}</dd></div>
            <div><dt>Status</dt><dd><span class="loan-status-badge loan-status-{{ $loan->status }}">{{ ['menunggu' => 'Menunggu', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak', 'berjalan' => 'Berjalan', 'selesai' => 'Selesai'][$loan->status] }}</span></dd></div>
            <div><dt>Tanggal pengajuan</dt><dd>{{ $loan->requested_at?->format('d/m/Y H:i') }}</dd></div>
            <div><dt>Rencana peminjaman</dt><dd>{{ $loan->planned_loan_date?->format('d/m/Y') ?? '—' }}</dd></div>
            <div><dt>Rencana pengembalian</dt><dd>{{ $loan->planned_return_date?->format('d/m/Y') ?? '—' }}</dd></div>
            <div><dt>Waktu penyerahan</dt><dd>{{ $loan->issued_at?->format('d/m/Y H:i') ?? 'Belum diserahkan' }}</dd></div>
            <div class="loan-purpose-detail"><dt>Tujuan peminjaman</dt><dd>{{ $loan->purpose ?: 'Tidak tersedia pada pengajuan lama.' }}</dd></div>
            <div class="loan-purpose-detail"><dt>Catatan Admin</dt><dd>{{ $loan->approval_notes ?: 'Belum ada catatan.' }}</dd></div>
            @if ($loan->approver)<div><dt>Diproses oleh</dt><dd>{{ $loan->approver->name }}</dd></div>@endif
        </dl>
    </section>

    <section class="management-panel loan-detail-items-panel">
        <div class="management-panel-heading"><div><h2>Unit barang yang diajukan</h2><p>{{ number_format($loan->details->count()) }} unit</p></div></div>
        <div class="table-scroll">
            <table class="user-table loan-detail-items-table">
                <thead><tr><th scope="col">Kode inventaris</th><th scope="col">Nama barang</th><th scope="col">Kategori</th><th scope="col">Lokasi</th><th scope="col">Kondisi saat diserahkan</th></tr></thead>
                <tbody>
                    @forelse ($loan->details as $detail)
                        <tr><td class="loan-code-cell">{{ $detail->item->inventory_code }}</td><td>{{ $detail->item->name }}</td><td>{{ $detail->item->category->name }}</td><td>{{ $detail->item->location->name }}</td><td>{{ $detail->condition_at_loan ? ['baik' => 'Baik', 'rusak_ringan' => 'Rusak ringan', 'rusak_berat' => 'Rusak berat'][$detail->condition_at_loan] : 'Belum diserahkan' }}</td></tr>
                    @empty
                        <tr><td class="empty-users" colspan="5"><strong>Tidak ada unit pada transaksi ini</strong></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @if ($role === 'admin' && $loan->status === 'menunggu')
        <section class="management-panel loan-admin-actions-panel">
            <div class="management-panel-heading"><div><h2>Proses pengajuan</h2><p>Persetujuan belum mengubah status barang.</p></div></div>
            <div class="loan-admin-actions">
                <form method="POST" action="{{ route('admin.loans.approve', $loan) }}">
                    @csrf
                    <label for="approval_notes">Catatan persetujuan <small>(opsional)</small></label>
                    <textarea id="approval_notes" name="approval_notes" rows="3" maxlength="5000">{{ old('approval_notes') }}</textarea>
                    <button class="button button-primary" type="submit">Setujui pengajuan</button>
                </form>
                <form method="POST" action="{{ route('admin.loans.reject', $loan) }}">
                    @csrf
                    <label for="rejection_notes">Alasan penolakan <span>*</span></label>
                    <textarea id="rejection_notes" name="approval_notes" rows="3" maxlength="5000" required>{{ old('approval_notes') }}</textarea>
                    <button class="button button-danger" type="submit">Tolak pengajuan</button>
                </form>
            </div>
        </section>
    @elseif ($role === 'admin' && $loan->status === 'disetujui')
        <section class="management-panel loan-admin-actions-panel">
            <div class="management-panel-heading"><div><h2>Penyerahan barang</h2><p>Status barang akan menjadi dipinjam setelah penyerahan berhasil.</p></div></div>
            <form class="loan-issue-action" method="POST" action="{{ route('admin.loans.issue', $loan) }}" onsubmit="return confirm('Konfirmasi bahwa seluruh unit pada pengajuan ini telah diserahkan?')">
                @csrf
                <button class="button button-primary" type="submit">Tandai barang diserahkan</button>
            </form>
        </section>
    @endif
@endsection
