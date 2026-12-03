@extends('layouts.app')

@section('title', 'Edit Transaksi Keuangan - IPL')

@section('content')
    <h1>Edit Transaksi Keuangan</h1>

    <div class="card" style="max-width:640px;">
        <form method="POST" action="{{ route('admin.finance.update', $transaction) }}">
            @csrf
            @method('PUT')

            <div class="field">
                <label for="type">Jenis Transaksi</label>
                <select id="type" name="type" required>
                    <option value="income" @selected(old('type', $transaction->type) === 'income')>Pemasukan</option>
                    <option value="expense" @selected(old('type', $transaction->type) === 'expense')>Pengeluaran</option>
                </select>
                <div class="error">{{ $errors->first('type') }}</div>
            </div>

            <div class="field">
                <label for="fund_type_id">Dana</label>
                <select id="fund_type_id" name="fund_type_id" required>
                    @php
                        $currentFundId = (string) old('fund_type_id', $transaction->fund_type_id);
                        $currentIsActive = $funds->contains('id', (int) $currentFundId);
                    @endphp
                    @if (! $currentIsActive)
                        <option value="{{ $transaction->fund_type_id }}" selected>{{ $transaction->fundType->name }} (tidak aktif)</option>
                    @endif
                    @foreach ($funds as $fund)
                        <option value="{{ $fund->id }}" @selected($currentFundId === (string) $fund->id)>{{ $fund->name }}</option>
                    @endforeach
                </select>
                @if (! $currentIsActive)
                    <p class="muted" style="margin-top:4px;">
                        Dana asli transaksi ini sudah tidak aktif. Nilainya dipertahankan; pilih dana lain hanya jika Anda ingin memindahkannya.
                    </p>
                @endif
                <div class="error">{{ $errors->first('fund_type_id') }}</div>
            </div>

            <div class="field">
                <label for="amount">Nominal (Rp)</label>
                <input id="amount" type="number" name="amount" value="{{ old('amount', $transaction->amount) }}" min="0.01" step="0.01" inputmode="decimal" required>
                <div class="error">{{ $errors->first('amount') }}</div>
            </div>

            <div class="field">
                <label for="transaction_date">Tanggal Transaksi</label>
                <input id="transaction_date" type="date" name="transaction_date" value="{{ old('transaction_date', $transaction->transaction_date->format('Y-m-d')) }}" required>
                <div class="error">{{ $errors->first('transaction_date') }}</div>
            </div>

            <div class="field">
                <label for="description">Keterangan</label>
                <textarea id="description" name="description" maxlength="1000" placeholder="Opsional">{{ old('description', $transaction->description) }}</textarea>
                <div class="error">{{ $errors->first('description') }}</div>
            </div>

            <p class="muted" style="margin:0 0 16px;">
                Pembuat transaksi dan sumber (Manual) tidak dapat diubah.
            </p>

            <button class="btn" type="submit">Simpan Perubahan</button>
            <a class="btn btn-ghost" href="{{ route('admin.finance.show', $transaction) }}">Batal</a>
        </form>
    </div>
@endsection