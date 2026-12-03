@extends('layouts.app')

@section('title', 'Tagihan Saya - IPL')

@section('content')
    <h1>Tagihan Saya</h1>

    <div style="display:flex;gap:8px;margin-bottom:20px;flex-wrap:wrap;">
        @php
            $filters = ['all' => 'Semua', 'unpaid' => 'Belum Bayar', 'paid' => 'Sudah Bayar', 'overdue' => 'Terlambat'];
        @endphp
        @foreach ($filters as $key => $label)
            <a
                class="btn btn-sm {{ $filter === $key ? '' : 'btn-ghost' }}"
                href="{{ route('user.invoices.index', ['filter' => $key]) }}"
            >{{ $label }}</a>
        @endforeach
    </div>

    @if ($unpaidCount >= 2)
        <div class="card" style="margin-bottom:20px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:16px;">
            <div>
                <div class="label">Total Tunggakan</div>
                <div style="font-size:22px;font-weight:700;">{{ rupiah($unpaidTotal) }}</div>
                <div class="muted">{{ $unpaidCount }} tagihan belum dibayar</div>
            </div>
            <button class="btn btn-accent" type="button" id="pay-all-button">Bayar Semua Tunggakan</button>
        </div>
    @endif

    <div class="card">
        <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>No Invoice</th>
                    <th>Rumah/Kios</th>
                    <th>Blok</th>
                    <th>Nomor</th>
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
                        <td>{{ $invoice->property->type }}</td>
                        <td>{{ $invoice->property->block ?? '-' }}</td>
                        <td>{{ $invoice->property->number }}</td>
                        <td>{{ $invoice->billing_period?->format('M Y') }}</td>
                        <td>{{ $invoice->due_date?->format('d M Y') }}</td>
                        <td>{{ rupiah($invoice->total_amount) }}</td>
                        <td><span class="badge {{ $invoice->status }}">{{ $invoice->status }}</span></td>
                        <td>
                            <a class="btn btn-sm btn-ghost" href="{{ route('user.invoices.show', $invoice) }}">Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="muted">Belum ada tagihan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        </div>
        <div style="margin-top:16px;">{{ $invoices->links() }}</div>
    </div>
@endsection

@push('scripts')
    @if ($unpaidCount >= 2)
        <script src="https://app.sandbox.midtrans.com/snap/snap.js" data-client-key="{{ config('services.midtrans.client_key') }}"></script>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const payAllButton = document.getElementById('pay-all-button');
                if (!payAllButton) {
                    return;
                }

                payAllButton.addEventListener('click', function () {
                    payAllButton.disabled = true;
                    payAllButton.textContent = 'Menyiapkan pembayaran...';

                    fetch('{{ route('user.invoices.pay.bulk') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        },
                    })
                        .then(function (response) {
                            if (!response.ok) {
                                return response.json().then(function (data) {
                                    throw new Error(data.message || 'Gagal menyiapkan pembayaran.');
                                });
                            }
                            return response.json();
                        })
                        .then(function (data) {
                            if (!data.success) {
                                throw new Error(data.message || 'Gagal menyiapkan pembayaran.');
                            }

                            window.snap.pay(data.snap_token, {
                                onSuccess: function () {
                                    window.location.href = '{{ route('user.invoices.index') }}';
                                },
                                onPending: function () {
                                    window.location.href = '{{ route('user.invoices.index') }}';
                                },
                                onError: function () {
                                    alert('Pembayaran gagal. Silakan coba lagi.');
                                    payAllButton.disabled = false;
                                    payAllButton.textContent = 'Bayar Semua Tunggakan';
                                },
                                onClose: function () {
                                    payAllButton.disabled = false;
                                    payAllButton.textContent = 'Bayar Semua Tunggakan';
                                },
                            });
                        })
                        .catch(function (error) {
                            alert(error.message || 'Gagal menyiapkan pembayaran.');
                            payAllButton.disabled = false;
                            payAllButton.textContent = 'Bayar Semua Tunggakan';
                        });
                });
            });
        </script>
    @endif
@endpush