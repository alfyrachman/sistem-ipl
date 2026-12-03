@extends('layouts.app')

@section('title', 'Tambah Komponen Tarif - IPL')

@section('content')
    <h1>Tambah Komponen Tarif</h1>

    <div class="card" style="max-width:560px;">
        <form method="POST" action="{{ route('admin.fees.components.store') }}">
            @csrf

            <div class="field">
                <label for="name">Nama Komponen</label>
                <input id="name" type="text" name="name" value="{{ old('name') }}" maxlength="100" required>
                <div class="error">{{ $errors->first('name') }}</div>
            </div>

            <div class="field">
                <label for="code">Kode</label>
                <input id="code" type="text" name="code" value="{{ old('code') }}" maxlength="50" required>
                <div class="error">{{ $errors->first('code') }}</div>
            </div>

            <div class="field">
                <label for="description">Deskripsi</label>
                <textarea id="description" name="description">{{ old('description') }}</textarea>
                <div class="error">{{ $errors->first('description') }}</div>
            </div>

            <button class="btn" type="submit">Simpan</button>
            <a class="btn btn-ghost" href="{{ route('admin.fees.index') }}">Batal</a>
        </form>
    </div>
@endsection