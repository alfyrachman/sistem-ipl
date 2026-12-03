<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UiSmokeTest extends TestCase
{
    use DatabaseTransactions;

    private function makeUser(string $role, bool $mustChangePassword = false): User
    {
        return User::create([
            'name' => $role === 'admin' ? 'Admin Test' : 'User Test',
            'username' => $role === 'admin' ? 'admin.test' : 'user.test',
            'email' => $role === 'admin' ? 'admin.test@example.test' : 'user.test@example.test',
            'password' => Hash::make('password'),
            'role' => $role,
            'status' => 'active',
            'must_change_password' => $mustChangePassword,
        ]);
    }

    private function makeProperty(User $user): Property
    {
        return Property::create([
            'user_id' => $user->id,
            'type' => 'rumah',
            'block' => 'A',
            'number' => '01',
            'ownership_status' => 'pemilik',
            'status' => 'active',
        ]);
    }

    private function makeInvoice(User $user, Property $property): Invoice
    {
        return Invoice::create([
            'invoice_number' => 'INV-'.uniqid(),
            'user_id' => $user->id,
            'property_id' => $property->id,
            'billing_period' => now()->startOfMonth()->toDateString(),
            'due_date' => now()->startOfMonth()->addDays(10)->toDateString(),
            'subtotal' => 75000,
            'total_amount' => 75000,
            'status' => 'unpaid',
            'generated_at' => now(),
        ]);
    }

    public function test_login_page_renders(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertSee('Masuk');
        $response->assertSee('pengelola');
        $response->assertDontSee('pengurus lingkungan');
    }

    public function test_welcome_page_renders(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Sistem IPL');
        $response->assertSee('Tarif IPL');
        $response->assertSee('Rp75.000');
        $response->assertSee('Rp40.000');
        $response->assertDontSee('tarif-card featured');
        $response->assertSee('pengelola');
        $response->assertDontSee('pengurus lingkungan');
    }

    public function test_user_pages_render(): void
    {
        $user = $this->makeUser('user');
        $property = $this->makeProperty($user);
        $this->makeInvoice($user, $property);

        $this->actingAs($user);

        $this->get(route('user.dashboard'))->assertOk()->assertSee('Dashboard')->assertSee('Hubungi pengelola')->assertDontSee('pengurus lingkungan');
        $this->get(route('user.property.index'))->assertOk()->assertSee('Property Saya');
        $this->get(route('user.property.show', $property))->assertOk();
        $this->get(route('user.invoices.index'))->assertOk()->assertSee('Tagihan Saya');
        $this->get(route('user.profile'))->assertOk()->assertSee('Profil Saya');
    }

    public function test_admin_pages_render(): void
    {
        $admin = $this->makeUser('admin');
        $user = $this->makeUser('user');
        $property = $this->makeProperty($user);
        $this->makeInvoice($user, $property);

        $this->actingAs($admin);

        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Dashboard Admin');
        $this->get(route('admin.users.index'))->assertOk()->assertSee('Data Warga');
        $this->get(route('admin.users.create'))->assertOk();
        $this->get(route('admin.properties.index'))->assertOk()->assertSee('Rumah/Kios');
        $this->get(route('admin.properties.create'))->assertOk();
        $this->get(route('admin.fees.index'))->assertOk()->assertSee('Tarif');
        $this->get(route('admin.invoices.index'))->assertOk()->assertSee('Daftar Tagihan');
        $this->get(route('admin.invoices.create'))->assertOk()->assertSee('Generate Tagihan');
        $this->get(route('admin.arrears.index'))->assertOk()->assertSee('Tunggakan');
    }

    public function test_change_password_page_renders(): void
    {
        $user = $this->makeUser('user', true);

        $this->actingAs($user);

        $this->get(route('password.change'))->assertOk()->assertSee('Ganti Password');
    }

    public function test_role_navigation_is_isolated(): void
    {
        $user = $this->makeUser('user');
        $this->actingAs($user);

        $response = $this->get(route('user.dashboard'));
        $response->assertOk();
        $response->assertDontSee('/admin/users');
        $response->assertDontSee('/admin/properties');
        $response->assertSee('Tagihan Saya');

        $admin = $this->makeUser('admin');
        $this->actingAs($admin);

        $adminResponse = $this->get(route('admin.dashboard'));
        $adminResponse->assertOk();
        $adminResponse->assertSee('/admin/users');
        $adminResponse->assertSee('/admin/arrears');
    }
}
