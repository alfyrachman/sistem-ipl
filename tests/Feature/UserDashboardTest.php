<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\PaymentTransaction;
use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserDashboardTest extends TestCase
{
    use DatabaseTransactions;

    private function makeUser(string $role = 'user', ?string $username = null): User
    {
        return User::create([
            'name' => $role === 'admin' ? 'Admin Dashboard' : 'User Dashboard',
            'username' => $username ?? ($role === 'admin' ? 'admin.dashboard' : 'user.dashboard.'.uniqid()),
            'email' => $username ?? 'user.dashboard@example.test',
            'password' => Hash::make('password'),
            'role' => $role,
            'status' => 'active',
            'must_change_password' => false,
        ]);
    }

    private function makeProperty(User $user, string $type = 'rumah', string $block = 'A', string $number = '01'): Property
    {
        return Property::create([
            'user_id' => $user->id,
            'type' => $type,
            'block' => $block,
            'number' => $number,
            'ownership_status' => 'pemilik',
            'status' => 'active',
        ]);
    }

    private function makeInvoice(User $user, Property $property, string $period, string $status = 'unpaid', int $amount = 75000): Invoice
    {
        return Invoice::create([
            'invoice_number' => 'INV-'.uniqid(),
            'user_id' => $user->id,
            'property_id' => $property->id,
            'billing_period' => $period,
            'due_date' => now()->startOfMonth()->addDays(10)->toDateString(),
            'subtotal' => $amount,
            'total_amount' => $amount,
            'status' => $status,
            'generated_at' => now(),
        ]);
    }

    private function currentPeriod(): string
    {
        return now()->startOfMonth()->toDateString();
    }

    private function previousPeriod(): string
    {
        return now()->startOfMonth()->subMonth()->toDateString();
    }

    public function test_user_dashboard_requires_authentication(): void
    {
        $this->get(route('user.dashboard'))->assertRedirect(route('login'));
    }

    public function test_user_dashboard_requires_user_role(): void
    {
        $admin = $this->makeUser('admin');

        $this->actingAs($admin);

        $this->get(route('user.dashboard'))->assertForbidden();
    }

    public function test_logout_button_is_visible(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user);

        $this->get(route('user.dashboard'))
            ->assertOk()
            ->assertSee('Keluar')
            ->assertSee('action="'.route('logout').'"', false)
            ->assertSee('method="POST"', false)
            ->assertSee('js-confirm', false)
            ->assertSee('data-title="Logout"', false)
            ->assertSee('Apakah Anda ingin keluar?', false);
    }

    public function test_user_dashboard_loads(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user);

        $this->get(route('user.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard')
            ->assertSee('Property Saya')
            ->assertSee('Tagihan Bulan Berjalan')
            ->assertSee($user->name)
            ->assertDontSee('<?php echo e($user->name); ?>')
            ->assertDontSee('<?php');
    }

    public function test_user_dashboard_shows_all_current_period_invoices(): void
    {
        $user = $this->makeUser();
        $propertyA = $this->makeProperty($user, 'rumah', 'A', '01');
        $propertyB = $this->makeProperty($user, 'rumah', 'A', '02');
        $this->makeInvoice($user, $propertyA, $this->currentPeriod());
        $this->makeInvoice($user, $propertyB, $this->currentPeriod());

        $this->actingAs($user);

        $response = $this->get(route('user.dashboard'));
        $response->assertOk();

        $response->assertSee('A/01');
        $response->assertSee('A/02');
        $response->assertSee('Rp 150.000');
    }

    public function test_user_dashboard_does_not_show_other_user_invoice(): void
    {
        $userA = $this->makeUser();
        $userB = $this->makeUser();

        $propertyA = $this->makeProperty($userA, 'rumah', 'A', '01');
        $this->makeInvoice($userA, $propertyA, $this->currentPeriod());

        $this->actingAs($userB);

        $response = $this->get(route('user.dashboard'));
        $response->assertOk();
        $response->assertDontSee('A/01');
        $response->assertSee('Belum ada tagihan bulan ini');
    }

    public function test_user_dashboard_supports_multiple_properties(): void
    {
        $user = $this->makeUser();
        $propertyA = $this->makeProperty($user, 'rumah', 'A', '01');
        $propertyB = $this->makeProperty($user, 'kios', 'B', '02');

        $this->makeInvoice($user, $propertyA, $this->currentPeriod(), 'paid');
        $this->makeInvoice($user, $propertyB, $this->currentPeriod(), 'unpaid');

        $this->actingAs($user);

        $response = $this->get(route('user.dashboard'));
        $response->assertOk();
        $response->assertSee('A/01');
        $response->assertSee('B/02');
        $response->assertSee('Rp 150.000');
        $response->assertSee('Rp 75.000');
    }

    public function test_user_dashboard_empty_invoice_state(): void
    {
        $user = $this->makeUser();
        $this->makeProperty($user);

        $this->actingAs($user);

        $this->get(route('user.dashboard'))
            ->assertOk()
            ->assertSee('Belum ada tagihan bulan ini')
            ->assertSee('Belum ada riwayat pembayaran');
    }

    public function test_user_dashboard_does_not_count_other_periods_in_current_total(): void
    {
        $user = $this->makeUser();
        $property = $this->makeProperty($user);
        $this->makeInvoice($user, $property, $this->currentPeriod(), 'unpaid', 75000);
        $this->makeInvoice($user, $property, $this->previousPeriod(), 'unpaid', 75000);

        $this->actingAs($user);

        $response = $this->get(route('user.dashboard'));
        $response->assertOk();
        $response->assertSee('Rp 75.000');
        $response->assertDontSee('Rp 150.000');
        $response->assertSee('Tunggakan Periode Sebelumnya');
    }

    public function test_user_dashboard_shows_latest_payment_metadata(): void
    {
        $user = $this->makeUser();
        $property = $this->makeProperty($user);
        $invoice = $this->makeInvoice($user, $property, $this->previousPeriod(), 'paid', 75000);

        PaymentTransaction::create([
            'invoice_id' => $invoice->id,
            'user_id' => $user->id,
            'order_id' => 'ORD-'.uniqid(),
            'gross_amount' => 75000,
            'transaction_status' => 'paid',
            'paid_at' => now(),
        ]);

        $this->actingAs($user);

        $this->get(route('user.dashboard'))
            ->assertOk()
            ->assertSee('Lunas')
            ->assertSee('Dibayar pada');
    }
}
