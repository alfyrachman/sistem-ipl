@extends('layouts.app')

@section('title', 'Detail Transaksi Keuangan - IPL')

@section('content')
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;flex-wrap:wrap;gap:12px;">
        <h1 style="margin:0;">Detail Transaksi</h1>
        <div>
            <a class="btn" href="{{ route('admin.finance.edit', $transaction) }}">Edit</a>
            <a class="btn btn-ghost" href="{{ route('admin.finance.index') }}">Kembali</a>        </div>
    </div>

    <div class="card" style="max-width:640px;">
        <dl>
            <dt>Tanggal Transaksi</dt>
            <dd>{{ $transaction->transaction_date->format('d M Y') }}</dd>

            <dt>Dana</dt>
            <dd>{{ $transaction->fundType->name }}</dd>

            <dt>Jenis Transaksi</dt>
            <dd>
                @if ($transaction->type === 'income')
                    <span class="badge" style="background:#dcfce7;color:#166534;">Pemasukan</span>
                @else
                    <span class="badge" style="background:#fee2e2;color:#b91c1c;">Pengeluaran</span>
                @endif
            </dd>

            <dt>Nominal</dt>
            <dd><strong>{{ rupiah($transaction->amount) }}</strong></dd>

            <dt>Keterangan</dt>
            <dd>{{ $transaction->description ?: '-' }}</dd>

            <dt>Dibuat oleh</dt>
            <dd>{{ $transaction->creator->name }}</dd>

            <dt>Sumber</dt>
            <dd>
                @if ($transaction->reference_type === 'manual')
                    <span class="badge" style="background:#e0e7ff;color:#3730a3;">Manual</span>
                @else
                    <span class="badge">{{ $transaction->reference_type ?? '-' }}</span>
                    @if ($transaction->reference_id !== null)
                        <span class="muted">#{{ $transaction->reference_id }}</span>
                    @endif
                @endif
            </dd>

            <dt>Dibuat pada</dt>
            <dd>{{ $transaction->created_at?->format('d M Y H:i') }}</dd>
        </dl>
    </div>
@endsection