<?php

namespace Tests\Feature;

use App\Models\FeeComponent;
use App\Models\FeeRate;
use App\Models\Invoice;
use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class InvoiceGenerationTest extends TestCase
{
    use DatabaseTransactions;

    private function makeAdmin(): User
    {
        return User::create([
            'name' => 'Admin Invoice',
            'username' => 'admin.invoice.'.uniqid(),
            'email' => 'admin.invoice@example.test',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'status' => 'active',
            'must_change_password' => false,
        ]);
    }

    private function makeUser(): User
    {
        return User::create([
            'name' => 'User Invoice',
            'username' => 'user.invoice.'.uniqid(),
            'email' => 'user.invoice@example.test',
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
            'block' => 'A',
            'number' => '01',
            'ownership_status' => 'pemilik',
            'status' => 'active',
        ]);
    }

    private function makeRates(): void
    {
        $component = FeeComponent::create([
            'name' => 'Security Audit',
            'code' => 'security-audit-'.uniqid(),
            'status' => 'active',
        ]);

        FeeRate::create([
            'property_type' => 'rumah',
            'fee_component_id' => $component->id,
            'amount' => 75000,
            'effective_from' => now()->subMonths(2)->toDateString(),
            'effective_until' => null,
            'status' => 'active',
        ]);
    }

    private function period(): string
    {
        return now()->startOfMonth()->format('Y-m');
    }

    public function test_admin_can_open_generate_page(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin);

        $this->get(route('admin.invoices.create'))
            ->assertOk()
            ->assertSee('Generate Tagihan')
            ->assertSee('Generate Sekarang');
    }

    public function test_generate_redirects_to_invoice_list(): void
    {
        $admin = $this->makeAdmin();
        $property = $this->makeProperty($admin);
        $this->makeRates();

        $this->actingAs($admin);

        $response = $this->post(route('admin.invoices.generate.post'), [
            'period' => $this->period(),
        ]);

        $response->assertRedirect(route('admin.invoices.index'));
        $response->assertSessionHas('success', fn (string $value) => str_contains($value, 'tagihan berhasil dibuat'));

        $this->assertSame(
            1,
            Invoice::where('property_id', $property->id)
                ->where('billing_period', now()->startOfMonth()->toDateString())
                ->count(),
        );
    }

    public function test_generate_flash_message_contains_result(): void
    {
        $admin = $this->makeAdmin();
        $this->makeProperty($admin);
        $this->makeRates();

        $this->actingAs($admin);

        $this->post(route('admin.invoices.generate.post'), [
            'period' => $this->period(),
        ])->assertSessionHas('success');

        $this->assertStringContainsString('Generate tagihan berhasil.', session('success'));
        $this->assertStringContainsString('tagihan berhasil dibuat.', session('success'));
    }

    public function test_regular_user_cannot_run_generate(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user);

        $this->get(route('admin.invoices.create'))->assertForbidden();
        $this->post(route('admin.invoices.generate.post'), [
            'period' => $this->period(),
        ])->assertForbidden();
    }

    public function test_generate_does_not_duplicate_existing_invoices(): void
    {
        $admin = $this->makeAdmin();
        $property = $this->makeProperty($admin);
        $this->makeRates();

        $this->actingAs($admin);

        $this->post(route('admin.invoices.generate.post'), [
            'period' => $this->period(),
        ])->assertRedirect(route('admin.invoices.index'));

        $this->post(route('admin.invoices.generate.post'), [
            'period' => $this->period(),
        ])->assertRedirect(route('admin.invoices.index'))
            ->assertSessionHas('success', fn (string $value) => str_contains($value, 'dilewati'));

        $this->assertSame(
            1,
            Invoice::where('property_id', $property->id)
                ->where('billing_period', now()->startOfMonth()->toDateString())
                ->count(),
        );
    }

    public function test_generate_validation_error_stays_on_generate_page(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin);

        $this->from(route('admin.invoices.create'))
            ->post(route('admin.invoices.generate.post'), [
                'period' => 'invalid-period',
            ])
            ->assertRedirect(route('admin.invoices.create'))
            ->assertSessionHasErrors('period');
    }
}
