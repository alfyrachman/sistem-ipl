@extends('layouts.app')

@section('title', 'Detail Prediksi C4.5 - IPL')

@section('content')
    @php
        $isTunggak = $result['prediction'] === 'Tunggak';
        $a = $result['attributes'];
        $badgeClass = $isTunggak ? 'tunggak' : 'tidak-tunggak';
    @endphp

    <style>
        .badge.tunggak { background: #fef2f2; color: #b91c1c; }
        .badge.tidak-tunggak { background: #ecfdf5; color: #047857; }
        .prediction-hero { display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap; }
        .rule-text { white-space: normal; overflow-wrap: anywhere; word-break: break-word; max-width: 100%; }
        .rule-path { margin: 0; padding-left: 20px; }
        .rule-path li { margin-bottom: 4px; overflow-wrap: anywhere; word-break: break-word; }
        .grid-2 { grid-template-columns: 1fr 1fr; }
        @media (max-width: 640px) {
            .grid-2 { grid-template-columns: 1fr; }
        }
    </style>

    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;flex-wrap:wrap;gap:12px;">
        <h1 style="margin:0;">Detail Prediksi C4.5</h1>
        <a class="btn btn-ghost" href="{{ route('admin.prediction.index') }}">Kembali</a>
    </div>

    <div class="grid-2" style="gap:20px;margin-bottom:20px;">
        <div class="card">
            <h2 style="margin:0 0 8px;font-size:17px;">Warga</h2>
            <dl>
                <dt>Nama</dt>
                <dd>{{ $property->user?->name ?? '-' }}</dd>

                <dt>Username</dt>
                <dd>{{ $property->user?->username ?? '-' }}</dd>

                <dt>No. HP</dt>
                <dd>{{ $property->user?->phone ?? '-' }}</dd>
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

    <div class="card prediction-hero" style="margin-bottom:20px;">
        <div>
            <h2 style="margin:0 0 8px;font-size:17px;">Hasil Prediksi</h2>
            <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
                <span class="badge {{ $badgeClass }}" style="font-size:15px;padding:8px 14px;">
                    {{ $isTunggak ? 'BERPOTENSI TUNGGAK' : 'TIDAK TUNGGAK' }}
                </span>
                @if ($result['fallback'])
                    <span class="badge">Kombinasi di luar data training (fallback)</span>
                @endif
            </div>
        </div>
        <div class="muted" style="text-align:right;font-size:13px;">
            Model: {{ config('c45.label') }}<br>
            Evaluasi: {{ config('c45.evaluation.method') }}<br>
            Akurasi: {{ number_format(config('c45.evaluation.accuracy') * 100, 2) }}% ·
            Recall: {{ number_format(config('c45.evaluation.recall_tunggak') * 100, 2) }}%
        </div>
    </div>

    <div class="card" style="margin-bottom:20px;">
        <h2 style="margin:0 0 12px;font-size:17px;">6 Atribut</h2>
        <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Atribut</th>
                    <th>Nilai</th>
                    <th>Kategori</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Nominal Tunggakan</td>
                    <td>{{ rupiah($a['nominal_tunggakan']['raw']) }}</td>
                    <td><span class="badge">{{ $a['nominal_tunggakan']['category'] }}</span></td>
                </tr>
                <tr>
                    <td>Lama Tunggakan</td>
                    <td>{{ $a['lama_tunggakan']['raw'] }} bulan</td>
                    <td><span class="badge">{{ $a['lama_tunggakan']['category'] }}</span></td>
                </tr>
                <tr>
                    <td>Frekuensi Telat Bayar</td>
                    <td>{{ $a['frekuensi_telat_bayar']['raw'] }} kali</td>
                    <td><span class="badge">{{ $a['frekuensi_telat_bayar']['category'] }}</span></td>
                </tr>
                <tr>
                    <td>Riwayat Pembayaran</td>
                    <td>{{ $a['riwayat_pembayaran']['raw'] !== null ? number_format($a['riwayat_pembayaran']['raw'] * 100, 0) . '%' : '-' }}</td>
                    <td><span class="badge">{{ $a['riwayat_pembayaran']['category'] }}</span></td>
                </tr>
                <tr>
                    <td>Rata-rata Keterlambatan</td>
                    <td>{{ $a['rata_rata_keterlambatan']['raw'] }} bulan</td>
                    <td><span class="badge">{{ $a['rata_rata_keterlambatan']['category'] }}</span></td>
                </tr>
                <tr>
                    <td>Pola Waktu Pembayaran</td>
                    <td>{{ $a['pola_waktu_pembayaran']['raw'] }}% transaksi setelah tanggal 10</td>
                    <td><span class="badge">{{ $a['pola_waktu_pembayaran']['category'] }}</span></td>
                </tr>
            </tbody>
        </table>
        </div>
    </div>

    <div class="card">
        <h2 style="margin:0 0 12px;font-size:17px;">Rule / Jalur Prediksi</h2>
        <p style="margin:0 0 12px;"><code class="rule-text">{{ $result['rule'] }}</code></p>
        <ol class="rule-path">
            @foreach ($result['path'] as $step)
                <li>
                    {{ config('c45.attributes.' . $step['attribute'], $step['attribute']) }}
                    = <strong>{{ $step['value'] }}</strong>
                </li>
            @endforeach
        </ol>
        <p class="muted" style="margin:12px 0 0;font-size:13px;">
            Prediksi ini adalah informasi tambahan berbasis histori pembayaran aktual.
            Tidak mengubah status invoice maupun pembayaran.
        </p>
    </div>
@endsection