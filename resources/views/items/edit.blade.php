@extends('layouts.dashboard')

@section('title', 'Edit Barang')

@section('content')
    <div class="page-heading user-page-heading"><div><span class="eyebrow">DATA MASTER</span><h1>Edit Barang</h1><p>Perbarui informasi unit {{ $item->inventory_code }}.</p></div><a class="button button-secondary" href="{{ route('items.show', $item) }}">Kembali ke detail</a></div>
    <section class="management-panel user-form-panel item-form-panel">
        <div class="management-panel-heading"><div><h2>Informasi unit barang</h2><p>Kode inventaris harus tetap unik.</p></div></div>
        <form method="POST" action="{{ route('admin.items.update', $item) }}" class="user-form">@method('PUT') @include('items._form', ['item' => $item])</form>
    </section>
@endsection
