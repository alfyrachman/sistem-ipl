<?php

namespace Tests\Feature;

use App\Models\FinancialTransaction;
use App\Models\FundType;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AdminFinanceModuleTest extends TestCase
{
    use DatabaseTransactions;

    private function makeAdmin(): User
    {
        return User::create([
            'name' => 'Admin Finance',
            'username' => 'admin.finance.'.uniqid(),
            'email' => 'admin.finance@example.test',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'status' => 'active',
            'must_change_password' => false,
        ]);
    }

    private function makeUser(): User
    {
        return User::create([
            'name' => 'User Finance',
            'username' => 'user.finance.'.uniqid(),
            'email' => 'user.finance@example.test',
            'password' => Hash::make('password'),
            'role' => 'user',
            'status' => 'active',
            'must_change_password' => false,
        ]);
    }

    private function activeFund(): FundType
    {
        return FundType::where('status', 'active')->orderBy('id')->firstOrFail();
    }

    private function makeFund(string $name): FundType
    {
        return FundType::create([
            'name' => $name,
            'code' => 'test-'.strtolower(str_replace(' ', '-', $name)).'-'.uniqid(),
            'status' => 'active',
        ]);
    }

    private function makeTransaction(User $admin, FundType $fund): FinancialTransaction
    {
        return FinancialTransaction::create([
            'fund_type_id' => $fund->id,
            'type' => 'income',
            'amount' => 40000,
            'transaction_date' => now()->format('Y-m-d'),
            'description' => 'Audit transaksi',
            'reference_type' => 'manual',
            'reference_id' => null,
            'created_by' => $admin->id,
        ]);
    }

    private function makeIncome(User $admin, FundType $fund, float $amount): FinancialTransaction
    {
        return FinancialTransaction::create([
            'fund_type_id' => $fund->id,
            'type' => 'income',
            'amount' => $amount,
            'transaction_date' => now()->format('Y-m-d'),
            'description' => 'Pemasukan audit saldo',
            'reference_type' => 'manual',
            'reference_id' => null,
            'created_by' => $admin->id,
        ]);
    }

    private function makeExpense(User $admin, FundType $fund, float $amount): FinancialTransaction
    {
        return FinancialTransaction::create([
            'fund_type_id' => $fund->id,
            'type' => 'expense',
            'amount' => $amount,
            'transaction_date' => now()->format('Y-m-d'),
            'description' => 'Pengeluaran audit saldo',
            'reference_type' => 'manual',
            'reference_id' => null,
            'created_by' => $admin->id,
        ]);
    }

    private function postExpense(User $admin, FundType $fund, float $amount): TestResponse
    {
        return $this->from(route('admin.finance.create'))
            ->post(route('admin.finance.store'), [
                'type' => 'expense',
                'fund_type_id' => $fund->id,
                'amount' => $amount,
                'transaction_date' => now()->format('Y-m-d'),
            ]);
    }

    public function test_index_renders_for_admin(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin);

        $this->get(route('admin.finance.index'))
            ->assertOk()
            ->assertSee('Keuangan')
            ->assertSee('Total Pemasukan')
            ->assertSee('Total Pengeluaran')
            ->assertSee('Saldo per Dana');
    }

    public function test_regular_user_cannot_access_finance(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user);

        $this->get(route('admin.finance.index'))->assertForbidden();
        $this->get(route('admin.finance.create'))->assertForbidden();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('admin.finance.index'))->assertRedirect(route('login'));
    }

    public function test_create_page_renders_active_funds_only(): void
    {
        $admin = $this->makeAdmin();
        $inactive = FundType::create([
            'name' => 'Dana Audit Inactive',
            'code' => 'audit-inactive-'.uniqid(),
            'status' => 'inactive',
        ]);

        $this->actingAs($admin);

        $response = $this->get(route('admin.finance.create'));
        $response->assertOk();
        $response->assertDontSee($inactive->name);
    }

    public function test_store_creates_manual_transaction(): void
    {
        $admin = $this->makeAdmin();
        $fund = $this->activeFund();

        $this->actingAs($admin);

        $this->post(route('admin.finance.store'), [
            'type' => 'income',
            'fund_type_id' => $fund->id,
            'amount' => 75000,
            'transaction_date' => now()->format('Y-m-d'),
            'description' => 'Iuran bulanan',
            'created_by' => 999,
            'reference_type' => 'payment',
            'reference_id' => 123,
        ])->assertRedirect(route('admin.finance.index'));

        $transaction = FinancialTransaction::where('description', 'Iuran bulanan')
            ->where('fund_type_id', $fund->id)
            ->firstOrFail();

        $this->assertSame($admin->id, $transaction->created_by);
        $this->assertSame('manual', $transaction->reference_type);
        $this->assertNull($transaction->reference_id);
    }

    public function test_store_rejects_inactive_fund(): void
    {
        $admin = $this->makeAdmin();
        $inactive = FundType::create([
            'name' => 'Dana Audit Inactive 2',
            'code' => 'audit-inactive-2-'.uniqid(),
            'status' => 'inactive',
        ]);

        $this->actingAs($admin);

        $this->from(route('admin.finance.create'))
            ->post(route('admin.finance.store'), [
                'type' => 'expense',
                'fund_type_id' => $inactive->id,
                'amount' => 10000,
                'transaction_date' => now()->format('Y-m-d'),
            ])
            ->assertSessionHasErrors('fund_type_id');

        $this->assertSame(0, FinancialTransaction::where('fund_type_id', $inactive->id)->count());
    }

    public function test_show_displays_manual_source(): void
    {
        $admin = $this->makeAdmin();
        $fund = $this->activeFund();
        $transaction = $this->makeTransaction($admin, $fund);

        $this->actingAs($admin);

        $this->get(route('admin.finance.show', $transaction))
            ->assertOk()
            ->assertSee('Manual')
            ->assertSee($admin->name);
    }

    public function test_update_preserves_creator_and_reference(): void
    {
        $admin = $this->makeAdmin();
        $fund = $this->makeFund('Dana Update Audit');
        $this->makeIncome($admin, $fund, 1000000);
        $transaction = $this->makeTransaction($admin, $fund);

        $this->actingAs($admin);

        $this->from(route('admin.finance.edit', $transaction))
            ->put(route('admin.finance.update', $transaction), [
                'type' => 'expense',
                'fund_type_id' => $fund->id,
                'amount' => 55000,
                'transaction_date' => now()->format('Y-m-d'),
                'description' => 'Diperbarui',
                'created_by' => 999,
                'reference_type' => 'payment',
                'reference_id' => 123,
            ])
            ->assertRedirect(route('admin.finance.show', $transaction));

        $transaction->refresh();

        $this->assertSame($admin->id, $transaction->created_by);
        $this->assertSame('manual', $transaction->reference_type);
        $this->assertNull($transaction->reference_id);
        $this->assertSame(55000.0, (float) $transaction->amount);
        $this->assertSame('expense', $transaction->type);
    }

    public function test_store_accepts_expense_within_fund_balance(): void
    {
        $admin = $this->makeAdmin();
        $fund = $this->makeFund('Dana Saldo Cukup');
        $this->makeIncome($admin, $fund, 1000000);

        $this->actingAs($admin);

        $this->postExpense($admin, $fund, 700000)
            ->assertRedirect(route('admin.finance.index'));

        $this->assertSame(
            700000.0,
            (float) FinancialTransaction::where('fund_type_id', $fund->id)
                ->where('type', 'expense')
                ->value('amount'),
        );
    }

    public function test_store_rejects_expense_exceeding_fund_balance(): void
    {
        $admin = $this->makeAdmin();
        $fund = $this->makeFund('Dana Saldo Kurang');
        $this->makeIncome($admin, $fund, 1000000);

        $this->actingAs($admin);

        $response = $this->postExpense($admin, $fund, 1500000);

        $response->assertSessionHasErrors('amount');
        $this->assertStringContainsString($fund->name, session('errors')->first('amount'));
        $this->assertSame(
            0,
            FinancialTransaction::where('fund_type_id', $fund->id)
                ->where('type', 'expense')
                ->count(),
        );
    }

    public function test_store_accepts_expense_equal_to_fund_balance(): void
    {
        $admin = $this->makeAdmin();
        $fund = $this->makeFund('Dana Saldo Tepat');
        $this->makeIncome($admin, $fund, 1000000);

        $this->actingAs($admin);

        $this->postExpense($admin, $fund, 1000000)
            ->assertRedirect(route('admin.finance.index'));

        $income = (float) FinancialTransaction::where('fund_type_id', $fund->id)
            ->where('type', 'income')->sum('amount');
        $expense = (float) FinancialTransaction::where('fund_type_id', $fund->id)
            ->where('type', 'expense')->sum('amount');

        $this->assertSame(0.0, $income - $expense);
    }

    public function test_store_rejects_expense_when_fund_balance_is_zero(): void
    {
        $admin = $this->makeAdmin();
        $fund = $this->makeFund('Dana Saldo Nol');
        $this->makeIncome($admin, $fund, 1000000);
        $this->makeExpense($admin, $fund, 1000000);

        $this->actingAs($admin);

        $response = $this->postExpense($admin, $fund, 1);

        $response->assertSessionHasErrors('amount');
        $this->assertStringContainsString($fund->name, session('errors')->first('amount'));
        $this->assertSame(
            1,
            FinancialTransaction::where('fund_type_id', $fund->id)
                ->where('type', 'expense')
                ->count(),
        );
    }

    public function test_store_rejects_expense_when_other_fund_has_balance(): void
    {
        $admin = $this->makeAdmin();
        $fundWithBalance = $this->makeFund('Dana Sampah Kaya');
        $fundEmpty = $this->makeFund('Dana Kas Miskin');
        $this->makeIncome($admin, $fundWithBalance, 1000000);

        $this->actingAs($admin);

        $response = $this->postExpense($admin, $fundEmpty, 100000);

        $response->assertSessionHasErrors('amount');
        $this->assertSame(
            0,
            FinancialTransaction::where('fund_type_id', $fundEmpty->id)
                ->where('type', 'expense')
                ->count(),
        );
    }

    public function test_update_rejects_expense_exceeding_fund_balance(): void
    {
        $admin = $this->makeAdmin();
        $fund = $this->makeFund('Dana Update Kurang');
        $this->makeIncome($admin, $fund, 1000000);
        $expense = $this->makeExpense($admin, $fund, 200000);

        $this->actingAs($admin);

        $this->from(route('admin.finance.edit', $expense))
            ->put(route('admin.finance.update', $expense), [
                'type' => 'expense',
                'fund_type_id' => $fund->id,
                'amount' => 1500000,
                'transaction_date' => now()->format('Y-m-d'),
            ])
            ->assertSessionHasErrors('amount');

        $expense->refresh();
        $this->assertSame(200000.0, (float) $expense->amount);
    }

    public function test_update_accepts_expense_within_fund_balance(): void
    {
        $admin = $this->makeAdmin();
        $fund = $this->makeFund('Dana Update Cukup');
        $this->makeIncome($admin, $fund, 1000000);
        $expense = $this->makeExpense($admin, $fund, 200000);

        $this->actingAs($admin);

        $this->from(route('admin.finance.edit', $expense))
            ->put(route('admin.finance.update', $expense), [
                'type' => 'expense',
                'fund_type_id' => $fund->id,
                'amount' => 500000,
                'transaction_date' => now()->format('Y-m-d'),
            ])
            ->assertRedirect(route('admin.finance.show', $expense));

        $expense->refresh();
        $this->assertSame(500000.0, (float) $expense->amount);
    }

    public function test_no_destroy_route_exists(): void
    {
        $this->assertFalse(app('router')->has('admin.finance.destroy'));
    }
}
