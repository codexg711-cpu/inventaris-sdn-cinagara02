@extends('layouts.dashboard')

@section('title', 'Edit Kategori')

@section('content')
    <div class="page-heading user-page-heading">
        <div><span class="eyebrow">DATA MASTER</span><h1>Edit Kategori</h1><p>Perbarui informasi kategori barang.</p></div>
        <a class="button button-secondary" href="{{ route('categories.index') }}">Kembali ke daftar</a>
    </div>

    <section class="management-panel user-form-panel">
        <div class="management-panel-heading"><div><h2>Informasi kategori</h2><p>Nama kategori harus unik.</p></div><span class="item-count-badge">{{ number_format($category->items()->count()) }} <small>barang</small></span></div>
        <form method="POST" action="{{ route('admin.categories.update', $category) }}" class="user-form">
            @csrf
            @method('PUT')
            <div class="form-grid category-form-grid">
                <div class="form-field">
                    <label for="name">Nama kategori <span>*</span></label>
                    <input id="name" name="name" value="{{ old('name', $category->name) }}" maxlength="255" required autofocus @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                    @error('name')<small class="field-error" id="name-error">{{ $message }}</small>@enderror
                </div>
                <div class="form-field category-description-field">
                    <label for="description">Deskripsi <small>(opsional)</small></label>
                    <textarea id="description" name="description" rows="5" maxlength="5000" @error('description') aria-invalid="true" aria-describedby="description-error" @enderror>{{ old('description', $category->description) }}</textarea>
                    @error('description')<small class="field-error" id="description-error">{{ $message }}</small>@enderror
                </div>
            </div>
            <div class="user-form-actions"><a class="button button-secondary" href="{{ route('categories.index') }}">Batal</a><button class="button button-primary" type="submit">Simpan perubahan</button></div>
        </form>
    </section>
@endsection
