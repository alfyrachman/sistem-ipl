<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FinanceRequest;
use App\Models\FinancialTransaction;
use App\Models\FundType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class FinanceController extends Controller
{
    private const TYPES = ['income', 'expense'];

    public function index(Request $request): View
    {
        $from = $this->dateFilter($request, 'from');
        $to = $this->dateFilter($request, 'to');
        $type = in_array($request->query('type'), self::TYPES, true) ? $request->query('type') : null;
        $fundTypeId = $this->fundFilter($request);
        $search = $this->searchFilter($request);

        $transactions = FinancialTransaction::query()
            ->with(['fundType', 'creator'])
            ->when($from !== null, fn ($query) => $query->where('transaction_date', '>=', $from))
            ->when($to !== null, fn ($query) => $query->where('transaction_date', '<=', $to))
            ->when($type !== null, fn ($query) => $query->where('type', $type))
            ->when($fundTypeId !== null, fn ($query) => $query->where('fund_type_id', $fundTypeId))
            ->when($search !== '', fn ($query) => $query->where('description', 'like', "%{$search}%"))
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $funds = FundType::where('status', 'active')->orderBy('name')->get();

        $summary = $this->summary($from, $to);

        return view('admin.finance.index', [
            'transactions' => $transactions,
            'funds' => $funds,
            'totalIncome' => $summary['totalIncome'],
            'totalExpense' => $summary['totalExpense'],
            'balance' => $summary['totalIncome'] - $summary['totalExpense'],
            'fundBalances' => $summary['fundBalances'],
            'filters' => [
                'from' => $from,
                'to' => $to,
                'type' => $type,
                'fund_type_id' => $fundTypeId,
                'search' => $search,
            ],
        ]);
    }

    public function create(): View
    {
        return view('admin.finance.create', [
            'funds' => FundType::where('status', 'active')->orderBy('name')->get(),
        ]);
    }

    public function store(FinanceRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request) {
            $this->assertSufficientFunds(
                type: $request->validated('type'),
                fundTypeId: (int) $request->validated('fund_type_id'),
                amount: (float) $request->validated('amount'),
            );

            FinancialTransaction::create([
                'fund_type_id' => $request->validated('fund_type_id'),
                'type' => $request->validated('type'),
                'amount' => $request->validated('amount'),
                'transaction_date' => $request->validated('transaction_date'),
                'description' => $request->validated('description'),
                'reference_type' => 'manual',
                'reference_id' => null,
                'created_by' => $request->user()->id,
            ]);
        });

        return redirect()
            ->route('admin.finance.index')
            ->with('success', 'Transaksi keuangan berhasil ditambahkan.');
    }

    public function show(FinancialTransaction $transaction): View
    {
        $transaction->load(['fundType', 'creator']);

        return view('admin.finance.show', compact('transaction'));
    }

    public function edit(FinancialTransaction $transaction): View
    {
        $transaction->load('fundType');

        return view('admin.finance.edit', [
            'transaction' => $transaction,
            'funds' => FundType::where('status', 'active')->orderBy('name')->get(),
        ]);
    }

    public function update(FinanceRequest $request, FinancialTransaction $transaction): RedirectResponse
    {
        DB::transaction(function () use ($request, $transaction) {
            $this->assertSufficientFunds(
                type: $request->validated('type'),
                fundTypeId: (int) $request->validated('fund_type_id'),
                amount: (float) $request->validated('amount'),
                excludeTransactionId: $transaction->id,
            );

            $transaction->update([
                'fund_type_id' => $request->validated('fund_type_id'),
                'type' => $request->validated('type'),
                'amount' => $request->validated('amount'),
                'transaction_date' => $request->validated('transaction_date'),
                'description' => $request->validated('description'),
            ]);
        });

        return redirect()
            ->route('admin.finance.show', $transaction)
            ->with('success', 'Transaksi keuangan berhasil diperbarui.');
    }

    /**
     * Refuse an expense that would leave a fund with a negative balance.
     * The available balance is computed per fund (income minus expense) and
     * the record being edited is excluded so a transaction never counts
     * against itself. Income is never restricted: it only raises a balance.
     */
    private function assertSufficientFunds(string $type, int $fundTypeId, float $amount, ?int $excludeTransactionId = null): void
    {
        if ($type !== 'expense') {
            return;
        }

        $fund = FundType::whereKey($fundTypeId)->lockForUpdate()->first();

        $income = (float) FinancialTransaction::query()
            ->where('fund_type_id', $fundTypeId)
            ->where('type', 'income')
            ->when($excludeTransactionId !== null, fn ($query) => $query->where('id', '!=', $excludeTransactionId))
            ->sum('amount');

        $expense = (float) FinancialTransaction::query()
            ->where('fund_type_id', $fundTypeId)
            ->where('type', 'expense')
            ->when($excludeTransactionId !== null, fn ($query) => $query->where('id', '!=', $excludeTransactionId))
            ->sum('amount');

        $balance = $income - $expense;

        if ($balance >= $amount) {
            return;
        }

        throw ValidationException::withMessages([
            'amount' => sprintf(
                'Pengeluaran tidak dapat disimpan karena saldo %s tidak mencukupi. Saldo tersedia %s, sedangkan pengeluaran %s.',
                $fund?->name ?? 'Dana',
                rupiah($balance),
                rupiah($amount),
            ),
        ]);
    }

    private function summary(?string $from, ?string $to): array
    {
        $rows = FinancialTransaction::query()
            ->when($from !== null, fn ($query) => $query->where('transaction_date', '>=', $from))
            ->when($to !== null, fn ($query) => $query->where('transaction_date', '<=', $to))
            ->select('fund_type_id', 'type', DB::raw('COALESCE(SUM(amount), 0) as total'))
            ->groupBy('fund_type_id', 'type')
            ->get()
            ->keyBy(fn ($row) => $row->fund_type_id.'-'.$row->type);

        $totalIncome = (float) $rows->sum(fn ($row) => $row->type === 'income' ? $row->total : 0);
        $totalExpense = (float) $rows->sum(fn ($row) => $row->type === 'expense' ? $row->total : 0);

        $fundBalances = FundType::where('status', 'active')->orderBy('name')->get()
            ->map(function (FundType $fund) use ($rows) {
                $income = (float) ($rows->get($fund->id.'-income')?->total ?? 0);
                $expense = (float) ($rows->get($fund->id.'-expense')?->total ?? 0);

                return [
                    'name' => $fund->name,
                    'income' => $income,
                    'expense' => $expense,
                    'balance' => $income - $expense,
                ];
            })
            ->values()
            ->all();

        return [
            'totalIncome' => $totalIncome,
            'totalExpense' => $totalExpense,
            'fundBalances' => $fundBalances,
        ];
    }

    private function dateFilter(Request $request, string $key): ?string
    {
        $value = $request->query($key);

        if (! is_string($value) || $value === '') {
            return null;
        }

        $date = \DateTime::createFromFormat('Y-m-d', $value);

        return ($date !== false && $date->format('Y-m-d') === $value) ? $value : null;
    }

    private function fundFilter(Request $request): ?int
    {
        $value = $request->query('fund_type_id');

        if (! is_string($value) || $value === '' || ! ctype_digit($value)) {
            return null;
        }

        return FundType::whereKey((int) $value)->exists() ? (int) $value : null;
    }

    private function searchFilter(Request $request): string
    {
        $value = trim((string) $request->query('search', ''));

        return mb_strlen($value) > 100 ? mb_substr($value, 0, 100) : $value;
    }
}
