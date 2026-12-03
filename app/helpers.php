<?php

if (! function_exists('rupiah')) {
    function rupiah($amount): string
    {
        return 'Rp '.number_format((float) $amount, 0, ',', '.');
    }
}

if (! function_exists('payment_status_label')) {
    function payment_status_label(string $status): string
    {
        return match ($status) {
            'pending' => 'Menunggu Pembayaran',
            'paid' => 'Berhasil / Lunas',
            'failed' => 'Gagal',
            'expired' => 'Kedaluwarsa',
            'cancelled' => 'Dibatalkan',
            default => $status,
        };
    }
}

if (! function_exists('payment_method_label')) {
    function payment_method_label(?string $method): string
    {
        $labels = [
            'qris' => 'QRIS',
            'bank_transfer' => 'Bank Transfer',
            'echannel' => 'Virtual Account',
            'credit_card' => 'Kartu Kredit',
            'cstore' => 'Convenience Store',
            'gopay' => 'GoPay',
            'shopeepay' => 'ShopeePay',
            'dana' => 'DANA',
            'ovo' => 'OVO',
        ];

        if ($method === null || trim($method) === '') {
            return '-';
        }

        return $labels[strtolower($method)] ?? $method;
    }
}

if (! function_exists('payment_type_label')) {
    function payment_type_label(bool $isBulk): string
    {
        return $isBulk ? 'Bayar Semua Tunggakan' : 'Pembayaran Tagihan';
    }
}
