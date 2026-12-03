@extends('layouts.app')

@section('title', 'Tagihan IPL - IPL')

@section('content')
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;flex-wrap:wrap;gap:12px;">
        <h1 style="margin:0;">Daftar Tagihan</h1>
        <a class="btn" href="{{ route('admin.invoices.create') }}">Generate Tagihan</a>
    </div>

    <form method="GET" action="{{ route('admin.invoices.index') }}" class="filter-bar">
        <div class="field">
            <label for="search">Cari Invoice / Warga / Blok / Nomor / Periode</label>
            <input type="text" id="search" name="search" value="{{ $search }}" maxlength="100" placeholder="Contoh: IPL-2026-08 atau A-01">
        </div>
        <div class="field">
            <label for="status">Status Tagihan</label>
            <select id="status" name="status">
                <option value="all" {{ $filter === 'all' ? 'selected' : '' }}>Semua</option>
                <option value="unpaid" {{ $filter === 'unpaid' ? 'selected' : '' }}>Unpaid</option>
                <option value="paid" {{ $filter === 'paid' ? 'selected' : '' }}>Paid</option>
                <option value="overdue" {{ $filter === 'overdue' ? 'selected' : '' }}>Overdue</option>
                <option value="partial" {{ $filter === 'partial' ? 'selected' : '' }}>Partial</option>
                <option value="cancelled" {{ $filter === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
            </select>
        </div>
        <button class="btn" type="submit">Cari</button>
        @if ($filter !== 'all' || $search !== '')
            <a class="btn btn-ghost" href="{{ route('admin.invoices.index') }}">Reset</a>
        @endif
    </form>

    <div class="card">
        <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Invoice Number</th>
                    <th>User</th>
                    <th>Property</th>
                    <th>Periode</th>
                    <th>Jatuh Tempo</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($invoices as $invoice)
                    <tr>
                        <td>{{ $invoice->invoice_number }}</td>
                        <td>
                            @if ($invoice->user !== null)
                                {{ $invoice->user->name }}
                            @else
                                <span class="badge empty">Rumah Kosong</span>
                            @endif
                        </td>
                        <td>{{ $invoice->property->type }} - {{ $invoice->property->block ?? '' }} {{ $invoice->property->number }}</td>
                        <td>{{ $invoice->billing_period?->format('M Y') }}</td>
                        <td>{{ $invoice->due_date?->format('d M Y') }}</td>
                        <td>{{ rupiah($invoice->total_amount) }}</td>
                        <td><span class="badge {{ $invoice->status }}">{{ $invoice->status }}</span></td>
                        <td>
                            <a class="btn btn-sm btn-ghost" href="{{ route('admin.invoices.show', $invoice) }}">Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="muted">Belum ada tagihan. Klik "Generate Tagihan".</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        </div>
        <div style="margin-top:16px;">{{ $invoices->links() }}</div>
    </div>
@endsection