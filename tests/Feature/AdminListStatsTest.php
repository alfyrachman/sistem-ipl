<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\PaymentTransaction;
use App\Models\Property;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminListStatsTest extends TestCase
{
    use DatabaseTransactions;

    // ------------------------------------------------------------------
    // Helpers.
    // ------------------------------------------------------------------

    private function makeAdmin(): User
    {
        $username = 'stats.admin.'.uniqid();

        return User::create([
            'name' => 'Admin Stats',
            'username' => $username,
            'email' => $username.'@example.test',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'status' => 'active',
            'must_change_password' => false,
        ]);
    }

    private function makeUser(string $name = 'Warga Stats', string $status = 'active'): User
    {
        $username = 'stats.warga.'.uniqid();

        return User::create([
            'name' => $name,
            'username' => $username,
            'email' => $username.'@example.test',
            'password' => Hash::make('password'),
            'role' => 'user',
            'status' => $status,
            'must_change_password' => false,
        ]);
    }

    private function makeUserWithUsername(string $name, string $username): User
    {
        return User::create([
            'name' => $name,
            'username' => $username,
            'email' => $username.'@example.test',
            'password' => Hash::make('password'),
            'role' => 'user',
            'status' => 'active',
            'must_change_password' => false,
        ]);
    }

    private function makeProperty(
        User $user,
        string $block = 'ZZ',
        string $type = 'rumah',
        string $occupancy = 'occupied',
        ?string $number = null
    ): Property {
        return Property::create([
            'user_id' => $occupancy === 'empty' ? null : $user->id,
            'type' => $type,
            'block' => $block,
            'number' => $number ?? 'N'.substr((string) uniqid(), -6),
            'ownership_status' => 'pemilik',
            'occupancy_status' => $occupancy,
            'status' => 'active',
        ]);
    }

    private function makeUnpaidInvoices(User $user, Property $property, int $months, float $total = 75000): void
    {
        foreach (range(1, $months) as $month) {
            Invoice::create([
                'invoice_number' => 'STATS-'.now()->format('Ym').'-'.uniqid(),
                'user_id' => $user->id,
                'property_id' => $property->id,
                'billing_period' => Carbon::create(2026, $month, 1)->toDateString(),
                'due_date' => Carbon::create(2026, $month, 10)->toDateString(),
                'subtotal' => $total,
                'total_amount' => $total,
                'status' => 'unpaid',
                'generated_at' => now(),
            ]);
        }
    }

    private function statValue(string $html, string $label): ?string
    {
        preg_match(
            '/<div class="label">'.preg_quote($label, '/').'<\/div><div class="value[^"]*">([^<]+)<\/div>/',
            $html,
            $matches
        );

        return $matches[1] ?? null;
    }

    // ------------------------------------------------------------------
    // Prediksi C4.5: statistik global, bukan hanya halaman pertama.
    // ------------------------------------------------------------------

    public function test_prediction_stats_cover_all_warga_not_just_current_page(): void
    {
        $this->actingAs($this->makeAdmin());

        // 20 warga di blok ZZ, semuanya menunggak 5 bulan => diprediksi Tunggak.
        foreach (range(1, 20) as $i) {
            $user = $this->makeUser('Tunggak '.$i);
            $property = $this->makeProperty($user, 'ZZ');
            $this->makeUnpaidInvoices($user, $property, 5);
        }

        $html = $this->get(route('admin.prediction.index', ['search' => 'ZZ']))
            ->assertOk()
            ->getContent();

        // Pagination = 15 per halaman, tetapi statistik harus menghitung 20 warga.
        $this->assertSame('20', $this->statValue($html, 'Warga Diprediksi'));
        $this->assertSame('20', $this->statValue($html, 'Berpotensi Tunggak'));
        $this->assertSame('0', $this->statValue($html, 'Tidak Tunggak'));
    }

    public function test_prediction_stats_are_stable_across_pages(): void
    {
        $this->actingAs($this->makeAdmin());

        foreach (range(1, 20) as $i) {
            $user = $this->makeUser('Tunggak '.$i);
            $property = $this->makeProperty($user, 'ZZ');
            $this->makeUnpaidInvoices($user, $property, 5);
        }

        $pageOne = $this->get(route('admin.prediction.index', ['search' => 'ZZ', 'page' => 1]))->getContent();
        $pageTwo = $this->get(route('admin.prediction.index', ['search' => 'ZZ', 'page' => 2]))->getContent();

        $this->assertSame('20', $this->statValue($pageOne, 'Warga Diprediksi'));
        $this->assertSame('20', $this->statValue($pageTwo, 'Warga Diprediksi'));
        $this->assertSame('20', $this->statValue($pageOne, 'Berpotensi Tunggak'));
        $this->assertSame('20', $this->statValue($pageTwo, 'Berpotensi Tunggak'));
    }

    public function test_prediction_tunggak_plus_tidak_equals_total_predicted(): void
    {
        $this->actingAs($this->makeAdmin());

        foreach (range(1, 10) as $i) {
            $user = $this->makeUser('Tunggak '.$i);
            $property = $this->makeProperty($user, 'ZZ');
            $this->makeUnpaidInvoices($user, $property, 5);
        }

        foreach (range(1, 10) as $i) {
            $user = $this->makeUser('Bersih '.$i);
            $this->makeProperty($user, 'ZZ');
        }

        $html = $this->get(route('admin.prediction.index', ['search' => 'ZZ']))
            ->assertOk()
            ->getContent();

        $total = (int) $this->statValue($html, 'Warga Diprediksi');
        $tunggak = (int) $this->statValue($html, 'Berpotensi Tunggak');
        $tidak = (int) $this->statValue($html, 'Tidak Tunggak');

        $this->assertSame(20, $total);
        $this->assertSame(10, $tunggak);
        $this->assertSame(10, $tidak);
        $this->assertSame($total, $tunggak + $tidak);
    }

    public function test_prediction_stats_follow_search_scope(): void
    {
        $this->actingAs($this->makeAdmin());

        foreach (range(1, 6) as $i) {
            $user = $this->makeUserWithUsername('Blok X '.$i, 'c45stats.a'.$i);
            $property = $this->makeProperty($user, 'X'.'A', 'rumah', 'occupied', '01'.$i);
            $this->makeUnpaidInvoices($user, $property, 5);
        }

        foreach (range(1, 3) as $i) {
            $user = $this->makeUserWithUsername('Blok Y '.$i, 'c45stats.b'.$i);
            $this->makeProperty($user, 'Y'.'B', 'rumah', 'occupied', '02'.$i);
        }

        $htmlA = $this->get(route('admin.prediction.index', ['search' => 'c45stats.a']))->getContent();
        $this->assertSame('6', $this->statValue($htmlA, 'Warga Diprediksi'));

        $htmlB = $this->get(route('admin.prediction.index', ['search' => 'c45stats.b']))->getContent();
        $this->assertSame('3', $this->statValue($htmlB, 'Warga Diprediksi'));
    }

    // ------------------------------------------------------------------
    // Data Warga: statistik global tidak dipengaruhi pagination.
    // ------------------------------------------------------------------

    public function test_users_index_shows_global_warga_stats(): void
    {
        $this->actingAs($this->makeAdmin());

        $this->makeUser('Aktif Satu');
        $this->makeUser('Aktif Dua');
        $this->makeUser('Nonaktif Satu', 'inactive');

        $html = $this->get(route('admin.users.index'))
            ->assertOk()
            ->getContent();

        $expectedTotal = User::where('role', 'user')->count();
        $expectedActive = User::where('role', 'user')->where('status', 'active')->count();
        $expectedInactive = User::where('role', 'user')->where('status', 'inactive')->count();

        $this->assertSame((string) $expectedTotal, $this->statValue($html, 'Total Warga'));
        $this->assertSame((string) $expectedActive, $this->statValue($html, 'Warga Aktif'));
        $this->assertSame((string) $expectedInactive, $this->statValue($html, 'Warga Inactive'));
    }

    public function test_users_index_stats_are_stable_across_pages(): void
    {
        $this->actingAs($this->makeAdmin());

        foreach (range(1, 20) as $i) {
            $this->makeUser('Warga Page '.$i);
        }

        $pageOne = $this->get(route('admin.users.index', ['page' => 1]))->getContent();
        $pageTwo = $this->get(route('admin.users.index', ['page' => 2]))->getContent();

        $expectedTotal = User::where('role', 'user')->count();

        $this->assertSame((string) $expectedTotal, $this->statValue($pageOne, 'Total Warga'));
        $this->assertSame((string) $expectedTotal, $this->statValue($pageTwo, 'Total Warga'));
    }

    // ------------------------------------------------------------------
    // Data Rumah/Kios: statistik global tidak dipengaruhi pagination.
    // ------------------------------------------------------------------

    public function test_properties_index_shows_global_property_stats(): void
    {
        $this->actingAs($this->makeAdmin());

        $user = $this->makeUser('Pemilik Property');
        $this->makeProperty($user, 'AA', 'rumah');
        $this->makeProperty($user, 'BB', 'kios');
        $this->makeProperty($user, 'CC', 'rumah', 'empty');

        $html = $this->get(route('admin.properties.index'))
            ->assertOk()
            ->getContent();

        $expectedTotal = Property::count();
        $expectedRumah = Property::where('type', 'rumah')->count();
        $expectedKios = Property::where('type', 'kios')->count();
        $expectedKosong = Property::empty()->count();

        $this->assertSame((string) $expectedTotal, $this->statValue($html, 'Total Property'));
        $this->assertSame((string) $expectedRumah, $this->statValue($html, 'Rumah'));
        $this->assertSame((string) $expectedKios, $this->statValue($html, 'Kios'));
        $this->assertSame((string) $expectedKosong, $this->statValue($html, 'Rumah/Kios Kosong'));
    }

    public function test_properties_index_stats_are_stable_across_pages(): void
    {
        $this->actingAs($this->makeAdmin());

        foreach (range(1, 20) as $i) {
            $user = $this->makeUser('Pemilik '.$i);
            $this->makeProperty($user, 'ZZ');
        }

        $pageOne = $this->get(route('admin.properties.index', ['page' => 1]))->getContent();
        $pageTwo = $this->get(route('admin.properties.index', ['page' => 2]))->getContent();

        $expectedTotal = Property::count();

        $this->assertSame((string) $expectedTotal, $this->statValue($pageOne, 'Total Property'));
        $this->assertSame((string) $expectedTotal, $this->statValue($pageTwo, 'Total Property'));
    }

    // ------------------------------------------------------------------
    // Detail prediksi: rule tidak menyebabkan overflow horizontal.
    // ------------------------------------------------------------------

    public function test_prediction_detail_rule_wraps_without_overflow(): void
    {
        $this->actingAs($this->makeAdmin());

        $user = $this->makeUser('Detail Warga');
        $property = $this->makeProperty($user, 'ZZ');
        $this->makeUnpaidInvoices($user, $property, 5);

        $this->get(route('admin.prediction.show', $property))
            ->assertOk()
            ->assertSee('rule-text')
            ->assertSee('IF Nominal Tunggakan')
            ->assertSee('Tunggak');
    }

    // ------------------------------------------------------------------
    // Prediksi tetap dinamis (dihitung dari database setiap request).
    // ------------------------------------------------------------------

    public function test_prediction_is_dynamic_after_payment(): void
    {
        $this->actingAs($this->makeAdmin());

        $user = $this->makeUser('Dinamis');
        $property = $this->makeProperty($user, 'ZZ');
        $this->makeUnpaidInvoices($user, $property, 5);

        // Sebelum bayar: semua invoice belum lunas => berpotensi tunggak.
        $before = $this->get(route('admin.prediction.index', ['search' => 'ZZ']))->getContent();
        $this->assertSame('1', $this->statValue($before, 'Warga Diprediksi'));
        $this->assertSame('1', $this->statValue($before, 'Berpotensi Tunggak'));

        // Lunas-kan seluruh invoice.
        foreach ($property->invoices as $invoice) {
            PaymentTransaction::create([
                'invoice_id' => $invoice->id,
                'user_id' => $user->id,
                'order_id' => 'STATS-PAID-'.uniqid(),
                'transaction_id' => 'TRX-STATS-'.uniqid(),
                'payment_method' => 'bank_transfer',
                'gross_amount' => $invoice->total_amount,
                'transaction_status' => 'paid',
                'transaction_time' => $invoice->billing_period?->copy()->setDay(5),
                'expiry_time' => $invoice->billing_period?->copy()->setDay(6),
                'paid_at' => $invoice->billing_period?->copy()->setDay(5),
                'raw_response' => ['token' => 'snap-token'],
            ]);
            $invoice->update(['status' => 'paid']);
        }

        // Setelah bayar: tidak ada tunggakan lagi => Tidak Tunggak.
        $after = $this->get(route('admin.prediction.index', ['search' => 'ZZ']))->getContent();
        $this->assertSame('0', $this->statValue($after, 'Berpotensi Tunggak'));
        $this->assertSame('1', $this->statValue($after, 'Tidak Tunggak'));
    }
}
