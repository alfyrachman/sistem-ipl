<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Services\C45PredictionService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class PredictionController extends Controller
{
    public function __construct(private C45PredictionService $c45)
    {
        //
    }

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        if (mb_strlen($search) > 100) {
            $search = mb_substr($search, 0, 100);
        }

        $scope = Property::query()
            ->with([
                'user',
                'invoices',
                'invoices.paymentTransactions',
                'invoices.bulkPaymentTransactions',
            ])
            ->occupied()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('block', 'like', "%{$search}%")
                        ->orWhere('number', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($userQuery) => $userQuery
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('username', 'like', "%{$search}%"));
                });
            });

        // Statistik global dihitung dari seluruh warga dalam scope (seluruh halaman,
        // tidak hanya koleksi pagination pada halaman aktif). Prediksi tetap dinamis
        // karena dihitung ulang per request dari database.
        $rows = (clone $scope)
            ->get()
            ->mapWithKeys(fn (Property $property) => [$property->id => $this->c45->predict($property)]);

        $properties = (clone $scope)
            ->orderBy('block')
            ->orderBy('number')
            ->paginate(15)
            ->withQueryString();

        return view('admin.prediction.index', [
            'properties' => $properties,
            'rows' => $rows,
            'search' => $search,
            'totalPredicted' => $rows->count(),
            'totalTunggak' => $this->countPrediction($rows, C45PredictionService::TUNGGAK),
            'totalTidakTunggak' => $this->countPrediction($rows, C45PredictionService::TIDAK_TUNGGAK),
        ]);
    }

    public function show(Property $property): View
    {
        $this->authorize('view', $property);

        // Property kosong tidak pernah menjadi data warga dalam prediksi C4.5.
        if ($property->isEmpty()) {
            abort(404);
        }

        $property->load([
            'user',
            'invoices',
            'invoices.paymentTransactions',
            'invoices.bulkPaymentTransactions',
        ]);

        return view('admin.prediction.show', [
            'property' => $property,
            'result' => $this->c45->predict($property),
        ]);
    }

    private function countPrediction(Collection $rows, string $prediction): int
    {
        return $rows->filter(fn (array $row) => $row['prediction'] === $prediction)->count();
    }
}
