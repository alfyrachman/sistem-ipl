@extends('layouts.app')

@section('title', 'Laporan IPL')

@section('content')
    <h1>Laporan IPL</h1>

    <div class="card" style="max-width:640px;">
        <h2>Generate Laporan Excel</h2>
        <p class="muted">Pilih periode laporan, lalu klik tombol untuk mengunduh file Excel berisi rekapitulasi tagihan, pembayaran, tunggakan, dan transaksi keuangan.</p>

        <form method="GET" action="{{ route('admin.reports.export') }}">
            <div class="field">
                <label for="from">Periode Awal</label>
                <input id="from" type="date" name="from" value="{{ old('from', request('from')) }}" maxlength="10" required>
                <div class="error">{{ $errors->first('from') }}</div>
            </div>

            <div class="field">
                <label for="to">Periode Akhir</label>
                <input id="to" type="date" name="to" value="{{ old('to', request('to')) }}" maxlength="10" required>
                <div class="error">{{ $errors->first('to') }}</div>
            </div>

            @if ($errors->has('period'))
                <div class="alert">
                    <strong>{{ $errors->first('period') }}</strong>
                </div>
            @endif

            <button class="btn" type="submit">Generate Laporan Excel</button>
        </form>
    </div>
@endsection