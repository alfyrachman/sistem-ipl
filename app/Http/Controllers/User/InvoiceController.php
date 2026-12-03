<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    private const ALLOWED_FILTERS = ['all', 'unpaid', 'paid', 'overdue'];

    public function __construct(
        private readonly PaymentService $paymentService,
    ) {}

    public function index(Request $request): View
    {
        $filter = $request->query('filter', 'all');
        $filter = in_array($filter, self::ALLOWED_FILTERS, true) ? $filter : 'all';

        $invoices = Invoice::with('property')
            ->whereHas('property', fn ($query) => $query->where('user_id', auth()->id()))
            ->when($filter !== 'all', fn ($query) => $query->where('status', $filter))
            ->orderByDesc('billing_period')
            ->orderByDesc('id')
            ->paginate(15);

        $unpaidInvoices = $this->paymentService->unpaidBulkInvoices(auth()->user());
        $unpaidCount = $unpaidInvoices->count();
        $unpaidTotal = (float) $unpaidInvoices->sum('total_amount');

        return view('user.invoices.index', compact('invoices', 'filter', 'unpaidCount', 'unpaidTotal'));
    }

    public function show(Invoice $invoice): View
    {
        $invoice = Invoice::with(['property', 'invoiceItems'])
            ->whereHas('property', fn ($query) => $query->where('user_id', auth()->id()))
            ->findOrFail($invoice->id);

        return view('user.invoices.show', compact('invoice'));
    }
}
