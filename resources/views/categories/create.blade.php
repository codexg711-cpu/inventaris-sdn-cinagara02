@extends('layouts.dashboard')

@section('title', 'Tambah Kategori')

@section('content')
    <div class="page-heading user-page-heading">
        <div><span class="eyebrow">DATA MASTER</span><h1>Tambah Kategori</h1><p>Buat kelompok baru untuk barang inventaris.</p></div>
        <a class="button button-secondary" href="{{ route('categories.index') }}">Kembali ke daftar</a>
    </div>

    <section class="management-panel user-form-panel">
        <div class="management-panel-heading"><div><h2>Informasi kategori</h2><p>Nama kategori harus unik.</p></div></div>
        <form method="POST" action="{{ route('admin.categories.store') }}" class="user-form">
            @csrf
            <div class="form-grid category-form-grid">
                <div class="form-field">
                    <label for="name">Nama kategori <span>*</span></label>
                    <input id="name" name="name" value="{{ old('name') }}" maxlength="255" required autofocus @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                    @error('name')<small class="field-error" id="name-error">{{ $message }}</small>@enderror
                </div>
                <div class="form-field category-description-field">
                    <label for="description">Deskripsi <small>(opsional)</small></label>
                    <textarea id="description" name="description" rows="5" maxlength="5000" @error('description') aria-invalid="true" aria-describedby="description-error" @enderror>{{ old('description') }}</textarea>
                    @error('description')<small class="field-error" id="description-error">{{ $message }}</small>@enderror
                </div>
            </div>
            <div class="user-form-actions"><a class="button button-secondary" href="{{ route('categories.index') }}">Batal</a><button class="button button-primary" type="submit">Simpan kategori</button></div>
        </form>
    </section>
@endsection
