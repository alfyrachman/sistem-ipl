@extends('layouts.app')

@section('title', 'Tunggakan - IPL')

@section('content')
    <style>
        .filter-bar { display: flex; gap: 12px; flex-wrap: wrap; align-items: flex-end; margin-bottom: 16px; }
        .filter-bar .field { flex: 1; min-width: 200px; margin-bottom: 0; }
        .filter-bar select { width: auto; min-width: 180px; }
    </style>

    <h1>Tunggakan</h1>

    <div class="stat-grid">
        <div class="stat"><div class="label">Property dengan Tunggakan</div><div class="value blue">{{ $totalProperties }}</div></div>
        <div class="stat"><div class="label">Total Nominal Tunggakan</div><div class="value red">{{ rupiah($totalNominal) }}</div></div>
        <div class="stat"><div class="label">Perlu Penanganan (&ge;3 bulan)</div><div class="value red">{{ $needsHandling }}</div></div>
    </div>

    <div class="card">
        <form method="GET" action="{{ route('admin.arrears.index') }}" class="filter-bar">
            <div class="field">
                <label for="filter">Kategori Tunggakan</label>
                <select id="filter" name="filter">
                    <option value="all" {{ $filter === 'all' ? 'selected' : '' }}>Semua</option>
                    <option value="1" {{ $filter === '1' ? 'selected' : '' }}>1 Bulan</option>
                    <option value="2" {{ $filter === '2' ? 'selected' : '' }}>2 Bulan</option>
                    <option value="3" {{ $filter === '3' ? 'selected' : '' }}>&ge;3 Bulan</option>
                </select>
            </div>
            <div class="field">
                <label for="search">Cari Nama / Username / Blok / Nomor</label>
                <input type="text" id="search" name="search" value="{{ $search }}" maxlength="100" placeholder="Contoh: Harys atau A-01">
            </div>
            <button class="btn" type="submit">Cari</button>
            @if ($filter !== 'all' || $search !== '')
                <a class="btn btn-ghost" href="{{ route('admin.arrears.index') }}">Reset</a>
            @endif
        </form>

        <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Warga</th>
                    <th>Property</th>
                    <th>Jumlah Periode</th>
                    <th>Total Tunggakan</th>
                    <th>Tunggakan Terlama</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($properties as $property)
                    @php
                        $periodCount = (int) $property->arrears_count;
                        $category = $periodCount >= 3
                            ? ['label' => 'Perlu Penanganan', 'class' => 'need']
                            : ($periodCount === 2
                                ? ['label' => 'Tunggakan 2 bulan', 'class' => 'overdue']
                                : ['label' => 'Tunggakan 1 bulan', 'class' => 'unpaid']);
                    @endphp
                    <tr>
                        <td>
                            <strong>{{ $property->user->name }}</strong>
                            <div class="muted">{{ $property->user->username }}</div>
                        </td>
                        <td>
                            <span class="badge {{ $property->type }}">{{ $property->type }}</span>
                            {{ $property->block ?? '-' }}/{{ $property->number }}
                        </td>
                        <td>{{ $periodCount }} bulan</td>
                        <td><strong>{{ rupiah($property->arrears_total) }}</strong></td>
                        <td>{{ $property->earliest_period ? \Carbon\Carbon::parse($property->earliest_period)->format('M Y') : '-' }}</td>
                        <td><span class="badge {{ $category['class'] }}">{{ $category['label'] }}</span></td>
                        <td>
                            <a class="btn btn-sm btn-ghost" href="{{ route('admin.arrears.show', $property) }}">Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="muted">Tidak ada data tunggakan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        </div>
        <div style="margin-top:16px;">{{ $properties->links() }}</div>
    </div>
@endsection
