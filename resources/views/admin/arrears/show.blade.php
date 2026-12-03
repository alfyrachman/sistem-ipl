@extends('layouts.app')

@section('title', 'Detail Tunggakan - IPL')

@section('content')
    @php
        $categoryClass = $periodCount >= 3 ? 'need' : ($periodCount === 2 ? 'overdue' : ($periodCount === 1 ? 'unpaid' : 'cancelled'));
    @endphp

    <style>
        .badge.need { background: #fef2f2; color: #b91c1c; }
    </style>

    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;flex-wrap:wrap;gap:12px;">
        <h1 style="margin:0;">Detail Tunggakan</h1>
        <a class="btn btn-ghost" href="{{ route('admin.arrears.index') }}">Kembali</a>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:20px;" class="grid-2">
        <div class="card">
            <h2 style="margin:0 0 8px;font-size:17px;">Warga</h2>
            <dl>
                <dt>Nama</dt>
                <dd>{{ $property->user->name }}</dd>

                <dt>Username</dt>
                <dd>{{ $property->user->username }}</dd>

                <dt>No. HP</dt>
                <dd>{{ $property->user->phone ?? '-' }}</dd>
            </dl>
        </div>

        <div class="card">
            <h2 style="margin:0 0 8px;font-size:17px;">Property</h2>
            <dl>
                <dt>Jenis</dt>
                <dd><span class="badge {{ $property->type }}">{{ $property->type }}</span></dd>

                <dt>Blok</dt>
                <dd>{{ $property->block ?? '-' }}</dd>

                <dt>Nomor</dt>
                <dd>{{ $property->number }}</dd>

                <dt>Status Property</dt>
                <dd><span class="badge {{ $property->status }}">{{ $property->status }}</span></dd>

                <dt>Status Kepemilikan</dt>
                <dd><span class="badge {{ $property->ownership_status }}">{{ $property->ownership_status }}</span></dd>
            </dl>
        </div>
    </div>

    <div class="card">
        <h2 style="margin:0 0 12px;font-size:17px;">Invoice yang Menunggak</h2>
        <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Invoice</th>
                    <th>Periode</th>
                    <th>Jatuh Tempo</th>
                    <th>Total</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($invoices as $invoice)
                    <tr>
                        <td>{{ $invoice->invoice_number }}</td>
                        <td>{{ $invoice->billing_period?->format('M Y') }}</td>
                        <td>{{ $invoice->due_date?->format('d M Y') }}</td>
                        <td>{{ rupiah($invoice->total_amount) }}</td>
                        <td><span class="badge {{ $invoice->status }}">{{ $invoice->status }}</span></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="muted">Tidak ada invoice yang menunggak pada property ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        </div>
    </div>

    <div class="card" style="margin-top:20px;">
        <h2 style="margin:0 0 12px;font-size:17px;">Ringkasan</h2>
        <div class="table-wrap">
        <table>
            <tbody>
                <tr>
                    <td>Total Tunggakan</td>
                    <td style="text-align:right;"><strong>{{ rupiah($totalArrears) }}</strong></td>
                </tr>
                <tr>
                    <td>Jumlah Periode</td>
                    <td style="text-align:right;"><strong>{{ $periodCount }} bulan</strong></td>
                </tr>
                <tr>
                    <td>Periode Terlama</td>
                    <td style="text-align:right;"><strong>{{ $earliestPeriod?->format('M Y') ?? '-' }}</strong></td>
                </tr>
                <tr>
                    <td>Kategori</td>
                    <td style="text-align:right;">
                        <span class="badge {{ $categoryClass }}">{{ $category }}</span>
                    </td>
                </tr>
            </tbody>
        </table>
        </div>
    </div>
@endsection