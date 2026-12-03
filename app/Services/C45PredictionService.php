<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Property;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Prediksi potensi tunggakan warga menggunakan model decision tree C4.5 final.
 *
 * Semua atribut dihitung dari database aktual (invoice + payment transaction),
 * tidak pernah menerima nominal/atribut dari request. Prediksi bersifat
 * read-only: tidak mengubah status invoice maupun payment.
 *
 * Kategori & threshold mengikuti model final
 * (storage/app/c45/C45_MODEL_FINAL_KIOS40_7PERIODE.xlsx, 138 warga, 7 periode).
 */
class C45PredictionService
{
    public const TUNGGAK = 'Tunggak';

    public const TIDAK_TUNGGAK = 'Tidak Tunggak';

    /**
     * Rolling window sesuai periode penelitian model final: 7 billing period.
     */
    private const RESEARCH_WINDOW_PERIODS = 7;

    private const ARREAR_STATUSES = ['unpaid', 'overdue'];

    private const PAID_STATUS = 'paid';

    /**
     * Hitung 6 atribut dari histori invoice/payment aktual milik property,
     * lalu jalankan traversal decision tree. Mengembalikan hasil prediksi.
     *
     * @return array{prediction:string, attributes:array, path:array, rule:string, fallback:bool}
     */
    public function predict(Property $property): array
    {
        return $this->classify($this->computeAttributes($property));
    }

    /**
     * Hitung 6 atribut model dari database.
     *
     * Seluruh atribut hanya dihitung dari 7 billing period terakhir (rolling
     * window) yang dimiliki property, mengikuti periode penelitian model final.
     *
     * - nominal_tunggakan        : total invoice belum dibayar & payable.
     * - lama_tunggakan           : jumlah invoice belum dibayar.
     * - frekuensi_telat_bayar    : jumlah transaksi lunas yang settlement-nya
     *                              jatuh pada bulan setelah jatuh tempo (>=1 bulan).
     * - riwayat_pembayaran       : rasio invoice lunas / total invoice dlm window.
     * - rata_rata_keterlambatan  : rata-rata keterlambatan (bulan) transaksi telat.
     * - pola_waktu_pembayaran    : % transaksi lunas yang settlement setelah tanggal 10.
     *
     * @return array<string, array{raw:int|float|null, category:string}>
     */
    public function computeAttributes(Property $property): array
    {
        $this->loadRelations($property);

        $invoices = $this->windowedInvoices($property->invoices);
        $paidInvoices = $invoices->where('status', self::PAID_STATUS)->values();
        $arrearInvoices = $invoices->whereIn('status', self::ARREAR_STATUSES)->values();

        $nominal = round((float) $arrearInvoices->sum(fn ($invoice) => (float) $invoice->total_amount), 2);
        $lama = $arrearInvoices->count();

        $settlements = $this->settlementsByInvoice($paidInvoices);

        $frekuensi = 0;
        $latenessMonths = [];

        foreach ($paidInvoices as $invoice) {
            $paidAt = $settlements->get($invoice->id);

            if ($paidAt === null || $invoice->due_date === null) {
                continue;
            }

            $monthsLate = $this->monthOffset($invoice->due_date, $paidAt);

            if ($monthsLate >= 1) {
                $frekuensi++;
                $latenessMonths[] = $monthsLate;
            }
        }

        $rataRata = count($latenessMonths) > 0
            ? round(array_sum($latenessMonths) / count($latenessMonths), 2)
            : 0;

        $riwayatRatio = $invoices->isNotEmpty()
            ? $paidInvoices->count() / $invoices->count()
            : null;

        $transactions = $this->settlementTransactions($paidInvoices);

        $after10 = $transactions->filter(fn (?Carbon $date) => $date !== null && (int) $date->format('j') > 10)->count();
        $polaPct = $transactions->isNotEmpty()
            ? round($after10 / $transactions->count() * 100, 2)
            : 0;

        return [
            'nominal_tunggakan' => $this->attribute('nominal_tunggakan', $nominal, $this->categorizeNominal($nominal)),
            'lama_tunggakan' => $this->attribute('lama_tunggakan', $lama, $this->categorizeLama($lama)),
            'frekuensi_telat_bayar' => $this->attribute('frekuensi_telat_bayar', $frekuensi, $this->categorizeFrekuensi($frekuensi)),
            'riwayat_pembayaran' => $this->attribute('riwayat_pembayaran', $riwayatRatio, $this->categorizeRiwayat($riwayatRatio)),
            'rata_rata_keterlambatan' => $this->attribute('rata_rata_keterlambatan', $rataRata, $this->categorizeRataRata($rataRata)),
            'pola_waktu_pembayaran' => $this->attribute('pola_waktu_pembayaran', $polaPct, $this->categorizePola($polaPct)),
        ];
    }

    /**
     * Traversal decision tree (konfigurasi di config/c45.php). Deterministik:
     * berjalan dari root mengikuti kategori atribut sampai menemukan leaf.
     *
     * Kombinasi yang tidak muncul di data training memakai cabang '*'
     * (kelas mayoritas node terdalam) dan ditandai fallback.
     *
     * @param  array<string, array{raw:int|float|null, category:string}>  $attributes
     * @return array{prediction:string, attributes:array, path:array, rule:string, fallback:bool}
     */
    public function classify(array $attributes): array
    {
        $path = [];
        $fallback = false;
        $node = config('c45.tree');

        while (is_array($node) && isset($node['attribute'])) {
            $attribute = $node['attribute'];
            $value = $attributes[$attribute]['category'];

            $path[] = ['attribute' => $attribute, 'value' => $value];

            $branches = $node['branches'] ?? [];

            if (isset($branches[$value])) {
                $node = $branches[$value];

                if (($node['fallback'] ?? false) === true) {
                    $fallback = true;
                }
            } elseif (isset($branches['*'])) {
                $node = $branches['*'];
                $fallback = true;
            } else {
                $node = ['prediction' => self::TIDAK_TUNGGAK, 'fallback' => true];
                $fallback = true;
            }
        }

        $prediction = (string) ($node['prediction'] ?? self::TIDAK_TUNGGAK);

        return [
            'prediction' => $prediction,
            'attributes' => $attributes,
            'path' => $path,
            'rule' => $this->ruleText($path, $prediction),
            'fallback' => $fallback,
        ];
    }

    private function attribute(string $key, int|float|null $raw, string $category): array
    {
        return ['raw' => $raw, 'category' => $category];
    }

    private function loadRelations(Property $property): void
    {
        $property->loadMissing([
            'invoices',
            'invoices.paymentTransactions',
            'invoices.bulkPaymentTransactions',
        ]);
    }

    /**
     * Batasi invoice ke 7 billing period terakhir milik property (rolling
     * window), konsisten dengan periode penelitian model final.
     *
     * Property tanpa invoice menghasilkan koleksi kosong; atribut tetap
     * terhitung secara deterministik (tidak ada arrear, riwayat dianggap Baik).
     *
     * @return Collection<int, Invoice>
     */
    private function windowedInvoices(Collection $invoices): Collection
    {
        $periods = $invoices
            ->pluck('billing_period')
            ->filter()
            ->map(fn (Carbon $date) => $date->toDateString())
            ->unique()
            ->sortDesc()
            ->take(self::RESEARCH_WINDOW_PERIODS);

        if ($periods->isEmpty()) {
            return collect();
        }

        return $invoices
            ->filter(fn ($invoice) => $invoice->billing_period !== null
                && $periods->contains($invoice->billing_period->toDateString()))
            ->values();
    }

    /**
     * Tanggal settlement (paid_at) terlambat dari setiap invoice lunas.
     * Mengambil tanggal paling awal di antara transaksi individual & bulk.
     *
     * @return Collection<int, Carbon>
     */
    private function settlementsByInvoice(Collection $paidInvoices): Collection
    {
        $settlements = [];

        foreach ($paidInvoices as $invoice) {
            $dates = collect();

            foreach ($invoice->paymentTransactions as $transaction) {
                if ($transaction->transaction_status === self::PAID_STATUS && $transaction->paid_at !== null) {
                    $dates->push($transaction->paid_at);
                }
            }

            foreach ($invoice->bulkPaymentTransactions as $transaction) {
                if ($transaction->transaction_status === self::PAID_STATUS && $transaction->paid_at !== null) {
                    $dates->push($transaction->paid_at);
                }
            }

            if ($dates->isNotEmpty()) {
                $settlements[$invoice->id] = $dates->min();
            }
        }

        return collect($settlements);
    }

    /**
     * Daftar transaksi settlement unik (individual + bulk) milik invoice
     * property ini, beserta tanggal paid_at-nya. Satu transaksi dihitung sekali.
     *
     * @return Collection<int, Carbon>
     */
    private function settlementTransactions(Collection $paidInvoices): Collection
    {
        $transactions = [];

        foreach ($paidInvoices as $invoice) {
            foreach ($invoice->paymentTransactions as $transaction) {
                if ($transaction->transaction_status === self::PAID_STATUS && $transaction->paid_at !== null) {
                    $transactions[$transaction->id] = $transaction->paid_at;
                }
            }

            foreach ($invoice->bulkPaymentTransactions as $transaction) {
                if ($transaction->transaction_status === self::PAID_STATUS && $transaction->paid_at !== null) {
                    $transactions[$transaction->id] = $transaction->paid_at;
                }
            }
        }

        return collect(array_values($transactions));
    }

    /**
     * Selisih bulan kalender antara tanggal jatuh tempo dan tanggal settlement.
     * >=1 berarti pembayaran terlambat (konsisten dengan dataset training).
     */
    private function monthOffset(Carbon $from, Carbon $to): int
    {
        return (($to->year - $from->year) * 12) + ($to->month - $from->month);
    }

    private function categorizeNominal(float $value): string
    {
        $threshold = config('c45.thresholds.nominal_tunggakan');

        if ($value <= $threshold['tidak_ada']) {
            return 'Tidak Ada';
        }
        if ($value <= $threshold['rendah']) {
            return 'Rendah';
        }
        if ($value <= $threshold['sedang']) {
            return 'Sedang';
        }

        return 'Tinggi';
    }

    private function categorizeLama(int $value): string
    {
        $threshold = config('c45.thresholds.lama_tunggakan');

        if ($value <= $threshold['tidak_ada']) {
            return 'Tidak Ada';
        }
        if ($value <= $threshold['pendek']) {
            return 'Pendek';
        }
        if ($value <= $threshold['sedang']) {
            return 'Sedang';
        }

        return 'Lama';
    }

    private function categorizeFrekuensi(int $value): string
    {
        $threshold = config('c45.thresholds.frekuensi_telat_bayar');

        if ($value <= $threshold['rendah']) {
            return 'Rendah';
        }
        if ($value <= $threshold['sedang']) {
            return 'Sedang';
        }

        return 'Tinggi';
    }

    private function categorizeRiwayat(?float $ratio): string
    {
        $threshold = config('c45.thresholds.riwayat_pembayaran');

        // Property tanpa invoice sama sekali: tidak ada riwayat bermasalah.
        if ($ratio === null) {
            return 'Baik';
        }
        if ($ratio >= $threshold['baik']) {
            return 'Baik';
        }
        if ($ratio >= $threshold['cukup']) {
            return 'Cukup';
        }

        return 'Buruk';
    }

    private function categorizeRataRata(float $value): string
    {
        $threshold = config('c45.thresholds.rata_rata_keterlambatan');

        if ($value <= $threshold['rendah']) {
            return 'Rendah';
        }
        if ($value <= $threshold['sedang']) {
            return 'Sedang';
        }

        return 'Tinggi';
    }

    private function categorizePola(float $percentage): string
    {
        $threshold = config('c45.thresholds.pola_waktu_pembayaran');

        if ($percentage <= $threshold['awal']) {
            return 'Awal';
        }
        if ($percentage <= $threshold['campuran']) {
            return 'Campuran';
        }

        return 'Setelah10';
    }

    private function ruleText(array $path, string $prediction): string
    {
        $conditions = array_map(function (array $step): string {
            $label = config('c45.attributes.'.$step['attribute'], $step['attribute']);

            return $label.' = '.$step['value'];
        }, $path);

        return 'IF '.implode(' AND ', $conditions).' THEN '.$prediction;
    }
}
