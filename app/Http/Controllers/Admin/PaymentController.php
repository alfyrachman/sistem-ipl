<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaymentTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PaymentController extends Controller
{
    private const STATUSES = ['pending', 'paid', 'failed', 'expired', 'cancelled'];

    public function index(Request $request): View
    {
        $search = $this->searchFilter($request);
        $status = in_array($request->query('status'), self::STATUSES, true) ? $request->query('status') : 'all';
        $method = $this->methodFilter($request);
        $from = $this->dateFilter($request, 'from');
        $to = $this->dateFilter($request, 'to');

        $transactions = PaymentTransaction::with(['invoice.property', 'invoices.property', 'user'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('order_id', 'like', "%{$search}%")
                        ->orWhere('transaction_id', 'like', "%{$search}%")
                        ->orWhereHas('user', function ($user) use ($search) {
                            $user->where('name', 'like', "%{$search}%")
                                ->orWhere('username', 'like', "%{$search}%");
                        })
                        ->orWhereHas('invoice', fn ($invoice) => $invoice->where('invoice_number', 'like', "%{$search}%"))
                        ->orWhereHas('invoices', fn ($invoice) => $invoice->where('invoice_number', 'like', "%{$search}%"));
                });
            })
            ->when($status !== 'all', fn ($query) => $query->where('transaction_status', $status))
            ->when($method !== null, fn ($query) => $query->where('payment_method', $method))
            ->when($from !== null, fn ($query) => $query->where('transaction_time', '>=', $from.' 00:00:00'))
            ->when($to !== null, fn ($query) => $query->where('transaction_time', '<=', $to.' 23:59:59'))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $methods = PaymentTransaction::query()
            ->whereNotNull('payment_method')
            ->where('payment_method', '!=', '')
            ->distinct()
            ->orderBy('payment_method')
            ->pluck('payment_method')
            ->values()
            ->all();

        return view('admin.payments.index', [
            'transactions' => $transactions,
            'methods' => $methods,
            'filters' => [
                'search' => $search,
                'status' => $status,
                'method' => $method,
                'from' => $from,
                'to' => $to,
            ],
        ]);
    }

    public function show(PaymentTransaction $paymentTransaction): View
    {
        $transaction = $paymentTransaction->load(['invoice.property', 'invoices.property', 'user']);

        return view('admin.payments.show', compact('transaction'));
    }

    private function searchFilter(Request $request): string
    {
        $value = trim((string) $request->query('search', ''));

        return Str::length($value) > 100 ? Str::substr($value, 0, 100) : $value;
    }

    private function methodFilter(Request $request): ?string
    {
        $value = trim((string) $request->query('method', ''));

        return $value === '' ? null : $value;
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
}
