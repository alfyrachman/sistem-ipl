<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Masuk - Sistem IPL</title>
        @vite(['resources/css/app.css'])
    </head>
    <body>
        <div class="auth-page">
            <div class="auth-side">
                <div class="brand">
                    <span class="brand-logo">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                    </span>
                    <span>
                        Sistem IPL
                        <small>Iuran Warga</small>
                    </span>
                </div>

                <div>
                    <h2>Kelola iuran lingkungan secara transparan dan rapi.</h2>
                    <p class="lead">
                        Pencatatan tagihan, tunggakan, hingga sanksi dalam satu sistem
                        yang mudah dipantau oleh pengelola dan warga.
                    </p>
                    <div class="stat-strip">
                        <div>
                            <div class="k">Rumah</div>
                            <div class="v">Rp75rb<span style="font-size:12px;color:#94a3b8;">/bulan</span></div>
                        </div>
                        <div>
                            <div class="k">Kios</div>
                            <div class="v">Rp40rb<span style="font-size:12px;color:#94a3b8;">/bulan</span></div>
                        </div>
                        <div>
                            <div class="k">Jatuh Tempo</div>
                            <div class="v">Tanggal 10</div>
                        </div>
                    </div>
                </div>

                <div style="color:#64748b;font-size:12px;">&copy; {{ date('Y') }} Sistem IPL &mdash; Iuran Pemeliharaan Lingkungan</div>
            </div>

            <div class="auth-panel">
                <div class="auth-card">
                    <h1>Masuk</h1>
                    <p class="subtitle">Sistem Informasi Iuran Warga</p>

                    @if ($errors->any())
                        <div class="alert">
                            <ul>
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('login') }}">
                        @csrf

                        <div class="field">
                            <label for="username">Username</label>
                            <input
                                id="username"
                                type="text"
                                name="username"
                                value="{{ old('username') }}"
                                placeholder="Masukkan username"
                                required
                                autofocus
                                autocomplete="off"
                            >
                            <div class="error">{{ $errors->first('username') }}</div>
                        </div>

                        <div class="field">
                            <label for="password">Password</label>
                            <input
                                id="password"
                                type="password"
                                name="password"
                                placeholder="Masukkan password"
                                required
                                autocomplete="current-password"
                            >
                            <div class="error">{{ $errors->first('password') }}</div>
                        </div>

                        <button type="submit" class="btn btn-accent">Masuk</button>
                    </form>

                    <p class="auth-alt">Mengalami kendala? Hubungi pengelola.</p>
                </div>
            </div>
        </div>
    </body>
</html>