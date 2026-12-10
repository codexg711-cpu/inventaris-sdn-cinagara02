@csrf
<div class="form-grid item-form-grid">
    <div class="form-field">
        <label for="inventory_code">Kode inventaris <span>*</span></label>
        <input id="inventory_code" name="inventory_code" value="{{ old('inventory_code', $item?->inventory_code) }}" maxlength="255" required @error('inventory_code') aria-invalid="true" aria-describedby="inventory-code-error" @enderror>
        @error('inventory_code')<small class="field-error" id="inventory-code-error">{{ $message }}</small>@enderror
    </div>
    <div class="form-field">
        <label for="name">Nama barang <span>*</span></label>
        <input id="name" name="name" value="{{ old('name', $item?->name) }}" maxlength="255" required @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
        @error('name')<small class="field-error" id="name-error">{{ $message }}</small>@enderror
    </div>
    <div class="form-field">
        <label for="category_id">Kategori <span>*</span></label>
        <select id="category_id" name="category_id" required @error('category_id') aria-invalid="true" aria-describedby="category-error" @enderror>
            <option value="">Pilih kategori</option>
            @foreach ($categories as $category)<option value="{{ $category->id }}" @selected((string) old('category_id', $item?->category_id) === (string) $category->id)>{{ $category->name }}</option>@endforeach
        </select>
        @error('category_id')<small class="field-error" id="category-error">{{ $message }}</small>@enderror
    </div>
    <div class="form-field">
        <label for="location_id">Lokasi <span>*</span></label>
        <select id="location_id" name="location_id" required @error('location_id') aria-invalid="true" aria-describedby="location-error" @enderror>
            <option value="">Pilih lokasi</option>
            @foreach ($locations as $location)<option value="{{ $location->id }}" @selected((string) old('location_id', $item?->location_id) === (string) $location->id)>{{ $location->name }}</option>@endforeach
        </select>
        @error('location_id')<small class="field-error" id="location-error">{{ $message }}</small>@enderror
    </div>
    <div class="form-field">
        <label for="brand">Merek <small>(opsional)</small></label>
        <input id="brand" name="brand" value="{{ old('brand', $item?->brand) }}" maxlength="255">
        @error('brand')<small class="field-error">{{ $message }}</small>@enderror
    </div>
    <div class="form-field">
        <label for="acquisition_year">Tahun perolehan <small>(opsional)</small></label>
        <input id="acquisition_year" name="acquisition_year" type="number" inputmode="numeric" min="1900" max="{{ now()->year }}" step="1" value="{{ old('acquisition_year', $item?->acquisition_date?->format('Y')) }}">
        <small class="field-hint">Disimpan pada kolom tanggal perolehan sebagai 1 Januari pada tahun tersebut.</small>
        @error('acquisition_year')<small class="field-error">{{ $message }}</small>@enderror
    </div>
    <div class="form-field">
        <label for="condition">Kondisi barang <span>*</span></label>
        <select id="condition" name="condition" required>
            @foreach ($conditions as $condition)<option value="{{ $condition }}" @selected(old('condition', $item?->condition ?? 'baik') === $condition)>{{ ['baik' => 'Baik', 'rusak_ringan' => 'Rusak ringan', 'rusak_berat' => 'Rusak berat'][$condition] }}</option>@endforeach
        </select>
        @error('condition')<small class="field-error">{{ $message }}</small>@enderror
    </div>
    <div class="form-field">
        <label for="status">Status barang <span>*</span></label>
        <select id="status" name="status" required>
            @foreach ($statuses as $status)<option value="{{ $status }}" @selected(old('status', $item?->status ?? 'tersedia') === $status)>{{ ['tersedia' => 'Tersedia', 'dipinjam' => 'Dipinjam', 'pemeliharaan' => 'Pemeliharaan', 'tidak_aktif' => 'Tidak aktif'][$status] }}</option>@endforeach
        </select>
        @error('status')<small class="field-error">{{ $message }}</small>@enderror
    </div>
    <div class="form-field">
        <label for="acquisition_price">Harga perolehan <small>(opsional)</small></label>
        <input id="acquisition_price" name="acquisition_price" type="number" min="0" step="0.01" value="{{ old('acquisition_price', $item?->acquisition_price) }}">
        @error('acquisition_price')<small class="field-error">{{ $message }}</small>@enderror
    </div>
    <div class="form-field item-description-field">
        <label for="description">Keterangan tambahan <small>(opsional)</small></label>
        <textarea id="description" name="description" rows="4" maxlength="5000">{{ old('description', $item?->description) }}</textarea>
        @error('description')<small class="field-error">{{ $message }}</small>@enderror
    </div>
</div>
<div class="user-form-actions"><a class="button button-secondary" href="{{ route('items.index') }}">Batal</a><button class="button button-primary" type="submit">{{ $item ? 'Simpan perubahan' : 'Simpan barang' }}</button></div>
