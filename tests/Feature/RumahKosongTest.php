<?php

namespace Tests\Feature;

use App\Models\FeeComponent;
use App\Models\FeeRate;
use App\Models\Invoice;
use App\Models\Property;
use App\Models\User;
use App\Services\InvoiceGenerationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RumahKosongTest extends TestCase
{
    use DatabaseTransactions;

    private function makeAdmin(): User
    {
        return User::create([
            'name' => 'Admin Kosong',
            'username' => 'admin.kosong.'.uniqid(),
            'email' => 'admin.kosong@example.test',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'status' => 'active',
            'must_change_password' => false,
        ]);
    }

    private function makeUser(string $prefix = 'warga'): User
    {
        return User::create([
            'name' => $prefix.' '.uniqid(),
            'username' => $prefix.'.'.uniqid(),
            'email' => $prefix.'@example.test',
            'password' => Hash::make('password'),
            'role' => 'user',
            'status' => 'active',
            'must_change_password' => true,
        ]);
    }

    private function makeRates(string $type = 'rumah', int $amount = 75000): void
    {
        $component = FeeComponent::create([
            'name' => 'Security Test',
            'code' => 'security-test-'.uniqid(),
            'status' => 'active',
        ]);

        FeeRate::create([
            'property_type' => $type,
            'fee_component_id' => $component->id,
            'amount' => $amount,
            'effective_from' => now()->subMonths(2)->toDateString(),
            'effective_until' => null,
            'status' => 'active',
        ]);
    }

    private function period(): string
    {
        return now()->startOfMonth()->format('Y-m');
    }

    private function uniqueBlock(): string
    {
        return 'T'.substr((string) uniqid(), -6);
    }

    private function uniqueNumber(): string
    {
        return 'N'.substr((string) uniqid(), -6);
    }

    private function createEmptyProperty(string $type = 'rumah', ?float $rate = 40000): Property
    {
        return Property::create([
            'user_id' => null,
            'type' => $type,
            'block' => $this->uniqueBlock(),
            'number' => $this->uniqueNumber(),
            'ownership_status' => 'pemilik',
            'occupancy_status' => 'empty',
            'empty_rate' => $rate,
            'status' => 'active',
        ]);
    }

    private function createOccupiedProperty(User $user, string $type = 'rumah'): Property
    {
        return Property::create([
            'user_id' => $user->id,
            'type' => $type,
            'block' => $this->uniqueBlock(),
            'number' => $this->uniqueNumber(),
            'ownership_status' => 'pemilik',
            'occupancy_status' => 'occupied',
            'status' => 'active',
        ]);
    }

    // ------------------------------------------------------------------
    // A. Rumah kosong tetap memiliki pemilik/warga.
    // ------------------------------------------------------------------

    public function test_empty_house_requires_an_owner(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin);

        $block = $this->uniqueBlock();
        $number = $this->uniqueNumber();

        $this->from(route('admin.properties.create'))
            ->post(route('admin.properties.store'), [
                'type' => 'rumah',
                'block' => $block,
                'number' => $number,
                'ownership_status' => 'pemilik',
                'occupancy_status' => 'empty',
                'empty_rate' => 40000,
            ])
            ->assertSessionHasErrors('user_id');
    }

    public function test_empty_house_keeps_its_owner(): void
    {
        $admin = $this->makeAdmin();
        $owner = $this->makeUser('Pemilik Kosong');

        $this->actingAs($admin);

        $block = $this->uniqueBlock();
        $number = $this->uniqueNumber();

        $this->post(route('admin.properties.store'), [
            'user_id' => $owner->id,
            'type' => 'rumah',
            'block' => $block,
            'number' => $number,
            'ownership_status' => 'pemilik',
            'occupancy_status' => 'empty',
            'empty_rate' => 40000,
        ])->assertRedirect(route('admin.properties.index'));

        $property = Property::where('block', $block)->where('number', $number)->first();

        $this->assertNotNull($property);
        $this->assertSame($owner->id, $property->user_id);
        $this->assertSame('empty', $property->occupancy_status);
        $this->assertSame('40000.00', $property->empty_rate);

        $owner->refresh();
        $this->assertSame(1, $owner->properties()->count());
    }

    public function test_empty_house_can_be_updated_with_owner(): void
    {
        $admin = $this->makeAdmin();
        $owner = $this->makeUser('Pemilik Edit');
        $property = $this->createEmptyProperty();

        $this->actingAs($admin);

        $this->put(route('admin.properties.update', $property), [
            'user_id' => $owner->id,
            'type' => $property->type,
            'block' => $property->block,
            'number' => $property->number,
            'ownership_status' => 'pemilik',
            'occupancy_status' => 'empty',
            'empty_rate' => 45000,
            'status' => 'active',
        ])->assertRedirect(route('admin.properties.index'));

        $property->refresh();

        $this->assertSame($owner->id, $property->user_id);
        $this->assertSame('45000.00', $property->empty_rate);
        $this->assertSame('empty', $property->occupancy_status);
    }

    // ------------------------------------------------------------------
    // B. Rumah dihuni tetap menggunakan flow existing (password awal).
    // ------------------------------------------------------------------

    public function test_occupied_house_still_uses_existing_flow(): void
    {
        $admin = $this->makeAdmin();
        $user = $this->makeUser();

        $this->actingAs($admin);

        $block = $this->uniqueBlock();
        $number = $this->uniqueNumber();

        $this->post(route('admin.properties.store'), [
            'user_id' => $user->id,
            'type' => 'rumah',
            'block' => $block,
            'number' => $number,
            'ownership_status' => 'pemilik',
            'occupancy_status' => 'occupied',
        ])->assertRedirect(route('admin.properties.index'));

        $property = Property::where('block', $block)->where('number', $number)->first();

        $this->assertNotNull($property);
        $this->assertSame($user->id, $property->user_id);
        $this->assertSame('occupied', $property->occupancy_status);
        $this->assertNull($property->empty_rate);

        $user->refresh();
        $this->assertTrue(Hash::check(strtolower('rumah'.$block.$number), $user->password));
        $this->assertTrue((bool) $user->must_change_password);
    }

    // ------------------------------------------------------------------
    // C & D. Rumah kosong dapat mempunyai tarif khusus.
    // ------------------------------------------------------------------

    public function test_empty_house_can_have_special_rate_40000(): void
    {
        $admin = $this->makeAdmin();
        $owner = $this->makeUser('Pemilik Rate 40');

        $this->actingAs($admin);

        $block = $this->uniqueBlock();
        $number = $this->uniqueNumber();

        $this->post(route('admin.properties.store'), [
            'user_id' => $owner->id,
            'type' => 'rumah',
            'block' => $block,
            'number' => $number,
            'ownership_status' => 'pemilik',
            'occupancy_status' => 'empty',
            'empty_rate' => 40000,
        ])->assertRedirect(route('admin.properties.index'));

        $property = Property::where('block', $block)->where('number', $number)->first();

        $this->assertSame('40000.00', $property->empty_rate);
    }

    public function test_empty_house_can_have_special_rate_45000(): void
    {
        $admin = $this->makeAdmin();
        $owner = $this->makeUser('Pemilik Rate 45');

        $this->actingAs($admin);

        $block = $this->uniqueBlock();
        $number = $this->uniqueNumber();

        $this->post(route('admin.properties.store'), [
            'user_id' => $owner->id,
            'type' => 'rumah',
            'block' => $block,
            'number' => $number,
            'ownership_status' => 'pemilik',
            'occupancy_status' => 'empty',
            'empty_rate' => 45000,
        ])->assertRedirect(route('admin.properties.index'));

        $property = Property::where('block', $block)->where('number', $number)->first();

        $this->assertSame('45000.00', $property->empty_rate);
    }

    // ------------------------------------------------------------------
    // E. Tarif rumah kosong tidak otomatis menjadi Rp75.000.
    // ------------------------------------------------------------------

    public function test_empty_house_rate_is_not_auto_75000(): void
    {
        $admin = $this->makeAdmin();
        $owner = $this->makeUser('Pemilik Auto');

        $this->actingAs($admin);

        $block = $this->uniqueBlock();
        $number = $this->uniqueNumber();

        $this->post(route('admin.properties.store'), [
            'user_id' => $owner->id,
            'type' => 'rumah',
            'block' => $block,
            'number' => $number,
            'ownership_status' => 'pemilik',
            'occupancy_status' => 'empty',
            'empty_rate' => 40000,
        ])->assertRedirect(route('admin.properties.index'));

        $property = Property::where('block', $block)->where('number', $number)->first();

        $this->assertNotSame('75000.00', $property->empty_rate);
        $this->assertSame('40000.00', $property->empty_rate);
    }

    public function test_empty_house_rejects_negative_rate(): void
    {
        $admin = $this->makeAdmin();
        $owner = $this->makeUser('Pemilik Negatif');

        $this->actingAs($admin);

        $this->post(route('admin.properties.store'), [
            'user_id' => $owner->id,
            'type' => 'rumah',
            'block' => $this->uniqueBlock(),
            'number' => $this->uniqueNumber(),
            'ownership_status' => 'pemilik',
            'occupancy_status' => 'empty',
            'empty_rate' => -1000,
        ])->assertSessionHasErrors('empty_rate');
    }

    public function test_empty_house_requires_rate(): void
    {
        $admin = $this->makeAdmin();
        $owner = $this->makeUser('Pemilik Tanpa Rate');

        $this->actingAs($admin);

        $this->post(route('admin.properties.store'), [
            'user_id' => $owner->id,
            'type' => 'rumah',
            'block' => $this->uniqueBlock(),
            'number' => $this->uniqueNumber(),
            'ownership_status' => 'pemilik',
            'occupancy_status' => 'empty',
        ])->assertSessionHasErrors('empty_rate');
    }

    // ------------------------------------------------------------------
    // F, G, H. Rumah kosong tidak masuk dataset/training/prediksi C4.5.
    // Tidak ada implementasi C4.5 pada aplikasi ini; dataset bersumber dari
    // histori tagihan/tunggakan. Rumah kosong wajib dikecualikan dari sumber
    // dataset tersebut (halaman tunggakan) dan dari generate tagihan standar.
    // ------------------------------------------------------------------

    public function test_empty_house_not_listed_as_arrears(): void
    {
        $admin = $this->makeAdmin();
        $empty = $this->createEmptyProperty();

        Invoice::create([
            'invoice_number' => 'INV-EMPTY-'.uniqid(),
            'user_id' => null,
            'property_id' => $empty->id,
            'billing_period' => now()->subMonth()->startOfMonth()->toDateString(),
            'due_date' => now()->startOfMonth()->toDateString(),
            'subtotal' => 40000,
            'total_amount' => 40000,
            'status' => 'unpaid',
            'generated_at' => now(),
        ]);

        $this->actingAs($admin);

        $this->get(route('admin.arrears.index'))
            ->assertOk()
            ->assertDontSee($empty->block.'/'.$empty->number);
    }

    public function test_empty_house_without_owner_is_skipped_by_standard_invoice_generation(): void
    {
        $admin = $this->makeAdmin();
        $user = $this->makeUser();
        $this->makeRates();

        $occupied = $this->createOccupiedProperty($user);
        $empty = $this->createEmptyProperty();

        $this->actingAs($admin);

        $this->post(route('admin.invoices.generate.post'), [
            'period' => $this->period(),
        ])->assertRedirect(route('admin.invoices.index'));

        $this->assertSame(
            1,
            Invoice::where('property_id', $occupied->id)->count(),
        );
        $this->assertSame(
            0,
            Invoice::where('property_id', $empty->id)->count(),
        );
    }

    public function test_empty_house_with_owner_uses_configured_tariff_not_type_default(): void
    {
        $admin = $this->makeAdmin();
        $owner = $this->makeUser('Pemilik Rumah Kosong');
        $this->makeRates();

        $empty = Property::create([
            'user_id' => $owner->id,
            'type' => 'rumah',
            'block' => $this->uniqueBlock(),
            'number' => $this->uniqueNumber(),
            'ownership_status' => 'pemilik',
            'occupancy_status' => 'empty',
            'empty_rate' => 50000,
            'status' => 'active',
        ]);

        $expectedStandard = sprintf('%.2f', round(
            app(InvoiceGenerationService::class)->ratesFor('rumah', now())
                ->sum(fn (FeeRate $rate) => (float) $rate->amount),
            2,
        ));

        $this->actingAs($admin);

        $this->post(route('admin.invoices.generate.post'), [
            'period' => $this->period(),
        ])->assertRedirect(route('admin.invoices.index'));

        $invoice = Invoice::where('property_id', $empty->id)->first();

        $this->assertNotNull($invoice);
        $this->assertSame($owner->id, $invoice->user_id);
        $this->assertSame('50000.00', $invoice->total_amount);
        $this->assertSame('50000.00', $invoice->subtotal);
        $this->assertNotSame($expectedStandard, $invoice->total_amount);
        $this->assertSame(1, $invoice->invoiceItems->count());
        $this->assertSame('Tarif Rumah Kosong', $invoice->invoiceItems->first()->component_name);
    }

    public function test_occupied_house_still_uses_standard_tariff(): void
    {
        $admin = $this->makeAdmin();
        $owner = $this->makeUser('Pemilik Dihuni');

        $occupied = Property::create([
            'user_id' => $owner->id,
            'type' => 'rumah',
            'block' => $this->uniqueBlock(),
            'number' => $this->uniqueNumber(),
            'ownership_status' => 'pemilik',
            'occupancy_status' => 'occupied',
            'status' => 'active',
        ]);

        $expectedStandard = sprintf('%.2f', round(
            app(InvoiceGenerationService::class)->ratesFor('rumah', now())
                ->sum(fn (FeeRate $rate) => (float) $rate->amount),
            2,
        ));

        $this->actingAs($admin);

        $this->post(route('admin.invoices.generate.post'), [
            'period' => $this->period(),
        ])->assertRedirect(route('admin.invoices.index'));

        $invoice = Invoice::where('property_id', $occupied->id)->first();

        $this->assertNotNull($invoice);
        $this->assertSame($expectedStandard, $invoice->total_amount);
        $this->assertSame($owner->id, $invoice->user_id);
    }

    public function test_occupied_kios_still_uses_kios_tariff(): void
    {
        $admin = $this->makeAdmin();
        $owner = $this->makeUser('Pemilik Kios');

        $kios = Property::create([
            'user_id' => $owner->id,
            'type' => 'kios',
            'block' => $this->uniqueBlock(),
            'number' => $this->uniqueNumber(),
            'ownership_status' => 'pemilik',
            'occupancy_status' => 'occupied',
            'status' => 'active',
        ]);

        $expectedStandard = sprintf('%.2f', round(
            app(InvoiceGenerationService::class)->ratesFor('kios', now())
                ->sum(fn (FeeRate $rate) => (float) $rate->amount),
            2,
        ));

        $this->actingAs($admin);

        $this->post(route('admin.invoices.generate.post'), [
            'period' => $this->period(),
        ])->assertRedirect(route('admin.invoices.index'));

        $invoice = Invoice::where('property_id', $kios->id)->first();

        $this->assertNotNull($invoice);
        $this->assertSame($expectedStandard, $invoice->total_amount);
        $this->assertSame($owner->id, $invoice->user_id);
    }

    public function test_generate_bills_empty_and_occupied_with_their_own_tariffs(): void
    {
        $admin = $this->makeAdmin();
        $owner = $this->makeUser('Pemilik Gabungan');
        $this->makeRates();

        $empty = Property::create([
            'user_id' => $owner->id,
            'type' => 'rumah',
            'block' => $this->uniqueBlock(),
            'number' => $this->uniqueNumber(),
            'ownership_status' => 'pemilik',
            'occupancy_status' => 'empty',
            'empty_rate' => 50000,
            'status' => 'active',
        ]);

        $occupied = Property::create([
            'user_id' => $owner->id,
            'type' => 'rumah',
            'block' => $this->uniqueBlock(),
            'number' => $this->uniqueNumber(),
            'ownership_status' => 'pemilik',
            'occupancy_status' => 'occupied',
            'status' => 'active',
        ]);

        $expectedStandard = sprintf('%.2f', round(
            app(InvoiceGenerationService::class)->ratesFor('rumah', now())
                ->sum(fn (FeeRate $rate) => (float) $rate->amount),
            2,
        ));

        $this->actingAs($admin);

        $this->post(route('admin.invoices.generate.post'), [
            'period' => $this->period(),
        ])->assertRedirect(route('admin.invoices.index'));

        $this->assertSame('50000.00', Invoice::where('property_id', $empty->id)->first()->total_amount);
        $this->assertSame($expectedStandard, Invoice::where('property_id', $occupied->id)->first()->total_amount);
    }

    public function test_inactive_property_is_skipped_by_standard_invoice_generation(): void
    {
        $admin = $this->makeAdmin();
        $user = $this->makeUser();
        $this->makeRates();

        $inactive = Property::create([
            'user_id' => $user->id,
            'type' => 'rumah',
            'block' => $this->uniqueBlock(),
            'number' => $this->uniqueNumber(),
            'ownership_status' => 'pemilik',
            'occupancy_status' => 'occupied',
            'status' => 'inactive',
        ]);

        $this->actingAs($admin);

        $this->post(route('admin.invoices.generate.post'), [
            'period' => $this->period(),
        ])->assertRedirect(route('admin.invoices.index'));

        $this->assertSame(0, Invoice::where('property_id', $inactive->id)->count());
    }

    public function test_property_without_owner_is_skipped_by_standard_invoice_generation(): void
    {
        $admin = $this->makeAdmin();
        $this->makeRates();

        $noOwner = Property::create([
            'user_id' => null,
            'type' => 'rumah',
            'block' => $this->uniqueBlock(),
            'number' => $this->uniqueNumber(),
            'ownership_status' => 'pemilik',
            'occupancy_status' => 'occupied',
            'status' => 'active',
        ]);

        $this->actingAs($admin);

        $this->post(route('admin.invoices.generate.post'), [
            'period' => $this->period(),
        ])->assertRedirect(route('admin.invoices.index'));

        $this->assertSame(0, Invoice::where('property_id', $noOwner->id)->count());
    }

    // ------------------------------------------------------------------
    // I. Rumah kosong tidak dihitung sebagai warga.
    // ------------------------------------------------------------------

    public function test_empty_house_does_not_create_or_count_as_warga(): void
    {
        $admin = $this->makeAdmin();
        $owner = $this->makeUser('Pemilik Bukan Warga Baru');
        $before = User::where('role', 'user')->count();

        $this->actingAs($admin);

        $this->post(route('admin.properties.store'), [
            'user_id' => $owner->id,
            'type' => 'rumah',
            'block' => $this->uniqueBlock(),
            'number' => $this->uniqueNumber(),
            'ownership_status' => 'pemilik',
            'occupancy_status' => 'empty',
            'empty_rate' => 40000,
        ])->assertRedirect(route('admin.properties.index'));

        $this->assertSame($before, User::where('role', 'user')->count());
    }

    // ------------------------------------------------------------------
    // J & K. Pencarian Data Rumah + filter kosong.
    // ------------------------------------------------------------------

    public function test_property_search_works(): void
    {
        $admin = $this->makeAdmin();

        $first = $this->createEmptyProperty();
        $second = $this->createEmptyProperty('kios', 50000);

        $this->actingAs($admin);

        $this->get(route('admin.properties.index', ['search' => $first->number]))
            ->assertOk()
            ->assertSee($first->number)
            ->assertDontSee($second->number);
    }

    public function test_property_filter_empty_works(): void
    {
        $admin = $this->makeAdmin();
        $user = $this->makeUser();

        $empty = $this->createEmptyProperty();
        $occupied = $this->createOccupiedProperty($user);

        $this->actingAs($admin);

        $this->get(route('admin.properties.index', ['occupancy' => 'empty', 'search' => $empty->number]))
            ->assertOk()
            ->assertSee($empty->number)
            ->assertDontSee($occupied->number);

        $this->get(route('admin.properties.index', ['occupancy' => 'occupied', 'search' => $occupied->number]))
            ->assertOk()
            ->assertSee($occupied->number)
            ->assertDontSee($empty->number);
    }

    // ------------------------------------------------------------------
    // L. Pencarian Data Warga bekerja.
    // ------------------------------------------------------------------

    public function test_warga_search_works(): void
    {
        $admin = $this->makeAdmin();
        $harys = $this->makeUser('Harys');
        $property = $this->createOccupiedProperty($harys);

        $this->actingAs($admin);

        $this->get(route('admin.users.index', ['search' => 'Harys']))
            ->assertOk()
            ->assertSee($harys->name);

        $this->get(route('admin.users.index', ['search' => $property->number]))
            ->assertOk()
            ->assertSee($harys->name);
    }

    // ------------------------------------------------------------------
    // M. Pencarian Tagihan bekerja.
    // ------------------------------------------------------------------

    public function test_invoice_search_and_filter_works(): void
    {
        $admin = $this->makeAdmin();
        $user = $this->makeUser('Bayu');

        $property = $this->createOccupiedProperty($user);

        $paid = Invoice::create([
            'invoice_number' => 'INV-PAID-'.uniqid(),
            'user_id' => $user->id,
            'property_id' => $property->id,
            'billing_period' => now()->startOfMonth()->toDateString(),
            'due_date' => now()->startOfMonth()->addDays(10)->toDateString(),
            'subtotal' => 75000,
            'total_amount' => 75000,
            'status' => 'paid',
            'generated_at' => now(),
        ]);

        $unpaid = Invoice::create([
            'invoice_number' => 'INV-UNPAID-'.uniqid(),
            'user_id' => $user->id,
            'property_id' => $property->id,
            'billing_period' => now()->subMonth()->startOfMonth()->toDateString(),
            'due_date' => now()->startOfMonth()->toDateString(),
            'subtotal' => 75000,
            'total_amount' => 75000,
            'status' => 'unpaid',
            'generated_at' => now(),
        ]);

        $this->actingAs($admin);

        $this->get(route('admin.invoices.index', ['search' => 'Bayu']))
            ->assertOk()
            ->assertSee($paid->invoice_number)
            ->assertSee($unpaid->invoice_number);

        $this->get(route('admin.invoices.index', ['status' => 'paid']))
            ->assertOk()
            ->assertSee($paid->invoice_number)
            ->assertDontSee($unpaid->invoice_number);
    }

    // ------------------------------------------------------------------
    // N. Invoice rumah kosong menggunakan nominal khusus.
    // ------------------------------------------------------------------

    public function test_empty_house_invoice_uses_special_nominal(): void
    {
        $admin = $this->makeAdmin();
        $empty = $this->createEmptyProperty('rumah', 40000);

        $this->actingAs($admin);

        $this->post(route('admin.invoices.generate.empty.post'), [
            'property_id' => $empty->id,
            'period' => $this->period(),
        ])->assertRedirect();

        $invoice = Invoice::where('property_id', $empty->id)->first();

        $this->assertNotNull($invoice);
        $this->assertNull($invoice->user_id);
        $this->assertSame('40000.00', $invoice->total_amount);
        $this->assertSame('40000.00', $invoice->subtotal);
        $this->assertSame('Tarif Rumah Kosong', $invoice->invoiceItems->first()->component_name);
    }

    // ------------------------------------------------------------------
    // O. Pembayaran/invoice rumah kosong tidak mengubah logika invoice warga normal.
    // ------------------------------------------------------------------

    public function test_empty_house_invoice_does_not_affect_normal_invoice_logic(): void
    {
        $admin = $this->makeAdmin();
        $user = $this->makeUser();
        $this->makeRates();

        $occupied = $this->createOccupiedProperty($user);
        $empty = $this->createEmptyProperty('rumah', 45000);

        $this->actingAs($admin);

        // Create empty-house invoice with special rate.
        $this->post(route('admin.invoices.generate.empty.post'), [
            'property_id' => $empty->id,
            'period' => $this->period(),
        ])->assertRedirect();

        $emptyInvoice = Invoice::where('property_id', $empty->id)->first();
        $this->assertSame('45000.00', $emptyInvoice->total_amount);

        // Normal generation still produces the standard 75000 invoice.
        $this->post(route('admin.invoices.generate.post'), [
            'period' => $this->period(),
        ])->assertRedirect(route('admin.invoices.index'));

        $occupiedInvoice = Invoice::where('property_id', $occupied->id)->first();

        $this->assertNotNull($occupiedInvoice);
        $this->assertSame($user->id, $occupiedInvoice->user_id);

        // Normal invoice uses the standard active rates for the property type,
        // unaffected by the special empty-house invoice.
        $expectedStandard = sprintf('%.2f', round(
            app(InvoiceGenerationService::class)
                ->ratesFor('rumah', now())
                ->sum(fn (FeeRate $rate) => (float) $rate->amount),
            2,
        ));

        $this->assertSame($expectedStandard, $occupiedInvoice->total_amount);
        $this->assertNotSame($emptyInvoice->total_amount, $occupiedInvoice->total_amount);
    }

    public function test_generate_empty_rejects_occupied_property(): void
    {
        $admin = $this->makeAdmin();
        $user = $this->makeUser();

        $occupied = $this->createOccupiedProperty($user);

        $this->actingAs($admin);

        $this->from(route('admin.invoices.create'))
            ->post(route('admin.invoices.generate.empty.post'), [
                'property_id' => $occupied->id,
                'period' => $this->period(),
            ])
            ->assertSessionHasErrors('property_id');

        $this->assertSame(0, Invoice::where('property_id', $occupied->id)->count());
    }

    // ------------------------------------------------------------------
    // P. Data existing tidak berubah.
    // ------------------------------------------------------------------

    public function test_existing_occupied_data_unchanged_after_empty_house_work(): void
    {
        $admin = $this->makeAdmin();
        $user = $this->makeUser('Lama');

        $existing = Property::create([
            'user_id' => $user->id,
            'type' => 'rumah',
            'block' => $this->uniqueBlock(),
            'number' => $this->uniqueNumber(),
            'ownership_status' => 'penyewa',
            'occupancy_status' => 'occupied',
            'status' => 'active',
        ]);

        $oldInvoice = Invoice::create([
            'invoice_number' => 'INV-OLD-'.uniqid(),
            'user_id' => $user->id,
            'property_id' => $existing->id,
            'billing_period' => now()->subMonths(2)->startOfMonth()->toDateString(),
            'due_date' => now()->startOfMonth()->toDateString(),
            'subtotal' => 75000,
            'total_amount' => 75000,
            'status' => 'unpaid',
            'generated_at' => now(),
        ]);

        $this->actingAs($admin);

        // Perform empty-house work alongside.
        $empty = $this->createEmptyProperty('kios', 50000);

        $this->get(route('admin.properties.index', ['search' => $existing->number]))
            ->assertOk()
            ->assertSee($existing->number);

        $this->get(route('admin.invoices.index', ['search' => 'Lama']))
            ->assertOk()
            ->assertSee($oldInvoice->invoice_number);

        $existing->refresh();
        $user->refresh();

        $this->assertSame($user->id, $existing->user_id);
        $this->assertSame('occupied', $existing->occupancy_status);
        $this->assertSame('penyewa', $existing->ownership_status);
        $this->assertSame('75000.00', $oldInvoice->total_amount);
        $this->assertSame('unpaid', $oldInvoice->status);
    }
}
