<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FinancialTransaction;
use App\Models\FundType;
use App\Models\Invoice;
use App\Models\PaymentTransaction;
use App\Models\Property;
use App\Models\Sanction;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    private const UNPAID_STATUSES = ['unpaid', 'overdue'];

    public function index(): View
    {
        $period = now()->startOfMonth()->toDateString();
        $threeMonthsAgo = now()->startOfMonth()->subMonths(3)->toDateString();

        $monthInvoices = Invoice::where('billing_period', $period)
            ->whereHas('property', fn ($query) => $query->occupied());

        $funds = $this->fundSummary();

        $unpaidInvoices = Invoice::with(['property'])
            ->whereIn('status', self::UNPAID_STATUSES)
            ->whereHas('property', fn ($query) => $query->occupied());

        $data = [
            // Property summary.
            'totalRumah' => Property::where('type', 'rumah')->count(),
            'totalKios' => Property::where('type', 'kios')->count(),
            'totalPropertyActive' => Property::where('status', 'active')->count(),
            'totalPropertyInactive' => Property::where('status', 'inactive')->count(),
            'totalRumahKosong' => Property::where('type', 'rumah')->empty()->count(),
            'totalKiosKosong' => Property::where('type', 'kios')->empty()->count(),
            'totalKosong' => Property::empty()->count(),

            // Current month payments.
            'monthLabel' => now()->format('F Y'),
            'monthInvoiceCount' => (clone $monthInvoices)->count(),
            'monthPaidCount' => (clone $monthInvoices)->where('status', 'paid')->count(),
            'monthUnpaidCount' => (clone $monthInvoices)->whereIn('status', self::UNPAID_STATUSES)->count(),
            'monthNominal' => (clone $monthInvoices)->sum('total_amount'),
            'monthPaidNominal' => PaymentTransaction::where('transaction_status', 'paid')
                ->whereHas('invoice', fn ($query) => $query->where('billing_period', $period))
                ->sum('gross_amount'),
            'monthArrears' => (clone $monthInvoices)->whereIn('status', self::UNPAID_STATUSES)->sum('total_amount'),

            // Arrears (overall).
            'arrearsProperties' => (clone $unpaidInvoices)->distinct('property_id')->count('property_id'),
            'arrearsTotal' => (clone $unpaidInvoices)->sum('total_amount'),
            'arrearsThreeMonths' => Invoice::whereIn('status', self::UNPAID_STATUSES)
                ->where('billing_period', '<=', $threeMonthsAgo)
                ->whereHas('property', fn ($query) => $query->occupied())
                ->count(),
            'needCollection' => Invoice::whereIn('status', self::UNPAID_STATUSES)
                ->whereHas('property', fn ($query) => $query->occupied())
                ->distinct('property_id')
                ->count('property_id'),

            // Finance.
            'totalIncome' => FinancialTransaction::where('type', 'income')->sum('amount'),
            'totalExpense' => FinancialTransaction::where('type', 'expense')->sum('amount'),
            'funds' => $funds,

            // Unpaid invoice list.
            'unpaidInvoices' => $unpaidInvoices->orderBy('billing_period')->orderBy('id')->limit(10)->get(),

            // Sanctions.
            'activeSanctions' => Sanction::where('status', 'active')->count(),
            'sanctionedProperties' => Sanction::where('status', 'active')->distinct('property_id')->count('property_id'),
        ];

        $data['balance'] = $data['totalIncome'] - $data['totalExpense'];

        return view('admin.dashboard', $data);
    }

    private function fundSummary(): array
    {
        $rows = FinancialTransaction::select('fund_type_id', 'type', DB::raw('COALESCE(SUM(amount), 0) as total'))
            ->groupBy('fund_type_id', 'type')
            ->orderBy('fund_type_id')
            ->get()
            ->keyBy(fn ($row) => $row->fund_type_id.'-'.$row->type);

        return FundType::where('status', 'active')->orderBy('name')->get()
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
    }
}
