<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>@yield('title', 'Sistem IPL')</title>
        @vite(['resources/css/app.css'])
    </head>
    <body>
        <div class="app-shell">
            <aside class="sidebar" id="sidebar">
                <div class="brand">
                    <span class="brand-logo">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                    </span>
                    <span>
                        Sistem IPL
                        <small>Iuran Warga</small>
                    </span>
                </div>

                <nav class="side-nav">
                    @if (auth()->user()->role === 'admin')
                        <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
                            <span class="nav-label">Dashboard</span>
                        </a>
                        <a href="{{ route('admin.users.index') }}" class="{{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                            <span class="nav-label">Warga</span>
                        </a>
                        <a href="{{ route('admin.properties.index') }}" class="{{ request()->routeIs('admin.properties.*') ? 'active' : '' }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                            <span class="nav-label">Rumah/Kios</span>
                        </a>
                        <a href="{{ route('admin.fees.index') }}" class="{{ request()->routeIs('admin.fees.*') ? 'active' : '' }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
                            <span class="nav-label">Tarif</span>
                        </a>
                        <a href="{{ route('admin.invoices.index') }}" class="{{ request()->routeIs('admin.invoices.*') ? 'active' : '' }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                            <span class="nav-label">Tagihan</span>
                        </a>
                        <a href="{{ route('admin.arrears.index') }}" class="{{ request()->routeIs('admin.arrears.*') ? 'active' : '' }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-9-9c2.52 0 4.93 1 6.74 2.74L21 8"/><polyline points="21 3 21 8 16 8"/></svg>
                            <span class="nav-label">Tunggakan</span>
                        </a>
                        <a href="{{ route('admin.prediction.index') }}" class="{{ request()->routeIs('admin.prediction.*') ? 'active' : '' }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
                            <span class="nav-label">Prediksi C4.5</span>
                        </a>
                        <a href="{{ route('admin.finance.index') }}" class="{{ request()->routeIs('admin.finance.*') ? 'active' : '' }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
                            <span class="nav-label">Keuangan</span>
                        </a>
                        <a href="{{ route('admin.payments.index') }}" class="{{ request()->routeIs('admin.payments.*') ? 'active' : '' }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
                            <span class="nav-label">Pembayaran</span>
                        </a>
                        <a href="{{ route('admin.reports.index') }}" class="{{ request()->routeIs('admin.reports.*') ? 'active' : '' }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
                            <span class="nav-label">Laporan</span>
                        </a>
                    @else
                        <a href="{{ route('user.dashboard') }}" class="{{ request()->routeIs('user.dashboard') ? 'active' : '' }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
                            <span class="nav-label">Dashboard</span>
                        </a>
                        <a href="{{ route('user.property.index') }}" class="{{ request()->routeIs('user.property.*') ? 'active' : '' }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                            <span class="nav-label">Property Saya</span>
                        </a>
                        <a href="{{ route('user.invoices.index') }}" class="{{ request()->routeIs('user.invoices.*') ? 'active' : '' }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                            <span class="nav-label">Tagihan Saya</span>
                        </a>
                        <a href="{{ route('user.payments.index') }}" class="{{ request()->routeIs('user.payments.*') ? 'active' : '' }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
                            <span class="nav-label">Riwayat Pembayaran</span>
                        </a>
                        <a href="{{ route('user.profile') }}" class="{{ request()->routeIs('user.profile') ? 'active' : '' }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                            <span class="nav-label">Profil</span>
                        </a>
                    @endif
                </nav>

                <div class="side-foot">
                    <div class="side-user">
                        <strong>{{ auth()->user()->name }}</strong>
                        <span class="role">{{ auth()->user()->role }}</span>
                    </div>
                    <form class="js-confirm" method="POST" action="{{ route('logout') }}"
                        data-title="Logout"
                        data-message="Apakah Anda ingin keluar?">
                        @csrf
                        <button type="submit" class="btn-ghost btn-sm" style="width:100%;margin-top:8px;">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="16" height="16"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                            Keluar
                        </button>
                    </form>
                </div>
            </aside>

            <div class="main">
                <div class="main-top">
                    <div style="display:flex;align-items:center;gap:12px;">
                        <button class="menu-toggle" id="menu-toggle" aria-label="Buka menu">&equiv;</button>
                        <div>
                            <h1>
                                @hasSection('page-title')
                                    @yield('page-title')
                                @else
                                    @yield('title', 'Sistem IPL')
                                @endif
                            </h1>
                            <span class="sub">@yield('subtitle')</span>
                        </div>
                    </div>
                </div>

                <main class="main-content">
                    @if (session('success'))
                        <div class="flash success">
                            <strong>Berhasil:</strong> {{ session('success') }}
                        </div>
                    @endif

                    @if (session('status'))
                        <div class="flash info">{{ session('status') }}</div>
                    @endif

                    @if ($errors->any())
                        <div class="alert">
                            <strong>Terjadi kesalahan:</strong>
                            <ul>
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @yield('content')
                </main>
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
                const sidebar = document.getElementById('sidebar');
                const toggle = document.getElementById('menu-toggle');
                if (sidebar && toggle) {
                    toggle.addEventListener('click', function () {
                        sidebar.classList.toggle('open');
                    });
                    document.addEventListener('click', function (e) {
                        if (sidebar.classList.contains('open') &&
                            !sidebar.contains(e.target) &&
                            !toggle.contains(e.target)) {
                            sidebar.classList.remove('open');
                        }
                    });
                }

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
        @stack('scripts')
    </body>
</html>