<?php

declare(strict_types=1);

namespace App\Http\Controllers\EspaceClient;

use App\Http\Requests\EspaceClient\LoginRequest;
use Axn\UsersAccess\Auth\LoginRateLimiter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController
{
    public function create(): View
    {
        return view('espace-client.auth.login');
    }

    public function store(LoginRequest $request, LoginRateLimiter $limiter): RedirectResponse
    {
        $request->authenticate($limiter);

        return redirect()->intended(route('espace-client.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('client')->logout();

        $request->session()->forget('espace_client.est_administrateur');
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('espace-client.login');
    }
}
