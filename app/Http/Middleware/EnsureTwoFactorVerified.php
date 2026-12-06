<?php

namespace App\Http\Middleware;

use App\Services\TwoFactorService;
use Closure;
use Illuminate\Http\Request;

class EnsureTwoFactorVerified
{
    public function handle(Request $request, Closure $next)
    {
        $user = auth('web')->user();

        if (! $user || ! $user->hasTwoFactorEnabled()) {
            return $next($request);
        }

        if ($this->isLogoutRequest($request)) {
            return $next($request);
        }

        $service = app(TwoFactorService::class);

        if ($request->session()->get($service->sessionKey($user)) === true) {
            return $next($request);
        }

        return redirect()->route('two-factor.challenge');
    }

    private function isLogoutRequest(Request $request): bool
    {
        return $request->routeIs('filament.auth.logout')
            || str_ends_with(trim($request->path(), '/'), 'logout');
    }
}
