@extends('layouts.app')

@section('title', 'Pembayaran - IPL')

@section('content')
    <style>
        .filter-bar { display: flex; gap: 12px; flex-wrap: wrap; align-items: flex-end; margin-bottom: 16px; }
        .filter-bar .field { flex: 1; min-width: 180px; margin-bottom: 0; }
        .filter-bar select { width: auto; min-width: 160px; }
        .filter-bar input[type="date"] { width: auto; }
    </style>

    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;flex-wrap:wrap;gap:12px;">
        <h1 style="margin:0;">Data Pembayaran</h1>
    </div>

    <div class="card">
        <form method="GET" action="{{ route('admin.payments.index') }}" class="filter-bar">
            <div class="field">
                <label for="search">Cari Nama / Username / Order ID / Transaction ID / No Invoice</label>
                <input type="text" id="search" name="search" value="{{ $filters['search'] }}" maxlength="100" placeholder="Contoh: Harys atau IPL-BULK-20260814">
            </div>
            <div class="field">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="all" {{ $filters['status'] === 'all' ? 'selected' : '' }}>Semua</option>
                    <option value="pending" {{ $filters['status'] === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="paid" {{ $filters['status'] === 'paid' ? 'selected' : '' }}>Paid</option>
                    <option value="failed" {{ $filters['status'] === 'failed' ? 'selected' : '' }}>Failed</option>
                    <option value="expired" {{ $filters['status'] === 'expired' ? 'selected' : '' }}>Expired</option>
                    <option value="cancelled" {{ $filters['status'] === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                </select>
            </div>
            <div class="field">
                <label for="method">Metode</label>
                <select id="method" name="method">
                    <option value="" {{ $filters['method'] === null ? 'selected' : '' }}>Semua</option>
                    @foreach ($methods as $paymentMethod)
                        <option value="{{ $paymentMethod }}" {{ $filters['method'] === $paymentMethod ? 'selected' : '' }}>{{ payment_method_label($paymentMethod) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="from">Dari Tanggal</label>
                <input type="date" id="from" name="from" value="{{ $filters['from'] }}">
            </div>
            <div class="field">
                <label for="to">Sampai Tanggal</label>
                <input type="date" id="to" name="to" value="{{ $filters['to'] }}">
            </div>
            <button class="btn" type="submit">Cari</button>
            @if ($filters['search'] !== '' || $filters['status'] !== 'all' || $filters['method'] !== null || $filters['from'] !== null || $filters['to'] !== null)
                <a class="btn btn-ghost" href="{{ route('admin.payments.index') }}">Reset</a>
            @endif
        </form>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Nama Warga</th>
                        <th>Invoice</th>
                        <th>Jenis</th>
                        <th>Nominal</th>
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
                            <td>{{ $transaction->user?->name ?? '-' }}</td>
                            <td>
                                @if ($transaction->isBulk())
                                    <span class="muted">{{ $transaction->invoices->count() }} tagihan</span>
                                    <div class="muted">{{ $transaction->invoices->map(fn ($invoice) => $invoice->invoice_number)->take(2)->join(', ') }}</div>
                                @else
                                    {{ $transaction->invoice?->invoice_number }}
                                @endif
                            </td>
                            <td>
                                @if ($transaction->isBulk())
                                    <span class="badge" style="background:#ede9fe;color:#5b21b6;">{{ payment_type_label(true) }}</span>
                                @else
                                    <span class="muted">{{ payment_type_label(false) }}</span>
                                @endif
                            </td>
                            <td class="num">{{ rupiah($transaction->gross_amount) }}</td>
                            <td>{{ payment_method_label($transaction->payment_method) }}</td>
                            <td>{{ $transaction->transaction_time?->format('d M Y H:i') ?? '-' }}</td>
                            <td>{{ $transaction->paid_at?->format('d M Y H:i') ?? '-' }}</td>
                            <td><span class="badge {{ $transaction->transaction_status }}">{{ payment_status_label($transaction->transaction_status) }}</span></td>
                            <td>
                                <a class="btn btn-sm btn-ghost" href="{{ route('admin.payments.show', $transaction) }}">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="muted">Belum ada data pembayaran.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div style="margin-top:16px;">{{ $transactions->links() }}</div>
    </div>
@endsection