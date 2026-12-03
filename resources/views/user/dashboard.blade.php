@extends('layouts.app')

@section('title', 'Dashboard User - IPL')
@section('page-title', 'Dashboard')
@section('subtitle')
    Halo, {{ $user->name }}
@endsection

@section('content')
    <div class="stat-grid">
        <div class="stat">
            <div class="label">Property Saya</div>
            <div class="value blue">{{ $propertyCount }}</div>
        </div>
        <div class="stat">
            <div class="label">Tagihan Bulan Berjalan</div>
            <div class="value">{{ $currentTotal > 0 ? rupiah($currentTotal) : '-' }}</div>
        </div>
        <div class="stat">
            <div class="label">Belum Dibayar Bulan Ini</div>
            <div class="value {{ $currentUnpaidTotal > 0 ? 'red' : 'green' }}">{{ $currentUnpaidTotal > 0 ? rupiah($currentUnpaidTotal) : 'Rp 0' }}</div>
        </div>
        <div class="stat">
            <div class="label">Tunggakan Periode Sebelumnya</div>
            <div class="value {{ $arrearsTotal > 0 ? 'red' : 'green' }}">{{ $arrearsTotal > 0 ? rupiah($arrearsTotal) : 'Rp 0' }}</div>
        </div>
    </div>

    <div class="section">
        <div class="card">
            <h2>Tagihan Bulan Berjalan <span class="muted">{{ now()->format('F Y') }}</span></h2>
            @forelse ($currentInvoices as $invoice)
                <div class="fund-row">
                    <div>
                        <span class="badge {{ $invoice->property->type }}">{{ $invoice->property->type }}</span>
                        <strong>{{ $invoice->property->block ?? '-' }}/{{ $invoice->property->number }}</strong>
                        <span class="muted"> &mdash; jatuh tempo {{ $invoice->due_date?->format('d M Y') }}</span>
                    </div>
                    <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                        <span class="badge {{ $invoice->status }}">{{ $invoice->status }}</span>
                        <span class="num" style="font-weight:700;">{{ rupiah($invoice->total_amount) }}</span>
                        <a class="btn btn-sm btn-ghost" href="{{ route('user.invoices.show', $invoice) }}">Detail</a>
                    </div>
                </div>
            @empty
                <p class="muted" style="margin:0;">Belum ada tagihan bulan ini.</p>
            @endforelse
            <p style="margin:14px 0 0;">
                <a class="btn btn-ghost btn-sm" href="{{ route('user.invoices.index') }}">Lihat Semua Tagihan</a>
            </p>
        </div>
    </div>

    <div class="section two-col">
        <div class="card">
            <h2>Property Saya</h2>
            @forelse ($properties as $property)
                <div class="fund-row">
                    <div>
                        <span class="badge {{ $property->type }}">{{ $property->type }}</span>
                        <strong>{{ $property->block ?? '-' }}/{{ $property->number }}</strong>
                        <span class="muted"> &mdash; {{ $property->ownership_status }}</span>
                    </div>
                    <div style="display:flex;align-items:center;gap:8px;">
                        <span class="badge {{ $property->status }}">{{ $property->status }}</span>
                        <a class="btn btn-sm btn-ghost" href="{{ route('user.property.show', $property) }}">Detail</a>
                    </div>
                </div>
            @empty
                <p class="muted" style="margin:0;">Anda belum memiliki property terdaftar.</p>
            @endforelse
        </div>

        <div class="card">
            <h2>Tagihan Terbaru</h2>
            @forelse ($recentInvoices as $invoice)
                <div class="fund-row">
                    <div>
                        <strong>{{ $invoice->billing_period?->format('M Y') }}</strong>
                        <div class="muted">{{ $invoice->property->type }} {{ $invoice->property->block ?? '' }} {{ $invoice->property->number }}</div>
                    </div>
                    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                        <span class="badge {{ $invoice->status }}">{{ $invoice->status }}</span>
                        <a class="btn btn-sm btn-ghost" href="{{ route('user.invoices.show', $invoice) }}">Detail</a>
                    </div>
                </div>
            @empty
                <p class="muted" style="margin:0;">Belum ada riwayat tagihan.</p>
            @endforelse
        </div>
    </div>

    <div class="section">
        <div class="card">
            <h2>Pembayaran Terakhir</h2>
            @if ($latestPayment)
                @php
                    $paymentMeta = [
                        'paid' => ['Lunas', 'success'],
                        'pending' => ['Menunggu pembayaran', 'partial'],
                        'expired' => ['Kadaluarsa', 'overdue'],
                        'failed' => ['Gagal', 'overdue'],
                        'cancelled' => ['Dibatalkan', 'cancelled'],
                    ][$latestPayment->transaction_status] ?? ['Status tidak diketahui', 'cancelled'];
                @endphp
                <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
                    <span class="badge {{ $paymentMeta[1] }}" style="font-size:14px;padding:6px 14px;">{{ $paymentMeta[0] }}</span>
                    <span class="muted">
                        {{ rupiah($latestPayment->gross_amount) }}
                        @if ($latestPayment->invoice)
                            &mdash; {{ $latestPayment->invoice->billing_period?->format('M Y') }} ({{ $latestPayment->invoice->property->type }} {{ $latestPayment->invoice->property->block ?? '' }} {{ $latestPayment->invoice->property->number }})
                        @endif
                    </span>
                </div>
                @if ($latestPayment->paid_at)
                    <p class="muted" style="margin:10px 0 0;">Dibayar pada {{ $latestPayment->paid_at->format('d M Y H:i') }}.</p>
                @endif
            @else
                <p class="muted" style="margin:0;">Belum ada riwayat pembayaran.</p>
            @endif
        </div>
    </div>

    <div class="section">
        <div class="card">
            <h2>Bantuan</h2>
            <p class="muted" style="margin:0;">
                Kesulitan membayar atau melihat tagihan? Hubungi pengelola
                melalui kontak resmi, atau perbarui nomor HP pada halaman profil.
            </p>
        </div>
    </div>
@endsection