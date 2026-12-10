@extends('layouts.dashboard')

@section('title', 'Tambah Lokasi')

@section('content')
    <div class="page-heading user-page-heading">
        <div><span class="eyebrow">DATA MASTER</span><h1>Tambah Lokasi</h1><p>Tambahkan tempat penyimpanan barang inventaris.</p></div>
        <a class="button button-secondary" href="{{ route('locations.index') }}">Kembali ke daftar</a>
    </div>

    <section class="management-panel user-form-panel">
        <div class="management-panel-heading"><div><h2>Informasi lokasi</h2><p>Nama lokasi harus unik.</p></div></div>
        <form method="POST" action="{{ route('admin.locations.store') }}" class="user-form">
            @csrf
            <div class="form-grid location-form-grid">
                <div class="form-field">
                    <label for="name">Nama lokasi <span>*</span></label>
                    <input id="name" name="name" value="{{ old('name') }}" maxlength="255" required autofocus @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                    @error('name')<small class="field-error" id="name-error">{{ $message }}</small>@enderror
                </div>
                <div class="form-field location-description-field">
                    <label for="description">Keterangan <small>(opsional)</small></label>
                    <textarea id="description" name="description" rows="5" maxlength="5000" @error('description') aria-invalid="true" aria-describedby="description-error" @enderror>{{ old('description') }}</textarea>
                    @error('description')<small class="field-error" id="description-error">{{ $message }}</small>@enderror
                </div>
            </div>
            <div class="user-form-actions"><a class="button button-secondary" href="{{ route('locations.index') }}">Batal</a><button class="button button-primary" type="submit">Simpan lokasi</button></div>
        </form>
    </section>
@endsection
