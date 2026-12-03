@extends('layouts.app')

@section('title', 'Riwayat Pembayaran - IPL')

@section('content')
    <h1>Riwayat Pembayaran</h1>

    <div class="card">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>No Transaksi</th>
                        <th>Tagihan</th>
                        <th>Nominal</th>
                        <th>Jenis</th>
                        <th>Metode</th>
                        <th>Waktu Transaksi</th>
                        <th>Waktu Bayar</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($transactions as $transaction)
                        <tr>
                            <td class="mono">{{ $transaction->order_id }}</td>
                            <td>
                                @if ($transaction->isBulk())
                                    <span class="muted">{{ $transaction->invoices->count() }} tagihan</span>
                                    <div class="muted">{{ $transaction->invoices->map(fn ($invoice) => $invoice->billing_period?->format('M Y'))->filter()->join(', ') }}</div>
                                @else
                                    {{ $transaction->invoice?->invoice_number }}
                                    <div class="muted">{{ $transaction->invoice?->billing_period?->format('M Y') }}</div>
                                @endif
                            </td>
                            <td class="num">{{ rupiah($transaction->gross_amount) }}</td>
                            <td>
                                @if ($transaction->isBulk())
                                    <span class="badge" style="background:#ede9fe;color:#5b21b6;">{{ payment_type_label(true) }}</span>
                                @else
                                    <span class="muted">{{ payment_type_label(false) }}</span>
                                @endif
                            </td>
                            <td>{{ payment_method_label($transaction->payment_method) }}</td>
                            <td>{{ $transaction->transaction_time?->format('d M Y H:i') ?? '-' }}</td>
                            <td>{{ $transaction->paid_at?->format('d M Y H:i') ?? '-' }}</td>
                            <td><span class="badge {{ $transaction->transaction_status }}">{{ payment_status_label($transaction->transaction_status) }}</span></td>
                            <td>
                                <a class="btn btn-sm btn-ghost" href="{{ route('user.payments.show', $transaction) }}">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="muted">Belum ada riwayat pembayaran.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div style="margin-top:16px;">{{ $transactions->links() }}</div>
    </div>
@endsection