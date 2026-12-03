<?php

namespace Database\Seeders;

use App\Models\Invoice;
use App\Models\PaymentTransaction;
use App\Models\Property;
use App\Models\User;
use App\Services\InvoiceGenerationService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use ZipArchive;

/**
 * Mengganti seluruh data warga non-admin dengan dataset riset C4.5
 * (storage/app/c45/C45_MODEL_FINAL_KIOS40_7PERIODE.xlsx, 138 warga, 7 periode).
 *
 * Data yang di-seed:
 * - 138 akun warga (role user, username = nama, must_change_password = true,
 *   password awal mengikuti mekanisme existing: type + blok + nomor).
 * - 138 properti (jenis Rumah/Kios dari file, dihuni, aktif).
 * - 7 tagihan per properti (Jan–Jul 2026, jatuh tempo tanggal 10) dengan item
 *   sesuai tarif yang berlaku.
 * - Transaksi pembayaran sintetis per warga: jumlah transaksi (S), frekuensi
 *   telat (I), rata-rata keterlambatan (K), pola waktu (W), dan metode (R)
 *   direkonstruksi agar atribut yang dihitung aplikasi menandingi file riset.
 *
 * Dataset eksperimen memakai tanggal sintetis (lihat sheet "Informasi" pada
 * file riset); aplikasi produksi menggunakan paid_at aktual dari Midtrans.
 *
 * Seeder ini menghapus data warga non-admin (users, properties, invoices,
 * invoice items, payment transactions, pivot, sanctions, financial
 * transactions, residents) dengan urutan aman FK, lalu menulis data riset.
 * Akun admin dipertahankan; seeder berhenti jika tidak ada akun admin.
 */
class ResearchDatasetSeeder extends Seeder
{
    private const SOURCE_PATH = 'storage/app/c45/C45_MODEL_FINAL_KIOS40_7PERIODE.xlsx';

    private const RESEARCH_YEAR = 2026;

    private const MONTH_INDEX = ['Jan' => 1, 'Feb' => 2, 'Mar' => 3, 'Apr' => 4, 'May' => 5, 'Jun' => 6, 'Jul' => 7];

    private const TARIFFS = ['Rumah' => 75000, 'Kios' => 40000];

    private const TYPE_MAP = ['Rumah' => 'rumah', 'Kios' => 'kios'];

    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('ResearchDatasetSeeder hanya boleh dijalankan pada lingkungan development/testing.');
        }

        if (! User::query()->where('role', 'admin')->exists()) {
            throw new RuntimeException('Tidak ada akun admin. Buat akun admin terlebih dahulu sebelum menjalankan seeder riset.');
        }

        $rows = $this->readRows(base_path(self::SOURCE_PATH));

        if (count($rows) !== 138) {
            throw new RuntimeException('Jumlah baris dataset riset tidak sesuai (diharapkan 138, didapat '.count($rows).').');
        }

        foreach ($rows as $row) {
            $this->validateRow($row);
        }

        DB::transaction(function () use ($rows) {
            $this->replaceLegacyWargaData();

            foreach ($rows as $row) {
                $user = $this->createWarga($row);
                $this->createProperty($row, $user);
            }

            $generator = app(InvoiceGenerationService::class);

            for ($month = 1; $month <= 7; $month++) {
                $generator->generate(
                    Carbon::create(self::RESEARCH_YEAR, $month, 1),
                    Carbon::create(self::RESEARCH_YEAR, $month, 10),
                );
            }

            foreach ($rows as $index => $row) {
                $this->applyPayments($row, $index);
            }
        });

        $this->command?->info('Seeding dataset riset selesai: '.count($rows).' warga.');
    }

    private function createWarga(array $row): User
    {
        return User::create([
            'name' => $row['nama'],
            'username' => $row['nama'],
            'password' => $this->initialPassword($row),
            'role' => 'user',
            'status' => 'active',
            'must_change_password' => true,
        ]);
    }

    private function initialPassword(array $row): string
    {
        $type = self::TYPE_MAP[$row['jenis']] ?? 'rumah';

        return strtolower($type.($row['blok'] ?? '').($row['no'] ?? ''));
    }

    private function createProperty(array $row, User $user): Property
    {
        return Property::create([
            'user_id' => $user->id,
            'type' => self::TYPE_MAP[$row['jenis']] ?? 'rumah',
            'block' => $row['blok'],
            'number' => $row['no'],
            'ownership_status' => 'pemilik',
            'occupancy_status' => 'occupied',
            'status' => 'active',
        ]);
    }

    /**
     * Rekonstruksi riwayat pembayaran sintetis untuk satu warga:
     * - invoice bulan tercover (T) berstatus paid, bulan belum tercover (U)
     *   tetap unpaid (dibaca sebagai tunggakan oleh aplikasi).
     * - I invoice tercover pertama (kronologis) dibayar "telat" dengan selisih
     *   bulan (offset) yang rata-ratanya = K.
     * - total S transaksi 'paid' tersebar pada invoice tercover (>= 1 per bulan
     *   tercover), hari settlement menentukan pola waktu (W).
     */
    private function applyPayments(array $row, int $index): void
    {
        $user = User::query()->where('username', $row['nama'])->firstOrFail();
        $property = Property::query()->where('user_id', $user->id)->firstOrFail();

        $invoices = Invoice::query()
            ->where('property_id', $property->id)
            ->orderBy('billing_period')
            ->get();

        $invoiceByMonth = [];
        foreach ($invoices as $invoice) {
            $invoiceByMonth[(int) $invoice->billing_period->month] = $invoice;
        }

        $covered = collect($row['covered'])
            ->map(fn (string $month) => self::MONTH_INDEX[$month])
            ->sort()
            ->values()
            ->all();

        foreach ($covered as $month) {
            $invoiceByMonth[$month]->update(['status' => 'paid']);
        }

        $offsets = $this->offsetsFor((int) $row['frekuensi'], (float) $row['rata2']);
        $lateMonths = array_slice($covered, 0, count($offsets));
        $lateOffsetMap = count($lateMonths) > 0 ? array_combine($lateMonths, $offsets) : [];

        $totalTransactions = (int) $row['sTx'];
        $after10Count = (int) round($totalTransactions * (float) $row['w'] / 100);
        $basePerInvoice = intdiv($totalTransactions, count($covered));
        $remainder = $totalTransactions % count($covered);

        $methods = $this->methodsFor((string) $row['metode']);

        $sequence = 0;
        $transactionCounter = 0;

        foreach ($covered as $position => $month) {
            $invoice = $invoiceByMonth[$month];
            $transactionCount = $basePerInvoice + ($position < $remainder ? 1 : 0);
            $offset = $lateOffsetMap[$month] ?? 0;
            $settlement = Carbon::create(self::RESEARCH_YEAR, $month, 1)->addMonths($offset);

            for ($n = 0; $n < $transactionCount; $n++) {
                $day = $transactionCounter < $after10Count ? 15 : 5;
                $paidAt = Carbon::create($settlement->year, $settlement->month, $day);
                $method = $methods[$transactionCounter % count($methods)];

                $sequence++;
                PaymentTransaction::create([
                    'invoice_id' => $invoice->id,
                    'user_id' => $user->id,
                    'order_id' => 'RSRCH-'.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT).'-'.$invoice->id.'-'.$sequence,
                    'transaction_id' => null,
                    'payment_method' => $method,
                    'gross_amount' => $invoice->total_amount,
                    'transaction_status' => 'paid',
                    'transaction_time' => $paidAt,
                    'expiry_time' => null,
                    'paid_at' => $paidAt,
                ]);

                $transactionCounter++;
            }
        }
    }

    /**
     * Integer offsets (>= 1) berjumlah $count yang rata-rata 2 desimalnya = $average.
     */
    private function offsetsFor(int $count, float $average): array
    {
        if ($count === 0) {
            return [];
        }

        $target = (int) round($average * $count, 0);

        for ($sum = max($count, (int) floor($target) - 1); $sum <= (int) ceil($target) + 1; $sum++) {
            if (abs(round($sum / $count, 2) - $average) > 0.0001) {
                continue;
            }

            $base = intdiv($sum, $count);
            $remainder = $sum % $count;
            $offsets = array_fill(0, $count, $base);

            for ($i = 0; $i < $remainder; $i++) {
                $offsets[$i]++;
            }

            return $offsets;
        }

        throw new RuntimeException("Tidak dapat merekonstruksi rata-rata keterlambatan {$average} dengan frekuensi {$count}.");
    }

    /**
     * Metode pembayaran riset -> nilai payment_method transaksi.
     */
    private function methodsFor(string $metode): array
    {
        return match ($metode) {
            'Cash' => ['cash'],
            'DANA' => ['dana'],
            default => ['cash', 'dana'],
        };
    }

    private function validateRow(array $row): void
    {
        $covered = $row['covered'];
        $uncovered = $row['uncovered'];

        if (count($covered) + count($uncovered) !== 7) {
            throw new RuntimeException("{$row['nama']}: total bulan tercover/belum tercover tidak sama dengan 7.");
        }

        foreach (array_merge($covered, $uncovered) as $month) {
            if (! isset(self::MONTH_INDEX[$month])) {
                throw new RuntimeException("{$row['nama']}: nama bulan tidak dikenal '{$month}'.");
            }
        }

        $tariff = self::TARIFFS[$row['jenis']] ?? null;

        if ($tariff === null) {
            throw new RuntimeException("{$row['nama']}: jenis properti tidak dikenal '{$row['jenis']}'.");
        }

        if (abs((float) $row['nominal'] - (count($uncovered) * $tariff)) > 0.01) {
            throw new RuntimeException("{$row['nama']}: nominal tunggakan tidak konsisten dengan bulan belum tercover.");
        }

        if ((int) $row['lama'] !== count($uncovered)) {
            throw new RuntimeException("{$row['nama']}: lama tunggakan tidak konsisten dengan bulan belum tercover.");
        }

        if ((int) $row['frekuensi'] > count($covered)) {
            throw new RuntimeException("{$row['nama']}: frekuensi telat melebihi jumlah bulan tercover.");
        }

        if ((int) $row['sTx'] < count($covered)) {
            throw new RuntimeException("{$row['nama']}: frekuensi transaksi lebih kecil dari bulan tercover.");
        }
    }

    /**
     * Hapus data warga non-admin dengan urutan aman FK (restrictOnDelete).
     */
    private function replaceLegacyWargaData(): void
    {
        $userIds = User::query()->where('role', '!=', 'admin')->pluck('id');

        if ($userIds->isEmpty()) {
            return;
        }

        $propertyIds = Property::query()->whereIn('user_id', $userIds)->pluck('id');
        $invoiceIds = Invoice::query()->whereIn('property_id', $propertyIds)->pluck('id');

        $transactionIds = PaymentTransaction::query()->whereIn('user_id', $userIds)->pluck('id')
            ->merge(PaymentTransaction::query()->whereIn('invoice_id', $invoiceIds)->pluck('id'))
            ->merge(DB::table('payment_transaction_invoice')->whereIn('invoice_id', $invoiceIds)->pluck('payment_transaction_id'))
            ->unique()
            ->values();

        DB::table('payment_transaction_invoice')
            ->where(function ($query) use ($invoiceIds, $transactionIds) {
                $query->whereIn('invoice_id', $invoiceIds)
                    ->orWhereIn('payment_transaction_id', $transactionIds);
            })
            ->delete();

        PaymentTransaction::query()->whereIn('id', $transactionIds)->delete();
        Invoice::query()->whereIn('id', $invoiceIds)->delete();
        DB::table('sanctions')->whereIn('user_id', $userIds)->delete();
        DB::table('financial_transactions')->whereIn('created_by', $userIds)->delete();
        DB::table('residents')->whereIn('user_id', $userIds)->delete();
        Property::query()->whereIn('id', $propertyIds)->delete();
        User::query()->whereIn('id', $userIds)->delete();
    }

    private function readRows(string $path): array
    {
        $zip = new ZipArchive;

        if ($zip->open($path) !== true) {
            throw new RuntimeException('Tidak dapat membuka file dataset riset: '.$path);
        }

        $shared = [];
        if ($zip->locateName('xl/sharedStrings.xml') !== false) {
            $xml = simplexml_load_string($zip->getFromName('xl/sharedStrings.xml'));
            $xml->registerXPathNamespace('m', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');

            foreach ($xml->xpath('//m:si') as $si) {
                $shared[] = (string) $si;
            }
        }

        if ($zip->locateName('xl/worksheets/sheet1.xml') === false) {
            $zip->close();
            throw new RuntimeException('Sheet dataset riset (sheet1) tidak ditemukan.');
        }

        $xml = simplexml_load_string($zip->getFromName('xl/worksheets/sheet1.xml'));
        $xml->registerXPathNamespace('m', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');

        $rows = [];
        foreach ($xml->xpath('//m:sheetData/m:row') as $rowNode) {
            $cells = [];
            foreach ($rowNode->c as $cell) {
                $ref = (string) $cell['r'];
                $column = preg_replace('/\d+/', '', $ref);
                $type = (string) $cell['t'];
                $value = (string) $cell->v;

                if ($type === 's') {
                    $value = $shared[(int) $value] ?? '';
                } elseif ($type === 'inlineStr') {
                    $value = (string) $cell->is->t;
                }

                $cells[$column] = $value;
            }

            $nama = trim((string) ($cells['C'] ?? ''));
            $blok = trim((string) ($cells['D'] ?? ''));
            $no = trim((string) ($cells['E'] ?? ''));
            $jenis = trim((string) ($cells['F'] ?? ''));

            if ($nama === '' || $blok === '' || $no === '' || ! in_array($jenis, ['Rumah', 'Kios'], true)) {
                continue;
            }

            $rows[] = [
                'no' => $no,
                'nama' => $nama,
                'blok' => $blok,
                'jenis' => $jenis,
                'nominal' => (float) ($cells['G'] ?? 0),
                'lama' => (int) ($cells['H'] ?? 0),
                'frekuensi' => (int) ($cells['I'] ?? 0),
                'rata2' => (float) ($cells['K'] ?? 0),
                'metode' => trim((string) ($cells['R'] ?? '')),
                'sTx' => (int) ($cells['S'] ?? 0),
                'covered' => $this->parseMonthList((string) ($cells['T'] ?? '')),
                'uncovered' => $this->parseMonthList((string) ($cells['U'] ?? '')),
                'w' => (float) ($cells['W'] ?? 0),
            ];
        }

        $zip->close();

        if ($rows === []) {
            throw new RuntimeException('Dataset riset kosong.');
        }

        return $rows;
    }

    private function parseMonthList(string $value): array
    {
        if ($value === '') {
            return [];
        }

        return array_values(array_filter(array_map('trim', explode(',', $value)), fn ($month) => $month !== ''));
    }
}
