<?php

namespace App\Http\Responses;

use App\Models\User;
use Laravel\Fortify\Contracts\LoginResponse;
use Laravel\Fortify\Fortify;
use Symfony\Component\HttpFoundation\Response;

final class RoleBasedLoginResponse implements LoginResponse
{
    public function toResponse(mixed $request): Response
    {
        if ($request->wantsJson()) {
            return response()->json(['two_factor' => false]);
        }

        $user = $request->user();

        if ($user instanceof User && $user->isDriver()) {
            return redirect()->route('driver.deliveries');
        }

        return redirect()->intended(Fortify::redirects('login'));
    }
}
