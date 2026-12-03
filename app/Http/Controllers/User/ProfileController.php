<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\ProfileAccountRequest;
use App\Http\Requests\User\ProfilePasswordRequest;
use App\Http\Requests\User\ProfilePhoneRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(): View
    {
        return view('user.profile.show', ['user' => auth()->user()]);
    }

    public function updateAccount(ProfileAccountRequest $request): RedirectResponse
    {
        $request->user()->update($request->validated());

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    public function updatePhone(ProfilePhoneRequest $request): RedirectResponse
    {
        $request->user()->update(['phone' => $request->validated('phone')]);

        return back()->with('success', 'No HP berhasil diperbarui.');
    }

    public function updatePassword(ProfilePasswordRequest $request): RedirectResponse
    {
        $request->user()->update([
            'password' => $request->validated('password'),
            'must_change_password' => false,
        ]);

        $request->session()->regenerate();

        return back()->with('success', 'Password berhasil diperbarui.');
    }
}
