@extends('layouts.app')

@section('title', 'Keuangan - IPL')

@section('content')
    <style>
        .filter-bar { display: flex; gap: 12px; flex-wrap: wrap; align-items: flex-end; margin-bottom: 16px; }
        .filter-bar .field { flex: 1; min-width: 180px; margin-bottom: 0; }
        .filter-bar select { width: auto; min-width: 160px; }
        .filter-bar input[type="date"] { width: auto; }
    </style>

    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;flex-wrap:wrap;gap:12px;">
        <h1 style="margin:0;">Keuangan</h1>
        <a class="btn" href="{{ route('admin.finance.create') }}">Tambah Transaksi</a>
    </div>

    <div class="stat-grid">
        <div class="stat"><div class="label">Total Pemasukan</div><div class="value green">{{ rupiah($totalIncome) }}</div></div>
        <div class="stat"><div class="label">Total Pengeluaran</div><div class="value red">{{ rupiah($totalExpense) }}</div></div>
        <div class="stat"><div class="label">Saldo</div><div class="value blue">{{ rupiah($balance) }}</div></div>
    </div>

    <div class="section">
        <div class="card">
            <h2>Saldo per Dana</h2>
            @forelse ($fundBalances as $fund)
                <div class="fund-row">
                    <div>
                        <strong>{{ $fund['name'] }}</strong>
                        <span class="muted"> &mdash; pemasukan {{ rupiah($fund['income']) }}, pengeluaran {{ rupiah($fund['expense']) }}</span>
                    </div>
                    <span class="num">{{ rupiah($fund['balance']) }}</span>
                </div>
            @empty
                <p class="muted" style="margin:0;">Belum ada dana aktif.</p>
            @endforelse
        </div>
    </div>

    <div class="card">
        <form method="GET" action="{{ route('admin.finance.index') }}" class="filter-bar">
            <div class="field">
                <label for="from">Tanggal Mulai</label>
                <input type="date" id="from" name="from" value="{{ $filters['from'] }}">
            </div>
            <div class="field">
                <label for="to">Tanggal Akhir</label>
                <input type="date" id="to" name="to" value="{{ $filters['to'] }}">
            </div>
            <div class="field">
                <label for="type">Jenis</label>
                <select id="type" name="type">
                    <option value="" {{ $filters['type'] === null ? 'selected' : '' }}>Semua</option>
                    <option value="income" {{ $filters['type'] === 'income' ? 'selected' : '' }}>Pemasukan</option>
                    <option value="expense" {{ $filters['type'] === 'expense' ? 'selected' : '' }}>Pengeluaran</option>
                </select>
            </div>
            <div class="field">
                <label for="fund_type_id">Dana</label>
                <select id="fund_type_id" name="fund_type_id">
                    <option value="" {{ $filters['fund_type_id'] === null ? 'selected' : '' }}>Semua Dana</option>
                    @foreach ($funds as $fund)
                        <option value="{{ $fund->id }}" {{ $filters['fund_type_id'] == $fund->id ? 'selected' : '' }}>{{ $fund->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="search">Cari Keterangan</label>
                <input type="text" id="search" name="search" value="{{ $filters['search'] }}" maxlength="100" placeholder="Contoh: gaji, sampah">
            </div>
            <button class="btn" type="submit">Cari</button>
            @if ($filters['from'] !== null || $filters['to'] !== null || $filters['type'] !== null || $filters['fund_type_id'] !== null || $filters['search'] !== '')
                <a class="btn btn-ghost" href="{{ route('admin.finance.index') }}">Reset</a>
            @endif
        </form>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Tanggal</th>
                        <th>Dana</th>
                        <th>Jenis</th>
                        <th>Nominal</th>
                        <th>Keterangan</th>
                        <th>Dibuat oleh</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($transactions as $index => $transaction)
                        <tr>
                            <td>{{ $transactions->firstItem() + $index }}</td>
                            <td>{{ $transaction->transaction_date->format('d M Y') }}</td>
                            <td>{{ $transaction->fundType->name }}</td>
                            <td>
                                @if ($transaction->type === 'income')
                                    <span class="badge" style="background:#dcfce7;color:#166534;">Pemasukan</span>
                                @else
                                    <span class="badge" style="background:#fee2e2;color:#b91c1c;">Pengeluaran</span>
                                @endif
                            </td>
                            <td class="num">{{ rupiah($transaction->amount) }}</td>
                            <td>{{ Str::limit($transaction->description, 60) }}</td>
                            <td>{{ $transaction->creator->name }}</td>
                            <td>
                                <a class="btn btn-sm btn-ghost" href="{{ route('admin.finance.show', $transaction) }}">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="muted">Belum ada transaksi keuangan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div style="margin-top:16px;">{{ $transactions->links() }}</div>
    </div>
@endsection