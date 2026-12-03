<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\GenerateInvoiceRequest;
use App\Models\Invoice;
use App\Models\Property;
use App\Services\InvoiceGenerationService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class InvoiceController extends Controller
{
    private const STATUS_FILTERS = ['unpaid', 'partial', 'paid', 'overdue', 'cancelled'];

    public function __construct(private InvoiceGenerationService $invoices)
    {
        //
    }

    public function index(Request $request): View
    {
        $search = $this->searchFilter($request);
        $filter = in_array($request->query('status'), self::STATUS_FILTERS, true)
            ? $request->query('status')
            : 'all';

        $invoices = Invoice::with(['user', 'property'])
            ->when($filter !== 'all', fn ($query) => $query->where('status', $filter))
            ->when($search !== '', fn ($query) => $query->where(function ($subQuery) use ($search) {
                $subQuery->where('invoice_number', 'like', "%{$search}%")
                    ->orWhere('billing_period', 'like', "%{$search}%")
                    ->orWhereHas('property', fn ($propertyQuery) => $propertyQuery
                        ->where('block', 'like', "%{$search}%")
                        ->orWhere('number', 'like', "%{$search}%"))
                    ->orWhereHas('user', fn ($userQuery) => $userQuery
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%"));
            }))
            ->orderByDesc('billing_period')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.invoices.index', compact('invoices', 'search', 'filter'));
    }

    public function create(): View
    {
        $now = Carbon::today();

        $emptyProperties = Property::empty()
            ->orderBy('type')
            ->orderBy('block')
            ->orderBy('number')
            ->get();

        return view('admin.invoices.create')
            ->with('defaultPeriod', $now->format('Y-m'))
            ->with('defaultDueDate', $now->day > 10 ? $now->copy()->addMonth()->setDay(10)->format('Y-m-d') : $now->copy()->setDay(10)->format('Y-m-d'))
            ->with('emptyProperties', $emptyProperties);
    }

    public function generate(GenerateInvoiceRequest $request): RedirectResponse
    {
        $period = Carbon::createFromFormat('Y-m', $request->validated('period'))->startOfMonth();

        $dueDate = $request->filled('due_date')
            ? Carbon::parse($request->validated('due_date'))
            : $period->copy()->setDay(10);

        $result = $this->invoices->generate($period, $dueDate);

        $summary = sprintf('Generate tagihan berhasil. %d tagihan berhasil dibuat.', $result['created']);
        if ($result['skipped'] > 0) {
            $summary .= sprintf(' %d dilewati karena sudah ada tagihan.', $result['skipped']);
        }
        if ($result['failed'] > 0) {
            $summary .= sprintf(' %d gagal karena tidak ada tarif aktif.', $result['failed']);
        }

        return redirect()
            ->route('admin.invoices.index')
            ->with('success', $summary);
    }

    public function show(Invoice $invoice): View
    {
        $invoice->load(['user', 'property', 'invoiceItems']);

        return view('admin.invoices.show', compact('invoice'));
    }

    /**
     * Create a single optional invoice for an empty (Kosong) property using its
     * admin-defined tariff. This is the only billing entry point for empty
     * houses; they are never part of the bulk standard-tariff generation.
     */
    public function generateEmpty(Request $request): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'property_id' => ['required', 'integer', Rule::exists('properties', 'id')],
            'period' => ['required', 'date_format:Y-m'],
            'due_date' => ['nullable', 'date', 'after_or_equal:period'],
        ]);

        if ($validator->fails()) {
            return back()
                ->withErrors($validator)
                ->withInput();
        }

        $validated = $validator->validated();

        $period = Carbon::createFromFormat('Y-m', $validated['period'])->startOfMonth();

        $dueDate = filled($validated['due_date'] ?? null)
            ? Carbon::parse($validated['due_date'])
            : $period->copy()->setDay(10);

        $property = Property::findOrFail($validated['property_id']);

        if ($property->occupancy_status !== 'empty') {
            return back()
                ->withErrors(['property_id' => 'Property terpilih bukan rumah kosong.'])
                ->withInput();
        }

        try {
            $invoice = $this->invoices->generateForEmptyProperty($property, $period, $dueDate);
        } catch (RuntimeException $exception) {
            return back()
                ->withErrors(['property_id' => $exception->getMessage()])
                ->withInput();
        }

        return redirect()
            ->route('admin.invoices.show', $invoice)
            ->with('success', 'Tagihan rumah kosong berhasil dibuat dengan nominal khusus.');
    }

    private function searchFilter(Request $request): string
    {
        $value = trim((string) $request->query('search', ''));

        return mb_strlen($value) > 100 ? mb_substr($value, 0, 100) : $value;
    }
}
