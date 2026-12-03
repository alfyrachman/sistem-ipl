<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $user = User::where('username', $request->validated('username'))->first();

        if ($user !== null && $user->status === 'inactive') {
            throw ValidationException::withMessages([
                'username' => 'Akun Anda tidak aktif. Silakan hubungi pengelola.',
            ]);
        }

        if (! Auth::attempt([
            'username' => $request->validated('username'),
            'password' => $request->validated('password'),
            'status' => 'active',
        ], $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'username' => 'Username atau password salah.',
            ]);
        }

        $request->session()->regenerate();

        if ($user->must_change_password) {
            return redirect()->route('password.change');
        }

        return redirect()->intended(
            $user->role === 'admin' ? route('admin.dashboard') : route('user.dashboard')
        );
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
