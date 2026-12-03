@extends('layouts.app')

@section('title', 'Detail Pembayaran - IPL')

@section('content')
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;flex-wrap:wrap;gap:12px;">
        <h1 style="margin:0;">Detail Pembayaran</h1>
        <a class="btn btn-ghost" href="{{ route('admin.payments.index') }}">Kembali</a>
    </div>

    <div class="card" style="max-width:720px;">
        <dl>
            <dt>Order ID</dt>
            <dd class="mono">{{ $transaction->order_id }}</dd>

            <dt>Warga</dt>
            <dd>{{ $transaction->user?->name ?? '-' }} @if ($transaction->user) ({{ $transaction->user->username }}) @endif</dd>

            <dt>Status</dt>
            <dd><span class="badge {{ $transaction->transaction_status }}">{{ payment_status_label($transaction->transaction_status) }}</span></dd>

            <dt>Jenis Pembayaran</dt>
            <dd>{{ payment_type_label($transaction->isBulk()) }}</dd>

            <dt>Nominal</dt>
            <dd class="num">{{ rupiah($transaction->gross_amount) }}</dd>

            <dt>Metode Pembayaran</dt>
            <dd>{{ payment_method_label($transaction->payment_method) }}</dd>

            <dt>Transaction ID Midtrans</dt>
            <dd class="mono">{{ $transaction->transaction_id ?? '-' }}</dd>

            <dt>Waktu Transaksi</dt>
            <dd>{{ $transaction->transaction_time?->format('d M Y H:i') ?? '-' }}</dd>

            <dt>Waktu Pembayaran</dt>
            <dd>{{ $transaction->paid_at?->format('d M Y H:i') ?? '-' }}</dd>
        </dl>
    </div>

    <div class="card" style="max-width:720px;margin-top:20px;">
        <h2 style="margin:0 0 12px;font-size:18px;">Invoice Terkait</h2>
        <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>No Invoice</th>
                    <th>Property</th>
                    <th>Periode</th>
                    <th>Nominal</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($transaction->isBulk() ? $transaction->invoices : collect([$transaction->invoice])->filter() as $invoice)
                    <tr>
                        <td>{{ $invoice->invoice_number }}</td>
                        <td>{{ ucfirst($invoice->property->type) }} {{ $invoice->property->block ?? '' }} {{ $invoice->property->number }}</td>
                        <td>{{ $invoice->billing_period?->format('M Y') }}</td>
                        <td class="num">{{ rupiah($invoice->total_amount) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="muted">Tidak ada tagihan terkait.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        </div>
    </div>
@endsection