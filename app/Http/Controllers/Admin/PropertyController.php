<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PropertyRequest;
use App\Models\Property;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PropertyController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Property::class);

        $search = $this->searchFilter($request);
        $filter = in_array($request->query('occupancy'), ['occupied', 'empty'], true)
            ? $request->query('occupancy')
            : 'all';

        $properties = Property::with('user')
            ->when($filter !== 'all', fn ($query) => $query->where('occupancy_status', $filter))
            ->when($search !== '', fn ($query) => $query->where(function ($subQuery) use ($search) {
                $subQuery->where('block', 'like', "%{$search}%")
                    ->orWhere('number', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($userQuery) => $userQuery
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%"));
            }))
            ->orderBy('type')
            ->orderBy('block')
            ->orderBy('number')
            ->paginate(15)
            ->withQueryString();

        // Statistik global dari seluruh data property, tidak dipengaruhi pagination.
        $stats = Property::selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN type = 'rumah' THEN 1 ELSE 0 END) as rumah")
            ->selectRaw("SUM(CASE WHEN type = 'kios' THEN 1 ELSE 0 END) as kios")
            ->selectRaw("SUM(CASE WHEN occupancy_status = 'empty' THEN 1 ELSE 0 END) as kosong")
            ->first();

        return view('admin.properties.index', compact('properties', 'search', 'filter', 'stats'));
    }

    public function create(): View
    {
        $this->authorize('create', Property::class);

        $users = $this->wargaOptions();

        return view('admin.properties.create', compact('users'));
    }

    public function store(PropertyRequest $request): RedirectResponse
    {
        $this->authorize('create', Property::class);

        $data = $this->normalizeOccupancy($request->validated());
        $data['status'] = $data['status'] ?? 'active';

        $user = $data['user_id'] !== null ? User::findOrFail($data['user_id']) : null;
        $hadPropertyBefore = $user?->properties()->exists() ?? false;

        $property = Property::create($data);

        $message = $property->isEmpty()
            ? 'Property kosong berhasil ditambahkan.'
            : 'Property berhasil ditambahkan.';

        if ($user !== null && ! $hadPropertyBefore && $user->must_change_password) {
            $initialPassword = $this->initialPassword($property);

            $user->update([
                'password' => $initialPassword,
                'must_change_password' => true,
            ]);

            $message .= ' Password awal warga: '.$initialPassword.' (wajib diganti pada login pertama).';
        }

        return redirect()
            ->route('admin.properties.index')
            ->with('success', $message);
    }

    public function show(Property $property): View
    {
        $this->authorize('view', $property);

        return view('admin.properties.show', compact('property'));
    }

    public function edit(Property $property): View
    {
        $this->authorize('update', $property);

        $users = $this->wargaOptions();

        return view('admin.properties.edit', compact('property', 'users'));
    }

    public function update(PropertyRequest $request, Property $property): RedirectResponse
    {
        $this->authorize('update', $property);

        $data = $this->normalizeOccupancy($request->validated());

        if ($property->type !== $data['type'] && $property->hasBillingHistory()) {
            return back()
                ->withErrors(['type' => 'Jenis objek tidak dapat diubah karena property sudah memiliki histori tagihan/pembayaran.'])
                ->withInput();
        }

        $property->update($data);

        return redirect()
            ->route('admin.properties.index')
            ->with('success', 'Property berhasil diperbarui.');
    }

    public function toggleStatus(Request $request, Property $property): RedirectResponse
    {
        $this->authorize('update', $property);

        $request->validate(['status' => ['sometimes', 'in:active,inactive']]);

        $property->update([
            'status' => $property->status === 'active' ? 'inactive' : 'active',
        ]);

        return back()->with('success', 'Status property diperbarui.');
    }

    private function wargaOptions()
    {
        return User::where('role', 'user')
            ->where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name', 'username']);
    }

    private function initialPassword(Property $property): string
    {
        return strtolower($property->type.($property->block ?? '').$property->number);
    }

    private function normalizeOccupancy(array $data): array
    {
        $data['occupancy_status'] = $data['occupancy_status'] ?? 'occupied';

        if ($data['occupancy_status'] !== 'empty') {
            $data['empty_rate'] = null;
        }

        return $data;
    }

    private function searchFilter(Request $request): string
    {
        $value = trim((string) $request->query('search', ''));

        return mb_strlen($value) > 100 ? mb_substr($value, 0, 100) : $value;
    }
}
