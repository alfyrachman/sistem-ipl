<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\PaymentTransaction;
use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MidtransWebhookTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.midtrans.server_key' => 'webhook-test-server-key']);
    }

    private function makeUser(): User
    {
        return User::create([
            'name' => 'Webhook User',
            'username' => 'webhook.'.uniqid(),
            'password' => Hash::make('password'),
            'role' => 'user',
            'status' => 'active',
            'must_change_password' => false,
        ]);
    }

    private function makeProperty(User $user): Property
    {
        return Property::create([
            'user_id' => $user->id,
            'type' => 'rumah',
            'block' => 'W',
            'number' => str_pad((string) random_int(1, 999), 3, '0', STR_PAD_LEFT),
            'ownership_status' => 'pemilik',
            'status' => 'active',
        ]);
    }

    private function makeInvoice(User $user, Property $property, string $status = 'unpaid'): Invoice
    {
        return Invoice::create([
            'invoice_number' => 'WH-'.now()->format('Ym').'-'.str_pad((string) random_int(1, 999999), 6, '0', STR_PAD_LEFT),
            'user_id' => $user->id,
            'property_id' => $property->id,
            'billing_period' => now()->startOfMonth()->toDateString(),
            'due_date' => now()->startOfMonth()->addDays(10)->toDateString(),
            'subtotal' => 75000,
            'total_amount' => 75000,
            'status' => $status,
            'generated_at' => now(),
        ]);
    }

    private function makePendingTransaction(Invoice $invoice, User $user, string $orderId = 'ORDER-1'): PaymentTransaction
    {
        return PaymentTransaction::create([
            'invoice_id' => $invoice->id,
            'user_id' => $user->id,
            'order_id' => $orderId,
            'gross_amount' => $invoice->total_amount,
            'transaction_status' => 'pending',
            'raw_response' => ['token' => 'snap-token-webhook'],
        ]);
    }

    private function notification(array $overrides = [], bool $sign = true): array
    {
        $payload = array_merge([
            'transaction_time' => now()->toDateTimeString(),
            'transaction_status' => 'settlement',
            'transaction_id' => 'TRX-'.uniqid(),
            'status_code' => '200',
            'signature_key' => '',
            'payment_type' => 'bank_transfer',
            'order_id' => 'ORDER-1',
            'gross_amount' => '75000.00',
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

    private function transactionFor(string $orderId): ?PaymentTransaction
    {
        return PaymentTransaction::where('order_id', $orderId)->first();
    }

    public function test_public_endpoint_processes_valid_settlement(): void
    {
        $user = $this->makeUser();
        $property = $this->makeProperty($user);
        $invoice = $this->makeInvoice($user, $property);
        $transaction = $this->makePendingTransaction($invoice, $user);

        $payload = $this->notification();

        $this->postJson(route('payment.midtrans.notification'), $payload)
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertSame('paid', $transaction->fresh()->transaction_status);
        $this->assertNotNull($transaction->fresh()->paid_at);
        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertSame($payload['transaction_id'], $transaction->fresh()->transaction_id);
        $this->assertSame('bank_transfer', $transaction->fresh()->payment_method);
        $this->assertIsArray($transaction->fresh()->raw_response);
        $this->assertArrayNotHasKey('signature_key', $transaction->fresh()->raw_response);
    }

    public function test_pending_notification_keeps_invoice_unpaid(): void
    {
        $user = $this->makeUser();
        $property = $this->makeProperty($user);
        $invoice = $this->makeInvoice($user, $property);
        $this->makePendingTransaction($invoice, $user);

        $this->postJson(route('payment.midtrans.notification'), $this->notification([
            'transaction_status' => 'pending',
            'status_code' => '201',
        ]))->assertOk();

        $transaction = $this->transactionFor('ORDER-1');
        $this->assertSame('pending', $transaction->transaction_status);
        $this->assertNull($transaction->paid_at);
        $this->assertSame('unpaid', $invoice->fresh()->status);
    }

    public function test_expire_notification_keeps_invoice_unpaid(): void
    {
        $user = $this->makeUser();
        $property = $this->makeProperty($user);
        $invoice = $this->makeInvoice($user, $property);
        $this->makePendingTransaction($invoice, $user);

        $this->postJson(route('payment.midtrans.notification'), $this->notification([
            'transaction_status' => 'expire',
            'status_code' => '202',
        ]))->assertOk();

        $transaction = $this->transactionFor('ORDER-1');
        $this->assertSame('expired', $transaction->transaction_status);
        $this->assertNull($transaction->paid_at);
        $this->assertSame('unpaid', $invoice->fresh()->status);
    }

    public function test_invalid_signature_is_rejected_and_db_unchanged(): void
    {
        $user = $this->makeUser();
        $property = $this->makeProperty($user);
        $invoice = $this->makeInvoice($user, $property);
        $this->makePendingTransaction($invoice, $user);

        $payload = $this->notification(['signature_key' => 'invalid-signature'], false);

        $this->postJson(route('payment.midtrans.notification'), $payload)
            ->assertStatus(403)
            ->assertJson(['success' => false]);

        $transaction = $this->transactionFor('ORDER-1');
        $this->assertSame('pending', $transaction->transaction_status);
        $this->assertSame('unpaid', $invoice->fresh()->status);
    }

    public function test_wrong_gross_amount_is_not_marked_paid(): void
    {
        $user = $this->makeUser();
        $property = $this->makeProperty($user);
        $invoice = $this->makeInvoice($user, $property);
        $this->makePendingTransaction($invoice, $user);

        $this->postJson(route('payment.midtrans.notification'), $this->notification([
            'gross_amount' => '99999.00',
        ]))->assertStatus(422)->assertJson(['success' => false]);

        $transaction = $this->transactionFor('ORDER-1');
        $this->assertSame('pending', $transaction->transaction_status);
        $this->assertSame('unpaid', $invoice->fresh()->status);
    }

    public function test_unknown_order_id_is_rejected_safely(): void
    {
        $this->postJson(route('payment.midtrans.notification'), $this->notification([
            'order_id' => 'UNKNOWN-ORDER',
        ]))->assertStatus(404)->assertJson(['success' => false]);

        $this->assertNull($this->transactionFor('UNKNOWN-ORDER'));
    }

    public function test_duplicate_settlement_notification_is_idempotent(): void
    {
        $user = $this->makeUser();
        $property = $this->makeProperty($user);
        $invoice = $this->makeInvoice($user, $property);
        $this->makePendingTransaction($invoice, $user);

        $payload = $this->notification();

        $this->postJson(route('payment.midtrans.notification'), $payload)->assertOk();
        $this->postJson(route('payment.midtrans.notification'), $payload)->assertOk();

        $this->assertSame(1, PaymentTransaction::where('order_id', 'ORDER-1')->count());
        $this->assertSame('paid', $this->transactionFor('ORDER-1')->transaction_status);
        $this->assertSame('paid', $invoice->fresh()->status);
    }

    public function test_cancel_notification_never_marks_invoice_paid(): void
    {
        $user = $this->makeUser();
        $property = $this->makeProperty($user);
        $invoice = $this->makeInvoice($user, $property);
        $this->makePendingTransaction($invoice, $user);

        $this->postJson(route('payment.midtrans.notification'), $this->notification([
            'transaction_status' => 'cancel',
            'status_code' => '202',
        ]))->assertOk();

        $transaction = $this->transactionFor('ORDER-1');
        $this->assertSame('cancelled', $transaction->transaction_status);
        $this->assertSame('unpaid', $invoice->fresh()->status);
    }

    public function test_failure_notification_never_marks_invoice_paid(): void
    {
        $user = $this->makeUser();
        $property = $this->makeProperty($user);
        $invoice = $this->makeInvoice($user, $property);
        $this->makePendingTransaction($invoice, $user);

        $this->postJson(route('payment.midtrans.notification'), $this->notification([
            'transaction_status' => 'failure',
            'status_code' => '400',
        ]))->assertOk();

        $transaction = $this->transactionFor('ORDER-1');
        $this->assertSame('failed', $transaction->transaction_status);
        $this->assertSame('unpaid', $invoice->fresh()->status);
    }

    public function test_capture_with_rejected_fraud_is_not_marked_paid(): void
    {
        $user = $this->makeUser();
        $property = $this->makeProperty($user);
        $invoice = $this->makeInvoice($user, $property);
        $this->makePendingTransaction($invoice, $user);

        $this->postJson(route('payment.midtrans.notification'), $this->notification([
            'transaction_status' => 'capture',
            'status_code' => '200',
            'fraud_status' => 'deny',
        ]))->assertOk();

        $transaction = $this->transactionFor('ORDER-1');
        $this->assertSame('failed', $transaction->transaction_status);
        $this->assertSame('unpaid', $invoice->fresh()->status);
    }

    public function test_missing_required_fields_returns_400(): void
    {
        $this->postJson(route('payment.midtrans.notification'), [
            'order_id' => 'ORDER-1',
        ])->assertStatus(400)->assertJson(['success' => false]);

        $this->assertNull($this->transactionFor('ORDER-1'));
    }
}