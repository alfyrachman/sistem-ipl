@extends('layouts.app')

@section('title', 'Edit Rumah/Kios - IPL')

@section('content')
    <h1>Edit Rumah/Kios</h1>

    <div class="card" style="max-width:640px;">
        <form method="POST" action="{{ route('admin.properties.update', $property) }}">
            @csrf
            @method('PUT')

            <div class="field">
                <label for="occupancy_status">Status Hunian</label>
                <select id="occupancy_status" name="occupancy_status" required>
                    <option value="occupied" @selected(old('occupancy_status', $property->occupancy_status) === 'occupied')>Dihuni</option>
                    <option value="empty" @selected(old('occupancy_status', $property->occupancy_status) === 'empty')>Kosong</option>
                </select>
                <div class="error">{{ $errors->first('occupancy_status') }}</div>
                <p class="muted" style="margin-top:4px;">Property kosong tetap memiliki pemilik/warga yang tercatat, tetapi tidak dihitung sebagai warga pembayar pada prediksi C4.5 dan memakai tarif khusus yang ditentukan admin.</p>
            </div>

            <div class="field">
                <label for="user_id">Warga / Pemilik</label>
                <select id="user_id" name="user_id" required>
                    <option value="">-- Pilih Warga --</option>
                    @foreach ($users as $user)
                        <option value="{{ $user->id }}" @selected(old('user_id', $property->user_id) == $user->id)>
                            {{ $user->name }} ({{ $user->username }})
                        </option>
                    @endforeach
                </select>
                <div class="error">{{ $errors->first('user_id') }}</div>
            </div>

            <div class="field" id="empty_rate_field" @if (!$property->isEmpty()) style="display:none;" @endif>
                <label for="empty_rate">Tarif Rumah Kosong (Rp)</label>
                <input id="empty_rate" type="number" name="empty_rate" value="{{ old('empty_rate', $property->empty_rate) }}" min="0" step="1" placeholder="Contoh: 40000" @if ($property->isEmpty()) required @endif>
                <div class="error">{{ $errors->first('empty_rate') }}</div>
                <p class="muted" style="margin-top:4px;">Nominal tidak boleh negatif dan tidak otomatis menjadi Rp75.000.</p>
            </div>

            <div class="grid-2">
                <div class="field">
                    <label for="type">Jenis Objek</label>
                    <select id="type" name="type" required>
                        <option value="rumah" @selected(old('type', $property->type) === 'rumah')>Rumah</option>
                        <option value="kios" @selected(old('type', $property->type) === 'kios')>Kios</option>
                    </select>
                    <div class="error">{{ $errors->first('type') }}</div>
                </div>

                <div class="field">
                    <label for="ownership_status">Status Kepemilikan</label>
                    <select id="ownership_status" name="ownership_status" required>
                        <option value="pemilik" @selected(old('ownership_status', $property->ownership_status) === 'pemilik')>Pemilik</option>
                        <option value="penyewa" @selected(old('ownership_status', $property->ownership_status) === 'penyewa')>Penyewa</option>
                    </select>
                    <div class="error">{{ $errors->first('ownership_status') }}</div>
                </div>
            </div>

            <div class="grid-2">
                <div class="field">
                    <label for="block">Blok</label>
                    <input id="block" type="text" name="block" value="{{ old('block', $property->block) }}" maxlength="20">
                    <div class="error">{{ $errors->first('block') }}</div>
                </div>

                <div class="field">
                    <label for="number">Nomor</label>
                    <input id="number" type="text" name="number" value="{{ old('number', $property->number) }}" maxlength="30" required>
                    <div class="error">{{ $errors->first('number') }}</div>
                </div>
            </div>

            <div class="field">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="active" @selected(old('status', $property->status) === 'active')>Active</option>
                    <option value="inactive" @selected(old('status', $property->status) === 'inactive')>Inactive</option>
                </select>
                <div class="error">{{ $errors->first('status') }}</div>
            </div>

            <div class="field">
                <label for="description">Deskripsi</label>
                <textarea id="description" name="description">{{ old('description', $property->description) }}</textarea>
                <div class="error">{{ $errors->first('description') }}</div>
            </div>

            <button class="btn" type="submit">Simpan Perubahan</button>
            <a class="btn btn-ghost" href="{{ route('admin.properties.index') }}">Batal</a>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const occupancy = document.getElementById('occupancy_status');
            const rateField = document.getElementById('empty_rate_field');
            const rateInput = document.getElementById('empty_rate');

            function sync() {
                rateField.style.display = occupancy.value === 'empty' ? '' : 'none';
                rateInput.required = occupancy.value === 'empty';
            }

            occupancy.addEventListener('change', sync);
            sync();
        });
    </script>
@endsection