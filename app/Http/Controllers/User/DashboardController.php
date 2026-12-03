<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\PaymentTransaction;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    private const PAYABLE_STATUSES = ['unpaid', 'overdue', 'partial'];

    public function index(): View
    {
        $userId = auth()->id();
        $period = now()->startOfMonth()->toDateString();

        $properties = auth()->user()->properties()
            ->orderBy('type')
            ->orderBy('block')
            ->orderBy('number')
            ->get();

        $currentInvoices = Invoice::with('property')
            ->whereHas('property', fn ($query) => $query->where('user_id', $userId))
            ->where('billing_period', $period)
            ->orderBy('property_id')
            ->get();

        $currentUnpaidTotal = (float) $currentInvoices
            ->whereIn('status', self::PAYABLE_STATUSES)
            ->sum('total_amount');

        $arrearsTotal = (float) Invoice::whereHas('property', fn ($query) => $query->where('user_id', $userId))
            ->whereIn('status', self::PAYABLE_STATUSES)
            ->where('billing_period', '<', $period)
            ->sum('total_amount');

        $arrearsCount = Invoice::whereHas('property', fn ($query) => $query->where('user_id', $userId))
            ->whereIn('status', self::PAYABLE_STATUSES)
            ->where('billing_period', '<', $period)
            ->count();

        $recentInvoices = Invoice::with('property')
            ->whereHas('property', fn ($query) => $query->where('user_id', $userId))
            ->orderByDesc('billing_period')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $latestPayment = PaymentTransaction::with('invoice.property')
            ->where('user_id', $userId)
            ->whereIn('transaction_status', ['paid', 'pending', 'expired', 'failed', 'cancelled'])
            ->orderByDesc('id')
            ->first();

        return view('user.dashboard', [
            'user' => auth()->user(),
            'propertyCount' => $properties->count(),
            'activePropertyCount' => $properties->where('status', 'active')->count(),
            'properties' => $properties,
            'currentInvoices' => $currentInvoices,
            'currentTotal' => (float) $currentInvoices->sum('total_amount'),
            'currentUnpaidTotal' => $currentUnpaidTotal,
            'arrearsTotal' => $arrearsTotal,
            'arrearsCount' => $arrearsCount,
            'recentInvoices' => $recentInvoices,
            'latestPayment' => $latestPayment,
            'period' => $period,
            'today' => Carbon::today(),
        ]);
    }
}
