@extends('layouts.app')

@section('title', 'Tarif IPL - IPL')

@section('content')
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;flex-wrap:wrap;gap:12px;">
        <h1 style="margin:0;">Tarif IPL</h1>
        <div>
            <a class="btn" href="{{ route('admin.fees.components.create') }}">+ Tambah Komponen</a>
        </div>
    </div>

    <div class="fees-grid">
        @foreach ($groups as $group)
            <div class="card">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
                    <h2 style="margin:0;font-size:18px;text-transform:capitalize;">{{ $group['type'] }}</h2>
                    <a class="btn btn-sm btn-ghost" href="{{ route('admin.fees.show', $group['type']) }}">Kelola Tarif</a>
                </div>
                <p style="margin:0 0 12px;font-size:22px;font-weight:700;color:#111827;">{{ rupiah($group['total']) }}<span class="muted"> /bulan</span></p>
                @forelse ($group['rates'] as $rate)
                    <div style="display:flex;justify-content:space-between;border-top:1px solid #e5e7eb;padding:8px 0;font-size:14px;">
                        <span>{{ $rate->feeComponent->name }}</span>
                        <strong>{{ rupiah($rate->amount) }}</strong>
                    </div>
                @empty
                    <p class="muted" style="margin:0;">Belum ada komponen tarif untuk {{ $group['type'] }}.</p>
                @endforelse
            </div>
        @endforeach
    </div>

    <div class="card">
        <h2 style="margin:0 0 12px;font-size:18px;">Komponen Tarif</h2>
        @forelse ($components as $component)
            <div style="display:flex;justify-content:space-between;align-items:center;border-top:1px solid #e5e7eb;padding:8px 0;font-size:14px;">
                <div>
                    <strong>{{ $component->name }}</strong>
                    <span class="muted"> ({{ $component->code }})</span>
                </div>
                <span class="badge {{ $component->status }}">{{ $component->status }}</span>
            </div>
        @empty
            <p class="muted" style="margin:0;">Belum ada komponen. Tambahkan komponen lalu pasang tarif per jenis.</p>
        @endforelse
    </div>
@endsection