<?php

namespace App\Services;

use App\Models\FinancialTransaction;
use App\Models\Invoice;
use App\Models\PaymentTransaction;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Menyusun laporan IPL satu file Excel (beberapa sheet) berdasarkan periode.
 *
 * Murni read-only: tidak pernah menulis invoice, payment, maupun transaksi
 * keuangan. Semua angka diambil langsung dari database sesuai periode.
 */
class ReportExportService
{
    private const ARREAR_STATUSES = ['unpaid', 'overdue', 'partial'];

    private const PAYMENT_STATUSES = ['pending', 'paid', 'failed', 'expired', 'cancelled'];

    /**
     * Kumpulkan data + ringkasan untuk periode tertentu (read-only).
     *
     * @return array{
     *     from: Carbon, to: Carbon, has_data: bool,
     *     summary: array<string, int|float|string>,
     *     invoices: Collection, payments: Collection,
     *     arrears: Collection, financials: Collection,
     * }
     */
    public function collect(Carbon $from, Carbon $to): array
    {
        $fromDate = $from->toDateString();
        $toDate = $to->toDateString();

        $invoices = Invoice::query()
            ->with(['user:id,name,username', 'property:id,type,block,number,user_id'])
            ->whereBetween('billing_period', [$fromDate, $toDate])
            ->orderBy('billing_period')
            ->orderBy('id')
            ->get();

        $payments = PaymentTransaction::query()
            ->with(['user:id,name,username', 'invoice:id,invoice_number', 'invoices:id,invoice_number'])
            ->whereBetween('transaction_time', [$from->startOfDay(), $to->endOfDay()])
            ->orderBy('transaction_time')
            ->orderBy('id')
            ->get();

        $arrears = Invoice::query()
            ->with(['user:id,name,username', 'property:id,type,block,number,user_id'])
            ->whereIn('status', self::ARREAR_STATUSES)
            ->whereBetween('billing_period', [$fromDate, $toDate])
            ->orderBy('billing_period')
            ->orderBy('id')
            ->get();

        $financials = FinancialTransaction::query()
            ->with(['fundType:id,name', 'creator:id,name,username'])
            ->whereBetween('transaction_date', [$fromDate, $toDate])
            ->orderBy('transaction_date')
            ->orderBy('id')
            ->get();

        return [
            'from' => $from,
            'to' => $to,
            'has_data' => $invoices->isNotEmpty()
                || $payments->isNotEmpty()
                || $arrears->isNotEmpty()
                || $financials->isNotEmpty(),
            'summary' => [
                'total_warga' => $invoices->pluck('user_id')->filter()->unique()->count(),
                'total_properti' => $invoices->pluck('property_id')->unique()->count(),
                'total_tagihan' => $invoices->count(),
                'total_pembayaran' => $payments->count(),
                'total_tunggakan' => $arrears->count(),
                'total_transaksi_keuangan' => $financials->count(),
                'nominal_tagihan' => $invoices->sum(fn (Invoice $invoice) => (float) $invoice->total_amount),
                'nominal_pembayaran' => $payments->sum(fn (PaymentTransaction $payment) => (float) $payment->gross_amount),
                'nominal_tunggakan' => $arrears->sum(fn (Invoice $invoice) => (float) $invoice->total_amount),
            ],
            'invoices' => $invoices,
            'payments' => $payments,
            'arrears' => $arrears,
            'financials' => $financials,
        ];
    }

    /**
     * Bangun objek Spreadsheet berisi lima sheet laporan.
     */
    public function buildSpreadsheet(array $payload): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;

        $this->buildRingkasanSheet($spreadsheet->getActiveSheet(), $payload);
        $this->buildDataTagihanSheet($spreadsheet->createSheet(), $payload);
        $this->buildDataPembayaranSheet($spreadsheet->createSheet(), $payload);
        $this->buildDataTunggakanSheet($spreadsheet->createSheet(), $payload);
        $this->buildTransaksiKeuanganSheet($spreadsheet->createSheet(), $payload);

        return $spreadsheet;
    }

    private function buildRingkasanSheet(Worksheet $sheet, array $payload): void
    {
        $sheet->setTitle('Ringkasan');

        $summary = $payload['summary'];
        $from = $payload['from'];
        $to = $payload['to'];

        $rows = [
            ['Keterangan', 'Nilai'],
            ['Periode Laporan', $from->format('d M Y').' s/d '.$to->format('d M Y')],
            ['Total Warga', $summary['total_warga']],
            ['Total Properti', $summary['total_properti']],
            ['Total Tagihan', $summary['total_tagihan']],
            ['Total Pembayaran', $summary['total_pembayaran']],
            ['Total Tunggakan', $summary['total_tunggakan']],
            ['Total Transaksi Keuangan', $summary['total_transaksi_keuangan']],
            ['Nominal Tagihan', $summary['nominal_tagihan']],
            ['Nominal Pembayaran', $summary['nominal_pembayaran']],
            ['Nominal Tunggakan', $summary['nominal_tunggakan']],
        ];

        $sheet->fromArray($rows, null, 'A1');

        $this->styleHeader($sheet, 'A1:B1');
        $sheet->getColumnDimension('A')->setWidth(28);
        $sheet->getColumnDimension('B')->setWidth(22);

        for ($row = 3; $row <= count($rows); $row++) {
            $cell = $sheet->getCell('B'.$row);
            if (is_numeric($cell->getValue())) {
                $sheet->getStyle('B'.$row)->getNumberFormat()->setFormatCode('#,##0');
            }
        }
    }

    private function buildDataTagihanSheet(Worksheet $sheet, array $payload): void
    {
        $sheet->setTitle('Data Tagihan');

        $headers = ['Nomor Invoice', 'Nama Warga', 'Properti', 'Periode Tagihan', 'Tanggal Jatuh Tempo', 'Total Tagihan', 'Status'];
        $sheet->fromArray($headers, null, 'A1');

        $row = 2;
        foreach ($payload['invoices'] as $invoice) {
            $sheet->fromArray([
                $invoice->invoice_number,
                $invoice->user?->name ?? '-',
                $this->propertyLabel($invoice->property),
                $invoice->billing_period?->format('d M Y'),
                $invoice->due_date?->format('d M Y'),
                (float) $invoice->total_amount,
                $this->invoiceStatusLabel($invoice->status),
            ], null, 'A'.$row);
            $row++;
        }

        $this->styleHeader($sheet, 'A1:G1');
        $this->autoSizeColumns($sheet, 7);
        $this->numberFormatColumn($sheet, 'F', 2, $row - 1);
    }

    private function buildDataPembayaranSheet(Worksheet $sheet, array $payload): void
    {
        $sheet->setTitle('Data Pembayaran');

        $headers = ['Nomor Transaksi', 'Nama Warga', 'Nomor Invoice', 'Metode Pembayaran', 'Nominal', 'Status', 'Waktu Transaksi', 'Waktu Pembayaran'];
        $sheet->fromArray($headers, null, 'A1');

        $row = 2;
        foreach ($payload['payments'] as $payment) {
            $sheet->fromArray([
                $payment->order_id,
                $payment->user?->name ?? '-',
                $this->paymentInvoiceNumbers($payment),
                $this->paymentMethodLabel($payment->payment_method),
                (float) $payment->gross_amount,
                $this->paymentStatusLabel($payment->transaction_status),
                $payment->transaction_time?->format('d M Y H:i'),
                $payment->paid_at?->format('d M Y H:i'),
            ], null, 'A'.$row);
            $row++;
        }

        $this->styleHeader($sheet, 'A1:H1');
        $this->autoSizeColumns($sheet, 8);
        $this->numberFormatColumn($sheet, 'E', 2, $row - 1);
    }

    private function buildDataTunggakanSheet(Worksheet $sheet, array $payload): void
    {
        $sheet->setTitle('Data Tunggakan');

        $headers = ['Nama Warga', 'Properti', 'Nomor Invoice', 'Periode Tagihan', 'Tanggal Jatuh Tempo', 'Nominal Tunggakan', 'Lama Tunggakan (Bulan)'];
        $sheet->fromArray($headers, null, 'A1');

        $to = $payload['to'];

        $row = 2;
        foreach ($payload['arrears'] as $invoice) {
            $months = $invoice->billing_period !== null
                ? max(0, $invoice->billing_period->diffInMonths($to))
                : null;

            $sheet->fromArray([
                $invoice->user?->name ?? '-',
                $this->propertyLabel($invoice->property),
                $invoice->invoice_number,
                $invoice->billing_period?->format('d M Y'),
                $invoice->due_date?->format('d M Y'),
                (float) $invoice->total_amount,
                $months,
            ], null, 'A'.$row);
            $row++;
        }

        $this->styleHeader($sheet, 'A1:G1');
        $this->autoSizeColumns($sheet, 7);
        $this->numberFormatColumn($sheet, 'F', 2, $row - 1);
    }

    private function buildTransaksiKeuanganSheet(Worksheet $sheet, array $payload): void
    {
        $sheet->setTitle('Transaksi Keuangan');

        $headers = ['Jenis Dana', 'Jenis Transaksi', 'Nominal', 'Tanggal Transaksi', 'Deskripsi', 'Referensi', 'Admin'];
        $sheet->fromArray($headers, null, 'A1');

        $row = 2;
        foreach ($payload['financials'] as $transaction) {
            $sheet->fromArray([
                $transaction->fundType?->name ?? '-',
                $transaction->type === 'income' ? 'Pemasukan' : 'Pengeluaran',
                (float) $transaction->amount,
                $transaction->transaction_date?->format('d M Y'),
                $transaction->description,
                $this->financialReferenceLabel($transaction),
                $transaction->creator?->name ?? '-',
            ], null, 'A'.$row);
            $row++;
        }

        $this->styleHeader($sheet, 'A1:G1');
        $this->autoSizeColumns($sheet, 7);
        $this->numberFormatColumn($sheet, 'C', 2, $row - 1);
    }

    private function styleHeader(Worksheet $sheet, string $range): void
    {
        $sheet->getStyle($range)
            ->getFont()
            ->setBold(true);
        $sheet->getStyle($range)
            ->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()
            ->setARGB('FFDCE5F0');
        $sheet->getStyle($range)
            ->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle($range)
            ->getBorders()
            ->getBottom()
            ->setBorderStyle(Border::BORDER_THIN);
    }

    private function autoSizeColumns(Worksheet $sheet, int $columnCount): void
    {
        for ($col = 1; $col <= $columnCount; $col++) {
            $sheet->getColumnDimensionByColumn($col)->setAutoSize(true);
        }
    }

    private function numberFormatColumn(Worksheet $sheet, string $column, int $fromRow, int $toRow): void
    {
        if ($toRow < $fromRow) {
            return;
        }

        $sheet->getStyle($column.$fromRow.':'.$column.$toRow)
            ->getNumberFormat()
            ->setFormatCode('#,##0');
    }

    private function propertyLabel(?object $property): string
    {
        if ($property === null) {
            return '-';
        }

        $type = ucfirst((string) $property->type);

        return $type.' '.$property->block.$property->number;
    }

    private function paymentInvoiceNumbers(PaymentTransaction $payment): string
    {
        if ($payment->invoice !== null) {
            return $payment->invoice->invoice_number;
        }

        $numbers = $payment->invoices->pluck('invoice_number')->filter();

        return $numbers->isNotEmpty() ? $numbers->implode(', ') : '-';
    }

    private function paymentMethodLabel(?string $method): string
    {
        return payment_method_label($method);
    }

    private function paymentStatusLabel(string $status): string
    {
        return in_array($status, self::PAYMENT_STATUSES, true)
            ? payment_status_label($status)
            : $status;
    }

    private function invoiceStatusLabel(string $status): string
    {
        return match ($status) {
            'paid' => 'Lunas',
            'unpaid' => 'Belum Dibayar',
            'overdue' => 'Terlambat',
            'partial' => 'Sebagian',
            'cancelled' => 'Dibatalkan',
            default => $status,
        };
    }

    private function financialReferenceLabel(FinancialTransaction $transaction): string
    {
        if ($transaction->reference_type === null || $transaction->reference_id === null) {
            return '-';
        }

        return $transaction->reference_type.' #'.$transaction->reference_id;
    }
}
