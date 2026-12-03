<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\PaymentTransaction;
use App\Models\Property;
use App\Models\User;
use App\Services\C45PredictionService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class C45PredictionTest extends TestCase
{
    use DatabaseTransactions;

    // ------------------------------------------------------------------
    // Helpers.
    // ------------------------------------------------------------------

    private function makeUser(string $role = 'user', string $name = 'Warga Prediksi'): User
    {
        $username = 'c45.'.$role.'.'.uniqid();

        return User::create([
            'name' => $name,
            'username' => $username,
            'email' => $username.'@example.test',
            'password' => Hash::make('password'),
            'role' => $role,
            'status' => 'active',
            'must_change_password' => false,
        ]);
    }

    private function makeProperty(User $user, string $occupancy = 'occupied', string $type = 'rumah'): Property
    {
        return Property::create([
            'user_id' => $occupancy === 'empty' ? null : $user->id,
            'type' => $type,
            'block' => 'C'.substr((string) uniqid(), -6),
            'number' => 'N'.substr((string) uniqid(), -6),
            'ownership_status' => 'pemilik',
            'occupancy_status' => $occupancy,
            'status' => 'active',
        ]);
    }

    private function makeInvoice(
        User $user,
        Property $property,
        Carbon $period,
        string $status = 'unpaid',
        float $total = 75000
    ): Invoice {
        return Invoice::create([
            'invoice_number' => 'C45-'.now()->format('Ym').'-'.str_pad((string) random_int(1, 999999), 6, '0', STR_PAD_LEFT),
            'user_id' => $user->id,
            'property_id' => $property->id,
            'billing_period' => $period->toDateString(),
            'due_date' => $period->copy()->setDay(10)->toDateString(),
            'subtotal' => $total,
            'total_amount' => $total,
            'status' => $status,
            'generated_at' => now(),
        ]);
    }

    private function makeIndividualPayment(User $user, Invoice $invoice, string $orderId, Carbon $paidAt): PaymentTransaction
    {
        return PaymentTransaction::create([
            'invoice_id' => $invoice->id,
            'user_id' => $user->id,
            'order_id' => $orderId,
            'transaction_id' => 'TRX-C45-'.uniqid(),
            'payment_method' => 'bank_transfer',
            'gross_amount' => $invoice->total_amount,
            'transaction_status' => 'paid',
            'transaction_time' => $paidAt,
            'expiry_time' => $paidAt->copy()->addHours(24),
            'paid_at' => $paidAt,
            'raw_response' => ['token' => 'snap-token'],
        ]);
    }

    private function makeBulkPayment(User $user, Collection $invoices, string $orderId, Carbon $paidAt): PaymentTransaction
    {
        $transaction = PaymentTransaction::create([
            'invoice_id' => null,
            'user_id' => $user->id,
            'order_id' => $orderId,
            'transaction_id' => 'TRX-C45-BULK-'.uniqid(),
            'payment_method' => 'qris',
            'gross_amount' => (string) round($invoices->sum(fn (Invoice $invoice) => (float) $invoice->total_amount), 2),
            'transaction_status' => 'paid',
            'transaction_time' => $paidAt,
            'expiry_time' => $paidAt->copy()->addHours(24),
            'paid_at' => $paidAt,
            'raw_response' => ['token' => 'snap-token'],
        ]);

        $transaction->invoices()->attach($invoices->pluck('id')->all());

        return $transaction;
    }

    private function service(): C45PredictionService
    {
        return app(C45PredictionService::class);
    }

    private function countDecisionNodes(array $node): int
    {
        if (! isset($node['attribute'])) {
            return 0;
        }

        return 1 + collect($node['branches'])->sum(fn ($branch) => $this->countDecisionNodes($branch));
    }

    private function countLeaves(array $node): int
    {
        if (isset($node['prediction'])) {
            return ($node['fallback'] ?? false) ? 0 : 1;
        }

        return collect($node['branches'])->sum(fn ($branch) => $this->countLeaves($branch));
    }

    // ------------------------------------------------------------------
    // Konfigurasi model final.
    // ------------------------------------------------------------------

    public function test_tree_root_is_nominal_tunggakan(): void
    {
        $this->assertSame('nominal_tunggakan', config('c45.tree.attribute'));
    }

    public function test_tree_has_19_decision_nodes(): void
    {
        $this->assertSame(19, $this->countDecisionNodes(config('c45.tree')));
    }

    public function test_tree_has_25_leaves_and_rules(): void
    {
        $this->assertSame(25, $this->countLeaves(config('c45.tree')));
        $this->assertSame(25, config('c45.leaf_count'));
        $this->assertSame(25, config('c45.rule_count'));
    }

    public function test_config_metadata_matches_final_model_file(): void
    {
        $this->assertSame('storage/app/c45/C45_MODEL_FINAL_KIOS40_7PERIODE.xlsx', config('c45.source'));
        $this->assertSame('C4.5 Final (Kios Rp40K, 7 Periode)', config('c45.label'));
        $this->assertSame(19, config('c45.node_count'));

        $this->assertEquals(0.8043, config('c45.evaluation.accuracy'));
        $this->assertEquals(0.6944, config('c45.evaluation.precision'));
        $this->assertEquals(0.6098, config('c45.evaluation.recall_tunggak'));
        $this->assertEquals(0.6494, config('c45.evaluation.f1_score'));
    }

    public function test_thresholds_match_final_model(): void
    {
        $this->assertSame([
            'tidak_ada' => 0,
            'rendah' => 150000,
            'sedang' => 300000,
        ], config('c45.thresholds.nominal_tunggakan'));

        $this->assertSame(['tidak_ada' => 0, 'pendek' => 2, 'sedang' => 4], config('c45.thresholds.lama_tunggakan'));
        $this->assertSame(['rendah' => 1, 'sedang' => 3], config('c45.thresholds.frekuensi_telat_bayar'));
        $this->assertSame(['baik' => 6 / 7, 'cukup' => 4 / 7], config('c45.thresholds.riwayat_pembayaran'));
        $this->assertSame(['rendah' => 1, 'sedang' => 2], config('c45.thresholds.rata_rata_keterlambatan'));
        $this->assertSame(['awal' => 20, 'campuran' => 50], config('c45.thresholds.pola_waktu_pembayaran'));
    }

    // ------------------------------------------------------------------
    // Nominal tunggakan: Rumah Rp75.000 vs Kios Rp40.000.
    // ------------------------------------------------------------------

    public function test_rumah_nominal_uses_actual_invoice_total_75000(): void
    {
        $user = $this->makeUser();
        $property = $this->makeProperty($user);

        $this->makeInvoice($user, $property, Carbon::create(2026, 3, 1), 'unpaid', 75000);
        $this->makeInvoice($user, $property, Carbon::create(2026, 4, 1), 'unpaid', 75000);

        $a = $this->service()->computeAttributes($property);

        $this->assertSame(150000.0, $a['nominal_tunggakan']['raw']);
        $this->assertSame('Rendah', $a['nominal_tunggakan']['category']);
    }

    public function test_kios_nominal_uses_actual_invoice_total_40000(): void
    {
        $user = $this->makeUser();
        $property = $this->makeProperty($user, 'occupied', 'kios');

        $this->makeInvoice($user, $property, Carbon::create(2026, 3, 1), 'unpaid', 40000);
        $this->makeInvoice($user, $property, Carbon::create(2026, 4, 1), 'unpaid', 40000);

        $a = $this->service()->computeAttributes($property);

        $this->assertSame(80000.0, $a['nominal_tunggakan']['raw']);
        $this->assertSame('Rendah', $a['nominal_tunggakan']['category']);
    }

    // ------------------------------------------------------------------
    // Rolling window 7 billing period.
    // ------------------------------------------------------------------

    public function test_only_last_7_billing_periods_are_used(): void
    {
        $user = $this->makeUser();
        $property = $this->makeProperty($user);

        foreach (range(1, 8) as $month) {
            $this->makeInvoice($user, $property, Carbon::create(2026, $month, 1), 'unpaid', 75000);
        }

        $a = $this->service()->computeAttributes($property);

        $this->assertSame(525000.0, $a['nominal_tunggakan']['raw']);
        $this->assertSame('Tinggi', $a['nominal_tunggakan']['category']);
        $this->assertSame(7, $a['lama_tunggakan']['raw']);
        $this->assertSame('Lama', $a['lama_tunggakan']['category']);
    }

    public function test_riwayat_pembayaran_uses_only_7_periods(): void
    {
        $user = $this->makeUser();
        $property = $this->makeProperty($user);

        // Januri..Mei lunas, Juni..Agustus belum bayar (8 periode).
        foreach ([1, 2, 3, 4, 5] as $month) {
            $paid = $this->makeInvoice($user, $property, Carbon::create(2026, $month, 1), 'paid');
            $this->makeIndividualPayment($user, $paid, 'C45-RIWAYAT-P'.$month, Carbon::create(2026, $month, 5));
        }
        foreach ([6, 7, 8] as $month) {
            $this->makeInvoice($user, $property, Carbon::create(2026, $month, 1), 'unpaid');
        }

        $a = $this->service()->computeAttributes($property);

        // Window = Februari..Agustus (7 periode): lunas = 4, total = 7.
        $this->assertSame(4 / 7, $a['riwayat_pembayaran']['raw']);
        $this->assertSame('Cukup', $a['riwayat_pembayaran']['category']);
    }

    // ------------------------------------------------------------------
    // Perhitungan atribut: frekuensi, rata-rata, pola.
    // ------------------------------------------------------------------

    public function test_frekuensi_uses_month_offset_greater_than_zero(): void
    {
        $user = $this->makeUser();
        $property = $this->makeProperty($user);

        $late = $this->makeInvoice($user, $property, Carbon::create(2026, 3, 1), 'paid');
        $this->makeIndividualPayment($user, $late, 'C45-FREK-LATE', Carbon::create(2026, 4, 15));

        $onTime = $this->makeInvoice($user, $property, Carbon::create(2026, 4, 1), 'paid');
        $this->makeIndividualPayment($user, $onTime, 'C45-FREK-ONTIME', Carbon::create(2026, 4, 5));

        $a = $this->service()->computeAttributes($property);

        $this->assertSame(1, $a['frekuensi_telat_bayar']['raw']);
        $this->assertSame('Rendah', $a['frekuensi_telat_bayar']['category']);
    }

    public function test_rata_rata_keterlambatan_averages_lateness_months(): void
    {
        $user = $this->makeUser();
        $property = $this->makeProperty($user);

        $a = $this->makeInvoice($user, $property, Carbon::create(2026, 3, 1), 'paid');
        $this->makeIndividualPayment($user, $a, 'C45-RATA-A', Carbon::create(2026, 5, 5));

        $b = $this->makeInvoice($user, $property, Carbon::create(2026, 4, 1), 'paid');
        $this->makeIndividualPayment($user, $b, 'C45-RATA-B', Carbon::create(2026, 5, 5));

        $result = $this->service()->computeAttributes($property);

        $this->assertSame(2, $result['frekuensi_telat_bayar']['raw']);
        $this->assertSame(1.5, $result['rata_rata_keterlambatan']['raw']);
        $this->assertSame('Sedang', $result['rata_rata_keterlambatan']['category']);
    }

    public function test_pola_waktu_uses_actual_paid_at(): void
    {
        $user = $this->makeUser();
        $property = $this->makeProperty($user);

        $after = $this->makeInvoice($user, $property, Carbon::create(2026, 3, 1), 'paid');
        $this->makeIndividualPayment($user, $after, 'C45-POLA-AFTER', Carbon::create(2026, 3, 15));

        $before = $this->makeInvoice($user, $property, Carbon::create(2026, 4, 1), 'paid');
        $this->makeIndividualPayment($user, $before, 'C45-POLA-BEFORE', Carbon::create(2026, 4, 5));

        $a = $this->service()->computeAttributes($property);

        $this->assertSame(50.0, $a['pola_waktu_pembayaran']['raw']);
        $this->assertSame('Campuran', $a['pola_waktu_pembayaran']['category']);
    }

    public function test_bulk_payment_is_not_double_counted(): void
    {
        $user = $this->makeUser();
        $property = $this->makeProperty($user);

        $mar = $this->makeInvoice($user, $property, Carbon::create(2026, 3, 1), 'paid');
        $apr = $this->makeInvoice($user, $property, Carbon::create(2026, 4, 1), 'paid');
        $may = $this->makeInvoice($user, $property, Carbon::create(2026, 5, 1), 'paid');

        $this->makeBulkPayment($user, collect([$mar, $apr]), 'C45-BULK-DEDUP', Carbon::create(2026, 5, 15));
        $this->makeIndividualPayment($user, $may, 'C45-INDIV-DEDUP', Carbon::create(2026, 5, 5));

        $a = $this->service()->computeAttributes($property);

        // 2 transaksi unik (1 bulk + 1 individual); 1 settlement setelah tanggal 10.
        $this->assertSame(50.0, $a['pola_waktu_pembayaran']['raw']);
        $this->assertSame('Campuran', $a['pola_waktu_pembayaran']['category']);

        // Bulk tetap dihitung per invoice untuk frekuensi telat (2 invoice telat).
        $this->assertSame(2, $a['frekuensi_telat_bayar']['raw']);
    }

    // ------------------------------------------------------------------
    // Arrears, tanpa histori, tanpa tunggakan.
    // ------------------------------------------------------------------

    public function test_unpaid_and_overdue_invoices_produce_arrear_attributes(): void
    {
        $user = $this->makeUser();
        $property = $this->makeProperty($user);

        $this->makeInvoice($user, $property, Carbon::create(2026, 1, 1), 'unpaid');
        $this->makeInvoice($user, $property, Carbon::create(2026, 2, 1), 'overdue');
        $this->makeInvoice($user, $property, Carbon::create(2026, 3, 1), 'paid');

        $a = $this->service()->computeAttributes($property);

        $this->assertSame(150000.0, $a['nominal_tunggakan']['raw']);
        $this->assertSame(2, $a['lama_tunggakan']['raw']);
        $this->assertSame('Pendek', $a['lama_tunggakan']['category']);
    }

    public function test_user_without_history_does_not_error(): void
    {
        $user = $this->makeUser();
        $property = $this->makeProperty($user);

        $result = $this->service()->predict($property);

        $this->assertArrayHasKey('prediction', $result);
        $this->assertContains($result['prediction'], ['Tunggak', 'Tidak Tunggak']);
        $this->assertSame('Baik', $result['attributes']['riwayat_pembayaran']['category']);
        $this->assertSame('Tidak Tunggak', $result['prediction']);
    }

    public function test_warga_without_arrears_predicts_tidak_tunggak(): void
    {
        $user = $this->makeUser();
        $property = $this->makeProperty($user);

        $paid = $this->makeInvoice($user, $property, Carbon::create(2026, 3, 1), 'paid');
        $this->makeIndividualPayment($user, $paid, 'C45-NOARREAR-1', Carbon::create(2026, 3, 5));

        $result = $this->service()->predict($property);

        $this->assertSame('Tidak Ada', $result['attributes']['nominal_tunggakan']['category']);
        $this->assertSame('Tidak Tunggak', $result['prediction']);
        $this->assertFalse($result['fallback']);
    }

    // ------------------------------------------------------------------
    // Tree traversal & rule.
    // ------------------------------------------------------------------

    public function test_high_nominal_predicts_tunggak_via_real_leaf(): void
    {
        $user = $this->makeUser();
        $property = $this->makeProperty($user);

        foreach (range(1, 5) as $month) {
            $this->makeInvoice($user, $property, Carbon::create(2026, $month, 1), 'unpaid');
        }

        $result = $this->service()->predict($property);

        $this->assertSame('Tinggi', $result['attributes']['nominal_tunggakan']['category']);
        $this->assertSame('Tunggak', $result['prediction']);
        $this->assertFalse($result['fallback']);
        $this->assertSame(
            'IF Nominal Tunggakan = Tinggi THEN Tunggak',
            $result['rule']
        );
    }

    public function test_deep_real_leaf_sedang_sedang_awal_buruk_predicts_tunggak(): void
    {
        $user = $this->makeUser();
        $property = $this->makeProperty($user);

        foreach ([1, 2, 3, 4] as $month) {
            $this->makeInvoice($user, $property, Carbon::create(2026, $month, 1), 'unpaid');
        }
        foreach ([5, 6, 7] as $month) {
            $paid = $this->makeInvoice($user, $property, Carbon::create(2026, $month, 1), 'paid');
            $this->makeIndividualPayment($user, $paid, 'C45-DEEP-P'.$month, Carbon::create(2026, $month, 5));
        }

        $result = $this->service()->predict($property);

        $this->assertSame('Sedang', $result['attributes']['nominal_tunggakan']['category']);
        $this->assertSame('Sedang', $result['attributes']['lama_tunggakan']['category']);
        $this->assertSame('Awal', $result['attributes']['pola_waktu_pembayaran']['category']);
        $this->assertSame('Buruk', $result['attributes']['riwayat_pembayaran']['category']);
        $this->assertSame('Tunggak', $result['prediction']);
        $this->assertFalse($result['fallback']);
        $this->assertStringContainsString('Nominal Tunggakan = Sedang', $result['rule']);
        $this->assertStringContainsString('Lama Tunggakan = Sedang', $result['rule']);
        $this->assertStringContainsString('Pola Waktu Pembayaran = Awal', $result['rule']);
        $this->assertStringContainsString('Riwayat Pembayaran = Buruk', $result['rule']);
    }

    public function test_fallback_used_for_combination_outside_training(): void
    {
        $user = $this->makeUser();
        $property = $this->makeProperty($user);

        // nominal Rendah, lama Pendek, pola Awal, frekuensi Rendah, riwayat Buruk
        // -> tidak ada rule di model final -> fallback kelas mayoritas node.
        $paid = $this->makeInvoice($user, $property, Carbon::create(2026, 5, 1), 'paid');
        $this->makeIndividualPayment($user, $paid, 'C45-FALLBACK-1', Carbon::create(2026, 5, 5));
        $this->makeInvoice($user, $property, Carbon::create(2026, 3, 1), 'unpaid');
        $this->makeInvoice($user, $property, Carbon::create(2026, 4, 1), 'unpaid');

        $result = $this->service()->predict($property);

        $this->assertTrue($result['fallback']);
        $this->assertContains($result['prediction'], ['Tunggak', 'Tidak Tunggak']);
    }

    public function test_prediction_is_deterministic(): void
    {
        $user = $this->makeUser();
        $property = $this->makeProperty($user);

        $paid = $this->makeInvoice($user, $property, Carbon::create(2026, 5, 1), 'paid');
        $this->makeIndividualPayment($user, $paid, 'C45-DETERM-1', Carbon::create(2026, 5, 5));
        $this->makeInvoice($user, $property, Carbon::create(2026, 3, 1), 'unpaid');
        $this->makeInvoice($user, $property, Carbon::create(2026, 4, 1), 'unpaid');

        $first = $this->service()->predict($property);
        $second = $this->service()->predict($property);

        $this->assertSame($first['prediction'], $second['prediction']);
        $this->assertSame($first['rule'], $second['rule']);
        $this->assertContains($first['prediction'], ['Tunggak', 'Tidak Tunggak']);
    }

    public function test_bulk_paid_invoices_are_recognized(): void
    {
        $user = $this->makeUser();
        $property = $this->makeProperty($user);

        $invoices = collect([
            $this->makeInvoice($user, $property, Carbon::create(2026, 3, 1), 'paid'),
            $this->makeInvoice($user, $property, Carbon::create(2026, 4, 1), 'paid'),
        ]);
        $this->makeBulkPayment($user, $invoices, 'C45-BULK-SETTLE-1', Carbon::create(2026, 3, 15));

        $result = $this->service()->predict($property);

        $this->assertSame('Baik', $result['attributes']['riwayat_pembayaran']['category']);
        $this->assertSame('Setelah10', $result['attributes']['pola_waktu_pembayaran']['category']);
        $this->assertSame('Tidak Tunggak', $result['prediction']);
    }

    // ------------------------------------------------------------------
    // Prediksi tidak mengubah data aktual.
    // ------------------------------------------------------------------

    public function test_prediction_does_not_mutate_invoice_or_payment(): void
    {
        $user = $this->makeUser();
        $property = $this->makeProperty($user);

        $invoice = $this->makeInvoice($user, $property, Carbon::create(2026, 3, 1), 'unpaid');
        $payment = $this->makeIndividualPayment($user, $invoice, 'C45-READONLY-1', Carbon::create(2026, 3, 5));

        $this->service()->predict($property);

        $this->assertSame('unpaid', $invoice->fresh()->status);
        $this->assertSame('paid', $payment->fresh()->transaction_status);
        $this->assertSame(1, PaymentTransaction::where('order_id', 'C45-READONLY-1')->count());
    }

    // ------------------------------------------------------------------
    // HTTP: akses admin, keamanan, ownership.
    // ------------------------------------------------------------------

    public function test_admin_can_access_prediction_pages(): void
    {
        $admin = $this->makeUser('admin', 'Admin Prediksi');
        $user = $this->makeUser();
        $property = $this->makeProperty($user);

        foreach (range(1, 5) as $month) {
            $this->makeInvoice($user, $property, Carbon::create(2026, $month, 1), 'unpaid');
        }

        $this->actingAs($admin);

        $this->get(route('admin.prediction.index', ['search' => $user->username]))
            ->assertOk()
            ->assertSee($user->username)
            ->assertSee('Tunggak');

        $this->get(route('admin.prediction.show', $property))
            ->assertOk()
            ->assertSee('Rule / Jalur Prediksi')
            ->assertSee('Nominal Tunggakan')
            ->assertSee('Tunggak');
    }

    public function test_user_cannot_access_prediction_pages(): void
    {
        $user = $this->makeUser();
        $property = $this->makeProperty($user);

        $this->actingAs($user);

        $this->get(route('admin.prediction.index'))->assertForbidden();
        $this->get(route('admin.prediction.show', $property))->assertForbidden();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('admin.prediction.index'))->assertRedirect(route('login'));
    }

    public function test_empty_property_is_excluded_from_prediction(): void
    {
        $admin = $this->makeUser('admin');
        $user = $this->makeUser();

        $occupied = $this->makeProperty($user, 'occupied');
        $empty = $this->makeProperty($user, 'empty');

        Invoice::create([
            'invoice_number' => 'INV-EMPTY-C45-'.uniqid(),
            'user_id' => null,
            'property_id' => $empty->id,
            'billing_period' => Carbon::create(2026, 3, 1)->toDateString(),
            'due_date' => Carbon::create(2026, 3, 10)->toDateString(),
            'subtotal' => 40000,
            'total_amount' => 40000,
            'status' => 'unpaid',
            'generated_at' => now(),
        ]);

        $this->makeInvoice($user, $occupied, Carbon::create(2026, 3, 1), 'unpaid');

        $this->actingAs($admin);

        $response = $this->get(route('admin.prediction.index', ['search' => $occupied->number]));
        $response->assertOk();
        $response->assertSee($occupied->number);
        $response->assertDontSee($empty->block.'/'.$empty->number);
    }

    public function test_empty_property_detail_returns_404(): void
    {
        $admin = $this->makeUser('admin');
        $user = $this->makeUser();
        $empty = $this->makeProperty($user, 'empty');

        $this->actingAs($admin);

        $this->get(route('admin.prediction.show', $empty))->assertNotFound();
    }

    public function test_request_cannot_manipulate_attributes(): void
    {
        $admin = $this->makeUser('admin');
        $user = $this->makeUser();
        $property = $this->makeProperty($user);

        foreach (range(1, 5) as $month) {
            $this->makeInvoice($user, $property, Carbon::create(2026, $month, 1), 'unpaid');
        }

        $this->actingAs($admin);

        // Parameter query manipulatif tidak mengubah prediksi.
        $response = $this->get(route('admin.prediction.index', [
            'nominal_tunggakan' => '0',
            'riwayat_pembayaran' => 'Baik',
            'user_id' => '999999',
            'search' => $user->username,
        ]));

        $response->assertOk();
        $response->assertSee($user->username);
        $response->assertSee('Tunggak');
    }
}
