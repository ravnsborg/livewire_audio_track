<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureStaffAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || ! $user->isDriver()) {
            return $next($request);
        }

        abort_unless($user->driver()->where('status', 'active')->exists(), 403);

        return redirect()->route('driver.deliveries');
    }
}
