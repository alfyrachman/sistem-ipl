@extends('layouts.app')

@section('title', 'Tambah Transaksi Keuangan - IPL')

@section('content')
    <h1>Tambah Transaksi Keuangan</h1>

    <div class="card" style="max-width:640px;">
        <form method="POST" action="{{ route('admin.finance.store') }}">
            @csrf

            <div class="field">
                <label for="type">Jenis Transaksi</label>
                <select id="type" name="type" required autofocus>
                    <option value="" {{ old('type') === null ? 'selected' : '' }}>Pilih jenis</option>
                    <option value="income" @selected(old('type') === 'income')>Pemasukan</option>
                    <option value="expense" @selected(old('type') === 'expense')>Pengeluaran</option>
                </select>
                <div class="error">{{ $errors->first('type') }}</div>
            </div>

            <div class="field">
                <label for="fund_type_id">Dana</label>
                <select id="fund_type_id" name="fund_type_id" required>
                    <option value="" {{ old('fund_type_id') === null ? 'selected' : '' }}>Pilih dana</option>
                    @foreach ($funds as $fund)
                        <option value="{{ $fund->id }}" @selected((string) old('fund_type_id') === (string) $fund->id)>{{ $fund->name }}</option>
                    @endforeach
                </select>
                <div class="error">{{ $errors->first('fund_type_id') }}</div>
            </div>

            <div class="field">
                <label for="amount">Nominal (Rp)</label>
                <input id="amount" type="number" name="amount" value="{{ old('amount') }}" min="0.01" step="0.01" inputmode="decimal" required>
                <div class="error">{{ $errors->first('amount') }}</div>
            </div>

            <div class="field">
                <label for="transaction_date">Tanggal Transaksi</label>
                <input id="transaction_date" type="date" name="transaction_date" value="{{ old('transaction_date', now()->format('Y-m-d')) }}" required>
                <div class="error">{{ $errors->first('transaction_date') }}</div>
            </div>

            <div class="field">
                <label for="description">Keterangan</label>
                <textarea id="description" name="description" maxlength="1000" placeholder="Opsional, misalnya: Pembayaran gaji security bulan Juli">{{ old('description') }}</textarea>
                <div class="error">{{ $errors->first('description') }}</div>
            </div>

            <button class="btn" type="submit">Simpan Transaksi</button>
            <a class="btn btn-ghost" href="{{ route('admin.finance.index') }}">Batal</a>
        </form>
    </div>
@endsection