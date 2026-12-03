<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FeeComponentRequest;
use App\Http\Requests\Admin\FeeRateRequest;
use App\Models\FeeComponent;
use App\Models\FeeRate;
use App\Services\InvoiceGenerationService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class FeeController extends Controller
{
    public function __construct(private InvoiceGenerationService $invoices)
    {
        //
    }

    public function index(): View
    {
        $types = ['rumah', 'kios'];
        $groups = [];

        foreach ($types as $type) {
            $rates = $this->invoices->ratesFor($type, Carbon::today());

            $groups[$type] = [
                'type' => $type,
                'rates' => $rates,
                'total' => $rates->sum(fn (FeeRate $rate) => (float) $rate->amount),
            ];
        }

        $components = FeeComponent::orderBy('name')->get();

        return view('admin.fees.index', ['groups' => $groups, 'components' => $components]);
    }

    public function show(string $type): View
    {
        abort_unless(in_array($type, ['rumah', 'kios'], true), 404);

        $currentRates = $this->invoices->ratesFor($type, Carbon::today());
        $total = $currentRates->sum(fn (FeeRate $rate) => (float) $rate->amount);

        $rates = FeeRate::with('feeComponent')
            ->where('property_type', $type)
            ->orderByDesc('effective_from')
            ->orderByDesc('id')
            ->get();

        $components = FeeComponent::where('status', 'active')->orderBy('name')->get();

        return view('admin.fees.show', compact('type', 'currentRates', 'total', 'rates', 'components'));
    }

    public function createComponent(): View
    {
        return view('admin.fees.components.create');
    }

    public function storeComponent(FeeComponentRequest $request): RedirectResponse
    {
        FeeComponent::create($request->validated());

        return redirect()
            ->route('admin.fees.index')
            ->with('success', 'Komponen tarif berhasil ditambahkan.');
    }

    public function storeRate(FeeRateRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['status'] = $data['status'] ?? 'active';

        FeeRate::create($data);

        return redirect()
            ->route('admin.fees.show', $data['property_type'])
            ->with('success', 'Tarif berhasil ditambahkan.');
    }

    public function deactivateRate(FeeRate $feeRate): RedirectResponse
    {
        $feeRate->update(['status' => 'inactive']);

        return back()->with('success', 'Tarif berhasil dinonaktifkan.');
    }
}
