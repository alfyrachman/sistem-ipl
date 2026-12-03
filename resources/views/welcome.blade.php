<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Sistem IPL - Iuran Pemeliharaan Lingkungan</title>
        @vite(['resources/css/app.css'])
        <style>
            .landing {
                min-height: 100vh;
                background:
                    radial-gradient(1200px 600px at 85% -5%, rgba(34, 197, 94, 0.15), transparent 55%),
                    radial-gradient(900px 500px at 0% 100%, rgba(14, 165, 233, 0.10), transparent 50%),
                    var(--color-background);
            }
            .landing-nav {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 16px;
                padding: 20px 40px;
                max-width: 1200px;
                margin: 0 auto;
                flex-wrap: wrap;
            }
            .landing-nav .brand { padding: 0; }
            .landing-nav .links { display: flex; align-items: center; gap: 14px; flex-wrap: wrap; }
            .landing-nav a { color: var(--color-on-primary); font-size: 14px; font-weight: 500; }
            .landing-nav a:hover,
            .landing-nav a:focus,
            .landing-nav a:active {
                color: var(--color-accent);
            }
            .landing-nav a:focus-visible {
                outline: 2px solid var(--color-accent);
                outline-offset: 2px;
                border-radius: 4px;
            }
            .hero {
                padding: 70px 40px 60px;
                max-width: 900px;
                margin: 0 auto;
                text-align: center;
            }
            .hero h1 {
                font-size: clamp(30px, 5vw, 48px);
                line-height: 1.15;
                margin: 0 0 18px;
            }
            .hero h1 .accent {
                color: var(--color-accent-strong);
            }
            .hero .lead {
                color: var(--color-muted);
                font-size: 17px;
                max-width: 60ch;
                margin: 0 auto 30px;
            }
            .hero .cta-row { display: flex; gap: 12px; justify-content: center; flex-wrap: wrap; }
            .features {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
                gap: 16px;
                max-width: 1100px;
                margin: 0 auto;
                padding: 20px 40px 80px;
            }
            .feature {
                background: var(--color-surface);
                border: 1px solid var(--color-border);
                border-radius: var(--radius);
                box-shadow: var(--shadow-sm);
                padding: 22px;
            }
            .feature svg {
                width: 26px;
                height: 26px;
                color: var(--color-accent-strong);
                margin-bottom: 12px;
            }
            .feature h3 { margin: 0 0 6px; font-size: 16px; }
            .feature p { margin: 0; color: var(--color-muted); font-size: 14px; }
            .tarif {
                max-width: 1100px;
                margin: 0 auto;
                padding: 0 40px 80px;
            }
            .tarif-grid {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
                gap: 16px;
            }
            .tarif-card {
                background: var(--color-surface);
                border: 1px solid var(--color-border-strong);
                border-radius: var(--radius);
                box-shadow: var(--shadow-sm);
                padding: 26px;
            }
            .tarif-card .name { font-size: 14px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.04em; color: var(--color-muted); }
            .tarif-card .price { font-size: 34px; font-weight: 700; font-family: var(--font-mono); margin: 8px 0 16px; }
            .tarif-card .price span { font-size: 14px; color: var(--color-muted); font-family: var(--font-sans); font-weight: 400; }
            .tarif-card ul { list-style: none; margin: 0; padding: 0; }
            .tarif-card li { padding: 7px 0; border-top: 1px solid var(--color-border); font-size: 14px; display: flex; justify-content: space-between; }
            .tarif-card li span.num { font-family: var(--font-mono); font-weight: 600; }
            .landing-foot {
                border-top: 1px solid var(--color-border);
                padding: 26px 40px;
                text-align: center;
                color: var(--color-muted);
                font-size: 13px;
            }
            @media (max-width: 640px) {
                .hero { padding: 48px 20px 40px; }
                .features, .tarif { padding-left: 20px; padding-right: 20px; }
                .landing-nav { padding: 16px 20px; }
            }
        </style>
    </head>
    <body>
        <div class="landing">
            <nav class="landing-nav">
                <div class="brand">
                    <span class="brand-logo">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                    </span>
                    <span>
                        Sistem IPL
                        <small>Iuran Warga</small>
                    </span>
                </div>
                <div class="links">
                    @auth
                        <a class="btn" href="{{ auth()->user()->role === 'admin' ? route('admin.dashboard') : route('user.dashboard') }}">Buka Dashboard</a>
                    @endauth
                </div>
            </nav>

            <header class="hero">
                <h1>Iuran lingkungan, <span class="accent">transparan</span> untuk semua.</h1>
                <p class="lead">
                    Sistem IPL membantu pengelola mencatat tagihan bulanan warga,
                    memantau tunggakan, dan menyusun keuangan tiap dana
                    &mdash; Security, Sampah, Kas, Dana Sosial, dan TPJ.
                </p>
                <div class="cta-row">
                    @auth
                        <a class="btn btn-accent" href="{{ auth()->user()->role === 'admin' ? route('admin.dashboard') : route('user.dashboard') }}">Buka Dashboard</a>
                    @else
                        <a class="btn btn-accent" href="{{ route('login') }}">Masuk</a>
                    @endauth
                </div>
            </header>

            <section class="features">
                <div class="feature">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                    <h3>Tagihan Bulanan</h3>
                    <p>Tagihan otomatis per unit dengan rincian komponen tarif yang disimpan tetap.</p>
                </div>
                <div class="feature">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-9-9c2.52 0 4.93 1 6.74 2.74L21 8"/><polyline points="21 3 21 8 16 8"/></svg>
                    <h3>Pantau Tunggakan</h3>
                    <p>Kepatuhan pembayaran terlihat jelas, termasuk sanksi bila tunggakan melewati tiga bulan.</p>
                </div>
                <div class="feature">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
                    <h3>Keuangan per Dana</h3>
                    <p>Pemasukan dan pengeluaran dihitung terpisah untuk setiap dana lingkungan.</p>
                </div>
                <div class="feature">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    <h3>Data Warga</h3>
                    <p>Pemilik dan penyewa rumah/kios terkelola dalam satu basis data warga.</p>
                </div>
            </section>

            <section class="tarif" id="tarif">
                <h2 style="text-align:center;margin-bottom:20px;">Tarif IPL</h2>
                <div class="tarif-grid">
                    <div class="tarif-card">
                        <div class="name">Rumah</div>
                        <div class="price">Rp75.000<span>/bulan</span></div>
                        <ul>
                            <li>Security <span class="num">Rp40.000</span></li>
                            <li>Sampah <span class="num">Rp15.000</span></li>
                            <li>Kas <span class="num">Rp10.000</span></li>
                            <li>Dana Sosial <span class="num">Rp5.000</span></li>
                            <li>TPJ <span class="num">Rp5.000</span></li>
                        </ul>
                    </div>
                    <div class="tarif-card">
                        <div class="name">Kios</div>
                        <div class="price">Rp40.000<span>/bulan</span></div>
                        <ul>
                            <li>Security <span class="num">Rp20.000</span></li>
                            <li>Sampah <span class="num">Rp15.000</span></li>
                            <li>Dana Sosial <span class="num">Rp5.000</span></li>
                        </ul>
                    </div>
                </div>
            </section>

            <footer class="landing-foot">
                Sistem IPL &mdash; Iuran Pemeliharaan Lingkungan &middot; Laravel v{{ Illuminate\Foundation\Application::VERSION }}
            </footer>
        </div>
    </body>
</html>