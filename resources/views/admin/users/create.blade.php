@extends('layouts.app')

@section('title', 'Tambah Warga - IPL')

@section('content')
    <h1>Tambah Warga</h1>

    <div class="alert" style="background:#eff6ff;border-color:#bfdbfe;color:#1e40af;">
        Username akun menggunakan nama lengkap. Password awal dibuat dari blok + nomor property pertama yang diberikan kepada warga (misalnya Blok A-01 No 1 menjadi <strong>A011</strong>). Setelah login pertama, warga wajib mengganti password.
    </div>

    <div class="card" style="max-width:640px;">
        <form method="POST" action="{{ route('admin.users.store') }}">
            @csrf

            <div class="field">
                <label for="name">Nama Lengkap</label>
                <input id="name" type="text" name="name" value="{{ old('name') }}" maxlength="100" required autofocus>
                <div class="error">{{ $errors->first('name') }}</div>
                <p class="muted" style="margin-top:4px;">Username login otomatis mengikuti nama lengkap.</p>
            </div>

            <div class="field">
                <label for="phone">No HP (opsional)</label>
                <input id="phone" type="text" name="phone" value="{{ old('phone') }}" inputmode="numeric">
                <div class="error">{{ $errors->first('phone') }}</div>
            </div>

            <div class="field">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="active" @selected(old('status') === 'active')>Active</option>
                    <option value="inactive" @selected(old('status') === 'inactive')>Inactive</option>
                </select>
                <div class="error">{{ $errors->first('status') }}</div>
            </div>

            <button class="btn" type="submit">Simpan</button>
            <a class="btn btn-ghost" href="{{ route('admin.users.index') }}">Batal</a>
        </form>
    </div>
@endsection
