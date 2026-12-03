@extends('layouts.app')

@section('title', 'Detail Tagihan - IPL')

@section('content')
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;flex-wrap:wrap;gap:12px;">
        <h1 style="margin:0;">Detail Tagihan</h1>
        <a class="btn btn-ghost" href="{{ route('admin.invoices.index') }}">Kembali</a>
    </div>

    <div class="card" style="max-width:720px;">
        <dl>
            <dt>Invoice Number</dt>
            <dd>{{ $invoice->invoice_number }}</dd>

            <dt>User</dt>
            <dd>
                @if ($invoice->user !== null)
                    {{ $invoice->user->name }} ({{ $invoice->user->username }})
                @else
                    <span class="badge empty">Rumah Kosong</span>
                @endif
            </dd>

            <dt>Property</dt>
            <dd>{{ ucfirst($invoice->property->type) }} - {{ $invoice->property->block ?? '' }} {{ $invoice->property->number }} ({{ $invoice->property->ownership_status }})</dd>

            <dt>Periode</dt>
            <dd>{{ $invoice->billing_period?->format('M Y') }}</dd>

            <dt>Jatuh Tempo</dt>
            <dd>{{ $invoice->due_date?->format('d M Y') }}</dd>

            <dt>Status</dt>
            <dd><span class="badge {{ $invoice->status }}">{{ $invoice->status }}</span></dd>
        </dl>
    </div>

    <div class="card" style="max-width:720px;margin-top:20px;">
        <h2 style="margin:0 0 12px;font-size:18px;">Item Tagihan</h2>
        <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Komponen</th>
                    <th>Nominal</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($invoice->invoiceItems as $item)
                    <tr>
                        <td>{{ $item->component_name }}</td>
                        <td>{{ rupiah($item->amount) }}</td>
                        <td><span class="badge {{ $item->status }}">{{ $item->status }}</span></td>
                    </tr>
                @endforeach
                <tr style="border-top:2px solid #111827;">
                    <td><strong>Subtotal</strong></td>
                    <td><strong>{{ rupiah($invoice->subtotal) }}</strong></td>
                    <td></td>
                </tr>
                <tr>
                    <td><strong>Total</strong></td>
                    <td><strong>{{ rupiah($invoice->total_amount) }}</strong></td>
                    <td></td>
                </tr>
            </tbody>
        </table>
        </div>
    </div>
@endsection