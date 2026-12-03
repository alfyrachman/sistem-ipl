@extends('layouts.app')

@section('title', 'Edit Warga - IPL')

@section('content')
    <h1>Edit Warga</h1>

    <div class="card" style="max-width:640px;">
        <form method="POST" action="{{ route('admin.users.update', $user) }}">
            @csrf
            @method('PUT')

            <div class="field">
                <label for="name">Nama Lengkap</label>
                <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" maxlength="100" required>
                <div class="error">{{ $errors->first('name') }}</div>
                <p class="muted" style="margin-top:4px;">Username login otomatis mengikuti nama lengkap.</p>
            </div>

            <div class="grid-2">
                <div class="field">
                    <label for="phone">No HP (opsional)</label>
                    <input id="phone" type="text" name="phone" value="{{ old('phone', $user->phone) }}" inputmode="numeric">
                    <div class="error">{{ $errors->first('phone') }}</div>
                </div>

                <div class="field">
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        <option value="active" @selected(old('status', $user->status) === 'active')>Active</option>
                        <option value="inactive" @selected(old('status', $user->status) === 'inactive')>Inactive</option>
                    </select>
                    <div class="error">{{ $errors->first('status') }}</div>
                </div>
            </div>

            <button class="btn" type="submit">Simpan Perubahan</button>
            <a class="btn btn-ghost" href="{{ route('admin.users.index') }}">Batal</a>
        </form>
    </div>
@endsection
