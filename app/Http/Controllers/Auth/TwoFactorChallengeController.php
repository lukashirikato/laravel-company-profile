<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\TwoFactorService;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class TwoFactorChallengeController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();

        abort_unless($user && $user->isAdmin(), 403);

        if (! $user->hasTwoFactorEnabled()) {
            return redirect()->to(Filament::getUrl());
        }

        $service = app(TwoFactorService::class);

        if ($request->session()->get($service->sessionKey($user)) === true) {
            return redirect()->to(Filament::getUrl());
        }

        return view('auth.two-factor-challenge');
    }

    public function verify(Request $request)
    {
        $user = $request->user();

        abort_unless($user && $user->isAdmin(), 403);

        $data = $request->validate([
            'code' => ['required', 'string', 'max:32'],
        ]);

        $service = app(TwoFactorService::class);

        if (! $service->verify($user, $data['code'])) {
            throw ValidationException::withMessages([
                'code' => 'Kode 2FA tidak valid atau sudah kedaluwarsa.',
            ]);
        }

        $request->session()->put($service->sessionKey($user), true);
        $request->session()->regenerate();

        return redirect()->intended(Filament::getUrl());
    }
}
