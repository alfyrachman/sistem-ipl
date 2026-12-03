<?php

namespace Tests\Feature;

use App\Models\FinancialTransaction;
use App\Models\FundType;
use App\Models\Invoice;
use App\Models\PaymentTransaction;
use App\Models\Property;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Tests\TestCase;

class AdminReportTest extends TestCase
{
    use DatabaseTransactions;

    private function makeUser(string $role = 'user', ?string $username = null): User
    {
        $username = $username ?? ($role === 'admin' ? 'admin.report' : 'warga.report');

        return User::create([
            'name' => $role === 'admin' ? 'Admin Laporan' : 'Warga Laporan',
            'username' => $username,
            'password' => Hash::make('password'),
            'role' => $role,
            'status' => 'active',
            'must_change_password' => false,
        ]);
    }

    private function makeProperty(User $user, string $block = 'R', string $number = '01'): Property
    {
        return Property::create([
            'user_id' => $user->id,
            'type' => 'rumah',
            'block' => $block,
            'number' => $number,
            'ownership_status' => 'pemilik',
            'occupancy_status' => 'occupied',
            'status' => 'active',
        ]);
    }

    private function makeInvoice(User $user, Property $property, string $period, float $amount = 75000, string $status = 'unpaid'): Invoice
    {
        return Invoice::create([
            'invoice_number' => 'LAP-'.str_pad((string) random_int(1, 999999), 6, '0', STR_PAD_LEFT),
            'user_id' => $user->id,
            'property_id' => $property->id,
            'billing_period' => Carbon::parse($period)->startOfMonth()->toDateString(),
            'due_date' => Carbon::parse($period)->startOfMonth()->addDays(9)->toDateString(),
            'subtotal' => $amount,
            'total_amount' => $amount,
            'status' => $status,
            'generated_at' => now(),
        ]);
    }

    private function makePayment(User $user, Invoice $invoice, string $dateTime, string $status = 'paid'): PaymentTransaction
    {
        return PaymentTransaction::create([
            'invoice_id' => $invoice->id,
            'user_id' => $user->id,
            'order_id' => 'LAP-ORD-'.str_pad((string) random_int(1, 999999), 6, '0', STR_PAD_LEFT),
            'transaction_id' => 'TRX-'.random_int(1, 999999),
            'payment_method' => 'bank_transfer',
            'gross_amount' => (string) $invoice->total_amount,
            'transaction_status' => $status,
            'transaction_time' => Carbon::parse($dateTime),
            'expiry_time' => null,
            'paid_at' => $status === 'paid' ? Carbon::parse($dateTime) : null,
            'raw_response' => [],
        ]);
    }

    private function makeFund(): FundType
    {
        return FundType::create([
            'name' => 'Dana Kas',
            'code' => 'kas-'.random_int(1, 999999),
            'status' => 'active',
        ]);
    }

    private function makeFinancial(User $admin, FundType $fund, string $date, float $amount = 100000, string $type = 'income'): FinancialTransaction
    {
        return FinancialTransaction::create([
            'fund_type_id' => $fund->id,
            'type' => $type,
            'amount' => $amount,
            'transaction_date' => $date,
            'description' => 'Catatan laporan test',
            'reference_type' => null,
            'reference_id' => null,
            'created_by' => $admin->id,
        ]);
    }

    private function exportContent(User $admin, array $params): string
    {
        $response = $this->actingAs($admin)->get(route('admin.reports.export', $params));
        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        return $response->streamedContent();
    }

    private function admin(): User
    {
        return $this->makeUser('admin', 'admin.report.'.uniqid());
    }

    private function loadWorkbook(string $content): Spreadsheet
    {
        $tmp = tempnam(sys_get_temp_dir(), 'ipl-report');
        file_put_contents($tmp, $content);
        $workbook = IOFactory::load($tmp);
        unlink($tmp);

        return $workbook;
    }

    public function test_admin_can_open_report_page(): void
    {
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)
            ->get(route('admin.reports.index'))
            ->assertOk()
            ->assertSee('Generate Laporan Excel');
    }

    public function test_warga_cannot_access_report_page(): void
    {
        $warga = $this->makeUser('user');

        $this->actingAs($warga)
            ->get(route('admin.reports.index'))
            ->assertForbidden();

        $this->actingAs($warga)
            ->get(route('admin.reports.export', ['from' => '2026-01-01', 'to' => '2026-07-31']))
            ->assertForbidden();
    }

    public function test_unauthenticated_is_redirected_to_login(): void
    {
        $this->get(route('admin.reports.index'))
            ->assertRedirect(route('login'));
    }

    public function test_valid_period_produces_excel_file(): void
    {
        $admin = $this->admin();
        $warga = $this->makeUser('user', 'warga.valid.'.uniqid());
        $property = $this->makeProperty($warga);
        $this->makeInvoice($warga, $property, '2026-03-01', 75000, 'paid');

        $response = $this->actingAs($admin)
            ->get(route('admin.reports.export', ['from' => '2026-01-01', 'to' => '2026-07-31']));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertStringStartsWith('PK', $response->streamedContent());
    }

    public function test_period_awal_lebih_besar_dari_period_akhir_ditolak(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('admin.reports.export', ['from' => '2026-08-01', 'to' => '2026-01-01']))
            ->assertRedirect()
            ->assertSessionHasErrors('to');
    }

    public function test_periode_wajib_diisi(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('admin.reports.export'))
            ->assertRedirect()
            ->assertSessionHasErrors(['from', 'to']);
    }

    public function test_data_laporan_hanya_mengambil_data_sesuai_periode(): void
    {
        $admin = $this->admin();
        $warga = $this->makeUser('user', 'warga.scope.'.uniqid());
        $property = $this->makeProperty($warga);

        $inside = $this->makeInvoice($warga, $property, '2026-03-01', 75000, 'paid');
        $outside = $this->makeInvoice($warga, $property, '2025-11-01', 75000, 'unpaid');

        $content = $this->exportContent($admin, ['from' => '2026-01-01', 'to' => '2026-07-31']);
        $workbook = $this->loadWorkbook($content);

        $sheet = $workbook->getSheetByName('Data Tagihan');
        $this->assertNotNull($sheet);

        $values = $sheet->toArray();
        $invoiceNumbers = array_column($values, 0);

        $this->assertContains($inside->invoice_number, $invoiceNumbers);
        $this->assertNotContains($outside->invoice_number, $invoiceNumbers);
    }

    public function test_generate_laporan_tidak_mengubah_invoice(): void
    {
        $admin = $this->admin();
        $warga = $this->makeUser('user', 'warga.inv.'.uniqid());
        $property = $this->makeProperty($warga);
        $invoice = $this->makeInvoice($warga, $property, '2026-03-01', 75000, 'unpaid');

        $before = $invoice->fresh()->toArray();

        $this->exportContent($admin, ['from' => '2026-01-01', 'to' => '2026-07-31']);

        $this->assertEquals($before, $invoice->fresh()->toArray());
    }

    public function test_generate_laporan_tidak_mengubah_payment_transaction(): void
    {
        $admin = $this->admin();
        $warga = $this->makeUser('user', 'warga.pay.'.uniqid());
        $property = $this->makeProperty($warga);
        $invoice = $this->makeInvoice($warga, $property, '2026-03-01', 75000, 'paid');
        $payment = $this->makePayment($warga, $invoice, '2026-03-15 10:00:00', 'paid');

        $before = $payment->fresh()->toArray();

        $this->exportContent($admin, ['from' => '2026-01-01', 'to' => '2026-07-31']);

        $this->assertEquals($before, $payment->fresh()->toArray());
    }

    public function test_generate_laporan_tidak_mengubah_financial_transaction(): void
    {
        $admin = $this->admin();
        $fund = $this->makeFund();
        $financial = $this->makeFinancial($admin, $fund, '2026-03-01');

        $before = $financial->fresh()->toArray();

        $this->exportContent($admin, ['from' => '2026-01-01', 'to' => '2026-07-31']);

        $this->assertEquals($before, $financial->fresh()->toArray());
    }

    public function test_generate_laporan_tidak_melakukan_penulisan_database(): void
    {
        $admin = $this->admin();
        $warga = $this->makeUser('user', 'warga.write.'.uniqid());
        $property = $this->makeProperty($warga);
        $invoice = $this->makeInvoice($warga, $property, '2026-03-01', 75000, 'unpaid');
        $this->makePayment($warga, $invoice, '2026-03-15 10:00:00', 'paid');
        $fund = $this->makeFund();
        $this->makeFinancial($admin, $fund, '2026-03-01');

        $tables = ['invoices', 'payment_transactions', 'payment_transaction_invoice', 'financial_transactions', 'fund_types', 'users', 'properties'];
        $counts = [];
        foreach ($tables as $table) {
            $counts[$table] = DB::table($table)->count();
        }

        $this->exportContent($admin, ['from' => '2026-01-01', 'to' => '2026-07-31']);

        foreach ($tables as $table) {
            $this->assertSame($counts[$table], DB::table($table)->count(), "Table {$table} changed after export.");
        }
    }

    public function test_periode_tanpa_data_menampilkan_pesan_dan_tidak_menghasilkan_file(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('admin.reports.export', ['from' => '2030-01-01', 'to' => '2030-12-31']))
            ->assertRedirect()
            ->assertSessionHasErrors('period');
    }

    public function test_excel_berisi_lima_sheet_yang_diharapkan(): void
    {
        $admin = $this->admin();
        $warga = $this->makeUser('user', 'warga.sheets.'.uniqid());
        $property = $this->makeProperty($warga);
        $invoice = $this->makeInvoice($warga, $property, '2026-03-01', 75000, 'unpaid');
        $this->makePayment($warga, $invoice, '2026-03-15 10:00:00', 'paid');
        $fund = $this->makeFund();
        $this->makeFinancial($admin, $fund, '2026-03-01');

        $content = $this->exportContent($admin, ['from' => '2026-01-01', 'to' => '2026-07-31']);
        $workbook = $this->loadWorkbook($content);

        $this->assertSame(
            ['Ringkasan', 'Data Tagihan', 'Data Pembayaran', 'Data Tunggakan', 'Transaksi Keuangan'],
            $workbook->getSheetNames()
        );
    }

    public function test_ringkasan_berisi_nominal_sesuai_periode(): void
    {
        $admin = $this->admin();
        $warga = $this->makeUser('user', 'warga.sum.'.uniqid());
        $property = $this->makeProperty($warga);
        $paid = $this->makeInvoice($warga, $property, '2025-03-01', 75000, 'paid');
        $this->makePayment($warga, $paid, '2025-03-15 10:00:00', 'paid');
        $unpaid = $this->makeInvoice($warga, $property, '2025-04-01', 40000, 'unpaid');

        $content = $this->exportContent($admin, ['from' => '2025-01-01', 'to' => '2025-12-31']);
        $workbook = $this->loadWorkbook($content);
        $sheet = $workbook->getSheetByName('Ringkasan');

        $byLabel = [];
        for ($row = 2; $row <= $sheet->getHighestRow(); $row++) {
            $label = $sheet->getCell('A'.$row)->getValue();
            if ($label !== null) {
                $byLabel[$label] = $sheet->getCell('B'.$row)->getValue();
            }
        }

        $this->assertSame(115000, (int) $byLabel['Nominal Tagihan']);
        $this->assertSame(75000, (int) $byLabel['Nominal Pembayaran']);
        $this->assertSame(40000, (int) $byLabel['Nominal Tunggakan']);
    }
}
