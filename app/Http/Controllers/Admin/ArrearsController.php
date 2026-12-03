<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Property;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ArrearsController extends Controller
{
    private const ARREAR_STATUSES = ['unpaid', 'overdue', 'partial'];

    private const FILTERS = ['all', '1', '2', '3'];

    public function index(Request $request): View
    {
        $filter = $request->query('filter', 'all');

        if (! in_array($filter, self::FILTERS, true)) {
            $filter = 'all';
        }

        $search = trim((string) $request->query('search', ''));

        if (mb_strlen($search) > 100) {
            $search = mb_substr($search, 0, 100);
        }

        $properties = Property::query()
            ->with('user')
            ->occupied()
            ->withCount(['invoices as arrears_count' => fn ($query) => $query->whereIn('status', self::ARREAR_STATUSES)])
            ->withSum(['invoices as arrears_total' => fn ($query) => $query->whereIn('status', self::ARREAR_STATUSES)], 'total_amount')
            ->addSelect([
                'earliest_period' => Invoice::query()
                    ->selectRaw('MIN(billing_period)')
                    ->whereColumn('invoices.property_id', 'properties.id')
                    ->whereIn('status', self::ARREAR_STATUSES),
            ])
            ->whereHas('invoices', fn ($query) => $query->whereIn('status', self::ARREAR_STATUSES))
            ->when($filter === '1', fn ($query) => $query->whereHas(
                'invoices',
                fn ($invoiceQuery) => $invoiceQuery->whereIn('status', self::ARREAR_STATUSES),
                '=',
                1,
            ))
            ->when($filter === '2', fn ($query) => $query->whereHas(
                'invoices',
                fn ($invoiceQuery) => $invoiceQuery->whereIn('status', self::ARREAR_STATUSES),
                '=',
                2,
            ))
            ->when($filter === '3', fn ($query) => $query->whereHas(
                'invoices',
                fn ($invoiceQuery) => $invoiceQuery->whereIn('status', self::ARREAR_STATUSES),
                '>=',
                3,
            ))
            ->when($search !== '', fn ($query) => $query->where(function ($subQuery) use ($search) {
                $subQuery->where('block', 'like', "%{$search}%")
                    ->orWhere('number', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($userQuery) => $userQuery
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%"));
            }));

        $properties = $properties
            ->orderBy('earliest_period')
            ->orderBy('block')
            ->orderBy('number')
            ->paginate(15)
            ->withQueryString();

        return view('admin.arrears.index', [
            'properties' => $properties,
            'filter' => $filter,
            'search' => $search,
            'totalProperties' => Property::occupied()
                ->whereHas('invoices', fn ($query) => $query->whereIn('status', self::ARREAR_STATUSES))
                ->count(),
            'totalNominal' => Invoice::whereHas('property', fn ($query) => $query->occupied())
                ->whereIn('status', self::ARREAR_STATUSES)
                ->sum('total_amount'),
            'needsHandling' => Property::occupied()
                ->whereHas(
                    'invoices',
                    fn ($query) => $query->whereIn('status', self::ARREAR_STATUSES),
                    '>=',
                    3,
                )
                ->count(),
        ]);
    }

    public function show(Property $property): View
    {
        $this->authorize('view', $property);

        $property->load('user');

        $invoices = $property->invoices()
            ->whereIn('status', self::ARREAR_STATUSES)
            ->orderBy('billing_period')
            ->orderBy('id')
            ->get();

        $count = $invoices->count();
        $earliest = $invoices->first()?->billing_period;

        return view('admin.arrears.show', [
            'property' => $property,
            'invoices' => $invoices,
            'totalArrears' => (float) $invoices->sum('total_amount'),
            'periodCount' => $count,
            'earliestPeriod' => $earliest,
            'category' => $this->categoryLabel($count),
        ]);
    }

    private function categoryLabel(int $count): string
    {
        return match (true) {
            $count >= 3 => 'Perlu Penanganan',
            $count === 2 => 'Tunggakan 2 bulan',
            $count === 1 => 'Tunggakan 1 bulan',
            default => 'Tidak ada tunggakan',
        };
    }
}
