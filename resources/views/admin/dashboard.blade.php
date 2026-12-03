@extends('layouts.app')

@section('title', 'Dashboard Admin')
@section('page-title', 'Dashboard Admin')
@section('subtitle', 'Ringkasan iuran lingkungan bulan ini')

@section('content')
    <div class="stat-grid">
        <div class="stat"><div class="label">Total Rumah</div><div class="value blue">{{ $totalRumah }}</div></div>
        <div class="stat"><div class="label">Total Kios</div><div class="value blue">{{ $totalKios }}</div></div>
        <div class="stat"><div class="label">Rumah Kosong</div><div class="value blue">{{ $totalKosong }}</div></div>
        <div class="stat"><div class="label">Sudah Bayar</div><div class="value green">{{ $monthPaidCount }}</div></div>
        <div class="stat"><div class="label">Belum Bayar</div><div class="value red">{{ $monthUnpaidCount }}</div></div>
        <div class="stat"><div class="label">Total Tunggakan</div><div class="value red">{{ rupiah($arrearsTotal) }}</div></div>
        <div class="stat"><div class="label">Saldo Keseluruhan</div><div class="value blue">{{ rupiah($balance) }}</div></div>
    </div>

    <div class="section two-col">
        <div class="card">
            <h2>Property Summary</h2>
            <div class="table-wrap">
                <table>
                    <tbody>
                        <tr><td>Total Rumah</td><td class="num" style="text-align:right;">{{ $totalRumah }}</td></tr>
                        <tr><td>Total Kios</td><td class="num" style="text-align:right;">{{ $totalKios }}</td></tr>
                        <tr><td>Rumah Kosong</td><td class="num" style="text-align:right;">{{ $totalRumahKosong }}</td></tr>
                        <tr><td>Kios Kosong</td><td class="num" style="text-align:right;">{{ $totalKiosKosong }}</td></tr>
                        <tr><td>Property Aktif</td><td class="num" style="text-align:right;">{{ $totalPropertyActive }}</td></tr>
                        <tr><td>Property Tidak Aktif</td><td class="num" style="text-align:right;">{{ $totalPropertyInactive }}</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <h2>Pembayaran {{ $monthLabel }}</h2>
            <div class="table-wrap">
                <table>
                    <tbody>
                        <tr><td>Total Tagihan</td><td class="num" style="text-align:right;">{{ $monthInvoiceCount }}</td></tr>
                        <tr><td>Sudah Bayar</td><td class="num" style="text-align:right;">{{ $monthPaidCount }}</td></tr>
                        <tr><td>Belum Bayar</td><td class="num" style="text-align:right;">{{ $monthUnpaidCount }}</td></tr>
                        <tr><td>Nominal Tagihan</td><td class="num" style="text-align:right;">{{ rupiah($monthNominal) }}</td></tr>
                        <tr><td>Nominal Terbayar</td><td class="num" style="text-align:right;color:var(--color-accent-strong);">{{ rupiah($monthPaidNominal) }}</td></tr>
                        <tr><td>Tunggakan bulan ini</td><td class="num" style="text-align:right;color:var(--color-destructive);">{{ rupiah($monthArrears) }}</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="section two-col">
        <div class="card">
            <h2>Tunggakan (Keseluruhan)</h2>
            <div class="table-wrap">
                <table>
                    <tbody>
                        <tr><td>Property dengan tunggakan</td><td class="num" style="text-align:right;">{{ $arrearsProperties }}</td></tr>
                        <tr><td>Total nominal tunggakan</td><td class="num" style="text-align:right;color:var(--color-destructive);">{{ rupiah($arrearsTotal) }}</td></tr>
                        <tr><td>Tunggakan &ge; 3 bulan</td><td class="num" style="text-align:right;">{{ $arrearsThreeMonths }}</td></tr>
                        <tr><td>Property perlu penagihan</td><td class="num" style="text-align:right;">{{ $needCollection }}</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <h2>Keuangan</h2>
            <div class="table-wrap">
                <table>
                    <tbody>
                        <tr><td>Total Pemasukan</td><td class="num" style="text-align:right;color:var(--color-accent-strong);">{{ rupiah($totalIncome) }}</td></tr>
                        <tr><td>Total Pengeluaran</td><td class="num" style="text-align:right;color:var(--color-destructive);">{{ rupiah($totalExpense) }}</td></tr>
                        <tr><td>Saldo Keseluruhan</td><td class="num" style="text-align:right;">{{ rupiah($balance) }}</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="section">
        <div class="card">
            <h2>Saldo Dana Terpisah</h2>
            @forelse ($funds as $fund)
                <div class="fund-row">
                    <div>
                        <strong>{{ $fund['name'] }}</strong>
                        <span class="muted"> &mdash; pemasukan {{ rupiah($fund['income']) }}, pengeluaran {{ rupiah($fund['expense']) }}</span>
                    </div>
                    <span class="num">{{ rupiah($fund['balance']) }}</span>
                </div>
            @empty
                <p class="muted" style="margin:0;">Belum ada dana terpisah.</p>
            @endforelse
        </div>
    </div>

    <div class="section">
        <div class="card">
            <h2>Tanggungan Belum Dibayar</h2>
            @if (count($unpaidInvoices) > 0)
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Rumah/Kios</th>
                                <th>Blok</th>
                                <th>Nomor</th>
                                <th>Pemilik/Penyewa</th>
                                <th>Periode</th>
                                <th>Total Tagihan</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($unpaidInvoices as $invoice)
                                <tr>
                                    <td>{{ $invoice->property->type }}</td>
                                    <td>{{ $invoice->property->block ?? '-' }}</td>
                                    <td>{{ $invoice->property->number }}</td>
                                    <td>{{ $invoice->property->ownership_status }}</td>
                                    <td>{{ $invoice->billing_period?->format('M Y') }}</td>
                                    <td class="num">{{ rupiah($invoice->total_amount) }}</td>
                                    <td><span class="badge {{ $invoice->status }}">{{ $invoice->status }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="muted" style="margin:0;">Tidak ada tanggungan belum dibayar.</p>
            @endif
        </div>
    </div>

    <div class="section">
        <div class="card">
            <h2>Sanksi</h2>
            <div class="table-wrap">
                <table>
                    <tbody>
                        <tr><td>Property/user yang terkena sanksi</td><td class="num" style="text-align:right;">{{ $sanctionedProperties }}</td></tr>
                        <tr><td>Jumlah sanksi aktif</td><td class="num" style="text-align:right;">{{ $activeSanctions }}</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection