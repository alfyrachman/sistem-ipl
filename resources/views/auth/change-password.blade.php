<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Ganti Password - Sistem IPL</title>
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
                    <h2>Amankan akun Anda sebelum melanjutkan.</h2>
                    <p class="lead">
                        Setiap akun baru wajib mengganti password. Gunakan kombinasi
                        yang kuat dan simpan dengan aman.
                    </p>
                </div>

                <div style="color:#64748b;font-size:12px;">&copy; {{ date('Y') }} Sistem IPL</div>
            </div>

            <div class="auth-panel">
                <div class="auth-card">
                    <h1>Ganti Password</h1>
                    <p class="subtitle">Langkah wajib untuk keamanan akun</p>

                    <div class="notice" style="margin-bottom:20px;">Anda wajib mengganti password dan melengkapi nomor HP sebelum melanjutkan.</div>

                    @if (session('success'))
                        <div class="flash success">{{ session('success') }}</div>
                    @endif

                    @if ($errors->any())
                        <div class="alert">
                            <ul>
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('password.change.store') }}">
                        @csrf

                        <div class="field">
                            <label for="password">Password Baru</label>
                            <input
                                id="password"
                                type="password"
                                name="password"
                                required
                                minlength="8"
                                autofocus
                                autocomplete="new-password"
                            >
                            <div class="error">{{ $errors->first('password') }}</div>
                        </div>

                        <div class="field">
                            <label for="password_confirmation">Konfirmasi Password Baru</label>
                            <input
                                id="password_confirmation"
                                type="password"
                                name="password_confirmation"
                                required
                                minlength="8"
                                autocomplete="new-password"
                            >
                            <div class="error">{{ $errors->first('password_confirmation') }}</div>
                        </div>

                        <div class="field">
                            <label for="phone">Nomor HP</label>
                            <input
                                id="phone"
                                type="text"
                                name="phone"
                                value="{{ old('phone', auth()->user()->phone) }}"
                                required
                                inputmode="numeric"
                                autocomplete="tel"
                            >
                            <div class="hint">Nomor HP digunakan admin untuk menghubungi Anda.</div>
                            <div class="error">{{ $errors->first('phone') }}</div>
                        </div>

                        <button type="submit" class="btn btn-accent">Simpan &amp; Lanjutkan</button>
                    </form>

                    <form class="js-confirm" method="POST" action="{{ route('logout') }}"
                        data-title="Logout"
                        data-message="Apakah Anda ingin keluar?">
                        @csrf
                        <p class="auth-alt">
                            <button type="submit" style="background:none;border:0;color:var(--color-muted);text-decoration:underline;cursor:pointer;font-size:13px;">Keluar</button>
                        </p>
                    </form>
                </div>
            </div>
        </div>
        <div class="modal-overlay" id="ipl-modal-overlay" hidden>
            <div class="modal" role="dialog" aria-modal="true" aria-labelledby="ipl-modal-title">
                <div class="modal-header">
                    <h3 id="ipl-modal-title" style="margin:0;">Konfirmasi</h3>
                </div>
                <div class="modal-body">
                    <p id="ipl-modal-message" style="margin:0;"></p>
                </div>
                <div class="modal-actions">
                    <button type="button" class="btn btn-ghost" id="ipl-modal-cancel">Tidak</button>
                    <button type="button" class="btn btn-danger" id="ipl-modal-confirm">Ya</button>
                </div>
            </div>
        </div>

        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const overlay = document.getElementById('ipl-modal-overlay');
                const modalTitle = document.getElementById('ipl-modal-title');
                const modalMessage = document.getElementById('ipl-modal-message');
                const cancelBtn = document.getElementById('ipl-modal-cancel');
                const confirmBtn = document.getElementById('ipl-modal-confirm');

                if (overlay && modalTitle && modalMessage && cancelBtn && confirmBtn) {
                    window.IPLConfirm = function (options) {
                        const confirmText = options.confirmText || 'Ya';
                        const cancelText = options.cancelText || 'Tidak';
                        const danger = options.danger !== false;

                        modalTitle.textContent = options.title || 'Konfirmasi';
                        modalMessage.textContent = options.message || '';
                        cancelBtn.textContent = cancelText;
                        confirmBtn.textContent = confirmText;

                        if (danger) {
                            confirmBtn.classList.add('btn-danger');
                            confirmBtn.classList.remove('btn-accent');
                        } else {
                            confirmBtn.classList.remove('btn-danger');
                            confirmBtn.classList.add('btn-accent');
                        }

                        overlay.hidden = false;

                        function close() {
                            overlay.hidden = true;
                            cancelBtn.removeEventListener('click', handleCancel);
                            confirmBtn.removeEventListener('click', handleConfirm);
                            overlay.removeEventListener('click', handleOverlayClick);
                            document.removeEventListener('keydown', handleKeydown);
                        }

                        function handleCancel() {
                            close();
                        }

                        function handleConfirm() {
                            close();
                            if (typeof options.onConfirm === 'function') {
                                options.onConfirm();
                            }
                        }

                        function handleOverlayClick(event) {
                            if (event.target === overlay) {
                                close();
                            }
                        }

                        function handleKeydown(event) {
                            if (event.key === 'Escape') {
                                close();
                            }
                        }

                        cancelBtn.addEventListener('click', handleCancel);
                        confirmBtn.addEventListener('click', handleConfirm);
                        overlay.addEventListener('click', handleOverlayClick);
                        document.addEventListener('keydown', handleKeydown);

                        cancelBtn.focus();
                    };

                    document.querySelectorAll('form.js-confirm').forEach(function (form) {
                        form.addEventListener('submit', function (event) {
                            event.preventDefault();

                            window.IPLConfirm({
                                title: form.dataset.title || 'Konfirmasi',
                                message: form.dataset.message || 'Yakin ingin melanjutkan?',
                                confirmText: form.dataset.confirmText || 'Ya',
                                cancelText: form.dataset.cancelText || 'Tidak',
                                onConfirm: function () {
                                    form.submit();
                                },
                            });
                        });
                    });
                }
            });
        </script>
    </body>
</html>