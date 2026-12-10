@extends('layouts.dashboard')

@section('title', 'Tambah Barang')

@section('content')
    <div class="page-heading user-page-heading"><div><span class="eyebrow">DATA MASTER</span><h1>Tambah Barang</h1><p>Catat satu unit barang dengan kode inventaris unik.</p></div><a class="button button-secondary" href="{{ route('items.index') }}">Kembali ke daftar</a></div>
    <section class="management-panel user-form-panel item-form-panel">
        <div class="management-panel-heading"><div><h2>Informasi unit barang</h2><p>Satu record mewakili satu unit barang.</p></div></div>
        <form method="POST" action="{{ route('admin.items.store') }}" class="user-form">@include('items._form', ['item' => null])</form>
    </section>
@endsection
