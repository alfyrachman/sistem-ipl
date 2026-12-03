@extends('layouts.app')

@section('title', 'Prediksi Tunggakan C4.5 - IPL')

@section('content')
    <style>
        .filter-bar { display: flex; gap: 12px; flex-wrap: wrap; align-items: flex-end; margin-bottom: 16px; }
        .filter-bar .field { flex: 1; min-width: 220px; margin-bottom: 0; }
        .badge.tunggak { background: #fef2f2; color: #b91c1c; }
        .badge.tidak-tunggak { background: #ecfdf5; color: #047857; }
    </style>

    <h1>Prediksi Potensi Tunggakan (C4.5)</h1>

    <div class="stat-grid">
        <div class="stat"><div class="label">Warga Diprediksi</div><div class="value blue">{{ $totalPredicted }}</div></div>
        <div class="stat"><div class="label">Berpotensi Tunggak</div><div class="value red">{{ $totalTunggak }}</div></div>
        <div class="stat"><div class="label">Tidak Tunggak</div><div class="value green">{{ $totalTidakTunggak }}</div></div>
    </div>
    @if ($search !== '')
        <p class="muted-p">Statistik di atas mengikuti hasil pencarian ({{ $totalPredicted }} warga dalam cakupan pencarian).</p>
    @endif

    <div class="card">
        <form method="GET" action="{{ route('admin.prediction.index') }}" class="filter-bar">
            <div class="field">
                <label for="search">Cari Nama / Username / Blok / Nomor</label>
                <input type="text" id="search" name="search" value="{{ $search }}" maxlength="100" placeholder="Contoh: Harys atau A-01">
            </div>
            <button class="btn" type="submit">Cari</button>
            @if ($search !== '')
                <a class="btn btn-ghost" href="{{ route('admin.prediction.index') }}">Reset</a>
            @endif
        </form>

        <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Warga</th>
                    <th>Property</th>
                    <th>Nominal Tunggakan</th>
                    <th>Lama</th>
                    <th>Frekuensi Telat</th>
                    <th>Riwayat</th>
                    <th>Rata-rata Telat</th>
                    <th>Pola Waktu</th>
                    <th>Prediksi</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($properties as $property)
                    @php($row = $rows[$property->id] ?? null)
                    @if ($row === null)
                        <tr>
                            <td colspan="10" class="muted">Tidak dapat diprediksi.</td>
                        </tr>
                        @continue
                    @endif
                    @php($a = $row['attributes'])
                    <tr>
                        <td>
                            <strong>{{ $property->user?->name ?? '-' }}</strong>
                            <div class="muted">{{ $property->user?->username ?? '-' }}</div>
                        </td>
                        <td>
                            <span class="badge {{ $property->type }}">{{ $property->type }}</span>
                            {{ $property->block ?? '-' }}/{{ $property->number }}
                        </td>
                        <td>
                            {{ rupiah($a['nominal_tunggakan']['raw']) }}
                            <div class="muted">{{ $a['nominal_tunggakan']['category'] }}</div>
                        </td>
                        <td>
                            {{ $a['lama_tunggakan']['raw'] }} bulan
                            <div class="muted">{{ $a['lama_tunggakan']['category'] }}</div>
                        </td>
                        <td>
                            {{ $a['frekuensi_telat_bayar']['raw'] }} kali
                            <div class="muted">{{ $a['frekuensi_telat_bayar']['category'] }}</div>
                        </td>
                        <td>
                            {{ $a['riwayat_pembayaran']['raw'] !== null ? number_format($a['riwayat_pembayaran']['raw'] * 100, 0) . '%' : '-' }}
                            <div class="muted">{{ $a['riwayat_pembayaran']['category'] }}</div>
                        </td>
                        <td>
                            {{ $a['rata_rata_keterlambatan']['raw'] }} bulan
                            <div class="muted">{{ $a['rata_rata_keterlambatan']['category'] }}</div>
                        </td>
                        <td>
                            {{ $a['pola_waktu_pembayaran']['raw'] }}%
                            <div class="muted">{{ $a['pola_waktu_pembayaran']['category'] }}</div>
                        </td>
                        <td>
                            @if ($row['prediction'] === 'Tunggak')
                                <span class="badge tunggak">{{ $row['prediction'] }}</span>
                            @else
                                <span class="badge tidak-tunggak">{{ $row['prediction'] }}</span>
                            @endif
                        </td>
                        <td>
                            <a class="btn btn-sm btn-ghost" href="{{ route('admin.prediction.show', $property) }}">Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="muted">Tidak ada data warga.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        </div>
        <div style="margin-top:16px;">{{ $properties->links() }}</div>
    </div>
@endsection
