@extends('layouts.dashboard')

@section('title', 'Catat Pengembalian')

@section('content')
    <div class="page-heading user-page-heading"><div><span class="eyebrow">PENERIMAAN BARANG</span><h1>Catat Pengembalian</h1><p>{{ $loan->loan_code }} · {{ $loan->borrower->name }}</p></div><a class="button button-secondary" href="{{ route('returns.index') }}">Kembali ke daftar</a></div>
    @if ($errors->any())<div class="management-alert alert-error" role="alert"><strong>Pengembalian belum tersimpan.</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

    <section class="management-panel return-create-panel">
        <div class="management-panel-heading"><div><h2>Unit yang belum dikembalikan</h2><p>Pilih unit dan catat kondisi setiap barang saat diterima.</p></div></div>
        @if ($details->isEmpty())
            <div class="return-empty-state"><strong>Tidak ada unit yang dapat diproses.</strong><span>Unit mungkin sudah dikembalikan atau statusnya bukan dipinjam.</span></div>
        @else
            <form method="POST" action="{{ route('admin.returns.store', $loan) }}" class="return-entry-form" onsubmit="return confirm('Simpan transaksi pengembalian untuk unit yang dipilih?')">
                @csrf
                @php($selectedReturnIds = is_array(old('loan_detail_ids')) ? array_map('strval', old('loan_detail_ids')) : [])
                <div class="table-scroll">
                    <table class="user-table return-entry-table">
                        <thead><tr><th scope="col">Pilih</th><th scope="col">Kode inventaris</th><th scope="col">Nama barang</th><th scope="col">Kategori / lokasi</th><th scope="col">Kondisi diterima</th><th scope="col">Catatan unit</th></tr></thead>
                        <tbody>
                            @foreach ($details as $detail)
                                <tr>
                                    <td><input class="return-unit-checkbox" type="checkbox" name="loan_detail_ids[]" value="{{ $detail->id }}" @checked(in_array((string) $detail->id, $selectedReturnIds, true)) aria-label="Pilih {{ $detail->item->inventory_code }}"></td>
                                    <td class="loan-code-cell">{{ $detail->item->inventory_code }}</td>
                                    <td>{{ $detail->item->name }}@if ($detail->item->brand)<small class="item-brand">{{ $detail->item->brand }}</small>@endif</td>
                                    <td>{{ $detail->item->category->name }}<small class="item-brand">{{ $detail->item->location->name }}</small></td>
                                    <td><select class="return-condition-select" name="conditions[{{ $detail->id }}]" aria-label="Kondisi {{ $detail->item->inventory_code }}">@foreach ($conditions as $condition)<option value="{{ $condition }}" @selected(old('conditions.'.$detail->id, 'baik') === $condition)>{{ ['baik' => 'Baik', 'rusak_ringan' => 'Rusak ringan', 'rusak_berat' => 'Rusak berat'][$condition] }}</option>@endforeach</select></td>
                                    <td><input class="return-unit-note" type="text" name="detail_notes[{{ $detail->id }}]" value="{{ old('detail_notes.'.$detail->id) }}" maxlength="5000" placeholder="Opsional" aria-label="Catatan {{ $detail->item->inventory_code }}"></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="return-entry-fields">
                    <div class="form-field"><label for="returned_at">Tanggal dan waktu diterima <span>*</span></label><input id="returned_at" type="datetime-local" name="returned_at" max="{{ now()->format('Y-m-d\TH:i') }}" value="{{ old('returned_at', now()->format('Y-m-d\TH:i')) }}" required></div>
                    <div class="form-field return-batch-note"><label for="notes">Catatan transaksi <small>(opsional)</small></label><textarea id="notes" name="notes" rows="3" maxlength="5000">{{ old('notes') }}</textarea></div>
                    <div class="return-submit-row"><p>Barang berkondisi baik menjadi tersedia; barang rusak masuk pemeliharaan.</p><button class="button button-primary" type="submit">Simpan pengembalian</button></div>
                </div>
            </form>
        @endif
    </section>
@endsection
