<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ChangePasswordController extends Controller
{
    public function show(): View
    {
        return view('auth.change-password');
    }

    public function update(ChangePasswordRequest $request): RedirectResponse
    {
        $user = $request->user();

        DB::transaction(function () use ($request, $user) {
            $user->update([
                'password' => $request->validated('password'),
                'phone' => $request->validated('phone'),
                'must_change_password' => false,
            ]);
        });

        $request->session()->regenerate();

        $route = $user->role === 'admin' ? 'admin.dashboard' : 'user.dashboard';

        return redirect()->route($route)
            ->with('success', 'Password dan nomor HP berhasil disimpan.');
    }
}
