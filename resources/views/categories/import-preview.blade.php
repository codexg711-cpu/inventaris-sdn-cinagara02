@extends('layouts.dashboard')

@section('title', 'Pratinjau Import Kategori')

@section('content')
    <div class="page-heading user-page-heading">
        <div><span class="eyebrow">DATA MASTER</span><h1>Pratinjau Import Kategori</h1><p>Periksa seluruh baris sebelum kategori baru disimpan.</p></div>
        <a class="button button-secondary" href="{{ route('categories.index') }}">Kembali ke kategori</a>
    </div>

    @if ($errors !== [])
        <div class="management-alert alert-error" role="alert">
            <strong>Perbaiki masalah berikut sebelum import:</strong>
            <ul class="category-import-errors">@foreach ($errors as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <section class="management-panel">
        <div class="management-panel-heading"><div><h2>Data kategori</h2><p>{{ count($preview) }} baris siap ditinjau{{ $errors === [] ? ' dan diimpor' : '' }}.</p></div></div>
        <div class="table-scroll">
            <table class="user-table category-preview-table">
                <thead><tr><th scope="col">Nama kategori</th><th scope="col">Deskripsi</th></tr></thead>
                <tbody>
                    @forelse ($preview as $row)
                        <tr><td><strong>{{ $row['name'] }}</strong></td><td>{{ $row['description'] !== '' ? $row['description'] : '—' }}</td></tr>
                    @empty
                        <tr><td class="empty-users" colspan="2">Tidak ada baris valid untuk ditampilkan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="user-form-actions category-import-actions">
            <a class="button button-secondary" href="{{ route('categories.index') }}">Batal</a>
            @if ($errors === [] && $preview !== [])
                <form method="POST" action="{{ route('admin.categories.import') }}">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">
                    <button class="button button-primary" type="submit">Import {{ count($preview) }} kategori</button>
                </form>
            @endif
        </div>
    </section>
@endsection
