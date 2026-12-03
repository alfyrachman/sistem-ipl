@extends('layouts.app')

@section('title', 'Profil Saya - IPL')

@section('content')
    <h1>Profil Saya</h1>

    <div class="card" style="max-width:640px;margin-bottom:20px;">
        <dl>
            <dt>Nama</dt>
            <dd>{{ $user->name }}</dd>

            <dt>Username</dt>
            <dd>{{ $user->username }}</dd>

            <dt>Status Akun</dt>
            <dd><span class="badge {{ $user->status }}">{{ $user->status }}</span></dd>
        </dl>
        <p class="muted" style="margin:12px 0 0;">Role dan status akun tidak dapat diubah melalui profil.</p>
    </div>

    <div class="card" style="max-width:640px;margin-bottom:20px;">
        <h2 style="font-size:16px;margin:0 0 12px;">Ubah Profil</h2>
        <form id="account-form" method="POST" action="{{ route('user.profile.account') }}">
            @csrf
            @method('PATCH')

            <div class="field">
                <label for="name">Nama / Nama Display</label>
                <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" maxlength="100" required>
                <div class="error">{{ $errors->first('name') }}</div>
            </div>

            <div class="field">
                <label for="username">Username</label>
                <input id="username" type="text" name="username" value="{{ old('username', $user->username) }}" maxlength="100" required autocomplete="off" data-original="{{ $user->username }}">
                <div class="error">{{ $errors->first('username') }}</div>
                <p class="hint">Username digunakan untuk login. Pastikan Anda mengingatnya.</p>
            </div>

            <button class="btn" type="submit">Simpan Profil</button>
        </form>
    </div>

    <div class="card" style="max-width:640px;margin-bottom:20px;">
        <h2 style="font-size:16px;margin:0 0 12px;">Ubah No HP</h2>
        <form method="POST" action="{{ route('user.profile.phone') }}">
            @csrf
            @method('PATCH')

            <div class="field">
                <label for="phone">No HP (opsional)</label>
                <input id="phone" type="text" name="phone" value="{{ old('phone', $user->phone) }}" inputmode="numeric">
                <div class="error">{{ $errors->first('phone') }}</div>
            </div>

            <button class="btn" type="submit">Simpan No HP</button>
        </form>
    </div>

    <div class="card" style="max-width:640px;">
        <h2 style="font-size:16px;margin:0 0 12px;">Ubah Password</h2>
        <form method="POST" action="{{ route('user.profile.password') }}">
            @csrf
            @method('PATCH')

            <div class="field">
                <label for="current_password">Password Saat Ini</label>
                <input id="current_password" type="password" name="current_password" required autocomplete="current-password">
                <div class="error">{{ $errors->first('current_password') }}</div>
            </div>

            <div class="grid-2">
                <div class="field">
                    <label for="password">Password Baru</label>
                    <input id="password" type="password" name="password" required autocomplete="new-password" minlength="8">
                    <div class="error">{{ $errors->first('password') }}</div>
                </div>

                <div class="field">
                    <label for="password_confirmation">Konfirmasi Password Baru</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" minlength="8">
                    <div class="error">{{ $errors->first('password_confirmation') }}</div>
                </div>
            </div>

            <button class="btn" type="submit">Ganti Password</button>
        </form>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const form = document.getElementById('account-form');
            if (!form || typeof window.IPLConfirm !== 'function') {
                return;
            }

            const usernameInput = document.getElementById('username');
            const originalUsername = usernameInput.dataset.original || '';

            form.addEventListener('submit', function (event) {
                if (usernameInput.value.trim() === originalUsername) {
                    return;
                }

                event.preventDefault();

                window.IPLConfirm({
                    title: 'Ubah Username',
                    message: 'Anda akan mengubah username yang digunakan untuk login. Pastikan Anda mengingat username baru Anda.',
                    confirmText: 'Lanjutkan',
                    cancelText: 'Batal',
                    danger: false,
                    onConfirm: function () {
                        form.submit();
                    },
                });
            });
        });
    </script>
@endpush
