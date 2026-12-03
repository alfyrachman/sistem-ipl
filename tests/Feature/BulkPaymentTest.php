<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\PaymentTransaction;
use App\Models\Property;
use App\Models\User;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Mockery;
use Tests\TestCase;

class BulkPaymentTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.midtrans.server_key' => 'bulk-test-server-key']);
    }

    private function makeUser(): User
    {
        return User::create([
            'name' => 'Bulk User',
            'username' => 'bulk.'.uniqid(),
            'email' => 'bulk.'.uniqid().'@example.test',
            'password' => Hash::make('password'),
            'role' => 'user',
            'status' => 'active',
            'must_change_password' => false,
        ]);
    }

    private function makeProperty(User $user, string $type = 'rumah', string $occupancy = 'occupied'): Property
    {
        return Property::create([
            'user_id' => $user->id,
            'type' => $type,
            'block' => 'B'.substr((string) uniqid(), -6),
            'number' => 'N'.substr((string) uniqid(), -6),
            'ownership_status' => 'pemilik',
            'occupancy_status' => $occupancy,
            'status' => 'active',
        ]);
    }

    private function makeInvoice(User $user, Property $property, Carbon $period, string $status = 'unpaid'): Invoice
    {
        return Invoice::create([
            'invoice_number' => 'BULK-'.now()->format('Ym').'-'.str_pad((string) random_int(1, 999999), 6, '0', STR_PAD_LEFT),
            'user_id' => $user->id,
            'property_id' => $property->id,
            'billing_period' => $period->toDateString(),
            'due_date' => $period->copy()->addDays(10)->toDateString(),
            'subtotal' => 75000,
            'total_amount' => 75000,
            'status' => $status,
            'generated_at' => now(),
        ]);
    }

    private function makeUnpaidInvoices(User $user, Property $property, int $count): Collection
    {
        $invoices = collect();

        for ($i = $count - 1; $i >= 0; $i--) {
            $period = now()->startOfMonth()->subMonths($i);
            $invoices->push($this->makeInvoice($user, $property, $period));
        }

        return $invoices;
    }

    private function makeBulkTransaction(User $user, Collection $invoices, string $orderId, string $status = 'pending'): PaymentTransaction
    {
        $transaction = PaymentTransaction::create([
            'invoice_id' => null,
            'user_id' => $user->id,
            'order_id' => $orderId,
            'gross_amount' => (string) round($invoices->sum(fn (Invoice $invoice) => (float) $invoice->total_amount), 2),
            'transaction_status' => $status,
            'raw_response' => ['token' => 'bulk-snap-token'],
        ]);

        $transaction->invoices()->attach($invoices->pluck('id')->all());

        return $transaction;
    }

    /**
     * Replace the real Midtrans call with a stubbed payload so the endpoint and
     * service logic can be exercised end-to-end.
     */
    private function stubSnap(array $overrides = []): void
    {
        $service = Mockery::mock(PaymentService::class)->makePartial();
        $service->shouldReceive('snapCreateTransaction')->andReturn(array_merge([
            'token' => 'bulk-snap-token',
            'transaction_id' => 'TRX-BULK-'.uniqid(),
            'payment_type' => 'bank_transfer',
            'transaction_time' => now()->toDateTimeString(),
            'expiry_time' => now()->addHours(24)->toDateTimeString(),
        ], $overrides));

        $this->app->instance(PaymentService::class, $service);
    }

    private function notification(array $overrides = [], bool $sign = true): array
    {
        $payload = array_merge([
            'transaction_time' => now()->toDateTimeString(),
            'transaction_status' => 'settlement',
            'transaction_id' => 'TRX-BULK-'.uniqid(),
            'status_code' => '200',
            'signature_key' => '',
            'payment_type' => 'bank_transfer',
            'order_id' => 'IPL-BULK-1',
            'gross_amount' => '225000.00',
            'fraud_status' => 'accept',
        ], $overrides);

        if ($sign) {
            $payload['signature_key'] = hash(
                'sha512',
                $payload['order_id'].$payload['status_code'].$payload['gross_amount'].config('services.midtrans.server_key')
            );
        }

        return $payload;
    }

    // A. User dengan 3 invoice unpaid dapat membuat bulk payment.
    public function test_user_can_create_bulk_payment_for_multiple_unpaid_invoices(): void
    {
        $this->stubSnap();

        $user = $this->makeUser();
        $property = $this->makeProperty($user);
        $invoices = $this->makeUnpaidInvoices($user, $property, 3);

        $this->actingAs($user);

        $response = $this->postJson(route('user.invoices.pay.bulk'));
        $response->assertOk()->assertJson(['success' => true, 'snap_token' => 'bulk-snap-token']);

        $bulk = PaymentTransaction::where('user_id', $user->id)->whereNull('invoice_id')->first();
        $this->assertNotNull($bulk);
        $this->assertSame('pending', $bulk->transaction_status);
        $this->assertEquals('225000.00', $bulk->gross_amount);
        $this->assertSame(1, PaymentTransaction::where('user_id', $user->id)->whereNull('invoice_id')->count());

        $linked = $bulk->invoices()->pluck('invoices.id');
        $this->assertCount(3, $linked);
        foreach ($invoices as $invoice) {
            $this->assertTrue($linked->contains($invoice->id));
        }

        foreach ($invoices as $invoice) {
            $this->assertSame('unpaid', $invoice->fresh()->status);
        }
    }

    // B. Invoice milik user lain tidak ikut bulk payment.
    public function test_other_users_invoice_is_not_included_in_bulk(): void
    {
        $this->stubSnap();

        $owner = $this->makeUser();
        $ownerProperty = $this->makeProperty($owner);
        $this->makeUnpaidInvoices($owner, $ownerProperty, 1);

        $user = $this->makeUser();
        $property = $this->makeProperty($user);
        $ownInvoice = $this->makeUnpaidInvoices($user, $property, 1)->first();

        $this->actingAs($user);

        $this->postJson(route('user.invoices.pay.bulk'))->assertOk();

        $bulk = PaymentTransaction::where('user_id', $user->id)->whereNull('invoice_id')->first();
        $this->assertNotNull($bulk);
        $this->assertEquals('75000.00', $bulk->gross_amount);

        $linked = $bulk->invoices()->pluck('invoices.id');
        $this->assertCount(1, $linked);
        $this->assertTrue($linked->contains($ownInvoice->id));
        $this->assertFalse($linked->contains($ownerProperty->invoices()->first()->id));
    }

    // C. Invoice paid tidak ikut bulk payment.
    public function test_paid_invoice_is_not_included_in_bulk(): void
    {
        $this->stubSnap();

        $user = $this->makeUser();
        $property = $this->makeProperty($user);

        $unpaid = $this->makeInvoice($user, $property, now()->startOfMonth()->subMonth());
        $this->makeInvoice($user, $property, now()->startOfMonth(), 'paid');

        $this->actingAs($user);

        $this->postJson(route('user.invoices.pay.bulk'))->assertOk();

        $bulk = PaymentTransaction::where('user_id', $user->id)->whereNull('invoice_id')->first();
        $this->assertEquals('75000.00', $bulk->gross_amount);

        $linked = $bulk->invoices()->pluck('invoices.id');
        $this->assertCount(1, $linked);
        $this->assertTrue($linked->contains($unpaid->id));
    }

    // D. Invoice cancelled yang bukan unpaid tidak ikut.
    public function test_cancelled_invoice_is_not_included_in_bulk(): void
    {
        $this->stubSnap();

        $user = $this->makeUser();
        $property = $this->makeProperty($user);

        $unpaid = $this->makeInvoice($user, $property, now()->startOfMonth()->subMonth());
        $this->makeInvoice($user, $property, now()->startOfMonth(), 'cancelled');

        $this->actingAs($user);

        $this->postJson(route('user.invoices.pay.bulk'))->assertOk();

        $bulk = PaymentTransaction::where('user_id', $user->id)->whereNull('invoice_id')->first();
        $this->assertEquals('75000.00', $bulk->gross_amount);

        $linked = $bulk->invoices()->pluck('invoices.id');
        $this->assertCount(1, $linked);
        $this->assertTrue($linked->contains($unpaid->id));
    }

    // E. Property empty (Rumah Kosong) tidak ikut bulk payment.
    public function test_empty_property_invoice_is_not_included_in_bulk(): void
    {
        $this->stubSnap();

        $user = $this->makeUser();
        $occupiedProperty = $this->makeProperty($user, 'rumah', 'occupied');
        $emptyProperty = $this->makeProperty($user, 'kios', 'empty');

        $occupiedInvoice = $this->makeInvoice($user, $occupiedProperty, now()->startOfMonth()->subMonth());
        $this->makeInvoice($user, $emptyProperty, now()->startOfMonth()->subMonth());

        $this->actingAs($user);

        $this->postJson(route('user.invoices.pay.bulk'))->assertOk();

        $bulk = PaymentTransaction::where('user_id', $user->id)->whereNull('invoice_id')->first();
        $this->assertEquals('75000.00', $bulk->gross_amount);

        $linked = $bulk->invoices()->pluck('invoices.id');
        $this->assertCount(1, $linked);
        $this->assertTrue($linked->contains($occupiedInvoice->id));
    }

    // F. Bulk transaction settlement menandai semua invoice terkait paid.
    public function test_bulk_settlement_marks_all_linked_invoices_paid(): void
    {
        $user = $this->makeUser();
        $property = $this->makeProperty($user);
        $invoices = $this->makeUnpaidInvoices($user, $property, 3);

        $transaction = $this->makeBulkTransaction($user, $invoices, 'IPL-BULK-SETTLE-1');

        $this->postJson(route('payment.midtrans.notification'), $this->notification([
            'order_id' => 'IPL-BULK-SETTLE-1',
            'gross_amount' => '225000.00',
        ]))->assertOk();

        $this->assertSame('paid', $transaction->fresh()->transaction_status);
        $this->assertNotNull($transaction->fresh()->paid_at);

        foreach ($invoices as $invoice) {
            $this->assertSame('paid', $invoice->fresh()->status);
        }
    }

    // G. Bulk transaction pending -> invoice tetap unpaid.
    public function test_bulk_pending_notification_keeps_invoices_unpaid(): void
    {
        $user = $this->makeUser();
        $property = $this->makeProperty($user);
        $invoices = $this->makeUnpaidInvoices($user, $property, 2);

        $transaction = $this->makeBulkTransaction($user, $invoices, 'IPL-BULK-PENDING-1');

        $this->postJson(route('payment.midtrans.notification'), $this->notification([
            'order_id' => 'IPL-BULK-PENDING-1',
            'transaction_status' => 'pending',
            'status_code' => '201',
            'gross_amount' => '150000.00',
        ]))->assertOk();

        $this->assertSame('pending', $transaction->fresh()->transaction_status);
        $this->assertNull($transaction->fresh()->paid_at);

        foreach ($invoices as $invoice) {
            $this->assertSame('unpaid', $invoice->fresh()->status);
        }
    }

    // H. Bulk transaction expired -> invoice tetap unpaid.
    public function test_bulk_expired_notification_keeps_invoices_unpaid(): void
    {
        $user = $this->makeUser();
        $property = $this->makeProperty($user);
        $invoices = $this->makeUnpaidInvoices($user, $property, 2);

        $transaction = $this->makeBulkTransaction($user, $invoices, 'IPL-BULK-EXPIRED-1');

        $this->postJson(route('payment.midtrans.notification'), $this->notification([
            'order_id' => 'IPL-BULK-EXPIRED-1',
            'transaction_status' => 'expire',
            'status_code' => '202',
            'gross_amount' => '150000.00',
        ]))->assertOk();

        $this->assertSame('expired', $transaction->fresh()->transaction_status);
        $this->assertNull($transaction->fresh()->paid_at);

        foreach ($invoices as $invoice) {
            $this->assertSame('unpaid', $invoice->fresh()->status);
        }
    }

    // I. Signature tidak valid -> 403, tidak ada invoice berubah.
    public function test_bulk_invalid_signature_is_rejected(): void
    {
        $user = $this->makeUser();
        $property = $this->makeProperty($user);
        $invoices = $this->makeUnpaidInvoices($user, $property, 2);

        $transaction = $this->makeBulkTransaction($user, $invoices, 'IPL-BULK-BADSIG-1');

        $this->postJson(route('payment.midtrans.notification'), $this->notification([
            'order_id' => 'IPL-BULK-BADSIG-1',
            'gross_amount' => '150000.00',
            'signature_key' => 'invalid-signature',
        ], false))->assertStatus(403)->assertJson(['success' => false]);

        $this->assertSame('pending', $transaction->fresh()->transaction_status);

        foreach ($invoices as $invoice) {
            $this->assertSame('unpaid', $invoice->fresh()->status);
        }
    }

    // J. Gross amount mismatch -> ditolak, invoice tidak paid.
    public function test_bulk_gross_amount_mismatch_is_rejected(): void
    {
        $user = $this->makeUser();
        $property = $this->makeProperty($user);
        $invoices = $this->makeUnpaidInvoices($user, $property, 2);

        $transaction = $this->makeBulkTransaction($user, $invoices, 'IPL-BULK-AMT-1');

        $this->postJson(route('payment.midtrans.notification'), $this->notification([
            'order_id' => 'IPL-BULK-AMT-1',
            'gross_amount' => '999999.00',
        ]))->assertStatus(422)->assertJson(['success' => false]);

        $this->assertSame('pending', $transaction->fresh()->transaction_status);

        foreach ($invoices as $invoice) {
            $this->assertSame('unpaid', $invoice->fresh()->status);
        }
    }

    // K. Notification settlement duplikat -> idempotent.
    public function test_bulk_duplicate_settlement_notification_is_idempotent(): void
    {
        $user = $this->makeUser();
        $property = $this->makeProperty($user);
        $invoices = $this->makeUnpaidInvoices($user, $property, 3);

        $transaction = $this->makeBulkTransaction($user, $invoices, 'IPL-BULK-DUP-1');
        $payload = $this->notification([
            'order_id' => 'IPL-BULK-DUP-1',
            'gross_amount' => '225000.00',
        ]);

        $this->postJson(route('payment.midtrans.notification'), $payload)->assertOk();
        $this->postJson(route('payment.midtrans.notification'), $payload)->assertOk();

        $this->assertSame(1, PaymentTransaction::where('order_id', 'IPL-BULK-DUP-1')->count());
        $this->assertSame('paid', $transaction->fresh()->transaction_status);

        foreach ($invoices as $invoice) {
            $this->assertSame('paid', $invoice->fresh()->status);
        }
    }

    // L. User tanpa tunggakan -> tidak membuat transaksi, respons yang sesuai.
    public function test_user_without_unpaid_invoices_creates_no_transaction(): void
    {
        $user = $this->makeUser();
        $property = $this->makeProperty($user);
        $this->makeInvoice($user, $property, now()->startOfMonth(), 'paid');

        $this->actingAs($user);

        $this->postJson(route('user.invoices.pay.bulk'))
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        $this->assertSame(0, PaymentTransaction::where('user_id', $user->id)->count());
    }

    // M. Manipulasi nominal di request -> server tetap pakai total database.
    public function test_server_uses_database_total_ignoring_request_amount(): void
    {
        $this->stubSnap();

        $user = $this->makeUser();
        $property = $this->makeProperty($user);
        $invoices = $this->makeUnpaidInvoices($user, $property, 2);

        $this->actingAs($user);

        $this->postJson(route('user.invoices.pay.bulk'), [
            'total_amount' => '1',
            'gross_amount' => '1',
        ])->assertOk();

        $bulk = PaymentTransaction::where('user_id', $user->id)->whereNull('invoice_id')->first();
        $this->assertEquals('150000.00', $bulk->gross_amount);
        $this->assertSame(2, $bulk->invoices()->count());

        foreach ($invoices as $invoice) {
            $this->assertSame('unpaid', $invoice->fresh()->status);
        }
    }

    // N. Injeksi invoice milik user lain melalui request -> ditolak/tidak masuk transaksi.
    public function test_cannot_inject_other_users_invoice_into_bulk(): void
    {
        $this->stubSnap();

        $owner = $this->makeUser();
        $ownerProperty = $this->makeProperty($owner);
        $ownerInvoice = $this->makeUnpaidInvoices($owner, $ownerProperty, 1)->first();

        $user = $this->makeUser();
        $property = $this->makeProperty($user);
        $ownInvoice = $this->makeUnpaidInvoices($user, $property, 1)->first();

        $this->actingAs($user);

        $this->postJson(route('user.invoices.pay.bulk'), [
            'invoice_ids' => [$ownerInvoice->id, $ownInvoice->id],
        ])->assertOk();

        $bulk = PaymentTransaction::where('user_id', $user->id)->whereNull('invoice_id')->first();
        $linked = $bulk->invoices()->pluck('invoices.id');
        $this->assertCount(1, $linked);
        $this->assertTrue($linked->contains($ownInvoice->id));
        $this->assertFalse($linked->contains($ownerInvoice->id));
        $this->assertEquals('75000.00', $bulk->gross_amount);
    }

    // Idempotency: bulk payment pending yang masih valid tidak digandakan.
    public function test_bulk_payment_reuses_existing_pending_bulk_transaction(): void
    {
        $user = $this->makeUser();
        $property = $this->makeProperty($user);
        $invoices = $this->makeUnpaidInvoices($user, $property, 2);

        $this->makeBulkTransaction($user, $invoices, 'IPL-BULK-REUSE-1');

        $this->actingAs($user);

        $this->postJson(route('user.invoices.pay.bulk'))
            ->assertOk()
            ->assertJson(['success' => true, 'snap_token' => 'bulk-snap-token']);

        $this->assertSame(1, PaymentTransaction::where('user_id', $user->id)->whereNull('invoice_id')->count());
    }

    // Guard: pay individual tidak membuat transaksi kedua saat invoice sudah masuk bulk pending.
    public function test_individual_pay_reuses_pending_bulk_transaction(): void
    {
        $user = $this->makeUser();
        $property = $this->makeProperty($user);
        $invoices = $this->makeUnpaidInvoices($user, $property, 2);

        $this->makeBulkTransaction($user, $invoices, 'IPL-BULK-INDIVIDUAL-1');

        $this->actingAs($user);

        $this->postJson(route('user.invoices.pay', $invoices->first()))
            ->assertOk()
            ->assertJson(['success' => true, 'snap_token' => 'bulk-snap-token']);

        $this->assertSame(1, PaymentTransaction::where('user_id', $user->id)->count());
        $this->assertNull(PaymentTransaction::where('user_id', $user->id)->first()->invoice_id);
    }

    // UI: ringkasan tampil hanya saat ada lebih dari satu tagihan belum dibayar.
    public function test_index_shows_bulk_summary_when_multiple_unpaid(): void
    {
        $user = $this->makeUser();
        $property = $this->makeProperty($user);
        $this->makeUnpaidInvoices($user, $property, 2);

        $this->actingAs($user);

        $this->get(route('user.invoices.index'))
            ->assertOk()
            ->assertSee('Total Tunggakan')
            ->assertSee('2 tagihan belum dibayar')
            ->assertSee('Bayar Semua Tunggakan');
    }

    public function test_index_hides_bulk_summary_when_single_unpaid(): void
    {
        $user = $this->makeUser();
        $property = $this->makeProperty($user);
        $this->makeUnpaidInvoices($user, $property, 1);

        $this->actingAs($user);

        $this->get(route('user.invoices.index'))
            ->assertOk()
            ->assertDontSee('Bayar Semua Tunggakan');
    }
}
