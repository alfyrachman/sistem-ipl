@extends('layouts.app')

@section('title', 'Detail Tagihan - IPL')

@section('content')
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;flex-wrap:wrap;gap:12px;">
        <h1 style="margin:0;">Detail Tagihan</h1>
        <a class="btn btn-ghost" href="{{ route('user.invoices.index') }}">Kembali</a>
    </div>

    <div class="card" style="max-width:720px;">
        <dl>
            <dt>Nomor Invoice</dt>
            <dd>{{ $invoice->invoice_number }}</dd>

            <dt>Property</dt>
            <dd>
                {{ ucfirst($invoice->property->type) }} - {{ $invoice->property->block ?? '' }} {{ $invoice->property->number }}
                <span class="muted">({{ $invoice->property->ownership_status }})</span>
            </dd>

            <dt>Periode Tagihan</dt>
            <dd>{{ $invoice->billing_period?->format('M Y') }}</dd>

            <dt>Jatuh Tempo</dt>
            <dd>{{ $invoice->due_date?->format('d M Y') }}</dd>

            <dt>Status</dt>
            <dd><span class="badge {{ $invoice->status }}">{{ $invoice->status }}</span></dd>
        </dl>
    </div>

    <div class="card" style="max-width:720px;margin-top:20px;">
        <h2 style="margin:0 0 12px;font-size:18px;">Rincian Tagihan</h2>
        <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Komponen</th>
                    <th>Nominal</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($invoice->invoiceItems as $item)
                    <tr>
                        <td>{{ $item->component_name }}</td>
                        <td>{{ rupiah($item->amount) }}</td>
                    </tr>
                @endforeach
                <tr style="border-top:2px solid #111827;">
                    <td><strong>TOTAL</strong></td>
                    <td><strong>{{ rupiah($invoice->total_amount) }}</strong></td>
                </tr>
            </tbody>
        </table>
        </div>

        @if (in_array($invoice->status, ['unpaid', 'overdue'], true))
            <div style="margin-top:20px;">
                <button class="btn btn-accent" type="button" id="pay-button">Bayar Sekarang</button>
                <p class="muted" style="margin-top:8px;">Total yang dibayarkan: {{ rupiah($invoice->total_amount) }}</p>
            </div>
        @elseif ($invoice->status === 'partial')
            <div class="alert" style="margin-top:20px;">
                Tagihan ini sudah memiliki pembayaran sebagian. Pembayaran penuh untuk invoice partial
                belum diaktifkan pada tahap ini; selesaikan sisa pembayaran melalui pengelola.
            </div>
        @elseif ($invoice->status === 'paid')
            <div class="flash success" style="margin-top:20px;">Tagihan ini sudah dibayar lunas.</div>
        @elseif ($invoice->status === 'cancelled')
            <div class="alert" style="margin-top:20px;">Tagihan ini dibatalkan dan tidak dapat dibayar.</div>
        @endif
    </div>
@endsection

@push('scripts')
    <script src="https://app.sandbox.midtrans.com/snap/snap.js" data-client-key="{{ config('services.midtrans.client_key') }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const payButton = document.getElementById('pay-button');
            if (!payButton) {
                return;
            }

            payButton.addEventListener('click', function () {
                payButton.disabled = true;
                payButton.textContent = 'Menyiapkan pembayaran...';

                fetch('{{ route('user.invoices.pay', $invoice) }}', {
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
                                window.location.href = '{{ route('user.invoices.show', $invoice) }}';
                            },
                            onPending: function () {
                                window.location.href = '{{ route('user.invoices.show', $invoice) }}';
                            },
                            onError: function () {
                                alert('Pembayaran gagal. Silakan coba lagi.');
                                payButton.disabled = false;
                                payButton.textContent = 'Bayar Sekarang';
                            },
                            onClose: function () {
                                payButton.disabled = false;
                                payButton.textContent = 'Bayar Sekarang';
                            },
                        });
                    })
                    .catch(function (error) {
                        alert(error.message || 'Gagal menyiapkan pembayaran.');
                        payButton.disabled = false;
                        payButton.textContent = 'Bayar Sekarang';
                    });
            });
        });
    </script>
@endpush