@extends('layouts.app')

@section('title', 'Generate Tagihan - IPL')

@section('content')
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;flex-wrap:wrap;gap:12px;">
        <h1 style="margin:0;">Generate Tagihan</h1>
        <a class="btn btn-ghost" href="{{ route('admin.invoices.index') }}">Kembali</a>
    </div>

    @if (session('result'))
        <div class="card" style="margin-bottom:20px;">
            <h2 style="margin:0 0 12px;font-size:18px;">Hasil Generate {{ session('generatedPeriod') }}</h2>
            @php
                $result = session('result');
            @endphp
            <div class="table-wrap">
            <table>
                <tbody>
                    <tr>
                        <td>Total Property aktif</td>
                        <td><strong>{{ $result['total'] }}</strong></td>
                    </tr>
                    <tr>
                        <td>Berhasil dibuat</td>
                        <td><strong style="color:#065f46;">{{ $result['created'] }}</strong></td>
                    </tr>
                    <tr>
                        <td>Dilewati (sudah ada tagihan)</td>
                        <td><strong style="color:#92400e;">{{ $result['skipped'] }}</strong></td>
                    </tr>
                    <tr>
                        <td>Gagal (tidak ada tarif aktif)</td>
                        <td><strong style="color:#b91c1c;">{{ $result['failed'] }}</strong></td>
                    </tr>
                </tbody>
            </table>
            </div>
        </div>
    @endif

    <div class="card" style="max-width:560px;">
        <form method="POST" action="{{ route('admin.invoices.generate.post') }}">
            @csrf

            <div class="field">
                <label for="period">Periode Tagihan</label>
                <input id="period" type="month" name="period" value="{{ old('period', $defaultPeriod) }}" required>
                <div class="error">{{ $errors->first('period') }}</div>
            </div>

            <div class="field">
                <label for="due_date">Jatuh Tempo</label>
                <input id="due_date" type="date" name="due_date" value="{{ old('due_date', $defaultDueDate) }}">
                <p class="muted" style="margin-top:4px;">Kosongkan untuk otomatis menggunakan tanggal 10 pada periode tersebut.</p>
                <div class="error">{{ $errors->first('due_date') }}</div>
            </div>

            <button class="btn" type="submit">Generate Sekarang</button>
        </form>
    </div>

    <div class="card" style="max-width:560px;margin-top:20px;">
        <h2 style="margin:0 0 4px;font-size:18px;">Buat Tagihan Rumah Kosong</h2>
        <p class="muted" style="margin-top:0;">Tagihan khusus property kosong memakai nominal tarif yang ditetapkan admin. Tagihan ini tidak masuk tunggakan warga maupun dataset C4.5, dan pembayarannya bersifat opsional.</p>
        <form method="POST" action="{{ route('admin.invoices.generate.empty.post') }}">
            @csrf

            <div class="field">
                <label for="empty_property_id">Rumah/Kios Kosong</label>
                <select id="empty_property_id" name="property_id" required>
                    <option value="">-- Pilih Rumah/Kios Kosong --</option>
                    @foreach ($emptyProperties as $property)
                        <option value="{{ $property->id }}" @selected(old('property_id') == $property->id)>
                            {{ ucfirst($property->type) }} {{ $property->block ?? '-' }}/{{ $property->number }} - {{ $property->empty_rate !== null ? rupiah($property->empty_rate) : 'tarif belum diatur' }}
                        </option>
                    @endforeach
                </select>
                <div class="error">{{ $errors->first('property_id') }}</div>
            </div>

            <div class="field">
                <label for="empty_period">Periode Tagihan</label>
                <input id="empty_period" type="month" name="period" value="{{ old('period', $defaultPeriod) }}" required>
                <div class="error">{{ $errors->first('period') }}</div>
            </div>

            <div class="field">
                <label for="empty_due_date">Jatuh Tempo</label>
                <input id="empty_due_date" type="date" name="due_date" value="{{ old('due_date', $defaultDueDate) }}">
                <div class="error">{{ $errors->first('due_date') }}</div>
            </div>

            <button class="btn" type="submit">Buat Tagihan Kosong</button>
        </form>
    </div>
@endsection