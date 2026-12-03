<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = $this->searchFilter($request);
        $filter = in_array($request->query('status'), ['active', 'inactive'], true)
            ? $request->query('status')
            : 'all';

        $users = User::where('role', 'user')
            ->withCount('properties')
            ->when($filter !== 'all', fn ($query) => $query->where('status', $filter))
            ->when($search !== '', fn ($query) => $query->where(function ($subQuery) use ($search) {
                $subQuery->where('name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhereHas('properties', fn ($propertyQuery) => $propertyQuery
                        ->where('block', 'like', "%{$search}%")
                        ->orWhere('number', 'like', "%{$search}%"));
            }))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        // Statistik global dari seluruh data warga, tidak dipengaruhi pagination.
        $stats = User::where('role', 'user')
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active")
            ->selectRaw("SUM(CASE WHEN status = 'inactive' THEN 1 ELSE 0 END) as inactive")
            ->first();

        return view('admin.users.index', compact('users', 'search', 'filter', 'stats'));
    }

    public function create(): View
    {
        return view('admin.users.create');
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $data['username'] = $data['name'];
        $data['role'] = 'user';
        $data['status'] = $data['status'] ?? 'active';
        $data['must_change_password'] = true;
        $data['password'] = Str::random(16);

        User::create($data);

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Warga berhasil dibuat. Password awal akan mengikuti property pertama warga (mis. rumahb01) dan wajib diganti setelah login pertama.');
    }

    public function show(User $user): View
    {
        $this->ensureWarga($user);

        $properties = $user->properties()
            ->orderBy('type')
            ->orderBy('block')
            ->orderBy('number')
            ->get();

        return view('admin.users.show', compact('user', 'properties'));
    }

    public function edit(User $user): View
    {
        $this->ensureWarga($user);

        return view('admin.users.edit', compact('user'));
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $this->ensureWarga($user);

        $data = $request->validated();
        $data['username'] = $data['name'];

        $user->update($data);

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Data warga berhasil diperbarui.');
    }

    public function toggleStatus(User $user): RedirectResponse
    {
        $this->ensureWarga($user);

        $user->update([
            'status' => $user->status === 'active' ? 'inactive' : 'active',
        ]);

        return back()->with('success', 'Status warga diperbarui.');
    }

    private function ensureWarga(User $user): void
    {
        if ($user->role !== 'user') {
            abort(404);
        }
    }

    private function searchFilter(Request $request): string
    {
        $value = trim((string) $request->query('search', ''));

        return mb_strlen($value) > 100 ? mb_substr($value, 0, 100) : $value;
    }
}
