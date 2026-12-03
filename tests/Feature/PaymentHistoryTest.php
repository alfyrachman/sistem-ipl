<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\PaymentTransaction;
use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PaymentHistoryTest extends TestCase
{
    use DatabaseTransactions;

    private function makeUser(string $role = 'user', string $name = 'Warga Biasa'): User
    {
        $username = 'hist.'.$role.'.'.uniqid();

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

    private function makeProperty(User $user): Property
    {
        return Property::create([
            'user_id' => $user->id,
            'type' => 'rumah',
            'block' => 'B'.substr((string) uniqid(), -6),
            'number' => 'N'.substr((string) uniqid(), -6),
            'ownership_status' => 'pemilik',
            'occupancy_status' => 'occupied',
            'status' => 'active',
        ]);
    }

    private function makeInvoice(User $user, Property $property, Carbon $period, string $status = 'unpaid'): Invoice
    {
        return Invoice::create([
            'invoice_number' => 'HIST-'.now()->format('Ym').'-'.str_pad((string) random_int(1, 999999), 6, '0', STR_PAD_LEFT),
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

    private function makeIndividualPayment(User $user, Invoice $invoice, string $orderId, string $status = 'paid', ?string $method = 'bank_transfer', ?Carbon $time = null): PaymentTransaction
    {
        return PaymentTransaction::create([
            'invoice_id' => $invoice->id,
            'user_id' => $user->id,
            'order_id' => $orderId,
            'transaction_id' => 'TRX-INDIV-'.uniqid(),
            'payment_method' => $method,
            'gross_amount' => $invoice->total_amount,
            'transaction_status' => $status,
            'transaction_time' => $time ?? now(),
            'expiry_time' => ($time ?? now())->addHours(24),
            'paid_at' => $status === 'paid' ? ($time ?? now()) : null,
            'raw_response' => ['token' => 'snap-token'],
        ]);
    }

    private function makeBulkPayment(User $user, Collection $invoices, string $orderId, string $status = 'paid', ?string $method = 'qris', ?Carbon $time = null): PaymentTransaction
    {
        $transaction = PaymentTransaction::create([
            'invoice_id' => null,
            'user_id' => $user->id,
            'order_id' => $orderId,
            'transaction_id' => 'TRX-BULK-'.uniqid(),
            'payment_method' => $method,
            'gross_amount' => (string) round($invoices->sum(fn (Invoice $invoice) => (float) $invoice->total_amount), 2),
            'transaction_status' => $status,
            'transaction_time' => $time ?? now(),
            'expiry_time' => ($time ?? now())->addHours(24),
            'paid_at' => $status === 'paid' ? ($time ?? now()) : null,
            'raw_response' => ['token' => 'snap-token'],
        ]);

        $transaction->invoices()->attach($invoices->pluck('id')->all());

        return $transaction;
    }

    // A. User dapat melihat riwayat pembayaran miliknya.
    public function test_user_can_see_own_payment_history(): void
    {
        $user = $this->makeUser();
        $property = $this->makeProperty($user);
        $invoice = $this->makeInvoice($user, $property, now()->startOfMonth());
        $this->makeIndividualPayment($user, $invoice, 'IPL-202608-000001-AAA111');

        $this->actingAs($user);

        $this->get(route('user.payments.index'))
            ->assertOk()
            ->assertSee('IPL-202608-000001-AAA111')
            ->assertSee('Berhasil / Lunas');
    }

    // B. User tidak dapat melihat payment user lain.
    public function test_user_cannot_see_other_users_payment(): void
    {
        $owner = $this->makeUser(name: 'Pemilik A');
        $ownerProperty = $this->makeProperty($owner);
        $ownerInvoice = $this->makeInvoice($owner, $ownerProperty, now()->startOfMonth());
        $this->makeIndividualPayment($owner, $ownerInvoice, 'IPL-OWNER-000001-XYZ');

        $user = $this->makeUser(name: 'Pemilik B');
        $property = $this->makeProperty($user);
        $invoice = $this->makeInvoice($user, $property, now()->startOfMonth());
        $this->makeIndividualPayment($user, $invoice, 'IPL-USER-000001-ABC');

        $this->actingAs($user);

        $this->get(route('user.payments.index'))
            ->assertOk()
            ->assertSee('IPL-USER-000001-ABC')
            ->assertDontSee('IPL-OWNER-000001-XYZ');
    }

    // C. User dapat melihat transaksi individual pada detail.
    public function test_user_can_view_individual_payment_detail(): void
    {
        $user = $this->makeUser();
        $property = $this->makeProperty($user);
        $invoice = $this->makeInvoice($user, $property, now()->startOfMonth());
        $payment = $this->makeIndividualPayment($user, $invoice, 'IPL-202608-000001-CCC');

        $this->actingAs($user);

        $this->get(route('user.payments.show', $payment))
            ->assertOk()
            ->assertSee('IPL-202608-000001-CCC')
            ->assertSee('Pembayaran Tagihan')
            ->assertSee($invoice->invoice_number);
    }

    // D. User dapat melihat transaksi bulk pada index dan detail.
    public function test_user_can_view_bulk_payment(): void
    {
        $user = $this->makeUser();
        $property = $this->makeProperty($user);
        $invoices = $this->makeUnpaidInvoices($user, $property, 3);
        $payment = $this->makeBulkPayment($user, $invoices, 'IPL-BULK-20260814-ABC123');

        $this->actingAs($user);

        $this->get(route('user.payments.index'))
            ->assertOk()
            ->assertSee('IPL-BULK-20260814-ABC123')
            ->assertSee('Bayar Semua Tunggakan');

        $this->get(route('user.payments.show', $payment))
            ->assertOk()
            ->assertSee('IPL-BULK-20260814-ABC123')
            ->assertSee('Bayar Semua Tunggakan');
    }

    // E. User hanya melihat bulk payment yang seluruh invoice-nya milik user tersebut.
    public function test_user_does_not_see_bulk_containing_other_users_invoice(): void
    {
        $intruder = $this->makeUser(name: 'Intruder');
        $intruderProperty = $this->makeProperty($intruder);
        $foreignInvoice = $this->makeInvoice($intruder, $intruderProperty, now()->startOfMonth());

        $user = $this->makeUser(name: 'Korban');
        $property = $this->makeProperty($user);
        $ownInvoice = $this->makeInvoice($user, $property, now()->startOfMonth()->subMonth());

        $tampered = $this->makeBulkPayment($user, collect([$ownInvoice, $foreignInvoice]), 'IPL-BULK-TAMPERED-1');

        $this->actingAs($user);

        $this->get(route('user.payments.index'))
            ->assertOk()
            ->assertDontSee('IPL-BULK-TAMPERED-1');

        $this->get(route('user.payments.show', $tampered))->assertNotFound();
    }

    // F. Detail individual payment aman dari IDOR.
    public function test_individual_payment_detail_is_idor_safe(): void
    {
        $owner = $this->makeUser(name: 'Pemilik A');
        $ownerProperty = $this->makeProperty($owner);
        $ownerInvoice = $this->makeInvoice($owner, $ownerProperty, now()->startOfMonth());
        $ownerPayment = $this->makeIndividualPayment($owner, $ownerInvoice, 'IPL-OWNER-000002-XYZ');

        $user = $this->makeUser(name: 'Pemilik B');
        $this->actingAs($user);

        $this->get(route('user.payments.show', $ownerPayment))->assertNotFound();
    }

    // G. Detail bulk payment aman dari IDOR.
    public function test_bulk_payment_detail_is_idor_safe(): void
    {
        $owner = $this->makeUser(name: 'Pemilik A');
        $ownerProperty = $this->makeProperty($owner);
        $ownerInvoices = $this->makeUnpaidInvoices($owner, $ownerProperty, 2);
        $ownerBulk = $this->makeBulkPayment($owner, $ownerInvoices, 'IPL-BULK-OWNER-1');

        $user = $this->makeUser(name: 'Pemilik B');
        $this->actingAs($user);

        $this->get(route('user.payments.show', $ownerBulk))->assertNotFound();
    }

    // H. Admin dapat melihat semua payment.
    public function test_admin_can_see_all_payments(): void
    {
        $admin = $this->makeUser('admin', 'Admin Utama');

        $userA = $this->makeUser(name: 'Warga A');
        $propertyA = $this->makeProperty($userA);
        $invoiceA = $this->makeInvoice($userA, $propertyA, now()->startOfMonth());
        $this->makeIndividualPayment($userA, $invoiceA, 'IPL-A-000001-XXX');

        $userB = $this->makeUser(name: 'Warga B');
        $propertyB = $this->makeProperty($userB);
        $invoicesB = $this->makeUnpaidInvoices($userB, $propertyB, 2);
        $this->makeBulkPayment($userB, $invoicesB, 'IPL-BULK-B-000001');

        $this->actingAs($admin);

        $this->get(route('admin.payments.index'))
            ->assertOk()
            ->assertSee('IPL-A-000001-XXX')
            ->assertSee('IPL-BULK-B-000001');
    }

    // I. User biasa tidak dapat mengakses halaman admin payment.
    public function test_user_cannot_access_admin_payments(): void
    {
        $user = $this->makeUser();
        $this->actingAs($user);

        $this->get(route('admin.payments.index'))->assertForbidden();
    }

    // J. Guest tidak dapat mengakses payment history.
    public function test_guest_cannot_access_payment_history(): void
    {
        $this->get(route('user.payments.index'))->assertRedirect(route('login'));
        $this->get(route('admin.payments.index'))->assertRedirect(route('login'));
    }

    // K. Search admin berdasarkan nama warga.
    public function test_admin_search_by_warga_name(): void
    {
        $admin = $this->makeUser('admin');

        $harys = $this->makeUser(name: 'Harys');
        $harysProperty = $this->makeProperty($harys);
        $harysInvoice = $this->makeInvoice($harys, $harysProperty, now()->startOfMonth());
        $this->makeIndividualPayment($harys, $harysInvoice, 'IPL-HARYS-000001');

        $budi = $this->makeUser(name: 'Budi');
        $budiProperty = $this->makeProperty($budi);
        $budiInvoice = $this->makeInvoice($budi, $budiProperty, now()->startOfMonth());
        $this->makeIndividualPayment($budi, $budiInvoice, 'IPL-BUDI-000001');

        $this->actingAs($admin);

        $this->get(route('admin.payments.index', ['search' => 'Harys']))
            ->assertOk()
            ->assertSee('IPL-HARYS-000001')
            ->assertDontSee('IPL-BUDI-000001');
    }

    // L. Search admin berdasarkan order_id.
    public function test_admin_search_by_order_id(): void
    {
        $admin = $this->makeUser('admin');

        $user = $this->makeUser();
        $property = $this->makeProperty($user);
        $invoiceA = $this->makeInvoice($user, $property, now()->startOfMonth()->subMonth());
        $invoiceB = $this->makeInvoice($user, $property, now()->startOfMonth());
        $this->makeIndividualPayment($user, $invoiceA, 'IPL-SEARCH-ORDER-AAA');
        $this->makeIndividualPayment($user, $invoiceB, 'IPL-SEARCH-ORDER-BBB');

        $this->actingAs($admin);

        $this->get(route('admin.payments.index', ['search' => 'IPL-SEARCH-ORDER-AAA']))
            ->assertOk()
            ->assertSee('IPL-SEARCH-ORDER-AAA')
            ->assertDontSee('IPL-SEARCH-ORDER-BBB');
    }

    // M. Search admin berdasarkan transaction_id.
    public function test_admin_search_by_transaction_id(): void
    {
        $admin = $this->makeUser('admin');

        $user = $this->makeUser();
        $property = $this->makeProperty($user);
        $invoiceA = $this->makeInvoice($user, $property, now()->startOfMonth()->subMonth());
        $invoiceB = $this->makeInvoice($user, $property, now()->startOfMonth());
        $this->makeIndividualPayment($user, $invoiceA, 'IPL-TRX-ORDER-AAA');
        $paymentB = $this->makeIndividualPayment($user, $invoiceB, 'IPL-TRX-ORDER-BBB');

        $paymentB->forceFill(['transaction_id' => 'TRX-SPECIAL-123'])->save();

        $this->actingAs($admin);

        $this->get(route('admin.payments.index', ['search' => 'TRX-SPECIAL-123']))
            ->assertOk()
            ->assertSee('IPL-TRX-ORDER-BBB')
            ->assertDontSee('IPL-TRX-ORDER-AAA');
    }

    // N. Filter status.
    public function test_admin_filter_by_status(): void
    {
        $admin = $this->makeUser('admin');

        $user = $this->makeUser();
        $property = $this->makeProperty($user);
        $invoicePending = $this->makeInvoice($user, $property, now()->startOfMonth()->subMonth());
        $invoicePaid = $this->makeInvoice($user, $property, now()->startOfMonth());
        $this->makeIndividualPayment($user, $invoicePending, 'IPL-STATUS-PENDING-1', 'pending');
        $this->makeIndividualPayment($user, $invoicePaid, 'IPL-STATUS-PAID-1', 'paid');

        $this->actingAs($admin);

        $this->get(route('admin.payments.index', ['status' => 'paid']))
            ->assertOk()
            ->assertSee('IPL-STATUS-PAID-1')
            ->assertDontSee('IPL-STATUS-PENDING-1');
    }

    // O. Filter payment method.
    public function test_admin_filter_by_payment_method(): void
    {
        $admin = $this->makeUser('admin');

        $user = $this->makeUser();
        $property = $this->makeProperty($user);
        $invoiceQris = $this->makeInvoice($user, $property, now()->startOfMonth()->subMonth());
        $invoiceVa = $this->makeInvoice($user, $property, now()->startOfMonth());
        $this->makeIndividualPayment($user, $invoiceQris, 'IPL-METHOD-QRIS-1', 'paid', 'qris');
        $this->makeIndividualPayment($user, $invoiceVa, 'IPL-METHOD-VA-1', 'paid', 'bank_transfer');

        $this->actingAs($admin);

        $this->get(route('admin.payments.index', ['method' => 'qris']))
            ->assertOk()
            ->assertSee('IPL-METHOD-QRIS-1')
            ->assertDontSee('IPL-METHOD-VA-1');
    }

    // P. Filter tanggal (berdasarkan transaction_time).
    public function test_admin_filter_by_date_range(): void
    {
        $admin = $this->makeUser('admin');

        $user = $this->makeUser();
        $property = $this->makeProperty($user);
        $invoiceOld = $this->makeInvoice($user, $property, now()->startOfMonth()->subMonth());
        $invoiceNew = $this->makeInvoice($user, $property, now()->startOfMonth());
        $old = $this->makeIndividualPayment($user, $invoiceOld, 'IPL-DATE-OLD-1', 'paid', 'qris', now()->subMonths(1)->startOfMonth());
        $new = $this->makeIndividualPayment($user, $invoiceNew, 'IPL-DATE-NEW-1', 'paid', 'qris', now());

        $this->actingAs($admin);

        $this->get(route('admin.payments.index', [
            'from' => $new->transaction_time->format('Y-m-d'),
            'to' => $new->transaction_time->format('Y-m-d'),
        ]))
            ->assertOk()
            ->assertSee('IPL-DATE-NEW-1')
            ->assertDontSee('IPL-DATE-OLD-1');

        $this->get(route('admin.payments.index', [
            'from' => $old->transaction_time->format('Y-m-d'),
            'to' => $old->transaction_time->format('Y-m-d'),
        ]))
            ->assertOk()
            ->assertSee('IPL-DATE-OLD-1')
            ->assertDontSee('IPL-DATE-NEW-1');
    }

    // Q. Pagination berjalan.
    public function test_admin_payments_are_paginated(): void
    {
        $admin = $this->makeUser('admin');
        $user = $this->makeUser();
        $property = $this->makeProperty($user);

        for ($i = 1; $i <= 16; $i++) {
            $invoice = $this->makeInvoice($user, $property, now()->startOfMonth()->subMonths($i));
            $this->makeIndividualPayment($user, $invoice, 'IPL-PAGE-'.str_pad((string) $i, 2, '0', STR_PAD_LEFT), 'paid');
        }

        $this->actingAs($admin);

        $pageOne = $this->get(route('admin.payments.index'));
        $pageOne->assertOk()->assertSee('IPL-PAGE-16')->assertDontSee('IPL-PAGE-01');

        $pageTwo = $this->get(route('admin.payments.index', ['page' => 2]));
        $pageTwo->assertOk()->assertSee('IPL-PAGE-01')->assertDontSee('IPL-PAGE-16');
    }

    // R. Payment status ditampilkan dengan label yang benar.
    public function test_payment_status_labels_are_displayed(): void
    {
        $user = $this->makeUser();
        $property = $this->makeProperty($user);
        $invoicePending = $this->makeInvoice($user, $property, now()->startOfMonth()->subMonth());
        $invoiceExpired = $this->makeInvoice($user, $property, now()->startOfMonth());
        $this->makeIndividualPayment($user, $invoicePending, 'IPL-LABEL-PENDING-1', 'pending');
        $this->makeIndividualPayment($user, $invoiceExpired, 'IPL-LABEL-EXPIRED-1', 'expired');

        $this->actingAs($user);

        $this->get(route('user.payments.index'))
            ->assertOk()
            ->assertSee('Menunggu Pembayaran')
            ->assertSee('Kedaluwarsa');
    }

    // S. Bulk payment ditampilkan sebagai satu transaksi, bukan banyak transaksi.
    public function test_bulk_payment_is_single_transaction_not_many(): void
    {
        $user = $this->makeUser();
        $property = $this->makeProperty($user);
        $invoices = $this->makeUnpaidInvoices($user, $property, 3);
        $this->makeBulkPayment($user, $invoices, 'IPL-BULK-SINGLE-1');

        $this->actingAs($user);

        $this->assertSame(1, PaymentTransaction::where('order_id', 'IPL-BULK-SINGLE-1')->count());
        $this->assertSame(3, PaymentTransaction::where('order_id', 'IPL-BULK-SINGLE-1')->first()->invoices()->count());

        $this->get(route('user.payments.index'))
            ->assertOk()
            ->assertSee('IPL-BULK-SINGLE-1');
    }

    // T. Invoice terkait bulk dapat ditampilkan pada detail.
    public function test_bulk_payment_detail_shows_linked_invoices(): void
    {
        $user = $this->makeUser();
        $property = $this->makeProperty($user);
        $invoices = $this->makeUnpaidInvoices($user, $property, 3);
        $payment = $this->makeBulkPayment($user, $invoices, 'IPL-BULK-DETAIL-1');

        $this->actingAs($user);

        $response = $this->get(route('user.payments.show', $payment));
        $response->assertOk();

        foreach ($invoices as $invoice) {
            $response->assertSee($invoice->invoice_number);
            $response->assertSee($invoice->billing_period?->format('M Y'));
        }
    }

    // Invalid payment id memberikan response aman.
    public function test_invalid_payment_id_returns_safe_response(): void
    {
        $user = $this->makeUser();
        $this->actingAs($user);

        $this->get(route('user.payments.show', 999999))->assertNotFound();

        $admin = $this->makeUser('admin');
        $this->actingAs($admin);

        $this->get(route('admin.payments.show', 999999))->assertNotFound();
    }
}
