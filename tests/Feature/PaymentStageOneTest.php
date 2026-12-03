<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\PaymentTransaction;
use App\Models\Property;
use App\Models\User;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class PaymentStageOneTest extends TestCase
{
    use DatabaseTransactions;

    private function makeUser(string $role = 'user', ?string $username = null): User
    {
        $username = $username ?? ($role === 'admin' ? 'admin.pay' : 'user.pay');

        return User::create([
            'name' => $role === 'admin' ? 'Admin Pay' : 'User Pay',
            'username' => $username,
            'email' => $username.'@example.test',
            'password' => Hash::make('password'),
            'role' => $role,
            'status' => 'active',
            'must_change_password' => false,
        ]);
    }

    private function makeProperty(User $user): Property
    {
        return Property::create([
            'user_id' => $user->id,
            'type' => 'rumah',
            'block' => 'P',
            'number' => '01',
            'ownership_status' => 'pemilik',
            'status' => 'active',
        ]);
    }

    private function makeInvoice(User $user, Property $property, string $status = 'unpaid'): Invoice
    {
        return Invoice::create([
            'invoice_number' => 'IPL-'.now()->format('Ym').'-'.str_pad((string) random_int(1, 999999), 6, '0', STR_PAD_LEFT),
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

    private function makePendingTransaction(Invoice $invoice, User $user): PaymentTransaction
    {
        return PaymentTransaction::create([
            'invoice_id' => $invoice->id,
            'user_id' => $user->id,
            'order_id' => $invoice->invoice_number.'-PENDING',
            'gross_amount' => $invoice->total_amount,
            'transaction_status' => 'pending',
            'raw_response' => ['token' => 'snap-token-existing', 'redirect_url' => 'https://app.sandbox.midtrans.com/'],
        ]);
    }

    public function test_pay_route_requires_authentication(): void
    {
        $user = $this->makeUser();
        $property = $this->makeProperty($user);
        $invoice = $this->makeInvoice($user, $property);

        $this->post(route('user.invoices.pay', $invoice))->assertRedirect(route('login'));
    }

    public function test_user_cannot_pay_invoice_of_another_user(): void
    {
        $owner = $this->makeUser();
        $property = $this->makeProperty($owner);
        $invoice = $this->makeInvoice($owner, $property);

        $other = $this->makeUser(username: 'user.pay.other');
        $this->actingAs($other);

        $this->post(route('user.invoices.pay', $invoice))->assertNotFound();
    }

    public function test_paid_invoice_returns_unprocessable(): void
    {
        $user = $this->makeUser();
        $property = $this->makeProperty($user);
        $invoice = $this->makeInvoice($user, $property, 'paid');

        $this->actingAs($user);

        $this->post(route('user.invoices.pay', $invoice))
            ->assertStatus(422)
            ->assertJson(['success' => false]);
    }

    public function test_missing_server_key_returns_error_gracefully(): void
    {
        config(['services.midtrans.server_key' => '']);

        $user = $this->makeUser();
        $property = $this->makeProperty($user);
        $invoice = $this->makeInvoice($user, $property, 'unpaid');

        $this->actingAs($user);

        $this->post(route('user.invoices.pay', $invoice))
            ->assertStatus(422)
            ->assertJson(['success' => false]);
    }

    public function test_pending_transaction_is_reused_for_retry(): void
    {
        config(['services.midtrans.server_key' => 'stub-key']);

        $user = $this->makeUser();
        $property = $this->makeProperty($user);
        $invoice = $this->makeInvoice($user, $property, 'unpaid');
        $this->makePendingTransaction($invoice, $user);

        $this->actingAs($user);

        $response = $this->post(route('user.invoices.pay', $invoice));
        $response->assertOk()->assertJson(['success' => true, 'snap_token' => 'snap-token-existing']);

        $this->assertSame(1, PaymentTransaction::where('invoice_id', $invoice->id)->count());
        $this->assertSame('unpaid', $invoice->fresh()->status);
    }

    public function test_service_throws_without_server_key(): void
    {
        config(['services.midtrans.server_key' => null]);

        $user = $this->makeUser();
        $property = $this->makeProperty($user);
        $invoice = $this->makeInvoice($user, $property, 'unpaid');

        $this->expectException(RuntimeException::class);

        app(PaymentService::class)->createTransaction($invoice, $user);
    }

    public function test_customer_details_omits_empty_email_and_phone(): void
    {
        $user = $this->makeUser();
        $property = $this->makeProperty($user);
        $invoice = $this->makeInvoice($user, $property, 'unpaid');

        $method = new \ReflectionMethod(PaymentService::class, 'buildParams');
        $method->setAccessible(true);

        $params = $method->invoke(app(PaymentService::class), $invoice, $user, 'ORDER-123');

        $this->assertSame($user->name, $params['customer_details']['first_name']);
        $this->assertArrayNotHasKey('email', $params['customer_details']);
        $this->assertArrayNotHasKey('phone', $params['customer_details']);
        $this->assertSame((int) round((float) $invoice->total_amount), $params['transaction_details']['gross_amount']);
        $this->assertSame('ORDER-123', $params['transaction_details']['order_id']);
    }

    public function test_customer_details_includes_filled_phone(): void
    {
        $user = $this->makeUser();
        $user->forceFill(['phone' => '081234567890'])->save();

        $property = $this->makeProperty($user);
        $invoice = $this->makeInvoice($user, $property, 'unpaid');

        $method = new \ReflectionMethod(PaymentService::class, 'buildParams');
        $method->setAccessible(true);

        $params = $method->invoke(app(PaymentService::class), $invoice, $user, 'ORDER-123');

        $this->assertSame('081234567890', $params['customer_details']['phone']);
        $this->assertArrayNotHasKey('email', $params['customer_details']);
    }
}
