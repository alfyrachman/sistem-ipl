@extends('layouts.app')

@section('title', 'Tarif '.ucfirst($type).' - IPL')

@section('content')
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;flex-wrap:wrap;gap:12px;">
        <h1 style="margin:0;">Tarif {{ ucfirst($type) }}</h1>
        <a class="btn btn-ghost" href="{{ route('admin.fees.index') }}">Kembali</a>
    </div>

    <div class="card" style="margin-bottom:20px;">
        <p style="margin:0 0 8px;font-size:22px;font-weight:700;">
            Total saat ini: {{ rupiah($total) }} <span class="muted">/bulan</span>
        </p>
        @forelse ($currentRates as $rate)
            <div style="display:flex;justify-content:space-between;border-top:1px solid #e5e7eb;padding:8px 0;font-size:14px;">
                <span>{{ $rate->feeComponent->name }}</span>
                <strong>{{ rupiah($rate->amount) }}</strong>
            </div>
        @empty
            <p class="muted" style="margin:0;">Belum ada tarif aktif untuk {{ $type }}.</p>
        @endforelse
    </div>

    <div class="card" style="max-width:640px;margin-bottom:20px;">
        <h2 style="margin:0 0 12px;font-size:18px;">Tambah Tarif</h2>
        <form method="POST" action="{{ route('admin.fees.rates.store') }}">
            @csrf
            <input type="hidden" name="property_type" value="{{ $type }}">

            <div class="field">
                <label for="fee_component_id">Komponen</label>
                <select id="fee_component_id" name="fee_component_id" required>
                    <option value="">-- Pilih Komponen --</option>
                    @foreach ($components as $component)
                        <option value="{{ $component->id }}" @selected(old('fee_component_id') == $component->id)>
                            {{ $component->name }} ({{ $component->code }})
                        </option>
                    @endforeach
                </select>
                <div class="error">{{ $errors->first('fee_component_id') }}</div>
            </div>

            <div class="field">
                <label for="amount">Nominal</label>
                <input id="amount" type="number" name="amount" value="{{ old('amount') }}" min="0" step="0.01" required>
                <div class="error">{{ $errors->first('amount') }}</div>
            </div>

            <div class="grid-2">
                <div class="field">
                    <label for="effective_from">Efektif Dari</label>
                    <input id="effective_from" type="date" name="effective_from" value="{{ old('effective_from') }}" required>
                    <div class="error">{{ $errors->first('effective_from') }}</div>
                </div>

                <div class="field">
                    <label for="effective_until">Efektif Sampai</label>
                    <input id="effective_until" type="date" name="effective_until" value="{{ old('effective_until') }}">
                    <div class="error">{{ $errors->first('effective_until') }}</div>
                </div>
            </div>

            <button class="btn" type="submit">Simpan Tarif</button>
        </form>
    </div>

    <div class="card">
        <h2 style="margin:0 0 12px;font-size:18px;">Riwayat Tarif</h2>
        <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Komponen</th>
                    <th>Nominal</th>
                    <th>Efektif Dari</th>
                    <th>Efektif Sampai</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rates as $rate)
                    <tr>
                        <td>{{ $rate->feeComponent->name }} ({{ $rate->feeComponent->code }})</td>
                        <td>{{ rupiah($rate->amount) }}</td>
                        <td>{{ $rate->effective_from?->format('d M Y') }}</td>
                        <td>{{ $rate->effective_until?->format('d M Y') ?? '-' }}</td>
                        <td><span class="badge {{ $rate->status }}">{{ $rate->status }}</span></td>
                        <td>
                            @if ($rate->status === 'active')
                                <form class="inline" method="POST" action="{{ route('admin.fees.rates.deactivate', $rate) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button class="btn btn-sm btn-warn" type="submit">Nonaktifkan</button>
                                </form>
                            @else
                                <span class="muted">-</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="muted">Belum ada data tarif.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        </div>
    </div>
@endsection